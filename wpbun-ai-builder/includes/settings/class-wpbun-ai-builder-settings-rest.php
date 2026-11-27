<?php
/**
 * The REST routes of the Settings screen, under wpbun-ai-builder/v1/settings. Each one needs `manage_options` and,
 * from a browser, WordPress's REST nonce (X-WP-Nonce): the cookie alone is not enough.
 *
 *   GET  /settings                         everything the screen shows
 *   POST /settings                         save preferences: {settings: {toolbar_link?, edit_types?, build_model?, edit_model?}}
 *   POST /settings/history/clear           delete every version of Edit with AI (WordPress revisions stay)
 *   GET  /settings/export                  the preferences as a file (never the connection)
 *   POST /settings/import                  {file: "<the file's text>"}
 *   POST /settings/reset                   every preference back to its default
 *   POST /settings/own-key[/remove|/test]  the owner's Claude key without a WPBun account (Settings_Own_Key)
 *
 * More routes come through the filter `wpbun_ai_builder_settings_routes` (the WPBun account's connection and
 * Claude key, the template repository's updates), with the same permission check.
 *
 * No answer ever holds the site key or the owner's Claude key.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings routes.
 */
final class WPBun_AI_Builder_Settings_Rest {

	const NS = 'wpbun-ai-builder/v1';

	/**
	 * Register the routes.
	 */
	public static function register(): void {
		$routes = array(
			'/settings'                       => array(
				array( 'GET', 'view' ),
				array( 'POST', 'save' ),
			),
			'/settings/history/clear' => array( array( 'POST', 'clear' ) ),
			'/settings/export'        => array( array( 'GET', 'export' ) ),
			'/settings/import'        => array( array( 'POST', 'import' ) ),
			'/settings/reset'         => array( array( 'POST', 'reset' ) ),
		) + WPBun_AI_Builder_Settings_Own_Key::ROUTES;
		/**
		 * More routes of the Settings screen: route => list of array( method, callable ). Each one gets the same
		 * permission check as the routes above.
		 *
		 * @param array $routes The routes so far (a callback named by a string is a method of this class).
		 */
		$routes = (array) apply_filters( 'wpbun_ai_builder_settings_routes', $routes );
		foreach ( $routes as $route => $methods ) {
			$args = array();
			foreach ( (array) $methods as $method ) {
				if ( ! is_array( $method ) || ! isset( $method[0], $method[1] ) ) {
					continue;
				}
				$args[] = array(
					'methods'             => $method[0],
					'callback'            => is_string( $method[1] ) ? array( __CLASS__, $method[1] ) : $method[1],
					'permission_callback' => array( __CLASS__, 'permission' ),
				);
			}
			register_rest_route( self::NS, (string) $route, $args );
		}
	}

	/**
	 * Only someone who may change the site's settings.
	 *
	 * @return true|WP_Error
	 */
	public static function permission() {
		if ( current_user_can( WPBun_AI_Builder_Settings_Above::capability() ) ) {
			return true;
		}

		return new WP_Error( 'wpbun_forbidden', __( 'Only an administrator of this site can change these settings.', 'wpbun-ai-builder' ), array( 'status' => is_user_logged_in() ? 403 : 401 ) );
	}

	/**
	 * The body of a request as an array.
	 *
	 * @param WP_REST_Request $request The request.
	 */
	public static function body( $request ): array {
		$body = $request instanceof WP_REST_Request ? $request->get_json_params() : null;

		return is_array( $body ) ? $body : array();
	}

	/**
	 * GET /settings.
	 */
	public static function view(): WP_REST_Response {
		return new WP_REST_Response( WPBun_AI_Builder_Settings_Page::view(), 200 );
	}

	/**
	 * POST /settings.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function save( $request ) {
		$saved = WPBun_AI_Builder_Settings::save( self::body( $request )['settings'] ?? null );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		return new WP_REST_Response(
			array(
				'ok'      => true,
				'message' => __( 'Saved.', 'wpbun-ai-builder' ),
				'view'    => WPBun_AI_Builder_Settings_Page::view(),
			),
			200
		);
	}

	/**
	 * POST /settings/history/clear.
	 */
	public static function clear(): WP_REST_Response {
		$had = WPBun_AI_Builder_Edit_History::count();
		WPBun_AI_Builder_Edit_History::forget();

		return new WP_REST_Response(
			array(
				'ok'      => true,
				'removed' => $had,
				'message' => 1 === $had
					? __( 'History cleared: 1 version deleted. Your pages and their WordPress revisions are unchanged.', 'wpbun-ai-builder' )
					/* translators: %d: number of versions, 0 or 2 and more. */
					: sprintf( __( 'History cleared: %d versions deleted. Your pages and their WordPress revisions are unchanged.', 'wpbun-ai-builder' ), $had ),
				'view'    => WPBun_AI_Builder_Settings_Page::view(),
			),
			200
		);
	}

	/**
	 * GET /settings/export.
	 */
	public static function export(): WP_REST_Response {
		return new WP_REST_Response( WPBun_AI_Builder_Settings::export(), 200 );
	}

	/**
	 * POST /settings/import.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function import( $request ) {
		$done = WPBun_AI_Builder_Settings::import( self::body( $request )['file'] ?? null );
		if ( is_wp_error( $done ) ) {
			return $done;
		}
		$message = __( 'Settings imported.', 'wpbun-ai-builder' );
		if ( array() !== $done['skipped'] ) {
			/* translators: %s: names of settings, separated by commas. */
			$message .= ' ' . sprintf( __( 'Left out, because this version does not have them: %s.', 'wpbun-ai-builder' ), implode( ', ', array_map( 'sanitize_key', $done['skipped'] ) ) );
		}

		return new WP_REST_Response(
			array(
				'ok'      => true,
				'message' => $message,
				'view'    => WPBun_AI_Builder_Settings_Page::view(),
			),
			200
		);
	}

	/**
	 * POST /settings/reset.
	 */
	public static function reset(): WP_REST_Response {
		WPBun_AI_Builder_Settings::reset();

		return new WP_REST_Response(
			array(
				'ok'      => true,
				'message' => __( 'Settings reset to their defaults. The connection and the version history were not changed.', 'wpbun-ai-builder' ),
				'view'    => WPBun_AI_Builder_Settings_Page::view(),
			),
			200
		);
	}

}
