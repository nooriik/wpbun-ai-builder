<?php
/**
 * The limits of the MCP server, counted in transients that expire by themselves: requests per connection in a
 * minute, changes per connection in an hour, failed sign-ins and app registrations per address.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * MCP limits.
 */
final class WPBun_AI_Builder_Mcp_Limits {

	const PREFIX = 'wpbun_ai_builder_mcp_n_';

	const REQUESTS      = 120;
	const WRITES        = 600;
	const FAILS         = 20;
	const FAIL_WINDOW   = 600;
	const REGISTRATIONS = 10;

	/**
	 * Count one more of something and say how long to wait when that is one too many.
	 *
	 * @param string $what   What is counted, with whose it is.
	 * @param int    $most   How many fit in the window.
	 * @param int    $window The window, in seconds.
	 * @param bool   $count  False to only look.
	 * @return int Seconds to wait; 0 when it may go on.
	 */
	public static function hit( string $what, int $most, int $window, bool $count = true ): int {
		$key = self::PREFIX . md5( $what );
		$row = get_transient( $key );
		$now = time();
		if ( ! is_array( $row ) || (int) ( $row['until'] ?? 0 ) <= $now ) {
			$row = array(
				'n'     => 0,
				'until' => $now + $window,
			);
		}
		if ( (int) $row['n'] >= $most ) {
			return max( 1, (int) $row['until'] - $now );
		}
		if ( $count ) {
			++$row['n'];
			set_transient( $key, $row, max( 1, (int) $row['until'] - $now ) );
		}

		return 0;
	}

	/**
	 * One more request of a connection.
	 *
	 * @param string $connection Its id.
	 */
	public static function request( string $connection ): int {
		return self::hit( 'request:' . $connection, self::REQUESTS, 60 );
	}

	/**
	 * One more change by a connection.
	 *
	 * @param string $connection Its id.
	 */
	public static function write( string $connection ): int {
		return self::hit( 'write:' . $connection, self::WRITES, 3600 );
	}

	/**
	 * One more failed sign-in from an address.
	 *
	 * @param string $ip The address.
	 */
	public static function failed( string $ip ): void {
		self::hit( 'fail:' . $ip, self::FAILS, self::FAIL_WINDOW );
	}

	/**
	 * Whether an address failed too often to be heard now.
	 *
	 * @param string $ip The address.
	 */
	public static function blocked( string $ip ): int {
		return self::hit( 'fail:' . $ip, self::FAILS, self::FAIL_WINDOW, false );
	}

	/**
	 * One more app registration from an address.
	 *
	 * @param string $ip The address.
	 */
	public static function registration( string $ip ): int {
		return self::hit( 'register:' . $ip, self::REGISTRATIONS, 3600 );
	}
}
