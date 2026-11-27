<?php
/**
 * Round 11, the site clone: which addresses this site may ask when it reads the owner's website. Only `http` and
 * `https`, only the standard ports, no name and password in the address, and only a host whose every address is a
 * public one: nothing on this computer, on a private network, link-local (cloud metadata), or reserved. The check
 * runs before every request and again for every redirect (WPBun_AI_Builder_Clone_Fetch), and the request is then
 * sent to the very address that was checked.
 *
 * A test site reads a fixture website on this computer: the filter `wpbun_ai_builder_clone_local_hosts` names the
 * `host:port` pairs that are let through. No real site sets it.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The address guard of the clone.
 */
final class WPBun_AI_Builder_Clone_Guard {

	/**
	 * The function asked for the addresses of a host, for tests: fn( string $host ): string[].
	 *
	 * @var callable|null
	 */
	private static $resolver = null;

	/**
	 * Use another function to resolve hosts (tests). Null for the system's resolver.
	 *
	 * @param callable|null $resolver The function.
	 */
	public static function use_resolver( $resolver ): void {
		self::$resolver = $resolver;
	}

	/**
	 * Check an address.
	 *
	 * @param string $url The address.
	 * @return array|WP_Error `host`, `port`, `ip` (the checked address the request goes to; '' for a let-through test host).
	 */
	public static function check( string $url ) {
		$bad = new WP_Error( 'wpbun_clone_address', __( 'That address cannot be read. Use the public address of your website, starting with https://.', 'wpbun-ai-builder' ) );
		if ( strlen( $url ) > 2000 || 1 === preg_match( '/[\x00-\x20\x7F"<>\\\\^`{|}]/', $url ) ) {
			return $bad;
		}
		$parts  = wp_parse_url( $url );
		$scheme = is_array( $parts ) ? strtolower( (string) ( $parts['scheme'] ?? '' ) ) : '';
		$host   = is_array( $parts ) ? strtolower( trim( (string) ( $parts['host'] ?? '' ), '.' ) ) : '';
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || '' === $host || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
			return $bad;
		}
		$port = (int) ( $parts['port'] ?? ( 'https' === $scheme ? 443 : 80 ) );
		if ( in_array( $host . ':' . $port, array_map( 'strval', (array) apply_filters( 'wpbun_ai_builder_clone_local_hosts', array() ) ), true ) ) {
			return array(
				'host' => $host,
				'port' => $port,
				'ip'   => '',
			);
		}
		if ( ( 'https' === $scheme ? 443 : 80 ) !== $port ) {
			return $bad;
		}
		$ips = self::addresses( $host );
		if ( array() === $ips ) {
			return new WP_Error( 'wpbun_clone_address', __( 'That website could not be found. Check the address and try again.', 'wpbun-ai-builder' ) );
		}
		foreach ( $ips as $ip ) {
			if ( ! self::is_public( $ip ) ) {
				return new WP_Error( 'wpbun_clone_private', __( 'That address is not a public website, so it cannot be read.', 'wpbun-ai-builder' ) );
			}
		}

		return array(
			'host' => $host,
			'port' => $port,
			'ip'   => $ips[0],
		);
	}

	/**
	 * Whether an address may be asked: a short yes or no, for a list of hosts.
	 *
	 * @param string $url The address.
	 */
	public static function allowed( string $url ): bool {
		return ! is_wp_error( self::check( $url ) );
	}

	/**
	 * Every address of a host. A host written as an address is that address; a name that is not a plain host name
	 * (a number in another notation, for instance) has none.
	 *
	 * @param string $host The host, lower case.
	 * @return string[]
	 */
	public static function addresses( string $host ): array {
		$literal = trim( $host, '[]' );
		if ( false !== filter_var( $literal, FILTER_VALIDATE_IP ) ) {
			return array( $literal );
		}
		// Letters, digits, hyphens and dots, and a last label that is not a number: "127.1", "0x7f.1" and "2130706433" are refused.
		if ( 1 !== preg_match( '/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{0,61}[a-z0-9]$/', $host ) ) {
			return array();
		}
		if ( null !== self::$resolver ) {
			return array_values( array_filter( array_map( 'strval', (array) call_user_func( self::$resolver, $host ) ) ) );
		}
		$found = gethostbynamel( $host );
		$ips   = is_array( $found ) ? $found : array();
		if ( function_exists( 'dns_get_record' ) ) {
			$more = @dns_get_record( $host, DNS_AAAA ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A host without such a record warns.
			foreach ( is_array( $more ) ? $more : array() as $record ) {
				if ( is_string( $record['ipv6'] ?? null ) ) {
					$ips[] = $record['ipv6'];
				}
			}
		}

		return array_values( array_unique( $ips ) );
	}

	/**
	 * Whether an IP address is a public one.
	 *
	 * @param string $ip The address, version 4 or 6.
	 */
	public static function is_public( string $ip ): bool {
		if ( false === filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return false;
		}
		if ( false !== filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			$n = ip2long( $ip );
			// Carrier-grade NAT, the test networks, multicast and what is above it: not caught by the flags on every PHP.
			foreach ( array( array( '100.64.0.0', 10 ), array( '192.0.0.0', 24 ), array( '192.0.2.0', 24 ), array( '198.18.0.0', 15 ), array( '198.51.100.0', 24 ), array( '203.0.113.0', 24 ), array( '224.0.0.0', 3 ), array( '169.254.0.0', 16 ), array( '127.0.0.0', 8 ), array( '0.0.0.0', 8 ) ) as $range ) {
				$mask = -1 << ( 32 - $range[1] );
				if ( ( $n & $mask ) === ( ip2long( $range[0] ) & $mask ) ) {
					return false;
				}
			}

			return true;
		}
		$packed = (string) inet_pton( $ip );
		$hex    = bin2hex( $packed );
		// IPv4 inside IPv6 (mapped, compatible, 64:ff9b::/96, 6to4): judged as the IPv4 address it carries.
		if ( 0 === strpos( $hex, '00000000000000000000ffff' ) || 0 === strpos( $hex, '000000000000000000000000' ) || 0 === strpos( $hex, '0064ff9b0000000000000000' ) ) {
			return self::is_public( (string) inet_ntop( substr( $packed, 12 ) ) );
		}
		if ( 0 === strpos( $hex, '2002' ) ) {
			return self::is_public( (string) inet_ntop( substr( $packed, 2, 4 ) ) );
		}
		$first = hexdec( substr( $hex, 0, 2 ) );
		$top10 = hexdec( substr( $hex, 0, 3 ) ) >> 2;

		// Unique local fc00::/7, link-local fe80::/10, site-local fec0::/10, multicast ff00::/8, documentation 2001:db8::/32.
		return ! ( 0xfc === ( $first & 0xfe ) || 0x3fa === $top10 || 0x3fb === $top10 || 0xff === $first || 0 === strpos( $hex, '20010db8' ) );
	}
}
