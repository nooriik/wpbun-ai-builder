<?php
/**
 * setup_blog of protocol 2: give the site a blog.
 *
 * A page that lists the posts is made (or an empty page at that address is used), set as the site's posts page, and
 * linked from the menu. The list itself is drawn by the design's blog template (WPBun_AI_Builder_Dynamic); a design
 * without one leaves it to the theme's index template (Hello WPBun). `intro` and `per_page` set the sentence under
 * the blog's heading and how many posts a page shows; they can be sent again later to change either
 * (WPBun_AI_Builder_Protocol2_Dynamic_Blog_Settings).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sets up the blog.
 */
final class WPBun_AI_Builder_Protocol2_Blog_Setup {

	/**
	 * Give the site a blog: a page that lists the posts, set as the site's posts page, and a link in the menu.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function setup( array $in, string $id, bool $dry ) {
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'publish_pages' ) ) {
			return new WP_Error( 'wpbun_forbidden', __( 'Setting up the blog changes a site setting. Ask an administrator of this site to do it.', 'wpbun-ai-builder' ) );
		}
		// `intro` and `per_page` are checked before anything is made.
		$checked = WPBun_AI_Builder_Protocol2_Dynamic_Blog_Settings::apply( $in, true, array() );
		if ( is_wp_error( $checked ) ) {
			return $checked;
		}
		$current = (int) get_option( 'page_for_posts', 0 );
		if ( $current > 0 && 'publish' === get_post_status( $current ) && 'page' === get_option( 'show_on_front' ) ) {
			return WPBun_AI_Builder_Protocol2_Dynamic_Blog_Settings::apply(
				$in,
				$dry,
				array(
					'changed' => false,
					'page'    => $current,
					'view'    => (string) get_permalink( $current ),
				)
			);
		}
		if ( 'page' !== get_option( 'show_on_front' ) || (int) get_option( 'page_on_front', 0 ) < 1 ) {
			return new WP_Error( 'wpbun_site_not_live', __( 'The site has no home page set yet, so the blog would take its place. Publish the website first (WPBun AI Builder, Publish), then set up the blog.', 'wpbun-ai-builder' ) );
		}
		$title = isset( $in['title'] ) && is_string( $in['title'] ) && '' !== trim( $in['title'] ) ? sanitize_text_field( $in['title'] ) : __( 'Blog', 'wpbun-ai-builder' );
		$slug  = isset( $in['slug'] ) && is_string( $in['slug'] ) && '' !== sanitize_title( $in['slug'] ) ? sanitize_title( $in['slug'] ) : 'blog';
		if ( $dry ) {
			return WPBun_AI_Builder_Protocol2_Dynamic_Blog_Settings::apply( $in, $dry, array( 'changed' => false ) );
		}
		$page = self::page( $slug, $title );
		if ( is_wp_error( $page ) ) {
			return $page;
		}
		$out = array(
			'changed' => true,
			'page'    => $page['id'],
			'view'    => (string) get_permalink( $page['id'] ),
			'options' => array( 'page_for_posts' => $current ),
			/* translators: %s: page title. */
			'change'  => sprintf( __( 'Blog set up: the page %s now lists your posts', 'wpbun-ai-builder' ), $title ),
		);
		if ( $page['created'] ) {
			$out['created'] = $page['id'];
		}
		update_option( 'page_for_posts', $page['id'] );

		// A link in the menu, unless the instruction says no or one is there already.
		$undo = false !== ( $in['menu'] ?? true ) && current_user_can( 'edit_theme_options' ) ? self::menu_link( $title, $slug, $page['id'] ) : '';
		if ( '' !== $undo ) {
			$out['handler_undo'] = $undo;
		}

		// The sentence under the blog's heading and the number of posts a page (round 5).
		return WPBun_AI_Builder_Protocol2_Dynamic_Blog_Settings::apply( $in, false, $out );
	}

	/**
	 * The page that becomes the blog: an empty page at that address, published, or a new one.
	 *
	 * @param string $slug  The address.
	 * @param string $title The title of a new page.
	 * @return array|WP_Error `id`, and `created` (true when the page is new).
	 */
	private static function page( string $slug, string $title ) {
		$existing = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $existing instanceof WP_Post && 'trash' !== $existing->post_status && '' === trim( $existing->post_content ) ) {
			if ( 'publish' !== $existing->post_status ) {
				wp_publish_post( $existing->ID );
			}

			return array(
				'id'      => (int) $existing->ID,
				'created' => false,
			);
		}
		if ( $existing instanceof WP_Post && 'trash' !== $existing->post_status ) {
			/* translators: %s: page address. */
			return new WP_Error( 'wpbun_page_exists', sprintf( __( 'A page at /%s/ already exists and has content, so it was not turned into the blog. Pick another address for the blog.', 'wpbun-ai-builder' ), $slug ) );
		}
		$made = wp_insert_post(
			wp_slash(
				array(
					'post_type'   => 'page',
					'post_title'  => $title,
					'post_name'   => $slug,
					'post_status' => 'publish',
				)
			),
			true
		);

		return is_wp_error( $made ) ? $made : array(
			'id'      => (int) $made,
			'created' => true,
		);
	}

	/**
	 * A link to the blog in the menu, unless one is there. Returns the entry to undo it with, or ''.
	 *
	 * @param string $title The words of the link.
	 * @param string $slug  The address of the blog's page.
	 * @param int    $page  The blog's page.
	 */
	private static function menu_link( string $title, string $slug, int $page ): string {
		$context = WPBun_AI_Builder_Protocol2_Above::context();
		$menu    = $context::menu();
		$has     = false;
		foreach ( $menu['items'] as $item ) {
			$has = $has || untrailingslashit( (string) $item['url'] ) === untrailingslashit( '/' . $slug ) || untrailingslashit( (string) $item['url'] ) === untrailingslashit( (string) get_permalink( $page ) );
		}
		if ( ! empty( $menu['follows'] ) ) {
			// Round 8: a menu made from the pages has the posts page in it by itself (WPBun_AI_Builder_Menu).
			WPBun_AI_Builder_Menu::sync();

			return '';
		}

		return ! $has && $menu['id'] > 0 ? WPBun_AI_Builder_Protocol2_Legacy_Bridge::add_to_menu( $menu, $title, '/' . $slug . '/', 'blog-menu-' ) : '';
	}
}
