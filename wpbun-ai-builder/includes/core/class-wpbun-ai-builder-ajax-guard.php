<?php
/**
 * The check at the door of every admin-ajax action of the plugin: the screen's nonce, then the capability. A
 * request that fails either is answered with a refusal the screens know how to show ({message, code}, HTTP 403)
 * and stops there.
 *
 * Two ways to read the nonce, because the screens differ and both are kept as they were:
 *   referer()  WordPress's own check_ajax_referer on the field `nonce` (the builder screens and the wizard);
 *   posted()   the posted field `nonce` against any of several nonces (the template actions, which the wizard and
 *              the Templates card both call, each with its own nonce).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The guard of the admin-ajax actions.
 */
final class WPBun_AI_Builder_Ajax_Guard {

	/**
	 * Stop the request unless it carries the nonce and the user has the capability.
	 *
	 * @param string $nonce      The nonce's action.
	 * @param string $capability The WordPress capability the action needs.
	 */
	public static function referer( string $nonce, string $capability ): void {
		if ( false === check_ajax_referer( $nonce, 'nonce', false ) ) {
			self::refuse_nonce();
		}
		self::capability( $capability );
	}

	/**
	 * Stop the request unless its posted `nonce` is one of the given and the user has the capability.
	 *
	 * @param string[] $nonces     The nonces' actions; one must match.
	 * @param string   $capability The WordPress capability the action needs.
	 */
	public static function posted( array $nonces, string $capability ): void {
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked right here.
		$known = false;
		foreach ( $nonces as $action ) {
			$known = $known || false !== wp_verify_nonce( $nonce, $action );
		}
		if ( ! $known ) {
			self::refuse_nonce();
		}
		self::capability( $capability );
	}

	/**
	 * Stop the request unless the user has the capability.
	 *
	 * @param string $capability The WordPress capability.
	 */
	private static function capability( string $capability ): void {
		if ( ! current_user_can( $capability ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Your WordPress account is not allowed to do this. Ask an administrator of this site.', 'wpbun-ai-builder' ),
					'code'    => 'forbidden',
				),
				403
			);
		}
	}

	/**
	 * The refusal of a request without a nonce that still counts.
	 */
	private static function refuse_nonce(): void {
		wp_send_json_error(
			array(
				'message' => __( 'This page was open for a long time, so the request was not accepted. Reload the page, then try again.', 'wpbun-ai-builder' ),
				'code'    => 'bad_nonce',
			),
			403
		);
	}
}
