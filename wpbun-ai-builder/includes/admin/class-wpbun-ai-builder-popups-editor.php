<?php
/**
 * A popup in the block editor: the "Popup" side panel (assets/src/popup/popup-editor.js) with the settings, and
 * every save of a popup there as one version of the history, made by the owner, so Undo and undo_change take it back
 * like a change Claude made. The block editor saves through the REST API: the state before is read when the request
 * comes in (rest_pre_insert_wpbun_popup), the version is written when the post and its settings are saved
 * (rest_after_insert_wpbun_popup).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The block editor for popups.
 */
final class WPBun_AI_Builder_Popups_Editor {

	/**
	 * Popup id => its state when the save came in.
	 *
	 * @var array
	 */
	private static $before = array();

	/**
	 * Add the hooks of the block editor's screen.
	 */
	public static function boot(): void {
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Add the hooks of a save through the REST API, on every request (the block editor saves there).
	 */
	public static function boot_history(): void {
		add_filter( 'rest_pre_insert_' . WPBun_AI_Builder_Options::POSTS_POPUP, array( __CLASS__, 'before' ), 10, 2 );
		add_action( 'rest_after_insert_' . WPBun_AI_Builder_Options::POSTS_POPUP, array( __CLASS__, 'after' ), 10, 3 );
	}

	/**
	 * The side panel's script, when a popup is open.
	 */
	public static function assets(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( null === $screen || WPBun_AI_Builder_Options::POSTS_POPUP !== $screen->post_type ) {
			return;
		}
		$handle = 'wpbun-ai-builder-popup-editor';
		wp_enqueue_script( $handle, WPBun_AI_Builder_Assets::url( 'popup-editor.js' ), array( 'wp-plugins', 'wp-element', 'wp-data', 'wp-components', 'wp-editor', 'wp-i18n' ), WPBun_AI_Builder_Assets::version( 'popup-editor.js' ), true );
		wp_set_script_translations( $handle, 'wpbun-ai-builder' );
		$kinds = array();
		foreach ( WPBun_AI_Builder_Popups_Cards::kinds() as $key => $label ) {
			$kinds[] = array( $key, $label );
		}
		$page_kinds = array(
			array( 'front', __( 'Home page', 'wpbun-ai-builder' ) ),
			array( 'pages', __( 'Pages', 'wpbun-ai-builder' ) ),
			array( 'posts', __( 'Blog posts', 'wpbun-ai-builder' ) ),
			array( 'blog', __( 'Blog list', 'wpbun-ai-builder' ) ),
			array( 'archives', __( 'Categories and archives', 'wpbun-ai-builder' ) ),
			array( 'search', __( 'Search results', 'wpbun-ai-builder' ) ),
			array( 'notfound', __( 'Page not found', 'wpbun-ai-builder' ) ),
		);
		wp_add_inline_script(
			$handle,
			'window.wpbunPopupEditor = ' . wp_json_encode(
				array(
					'type'      => WPBun_AI_Builder_Options::POSTS_POPUP,
					'meta'      => WPBun_AI_Builder_Options::META_POPUP,
					'defaults'  => WPBun_AI_Builder_Popup_Settings::DEFAULTS,
					'kinds'     => $kinds,
					'pageKinds' => $page_kinds,
					'preview'   => add_query_arg( 'wpbun_popup_preview', '', home_url( '/' ) ),
					/* translators: %s: the anchor, such as #popup-estimate. */
					'link'      => __( 'A link or button to %s always opens it. It can also open by itself:', 'wpbun-ai-builder' ),
				),
				JSON_HEX_TAG | JSON_HEX_AMP
			) . ';',
			'before'
		);
	}

	/**
	 * Before a save from the block editor: the popup's state as it is.
	 *
	 * @param stdClass        $prepared The post about to be saved.
	 * @param WP_REST_Request $request  The request.
	 * @return stdClass
	 */
	public static function before( $prepared, $request ) {
		unset( $request );
		$id = isset( $prepared->ID ) ? (int) $prepared->ID : 0;
		if ( $id > 0 ) {
			self::$before[ $id ] = WPBun_AI_Builder_Edit_History::state( 'post:' . $id );
		}

		return $prepared;
	}

	/**
	 * After the save (the post and its settings): one version, by the owner. Nothing when nothing changed.
	 *
	 * @param WP_Post         $post     The popup.
	 * @param WP_REST_Request $request  The request.
	 * @param bool            $creating Whether it was made just now.
	 */
	public static function after( $post, $request, $creating ): void {
		unset( $request );
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		$key    = 'post:' . $post->ID;
		$before = $creating ? WPBun_AI_Builder_History_State::gone() : ( self::$before[ (int) $post->ID ] ?? null );
		if ( null === $before ) {
			return;
		}
		unset( self::$before[ (int) $post->ID ] );
		/* translators: %s: popup title. */
		$change = sprintf( __( 'Popup changed in the editor: %s', 'wpbun-ai-builder' ), $post->post_title );
		WPBun_AI_Builder_Edit_History::record(
			array(
				'by'      => 'you',
				'kind'    => 'popups',
				'summary' => $change,
				'changes' => array( $change ),
				'things'  => array(
					$key => array(
						'before' => $before,
						'after'  => WPBun_AI_Builder_Edit_History::state( $key ),
					),
				),
			)
		);
	}
}
