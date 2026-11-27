<?php
/**
 * What WPBun needs to know about the site before it can change it: the pages, the menu, the business details, the
 * sections the design offers (read from the design's files each time, so a new pattern is offered at once), and the
 * pictures of the media library. `read_site` of protocol 2 answers with this, and "Edit with AI" sends it along with
 * every message.
 *
 * Words only: never markup, a file path, a secret or a user's details.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Site context for protocol 2.
 */
final class WPBun_AI_Builder_Edit_Context {

	const MAX_MEDIA = 40;

	const MAX_PAGES = 60;

	/**
	 * The site's menu: the newest navigation of the block theme, which a header that names no menu shows.
	 *
	 * @return array `id`, `name`, `items` (label, url).
	 */
	public static function menu(): array {
		$found = get_posts(
			array(
				'post_type'   => 'wp_navigation',
				'post_status' => 'publish',
				'numberposts' => 1,
				'orderby'     => 'date',
				'order'       => 'DESC',
			)
		);
		$menu  = array(
			'id'    => 0,
			'name'  => 'Main menu',
			'items' => array(),
		);
		if ( empty( $found ) ) {
			return $menu;
		}
		$menu['id']   = (int) $found[0]->ID;
		$menu['name'] = (string) $found[0]->post_title;
		// Round 8: a dropdown (navigation-submenu) is an item with `children`; `follows` says the menu is the one
		// made from the pages, which adds, renames and drops pages by itself (WPBun_AI_Builder_Menu).
		$following       = WPBun_AI_Builder_Menu::following();
		$menu['follows'] = null !== $following && $following->ID === $found[0]->ID;
		foreach ( parse_blocks( $found[0]->post_content ) as $block ) {
			$name = (string) ( $block['blockName'] ?? '' );
			if ( 'core/navigation-link' !== $name && 'core/navigation-submenu' !== $name ) {
				continue;
			}
			$item = array(
				'label' => wp_strip_all_tags( (string) ( $block['attrs']['label'] ?? '' ) ),
				'url'   => (string) ( $block['attrs']['url'] ?? '' ),
			);
			foreach ( (array) ( $block['innerBlocks'] ?? array() ) as $inner ) {
				if ( 'core/navigation-link' === ( $inner['blockName'] ?? '' ) ) {
					$item['children'][] = array(
						'label' => wp_strip_all_tags( (string) ( $inner['attrs']['label'] ?? '' ) ),
						'url'   => (string) ( $inner['attrs']['url'] ?? '' ),
					);
				}
			}
			$menu['items'][] = $item;
		}

		return $menu;
	}

	/**
	 * The site.
	 *
	 * @return array
	 */
	public static function site(): array {
		$design = WPBun_AI_Builder_Plugin::active_design();
		$front  = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front', 0 ) : 0;
		$blog   = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_for_posts', 0 ) : 0;

		$pages    = self::pages( $front, $blog );
		$posts    = self::posts();
		$patterns = self::patterns( $design );
		$media    = self::media();

		$brand = get_option( WPBun_AI_Builder_Plugin::OPTION_BRAND, null );

		return array(
			'name'      => wp_specialchars_decode( (string) get_option( 'blogname', '' ), ENT_QUOTES ),
			'tagline'   => wp_specialchars_decode( (string) get_option( 'blogdescription', '' ), ENT_QUOTES ),
			'language'  => (string) get_bloginfo( 'language' ),
			'design'    => null === $design ? null : array(
				'slug' => $design->slug(),
				'name' => $design->name(),
			),
			'facts'     => null === $design ? array() : WPBun_AI_Builder_Plugin::site_facts( $design ),
			'colours'   => is_array( $brand ) ? $brand : null,
			'logo'      => (int) get_option( 'site_logo', 0 ),
			'pages'     => $pages,
			'posts'     => $posts,
			'blog_page' => $blog,
			// The blog, the search, the content types and their templates (round 5).
			'dynamic'   => call_user_func( array( WPBun_AI_Builder_Edit_Above::dynamic(), 'summary' ) ),
			'menu'      => self::menu(),
			'patterns'  => $patterns,
			'media'     => $media,
			'may'       => array(
				'theme'   => current_user_can( 'edit_theme_options' ),
				'options' => current_user_can( 'manage_options' ),
				'publish' => current_user_can( 'publish_pages' ),
			),
			// Add-ons that are on: their pages, sections, values and tools. No key at all without one.
		) + self::addons();
	}

	/**
	 * The add-ons that are on, `addons` => their pages, sections, values and tools; no key at all without one, so the
	 * context is the same bytes as before.
	 */
	private static function addons(): array {
		$addons = WPBun_AI_Builder_Edit_Above::addons();
		if ( '' === $addons || ! class_exists( $addons ) || array() === call_user_func( array( $addons, 'all' ) ) ) {
			return array();
		}

		return array( 'addons' => call_user_func( array( $addons, 'context' ) ) );
	}

	/**
	 * The pages the current user may edit, home first and legal pages last, each with its SEO in short.
	 *
	 * @param int $front The home page, or 0.
	 * @param int $blog  The page that lists the posts, or 0.
	 * @return array[]
	 */
	private static function pages( int $front, int $blog ): array {
		$seo   = WPBun_AI_Builder_Edit_Above::seo();
		$pages = array();
		$found = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'numberposts' => self::MAX_PAGES,
				'orderby'     => 'menu_order title',
				'order'       => 'ASC',
			)
		);
		foreach ( $found as $page ) {
			if ( ! current_user_can( 'edit_post', $page->ID ) ) {
				continue;
			}
			$pages[] = array(
				'id'     => (int) $page->ID,
				'path'   => (string) get_page_uri( $page ),
				'title'  => (string) $page->post_title,
				'status' => (string) $page->post_status,
				'built'  => '' !== (string) get_post_meta( $page->ID, WPBun_AI_Builder_Plugin::META_PAGE, true ),
				'home'   => $front === (int) $page->ID,
				'blog'   => $blog === (int) $page->ID,
				// Compact: the title and description a search engine gets, and whether it may list the page.
				'seo'    => $seo::brief( $page ),
			);
		}
		// Home first, legal pages last (audit 1): the editor's page list and what the model reads.
		return WPBun_AI_Builder_Admin_Plan::in_site_order( $pages, 'path', 'home' );
	}

	/**
	 * The sections the design offers, each with the shape of the content it takes.
	 *
	 * @param WPBun_AI_Builder_Design|null $design The design in use, if any.
	 * @return array[] `name`, `title`, `sample`.
	 */
	private static function patterns( $design ): array {
		$patterns = array();
		if ( null !== $design ) {
			foreach ( $design->patterns() as $name ) {
				$info = $design->pattern_info( $name );
				if ( isset( $info['part'] ) || ! empty( $info['placeholder'] ) ) {
					continue;
				}
				$patterns[] = array(
					'name'   => (string) $name,
					'title'  => (string) ( $info['title'] ?? $name ),
					// The shape of the content this pattern takes, as the design's own sample.
					'sample' => $design->sample( $name )['content'],
				);
			}
		}

		return $patterns;
	}

	/**
	 * The newest pictures of the media library.
	 *
	 * @return array[] `id`, `file`, `title`, `alt`, `width`, `height`.
	 */
	private static function media(): array {
		$media = array();
		$found = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'post_status'    => 'inherit',
				'numberposts'    => self::MAX_MEDIA,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		foreach ( $found as $image ) {
			$meta    = wp_get_attachment_metadata( $image->ID );
			$media[] = array(
				'id'     => (int) $image->ID,
				'file'   => basename( (string) get_attached_file( $image->ID ) ),
				'title'  => (string) $image->post_title,
				'alt'    => (string) get_post_meta( $image->ID, '_wp_attachment_image_alt', true ),
				'width'  => (int) ( $meta['width'] ?? 0 ),
				'height' => (int) ( $meta['height'] ?? 0 ),
			);
		}

		return $media;
	}

	/**
	 * The newest posts the current user may edit, as the pages are: another author's draft is not listed, to the
	 * screen or to WPBun (audit 1).
	 *
	 * @return array[] `id`, `title`, `status`.
	 */
	public static function posts(): array {
		$posts = array();
		foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => array( 'publish', 'draft' ), 'numberposts' => 10 ) ) as $post ) {
			if ( ! current_user_can( 'edit_post', $post->ID ) ) {
				continue;
			}
			$posts[] = array(
				'id'     => (int) $post->ID,
				'title'  => (string) $post->post_title,
				'status' => (string) $post->post_status,
			);
		}

		return $posts;
	}

	/**
	 * One page, post, header or footer: what it is and its outline.
	 *
	 * @param WPBun_AI_Builder_Edit_Target $target  The target.
	 * @param string|null                  $content Its content when not the stored one.
	 * @return array
	 */
	public static function describe( WPBun_AI_Builder_Edit_Target $target, $content = null ): array {
		$about = array(
			'part'  => $target->part(),
			'post'  => $target->id(),
			'page'  => $target->path(),
			'title' => '',
			'type'  => '' !== $target->part() ? 'part' : (string) get_post_type( $target->id() ),
		);
		if ( '' === $target->part() ) {
			$about['title']  = (string) get_post_field( 'post_title', $target->id(), 'raw' );
			$about['status'] = (string) get_post_status( $target->id() );
		}

		if ( '' === $target->part() && get_post( $target->id() ) instanceof WP_Post ) {
			// The page's SEO in short: fields, score and how many items need work (read_seo has the whole check).
			$seo          = WPBun_AI_Builder_Edit_Above::seo();
			$about['seo'] = $seo::summary( get_post( $target->id() ) );
		}

		return $about + WPBun_AI_Builder_Page_Outline::of( null === $content ? $target->content() : $content );
	}
}
