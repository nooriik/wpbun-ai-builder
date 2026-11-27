<?php
/**
 * The download link of an export made through Claude (the MCP tool export_site): signed with this site's salt over
 * the job, the time it ends and this site's address, good for one hour and one download. The zip is removed once
 * it was sent.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Signed download links.
 */
final class WPBun_AI_Builder_Transfer_Link {

	/**
	 * The signature of a job's link.
	 *
	 * @param string $job The job.
	 * @param int    $end When the link ends.
	 */
	private static function sign( string $job, int $end ): string {
		return hash_hmac( 'sha256', $job . '|' . $end . '|' . WPBun_AI_Builder_Transfer::home(), wp_salt( 'auth' ) );
	}

	/**
	 * A link for a finished export.
	 *
	 * @param string $job The job.
	 * @return string
	 */
	public static function make( string $job ): string {
		$end = time() + WPBun_AI_Builder_Transfer_Jobs::ZIP_LIFE;

		return add_query_arg(
			array(
				'job' => $job,
				'end' => $end,
				'sig' => self::sign( $job, $end ),
			),
			rest_url( WPBun_AI_Builder_Transfer_Rest::NS . '/transfer/file' )
		);
	}

	/**
	 * Whether a request carries a good link.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return true|WP_Error
	 */
	public static function permission( $request ) {
		$job = (string) $request->get_param( 'job' );
		$end = (int) $request->get_param( 'end' );
		$sig = (string) $request->get_param( 'sig' );
		if ( WPBun_AI_Builder_Transfer_Jobs::valid_id( $job ) && $end >= time() && $end <= time() + WPBun_AI_Builder_Transfer_Jobs::ZIP_LIFE && hash_equals( self::sign( $job, $end ), $sig ) ) {
			return true;
		}

		return new WP_Error( 'wpbun_transfer_link', __( 'This download link is not valid or has ended. Ask for a new export.', 'wpbun-ai-builder' ), array( 'status' => 403 ) );
	}

	/**
	 * Send the zip, once.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_Error|void
	 */
	public static function serve( $request ) {
		$state = WPBun_AI_Builder_Transfer_Jobs::get( (string) $request->get_param( 'job' ), 'export' );
		if ( is_wp_error( $state ) ) {
			return $state;
		}

		return WPBun_AI_Builder_Transfer_Rest::send( $state );
	}
}
