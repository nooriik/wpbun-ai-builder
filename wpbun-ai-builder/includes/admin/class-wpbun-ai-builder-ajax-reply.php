<?php
/**
 * What the requests of the builder's screens share: a posted field, and the answer for a request that is refused.
 * Who may call is WPBun_AI_Builder_Ajax_Guard.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The builder's requests, the shared parts.
 */
final class WPBun_AI_Builder_Ajax_Reply {

	/**
	 * Answer with a refusal and stop.
	 *
	 * @param string $message What happened and what to do next.
	 * @param string $code    A short machine name.
	 * @param int    $status  The HTTP status.
	 * @param array  $more    Extra fields.
	 */
	public static function fail( string $message, string $code, int $status = 400, array $more = array() ): void {
		wp_send_json_error(
			array(
				'message' => $message,
				'code'    => $code,
			) + $more,
			$status
		);
	}

	/**
	 * One posted field as a string, unslashed. Still untrusted: the caller sanitises or checks it.
	 *
	 * @param string $name The field.
	 */
	public static function field( string $name ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The caller checked the nonce; every caller sanitises the value.
		$value = isset( $_POST[ $name ] ) ? wp_unslash( $_POST[ $name ] ) : '';

		return is_string( $value ) ? $value : '';
	}
}
