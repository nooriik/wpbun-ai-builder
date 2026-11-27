<?php
/**
 * The apps that registered themselves (RFC 7591). Any app may register: it gets an id and nothing else. An app
 * can do nothing until an administrator approves it on the approve screen, and it can only send the owner back to
 * an address it registered. Apps that never got approved are dropped after a day.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registered apps.
 */
final class WPBun_AI_Builder_Mcp_Oauth_Clients {

	const OPTION = WPBun_AI_Builder_Options::MCP_CLIENTS;

	const MAX_WAITING = 30;

	const WAIT = 86400;

	const LOOPBACK = array( 'localhost', '127.0.0.1', '[::1]' );

	/**
	 * Every app, by id.
	 *
	 * @return array[]
	 */
	public static function all(): array {
		$rows = get_option( self::OPTION, array() );

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * One app.
	 *
	 * @param mixed $id Its id.
	 * @return array|null `name`, `uris`, `made`.
	 */
	public static function get( $id ) {
		$row = is_string( $id ) && '' !== $id ? ( self::all()[ $id ] ?? null ) : null;

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Whether an address may be registered: https, or http on this computer. No fragment, no user name.
	 *
	 * @param mixed $uri The address.
	 */
	public static function redirect_allowed( $uri ): bool {
		$parts = is_string( $uri ) && strlen( $uri ) <= 500 ? wp_parse_url( $uri ) : false;
		if ( ! is_array( $parts ) || ! isset( $parts['scheme'], $parts['host'] ) || isset( $parts['fragment'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
			return false;
		}

		return 'https' === $parts['scheme'] || ( 'http' === $parts['scheme'] && in_array( strtolower( $parts['host'] ), self::LOOPBACK, true ) );
	}

	/**
	 * Whether an address is one the app registered: the same text, or on this computer the same but for the port.
	 *
	 * @param string   $sent       The address asked for.
	 * @param string[] $registered The app's addresses.
	 */
	public static function redirect_matches( string $sent, array $registered ): bool {
		if ( '' === $sent || ! self::redirect_allowed( $sent ) ) {
			return false;
		}
		$a = wp_parse_url( $sent );
		foreach ( $registered as $known ) {
			if ( $sent === $known ) {
				return true;
			}
			$b = wp_parse_url( (string) $known );
			if ( is_array( $b ) && 'http' === $a['scheme'] && 'http' === ( $b['scheme'] ?? '' )
				&& in_array( strtolower( $a['host'] ), self::LOOPBACK, true ) && strtolower( $a['host'] ) === strtolower( (string) ( $b['host'] ?? '' ) )
				&& ( $a['path'] ?? '/' ) === ( $b['path'] ?? '/' ) && ( $a['query'] ?? '' ) === ( $b['query'] ?? '' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * The apps without the ones that waited a day and were never approved.
	 *
	 * @param array[] $rows The apps.
	 * @return array `rows`, `waiting` (how many are not approved yet).
	 */
	private static function pruned( array $rows ): array {
		$used = array();
		foreach ( WPBun_AI_Builder_Mcp_Connections::all() as $connection ) {
			$used[ (string) $connection['client'] ] = true;
		}
		$waiting = 0;
		foreach ( $rows as $id => $row ) {
			if ( isset( $used[ $id ] ) ) {
				continue;
			}
			if ( (int) ( $row['made'] ?? 0 ) < time() - self::WAIT ) {
				unset( $rows[ $id ] );
			} else {
				++$waiting;
			}
		}

		return array(
			'rows'    => $rows,
			'waiting' => $waiting,
		);
	}

	/**
	 * Register an app.
	 *
	 * @param mixed  $in What it sent.
	 * @param string $ip Its address.
	 * @return array The reply.
	 */
	public static function register( $in, string $ip ): array {
		$wait = WPBun_AI_Builder_Mcp_Limits::registration( $ip );
		if ( $wait > 0 ) {
			return WPBun_AI_Builder_Mcp_Reply::make(
				429,
				array(
					'error'             => 'too_many_requests',
					'error_description' => 'Too many apps were registered from this address. Try again in an hour.',
				),
				array( 'Retry-After' => (string) $wait )
			);
		}
		$uris = is_array( $in ) && is_array( $in['redirect_uris'] ?? null ) ? array_values( $in['redirect_uris'] ) : array();
		if ( array() === $uris || count( $uris ) > 5 || array_filter( $uris, array( __CLASS__, 'redirect_allowed' ) ) !== $uris ) {
			return WPBun_AI_Builder_Mcp_Reply::oauth_error( 400, 'invalid_redirect_uri', 'Give 1 to 5 redirect URIs: https, or http on localhost, without a fragment.' );
		}
		$kept = self::pruned( self::all() );
		if ( $kept['waiting'] >= self::MAX_WAITING ) {
			return WPBun_AI_Builder_Mcp_Reply::oauth_error( 429, 'too_many_requests', 'Too many apps are waiting for approval on this site. Try again tomorrow.' );
		}
		$name = is_string( $in['client_name'] ?? null ) ? trim( wp_strip_all_tags( $in['client_name'] ) ) : '';
		$name = '' === $name ? 'An app without a name' : ( function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 80 ) : substr( $name, 0, 80 ) );
		$id   = 'wpbm_c_' . bin2hex( random_bytes( 12 ) );

		$kept['rows'][ $id ] = array(
			'name' => $name,
			'uris' => $uris,
			'made' => time(),
		);
		update_option( self::OPTION, $kept['rows'], false );

		return WPBun_AI_Builder_Mcp_Reply::make(
			201,
			array(
				'client_id'                  => $id,
				'client_name'                => $name,
				'redirect_uris'              => $uris,
				'grant_types'                => array( 'authorization_code', 'refresh_token' ),
				'response_types'             => array( 'code' ),
				'token_endpoint_auth_method' => 'none',
				'client_id_issued_at'        => time(),
			)
		);
	}

	/**
	 * The REST route.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response
	 */
	public static function route( $request ) {
		$read = WPBun_AI_Builder_Mcp::read( $request );
		if ( strlen( $read['body'] ) > 16384 ) {
			return WPBun_AI_Builder_Mcp::answer( WPBun_AI_Builder_Mcp_Transport_Http::open( WPBun_AI_Builder_Mcp_Reply::oauth_error( 413, 'invalid_client_metadata', 'The registration is too large.' ) ) );
		}

		return WPBun_AI_Builder_Mcp::answer( WPBun_AI_Builder_Mcp_Transport_Http::open( self::register( json_decode( $read['body'], true ), $read['ip'] ) ) );
	}
}
