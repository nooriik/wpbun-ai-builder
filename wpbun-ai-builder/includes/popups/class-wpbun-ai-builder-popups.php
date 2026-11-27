<?php
/**
 * Popups (round 12): a modal, a box in a corner, a bar across the top or the bottom, or the whole screen, over the
 * pages of the site. The owner makes them in WordPress (the list under the plugin's menu, the body in the block
 * editor with a side panel for the settings) and Claude makes them through the tools set_popup, list_popups,
 * get_popup and remove_popup. Both read and write the same thing, so a change in one shows in the other:
 *
 *   - a popup is a post of the type wpbun_popup (WPBun_AI_Builder_Options::POSTS_POPUP), its name the post's slug
 *     (a link to `#popup-<name>` opens it), its body the post's blocks, live when published, off as a draft;
 *   - its settings are one meta field (WPBun_AI_Builder_Popup_Settings says what each one does);
 *   - the version history holds the post with its settings (WPBun_AI_Builder_History_State), so undo_change and a
 *     restore bring a popup back as it was, and a removed one out of the bin;
 *   - its numbers (shown, closed, form sent) are another meta field, counts only, nothing about the visitor.
 *
 * A popup that belongs to one page only can also be a section of that page: a group with the class wpbun-popup and
 * the anchor popup-<name> (WPBun_AI_Builder_Popup_Front). The behaviour is the plugin's own script
 * (assets/src/popup/popup.js), switched on by those classes; nothing written through the tools runs as code.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The door of the popups: the post type, its meta fields and the hooks.
 */
final class WPBun_AI_Builder_Popups {

	/**
	 * Most popups a site keeps.
	 */
	const MAX = 50;

	/**
	 * Add the hooks.
	 */
	public static function boot(): void {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'wp_footer', array( 'WPBun_AI_Builder_Popup_Front', 'print' ), 5 );
		add_action( 'enqueue_block_assets', array( 'WPBun_AI_Builder_Popup_Front', 'editor_assets' ) );
		add_filter( 'render_block_core/group', array( 'WPBun_AI_Builder_Popup_Front', 'section' ), 20, 2 );
		add_action( 'rest_api_init', array( 'WPBun_AI_Builder_Popup_Numbers', 'route' ) );
	}

	/**
	 * The post type and its two meta fields.
	 */
	public static function register(): void {
		register_post_type(
			WPBun_AI_Builder_Options::POSTS_POPUP,
			array(
				'labels'              => self::labels(),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				// Listed under the plugin's menu (WPBun_AI_Builder_Popups_Screen).
				'show_in_menu'        => false,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				// The block editor works through the REST API.
				'show_in_rest'        => true,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'can_export'          => true,
				'delete_with_user'    => false,
				'supports'            => array( 'title', 'editor', 'revisions', 'custom-fields' ),
				'map_meta_cap'        => false,
				'capabilities'        => self::capabilities(),
			)
		);
		register_post_meta(
			WPBun_AI_Builder_Options::POSTS_POPUP,
			WPBun_AI_Builder_Options::META_POPUP,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'auth_callback'     => static function () {
					return current_user_can( 'edit_theme_options' );
				},
			)
		);
	}

	/**
	 * The settings as they are stored: whole, as JSON.
	 *
	 * @param mixed $value What was sent.
	 */
	public static function sanitize( $value ): string {
		return (string) wp_json_encode( WPBun_AI_Builder_Popup_Settings::clean( $value ) );
	}

	/**
	 * A popup is part of the site's design: who may change the header may change it.
	 */
	private static function capabilities(): array {
		$out = array();
		foreach ( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'delete_posts', 'publish_posts', 'read_private_posts', 'read', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts' ) as $cap ) {
			$out[ $cap ] = 'edit_theme_options';
		}

		return $out;
	}

	/**
	 * The words of the post type.
	 */
	private static function labels(): array {
		return array(
			'name'               => __( 'Popups', 'wpbun-ai-builder' ),
			'singular_name'      => __( 'Popup', 'wpbun-ai-builder' ),
			'menu_name'          => __( 'Popups', 'wpbun-ai-builder' ),
			'all_items'          => __( 'Popups', 'wpbun-ai-builder' ),
			'add_new'            => __( 'Add new popup', 'wpbun-ai-builder' ),
			'add_new_item'       => __( 'Add new popup', 'wpbun-ai-builder' ),
			'edit_item'          => __( 'Edit popup', 'wpbun-ai-builder' ),
			'new_item'           => __( 'New popup', 'wpbun-ai-builder' ),
			'search_items'       => __( 'Search popups', 'wpbun-ai-builder' ),
			'not_found'          => __( 'No popups yet. Add one to ask for an email address, offer a quote or share news.', 'wpbun-ai-builder' ),
			'not_found_in_trash' => __( 'No popups in the Trash.', 'wpbun-ai-builder' ),
			'item_published'     => __( 'Popup turned on.', 'wpbun-ai-builder' ),
			'item_updated'       => __( 'Popup saved.', 'wpbun-ai-builder' ),
			'item_trashed'       => __( 'Popup moved to the Trash.', 'wpbun-ai-builder' ),
		);
	}
}
