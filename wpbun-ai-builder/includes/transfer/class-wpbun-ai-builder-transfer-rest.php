<?php
/**
 * The REST routes of "Import and export", under wpbun-ai-builder/v1/transfer. Each one needs an administrator and,
 * from a browser, WordPress's REST nonce; the one exception is /transfer/file, which takes a signed link instead
 * (WPBun_AI_Builder_Transfer_Link: one use, one hour).
 *
 *   POST /transfer/export            {photos}: start an export
 *   POST /transfer/export/step       {job}: the next files; the last step closes the zip
 *   GET  /transfer/download          ?job=&_wpnonce=: the zip, once; it is removed after the download
 *   GET  /transfer/file              ?job=&sig=&exp=: the zip by a signed link (export_site), once
 *   POST /transfer/import/chunk      ?job=&offset=, the body is the next piece of the file (the first without job)
 *   POST /transfer/import/inspect    {job}: check the file and answer the preview; nothing changes
 *   POST /transfer/import/run        {job, choices}: the next step of the import
 *   POST /transfer/undo              put back what the last import changed
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Transfer routes.
 */
final class WPBun_AI_Builder_Transfer_Rest {

	const NS = 'wpbun-ai-builder/v1';

	/**
	 * Register the routes.
	 */
	public static function register(): void {
		$routes = array(
			'/transfer/export'         => array( 'POST', 'export' ),
			'/transfer/export/step'    => array( 'POST', 'export_step' ),
			'/transfer/download'       => array( 'GET', 'download' ),
			'/transfer/import/chunk'   => array( 'POST', 'chunk' ),
			'/transfer/import/inspect' => array( 'POST', 'inspect' ),
			'/transfer/import/run'     => array( 'POST', 'run' ),
			'/transfer/undo'           => array( 'POST', 'undo' ),
		);
		foreach ( $routes as $route => $route_args ) {
			register_rest_route(
				self::NS,
				$route,
				array(
					'methods'             => $route_args[0],
					'callback'            => array( __CLASS__, $route_args[1] ),
					'permission_callback' => array( __CLASS__, 'permission' ),
				)
			);
		}
		register_rest_route(
			self::NS,
			'/transfer/file',
			array(
				'methods'             => 'GET',
				'callback'            => array( 'WPBun_AI_Builder_Transfer_Link', 'serve' ),
				'permission_callback' => array( 'WPBun_AI_Builder_Transfer_Link', 'permission' ),
			)
		);
	}

	/**
	 * Only an administrator of this site.
	 *
	 * @return true|WP_Error
	 */
	public static function permission() {
		if ( WPBun_AI_Builder_Transfer::allowed() ) {
			return true;
		}

		return new WP_Error( 'wpbun_forbidden', __( 'Only an administrator of this site can export or import the site.', 'wpbun-ai-builder' ), array( 'status' => is_user_logged_in() ? 403 : 401 ) );
	}

	/**
	 * The JSON body of a request.
	 *
	 * @param WP_REST_Request $request The request.
	 */
	private static function body( $request ): array {
		$body = $request instanceof WP_REST_Request ? $request->get_json_params() : null;

		return is_array( $body ) ? $body : array();
	}

	/**
	 * An answer: the data, or the error.
	 *
	 * @param array|WP_Error $data What the step answered.
	 * @return WP_REST_Response|WP_Error
	 */
	private static function answer( $data ) {
		return is_wp_error( $data ) ? $data : new WP_REST_Response( $data, 200 );
	}

	/**
	 * POST /transfer/export.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function export( $request ) {
		return self::answer( WPBun_AI_Builder_Transfer_Export::start( false !== ( self::body( $request )['photos'] ?? true ) ) );
	}

	/**
	 * POST /transfer/export/step.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function export_step( $request ) {
		$step = WPBun_AI_Builder_Transfer_Export::step( self::body( $request )['job'] ?? '' );
		if ( is_array( $step ) && $step['done'] ) {
			$step['download'] = add_query_arg(
				array(
					'job'      => $step['job'],
					'_wpnonce' => wp_create_nonce( 'wp_rest' ),
				),
				rest_url( self::NS . '/transfer/download' )
			);
		}

		return self::answer( $step );
	}

	/**
	 * GET /transfer/download: the zip as a download, then removed (it holds unpublished pages).
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_Error|void
	 */
	public static function download( $request ) {
		$state = WPBun_AI_Builder_Transfer_Jobs::get( $request instanceof WP_REST_Request ? $request->get_param( 'job' ) : '', 'export' );
		if ( is_wp_error( $state ) ) {
			return $state;
		}

		return self::send( $state );
	}

	/**
	 * Send the zip of a finished export and remove it.
	 *
	 * @param array $state The job.
	 * @return WP_Error|void
	 */
	public static function send( array $state ) {
		$file = WPBun_AI_Builder_Transfer_Jobs::dir( $state['id'] ) . '/site.zip';
		if ( empty( $state['done'] ) || ! is_file( $file ) ) {
			return new WP_Error( 'wpbun_transfer_gone', __( 'This export was already downloaded or is more than an hour old, so it was removed. Export the site again.', 'wpbun-ai-builder' ), array( 'status' => 410 ) );
		}
		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( (string) $state['name'] ) . '"' );
		header( 'Content-Length: ' . (string) filesize( $file ) );
		header( 'X-Content-Type-Options: nosniff' );
		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}
		readfile( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		WPBun_AI_Builder_Transfer_Jobs::remove( (string) $state['id'] );
		exit;
	}

	/**
	 * POST /transfer/import/chunk.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function chunk( $request ) {
		return self::answer( WPBun_AI_Builder_Transfer_Upload::chunk( (string) $request->get_param( 'job' ), (int) $request->get_param( 'offset' ), (int) $request->get_param( 'total' ), (string) $request->get_body() ) );
	}

	/**
	 * POST /transfer/import/inspect.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function inspect( $request ) {
		return self::answer( WPBun_AI_Builder_Transfer_Inspect::inspect( self::body( $request )['job'] ?? '' ) );
	}

	/**
	 * POST /transfer/import/run.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function run( $request ) {
		$body = self::body( $request );

		return self::answer( WPBun_AI_Builder_Transfer_Import::step( $body['job'] ?? '', is_array( $body['choices'] ?? null ) ? $body['choices'] : array() ) );
	}

	/**
	 * POST /transfer/undo.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public static function undo() {
		return self::answer( WPBun_AI_Builder_Transfer_Undo::undo() );
	}
}
