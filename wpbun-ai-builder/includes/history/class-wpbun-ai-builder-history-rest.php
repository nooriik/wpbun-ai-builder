<?php
/**
 * The REST routes of the version history, under /wp-json/wpbun-ai-builder/v1/:
 *
 *   GET  /edit/history           the versions that touched one page or something site-wide (also /history)
 *   POST /edit/history/restore   put the site back to one version (also /history/restore)
 *
 * They are routes of the "Edit with AI" screen: the same users may call them, and each checks the page it is asked
 * about (WPBun_AI_Builder_Edit_Permission). WPBun_AI_Builder_Edit_Routes registers them among its own.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * REST controller of the version history.
 */
final class WPBun_AI_Builder_History_Rest {

	/**
	 * Register the routes.
	 *
	 * @param string $namespace The namespace of the plugin's routes.
	 */
	public static function register( string $namespace ): void {
		foreach ( array( '/edit/history', '/history' ) as $route ) {
			WPBun_AI_Builder_Edit_Routes::route( $namespace, $route, 'GET', array( __CLASS__, 'listing' ), WPBun_AI_Builder_Edit_Routes::post_arg() );
			WPBun_AI_Builder_Edit_Routes::route( $namespace, $route . '/restore', 'POST', array( __CLASS__, 'restore' ) );
		}
	}

	/**
	 * GET /edit/history: the versions that touched this page or something site-wide, newest first.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function listing( $request ) {
		$target = WPBun_AI_Builder_Edit_Permission::target( $request['post'] );
		if ( is_wp_error( $target ) ) {
			return $target;
		}

		return rest_ensure_response( WPBun_AI_Builder_History_Listing::listing( $target->id() ) );
	}

	/**
	 * POST /edit/history/restore: `{ id, post }`.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function restore( $request ) {
		$body   = $request->get_json_params();
		$body   = is_array( $body ) ? $body : array();
		$target = WPBun_AI_Builder_Edit_Permission::target( $body['post'] ?? 0 );
		if ( is_wp_error( $target ) ) {
			return $target;
		}
		$done = WPBun_AI_Builder_History_Restore::restore( is_string( $body['id'] ?? null ) ? $body['id'] : '', $target->id() );
		if ( is_wp_error( $done ) ) {
			return $done;
		}
		$after = WPBun_AI_Builder_Edit_Permission::target( $target->id() );

		return rest_ensure_response(
			array(
				'ok'      => true,
				'version' => $done['version'],
				'changes' => $done['changes'],
				'notice'  => $done['notice'],
				'state'   => is_wp_error( $after ) ? null : WPBun_AI_Builder_Edit_State::data( $after ),
			) + WPBun_AI_Builder_History_Listing::listing( $target->id() )
		);
	}
}
