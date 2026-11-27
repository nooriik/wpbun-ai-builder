<?php
/**
 * "Edit with AI" in the toolbar at the top of the site: on every page a signed-in person who may edit it is
 * looking at, one click opens that page in the Edit with AI screen.
 *
 * On a page or post it opens that page or post. On the blog page it opens the page that lists the posts, and on
 * anything else (an archive, a search, a 404) the home page, so the link is on every page of the site.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Toolbar link.
 */
final class WPBun_AI_Builder_Admin_Bar {

	const NODE = 'wpbun-edit';

	/**
	 * Add the hooks.
	 */
	public static function boot(): void {
		// After WordPress's own "Edit page" (80) and "Edit site" entries.
		add_action( 'admin_bar_menu', array( __CLASS__, 'node' ), 81 );
		// The link is for the pages of the site: in wp-admin there is none, and no style for it.
		if ( ! is_admin() ) {
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'style' ) );
		}
	}

	/**
	 * The page the link opens from the page being looked at, or 0 when there is none this person may edit.
	 */
	public static function target(): int {
		if ( is_admin() ) {
			return 0;
		}
		$types = WPBun_AI_Builder_Edit_Target::post_types();
		$ids   = array();
		if ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof WP_Post && in_array( $post->post_type, $types, true ) ) {
				$ids[] = (int) $post->ID;
			}
		} elseif ( is_home() && ! is_front_page() ) {
			$ids[] = (int) get_option( 'page_for_posts' );
		}
		if ( 'page' === get_option( 'show_on_front' ) ) {
			$ids[] = (int) get_option( 'page_on_front' );
		}
		foreach ( $ids as $id ) {
			if ( $id > 0 && 'trash' !== get_post_status( $id ) && current_user_can( 'edit_post', $id ) ) {
				return $id;
			}
		}

		return 0;
	}

	/**
	 * Add the link to the toolbar.
	 *
	 * @param WP_Admin_Bar $bar The toolbar.
	 */
	public static function node( $bar ): void {
		// Settings > Editor > "Edit with AI in the toolbar" switched off.
		if ( ! $bar instanceof WP_Admin_Bar || ! WPBun_AI_Builder_Settings::toolbar_link() ) {
			return;
		}
		$id = self::target();
		if ( $id <= 0 ) {
			return;
		}
		$icon = WPBun_AI_Builder_Assets::url( 'wpbun-icon-white.svg' );
		$bar->add_node(
			array(
				'id'    => self::NODE,
				'title' => '<img class="wpbun-ab-mark" src="' . esc_url( $icon ) . '" alt="" width="18" height="18" /><span class="ab-label">' . esc_html__( 'Edit with AI', 'wpbun-ai-builder' ) . '</span>',
				'href'  => WPBun_AI_Builder_Edit_Screen::url( $id ),
				'meta'  => array(
					/* translators: %s: page title. */
					'title' => sprintf( __( 'Edit “%s” with WPBun', 'wpbun-ai-builder' ), get_the_title( $id ) ),
				),
			)
		);
	}

	/**
	 * The WPBun mark beside the label. On a narrow screen WordPress hides toolbar labels: the mark stays.
	 */
	public static function style(): void {
		if ( ! is_admin_bar_showing() || ! WPBun_AI_Builder_Settings::toolbar_link() || self::target() <= 0 ) {
			return;
		}
		// A picture, not `.ab-icon`: the toolbar's own stylesheet removes any background picture from that class.
		$mark = '#wpadminbar #wp-admin-bar-' . self::NODE . ' .wpbun-ab-mark';
		$css  = $mark . '{display:inline-block;width:18px;height:18px;margin:0 6px 0 0;padding:0;vertical-align:-4px;opacity:.85}'
			. '#wpadminbar #wp-admin-bar-' . self::NODE . ':hover .wpbun-ab-mark{opacity:1}'
			. '@media screen and (max-width:782px){#wpadminbar #wp-admin-bar-' . self::NODE . '{display:block}'
			. $mark . '{width:26px;height:26px;margin:10px 12px;vertical-align:top}'
			. '#wpadminbar #wp-admin-bar-' . self::NODE . ' .ab-label{display:none}}';
		wp_add_inline_style( 'admin-bar', $css );
	}
}
