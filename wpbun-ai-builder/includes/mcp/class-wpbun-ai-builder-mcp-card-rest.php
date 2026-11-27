<?php
/**
 * The routes of the screen MCP (WPBun_AI_Builder_Mcp_Screen). Only an administrator reaches them, with the nonce of wp-admin. Each
 * answers the card drawn again.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The card's routes.
 */
final class WPBun_AI_Builder_Mcp_Card_Rest {

	/**
	 * Add the routes.
	 *
	 * @param string $space The REST namespace.
	 */
	public static function register( string $space ): void {
		$routes = array(
			'/connect'         => array( 'GET', 'show' ),
			'/connect/switch'  => array( 'POST', 'turn' ),
			'/connect/token'   => array( 'POST', 'token' ),
			'/connect/end'     => array( 'POST', 'end' ),
			'/connect/publish' => array( 'POST', 'publish' ),
			'/connect/log'     => array( 'POST', 'log' ),
			'/connect/test'    => array( 'POST', 'test' ),
		);
		foreach ( $routes as $route => $how ) {
			register_rest_route(
				$space,
				$route,
				array(
					'methods'             => $how[0],
					'callback'            => array( __CLASS__, $how[1] ),
					'permission_callback' => array( __CLASS__, 'permission' ),
				)
			);
		}
	}

	/**
	 * Only an administrator.
	 *
	 * @return true|WP_Error
	 */
	public static function permission() {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}

		return new WP_Error( 'wpbun_forbidden', __( 'Only an administrator of this site can connect an AI app.', 'wpbun-ai-builder' ), array( 'status' => is_user_logged_in() ? 403 : 401 ) );
	}

	/**
	 * The JSON body.
	 *
	 * @param mixed $request The request.
	 */
	private static function body( $request ): array {
		$body = $request instanceof WP_REST_Request ? $request->get_json_params() : null;

		return is_array( $body ) ? $body : array();
	}

	/**
	 * The card drawn again.
	 *
	 * @param array $more See WPBun_AI_Builder_Mcp_Card::state().
	 * @return WP_REST_Response
	 */
	private static function card( array $more = array() ) {
		$answer = new WP_REST_Response(
			array(
				'ok'   => true,
				'html' => WPBun_AI_Builder_Mcp_Card::html( $more ),
			),
			200
		);
		// A token may be in the answer: no cache keeps it.
		$answer->header( 'Cache-Control', 'no-store' );

		return $answer;
	}

	/**
	 * Show the card.
	 *
	 * @return WP_REST_Response
	 */
	public static function show() {
		return self::card();
	}

	/**
	 * Switch connecting on or off. Off keeps the connections: they work again when it is switched on.
	 *
	 * @param mixed $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function turn( $request ) {
		$on    = true === ( self::body( $request )['on'] ?? null );
		$saved = WPBun_AI_Builder_Settings::save( array( 'mcp_enabled' => $on ) );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		return self::card( array( 'message' => $on ? __( 'Switched on. Follow the steps below to connect an app.', 'wpbun-ai-builder' ) : __( 'Switched off. No app can read or change this site until you switch it on again.', 'wpbun-ai-builder' ) ) );
	}

	/**
	 * Make the site token, in place of the one before. It is shown once.
	 *
	 * @param mixed $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function token( $request ) {
		$scopes = WPBun_AI_Builder_Mcp_Connections::clean_scopes( self::body( $request )['scopes'] ?? array() );
		$token  = WPBun_AI_Builder_Mcp_Connections::site_token( $scopes, get_current_user_id() );
		if ( '' === $token ) {
			return new WP_Error( 'wpbun_mcp_full', __( 'This site has its most connections. Disconnect one, then make the token.', 'wpbun-ai-builder' ), array( 'status' => 409 ) );
		}

		return self::card(
			array(
				'token'  => $token,
				'picked' => $scopes,
			)
		);
	}

	/**
	 * Disconnect an app.
	 *
	 * @param mixed $request The request.
	 * @return WP_REST_Response
	 */
	public static function end( $request ) {
		$ended = WPBun_AI_Builder_Mcp_Connections::end( (string) ( self::body( $request )['id'] ?? '' ) );

		return self::card( array( 'message' => $ended ? __( 'Disconnected. Its tokens no longer work.', 'wpbun-ai-builder' ) : __( 'That app was already disconnected.', 'wpbun-ai-builder' ) ) );
	}

	/**
	 * Allow or stop publishing for one app.
	 *
	 * @param mixed $request The request.
	 * @return WP_REST_Response
	 */
	public static function publish( $request ) {
		$body = self::body( $request );
		$may  = true === ( $body['may'] ?? null );
		WPBun_AI_Builder_Mcp_Connections::set_publish( (string) ( $body['id'] ?? '' ), $may );

		return self::card( array( 'message' => $may ? __( 'This app may now publish pages and posts.', 'wpbun-ai-builder' ) : __( 'This app can no longer publish. What it makes stays a draft.', 'wpbun-ai-builder' ) ) );
	}

	/**
	 * The last actions of one app; no id closes them.
	 *
	 * @param mixed $request The request.
	 * @return WP_REST_Response
	 */
	public static function log( $request ) {
		$id   = (string) ( self::body( $request )['id'] ?? '' );
		$rows = array();
		foreach ( WPBun_AI_Builder_Mcp_Log::of( $id, 20 ) as $row ) {
			$rows[] = array(
				'when'   => (string) human_time_diff( (int) $row['at'], time() ),
				'tool'   => (string) $row['tool'],
				'thing'  => (string) $row['thing'],
				'result' => (string) $row['result'],
			);
		}

		return self::card(
			array(
				'log' => array(
					'id'   => $id,
					'rows' => $rows,
				),
			)
		);
	}

	/**
	 * Check that an app can reach this site's sign-in pages.
	 *
	 * @param mixed $request The request: `found`, whether the browser got the sign-in document.
	 * @return WP_REST_Response
	 */
	public static function test( $request ) {
		return self::card( array( 'test' => WPBun_AI_Builder_Mcp_Self_Test::run( true === ( self::body( $request )['found'] ?? null ) ) ) );
	}
}
