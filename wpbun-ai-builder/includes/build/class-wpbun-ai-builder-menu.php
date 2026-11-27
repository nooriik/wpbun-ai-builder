<?php
/**
 * The site's menu made from its pages (round 8, docs/wordpress-builder/round-8-copy-quality.md "The menu").
 *
 * A design says how its menu is made, in design.json `menu`:
 *
 *   { "from": "pages", "order": ["home", "services", "areas", "about", "contact"], "leave_out": ["privacy", "terms"] }
 *
 * Every page the build makes is a link, labelled with the page's title: first the pages named in `order`, then any
 * other page in the order the plan builds them. A page under another page (services/boiler-servicing) is a link in
 * its parent's dropdown. The pages the owner writes (privacy, terms) are left out: they are in the footer's small
 * print. Nothing links to a part of a page.
 *
 * The build sends that list with `set_menu` and `follow_pages: true`. From then on the menu follows the site: when a
 * page the builder made is published, renamed, moved or taken offline (also by Edit with WPBun, an undo or the
 * block editor), the menu is made again from the live pages. A menu changed by hand, in the Site Editor or by a
 * `set_menu` without `follow_pages`, is the owner's: it is never touched again until a build sets it.
 *
 * The footer's link list is the same list without the home page and the dropdowns (footer_links()), read live
 * when the footer is written, so the two never differ.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The menu from the pages.
 */
final class WPBun_AI_Builder_Menu {

	/**
	 * On the `wp_navigation` post: the md5 of the content this class wrote, while the menu follows the pages. A menu
	 * whose content no longer has that md5 was changed by hand.
	 */
	const META = '_wpbun_ai_builder_follow';

	/**
	 * The most links at one level (the set_menu limit).
	 */
	const MAX = 30;

	/**
	 * Add the hooks.
	 */
	public static function boot(): void {
		add_action( 'transition_post_status', array( __CLASS__, 'status_changed' ), 10, 3 );
		add_action( 'post_updated', array( __CLASS__, 'page_updated' ), 10, 3 );
	}

	/**
	 * The design's rule, or null when its menu is not made from pages.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return array|null `order`, `leave_out`.
	 */
	public static function rule( WPBun_AI_Builder_Design $design ) {
		$menu = $design->manifest()['menu'] ?? null;
		if ( ! is_array( $menu ) || 'pages' !== ( $menu['from'] ?? null ) ) {
			return null;
		}

		return array(
			'order'     => array_values( array_filter( (array) ( $menu['order'] ?? array() ), 'is_string' ) ),
			// The Sitemap page is reached from the footer, never from the menu (its address: WPBun_AI_Builder_Site_Map::SLUG).
			'leave_out' => array_values( array_unique( array_merge( array_filter( (array) ( $menu['leave_out'] ?? array() ), 'is_string' ), array( 'sitemap' ) ) ) ),
		);
	}

	/**
	 * The menu of a list of pages: what a build sends.
	 *
	 * @param array   $rule  What rule() returned.
	 * @param array[] $pages Each `slug`, `title`, `front_page`, in the order they are built.
	 * @return array[] Each `label`, `url`, and `children` (each `label`, `url`) when it has pages under it.
	 */
	public static function items( array $rule, array $pages ): array {
		$leave = array_flip( $rule['leave_out'] );
		$order = array_flip( $rule['order'] );
		$top   = array();
		$under = array();
		foreach ( array_values( $pages ) as $at => $page ) {
			$slug  = trim( (string) ( $page['slug'] ?? '' ), '/' );
			// Plain PHP here (no WordPress function): the plan and the build's request use it outside WordPress too.
			$title = trim( (string) preg_replace( '/\s+/', ' ', strip_tags( (string) ( $page['title'] ?? '' ) ) ) );
			$front = ! empty( $page['front_page'] );
			if ( '' === $slug || '' === $title || ( ! $front && isset( $leave[ $slug ] ) ) || ! empty( $page['placeholder'] ) ) {
				continue;
			}
			$link = array(
				'label' => $title,
				'url'   => $front ? '/' : '/' . $slug . '/',
			);
			$parent = false === strpos( $slug, '/' ) ? '' : substr( $slug, 0, (int) strrpos( $slug, '/' ) );
			if ( '' !== $parent && ! $front ) {
				$under[ $parent ][] = $link;
				continue;
			}
			$rank        = $front ? -1 : ( $order[ $slug ] ?? count( $order ) );
			$top[ $slug ] = array( $rank, $at, $link );
		}
		uasort(
			$top,
			static function ( array $a, array $b ): int {
				return array( $a[0], $a[1] ) <=> array( $b[0], $b[1] );
			}
		);
		$items = array();
		foreach ( $top as $slug => $row ) {
			$item = $row[2];
			if ( ! empty( $under[ $slug ] ) ) {
				$item['children'] = array_slice( $under[ $slug ], 0, self::MAX );
			}
			$items[] = $item;
		}

		return array_slice( $items, 0, self::MAX );
	}

	/**
	 * The footer's link list of a menu: its links without the home page and without the dropdowns.
	 *
	 * @param array[] $items What items() returned.
	 * @return array[] Each `label`, `href`.
	 */
	public static function footer_of( array $items ): array {
		$links = array();
		foreach ( $items as $item ) {
			if ( '/' !== (string) ( $item['url'] ?? '/' ) ) {
				$links[] = array(
					'label' => (string) $item['label'],
					'href'  => (string) $item['url'],
				);
			}
		}

		return $links;
	}

	/**
	 * The menu of this site's live pages: every published page the builder made (and the posts page), by the
	 * active design's rule.
	 *
	 * @return array[]|null Null when the active design's menu is not made from pages.
	 */
	public static function from_site() {
		$design = WPBun_AI_Builder_Plugin::active_design();
		$rule   = null === $design ? null : self::rule( $design );
		if ( null === $rule ) {
			return null;
		}
		$front   = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front', 0 ) : 0;
		$blog    = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_for_posts', 0 ) : 0;
		$privacy = (int) get_option( 'wp_page_for_privacy_policy', 0 );
		$found   = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'numberposts' => 200,
				'orderby'     => 'menu_order ID',
				'order'       => 'ASC',
			)
		);
		$pages   = array();
		foreach ( $found as $page ) {
			$built = '' !== (string) get_post_meta( $page->ID, WPBun_AI_Builder_Options::META_PAGE, true );
			if ( ( ! $built && $page->ID !== $blog ) || $page->ID === $privacy || '' !== (string) get_post_meta( $page->ID, WPBun_AI_Builder_Options::META_PLACEHOLDER, true ) ) {
				continue;
			}
			$pages[] = array(
				'slug'       => trim( (string) get_page_uri( $page ), '/' ),
				'title'      => get_the_title( $page ),
				'front_page' => $page->ID === $front,
			);
		}

		return self::items( $rule, $pages );
	}

	/**
	 * The navigation post that follows the pages, or null (none, or one changed by hand since).
	 *
	 * @return WP_Post|null
	 */
	public static function following() {
		$found = get_posts(
			array(
				'post_type'   => 'wp_navigation',
				'post_status' => 'publish',
				'numberposts' => 1,
				'orderby'     => 'date',
				'order'       => 'DESC',
			)
		);
		if ( empty( $found ) ) {
			return null;
		}
		$hash = (string) get_post_meta( $found[0]->ID, self::META, true );

		return '' !== $hash && md5( (string) $found[0]->post_content ) === $hash ? $found[0] : null;
	}

	/**
	 * Note that a navigation post now follows the pages (its content as it was stored), or no longer does.
	 *
	 * @param int  $menu   The navigation post.
	 * @param bool $follow Whether it follows the pages.
	 */
	public static function mark( int $menu, bool $follow ): void {
		if ( $follow ) {
			update_post_meta( $menu, self::META, md5( (string) get_post_field( 'post_content', $menu, 'raw' ) ) );
		} else {
			delete_post_meta( $menu, self::META );
		}
	}

	/**
	 * The footer's link list: the menu's links without the home page and without the dropdowns, from the menu that
	 * follows the pages. Null when no menu follows them (the footer keeps the design's own list).
	 *
	 * @return array[]|null Each `label`, `href`.
	 */
	public static function footer_links() {
		// A menu set_menu placed in the footer comes first (WPBun_AI_Builder_Menu_Places).
		$menu = WPBun_AI_Builder_Menu_Places::footer_menu() ?? self::following();
		if ( null === $menu ) {
			return null;
		}
		$links = array();
		foreach ( parse_blocks( (string) $menu->post_content ) as $block ) {
			$name = (string) ( $block['blockName'] ?? '' );
			if ( ! in_array( $name, array( 'core/navigation-link', 'core/navigation-submenu' ), true ) ) {
				continue;
			}
			$label = wp_strip_all_tags( (string) ( $block['attrs']['label'] ?? '' ) );
			$url   = self::path( (string) ( $block['attrs']['url'] ?? '' ) );
			if ( '' !== $label && '' !== $url && '/' !== $url ) {
				$links[] = array(
					'label' => $label,
					'href'  => $url,
				);
			}
		}

		return $links;
	}

	/**
	 * A link of this site as a path (`/about/`); another address as it is.
	 *
	 * @param string $url The address.
	 */
	public static function path( string $url ): string {
		$home = untrailingslashit( (string) home_url() );
		if ( '' !== $home && 0 === strpos( $url, $home ) ) {
			$url = substr( $url, strlen( $home ) );
			$url = '' === $url ? '/' : $url;
		}

		return $url;
	}

	/**
	 * A page went live or offline: the menu follows at the end of the request.
	 *
	 * @param string  $new  The new status.
	 * @param string  $old  The old status.
	 * @param WP_Post $post The post.
	 */
	public static function status_changed( $new, $old, $post ): void {
		if ( $new !== $old && $post instanceof WP_Post && 'page' === $post->post_type && ( 'publish' === $new || 'publish' === $old ) ) {
			self::queue();
		}
	}

	/**
	 * A live page got another title, address or parent: the menu follows at the end of the request.
	 *
	 * @param int     $id     The post.
	 * @param WP_Post $after  The post now.
	 * @param WP_Post $before The post before.
	 */
	public static function page_updated( $id, $after, $before ): void {
		if ( ! $after instanceof WP_Post || ! $before instanceof WP_Post || 'page' !== $after->post_type || 'publish' !== $after->post_status ) {
			return;
		}
		if ( $after->post_title !== $before->post_title || $after->post_name !== $before->post_name || (int) $after->post_parent !== (int) $before->post_parent ) {
			self::queue();
		}
	}

	/**
	 * Run sync() once, when the request ends (after the page is stored and any build step is done).
	 */
	private static function queue(): void {
		$memory = WPBun_AI_Builder_Build_Memory::now();
		if ( ! $memory->menu_queued ) {
			$memory->menu_queued = true;
			add_action( 'shutdown', array( __CLASS__, 'sync' ), 5 );
		}
	}

	/**
	 * Make the menu that follows the pages again from the live pages, and the footer with it. Nothing when no menu
	 * follows them, or when the menu is already right.
	 *
	 * @return bool Whether the menu changed.
	 */
	public static function sync(): bool {
		WPBun_AI_Builder_Build_Memory::now()->menu_queued = false;
		$menu  = self::following();
		$items = null === $menu ? null : self::from_site();
		if ( null === $menu || null === $items || array() === $items ) {
			return false;
		}
		$content = self::markup( $items );
		if ( $content === $menu->post_content ) {
			// Round 10: a page that is not in the menu (a town, a page under another) is still in the footer's groups.
			WPBun_AI_Builder_Handler::refresh_footer();

			return false;
		}
		$saved = wp_update_post(
			wp_slash(
				array(
					'ID'           => $menu->ID,
					'post_content' => $content,
				)
			),
			true
		);
		if ( is_wp_error( $saved ) ) {
			return false;
		}
		self::mark( $menu->ID, true );
		WPBun_AI_Builder_Handler::refresh_footer();

		return true;
	}

	/**
	 * The navigation blocks of a list of links: a link, or a dropdown with its links (WPBun_AI_Builder_Menu_Markup).
	 *
	 * @param array[] $items Each `label` with `url` or `page`, and `children`.
	 */
	public static function markup( array $items ): string {
		return WPBun_AI_Builder_Menu_Markup::markup( $items );
	}

	/**
	 * The live page at an address of this site (`/about/`, `/` with a page as the front page), or 0. A draft is
	 * left a plain link, because WordPress hides links to drafts.
	 *
	 * @param string $url The address.
	 */
	public static function live_page_at( string $url ): int {
		if ( 1 !== preg_match( '#^/((?:[a-z0-9-]+/)*[a-z0-9-]+)?/?$#', $url, $found ) ) {
			return 0;
		}
		if ( ! isset( $found[1] ) || '' === $found[1] ) {
			$page = 'page' === get_option( 'show_on_front' ) ? get_post( (int) get_option( 'page_on_front' ) ) : null;
		} else {
			$page = get_page_by_path( $found[1], OBJECT, 'page' );
		}

		return $page instanceof WP_Post && 'page' === $page->post_type && 'publish' === $page->post_status ? (int) $page->ID : 0;
	}
}
