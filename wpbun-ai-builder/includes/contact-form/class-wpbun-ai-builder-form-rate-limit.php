<?php
/**
 * The limit per visitor address: at most WPBun_AI_Builder_Contact_Form_Send::RATE messages an hour. The address
 * itself is never stored, only a keyed hash in a transient that expires.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * How many messages a visitor address sent.
 */
final class WPBun_AI_Builder_Form_Rate_Limit {

	/**
	 * The transient that counts this visitor's messages: a keyed hash of the address, never the address.
	 */
	private static function key(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Only hashed.

		return 'wpbun_cf_rate_' . substr( hash_hmac( 'sha256', $ip, WPBun_AI_Builder_Form_Submission::secret() ), 0, 24 );
	}

	/**
	 * How many messages this visitor address sent in the last hour.
	 */
	public static function count(): int {
		$seen = get_transient( self::key() );

		return is_array( $seen ) ? count( array_filter( $seen, static fn ( $at ): bool => is_int( $at ) && $at > time() - HOUR_IN_SECONDS ) ) : 0;
	}

	/**
	 * Whether this visitor address has sent as many messages as it may this hour.
	 */
	public static function reached(): bool {
		return self::count() >= WPBun_AI_Builder_Contact_Form_Send::RATE;
	}

	/**
	 * Count one message against this visitor address.
	 */
	public static function add(): void {
		$key  = self::key();
		$seen = get_transient( $key );
		$seen = is_array( $seen ) ? array_values( array_filter( $seen, static fn ( $at ): bool => is_int( $at ) && $at > time() - HOUR_IN_SECONDS ) ) : array();
		$seen = array_slice( array_merge( $seen, array( time() ) ), -20 );
		set_transient( $key, $seen, HOUR_IN_SECONDS );
	}
}
