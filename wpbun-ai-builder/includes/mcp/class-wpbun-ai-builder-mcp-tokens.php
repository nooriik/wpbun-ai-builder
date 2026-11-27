<?php
/**
 * The tokens of the MCP server. A token is 32 random bytes in hex behind a prefix that says what it is
 * (access, refresh, site token), so a leaked one is recognisable. Only its SHA-256 is stored, with the connection
 * it belongs to, its kind, when it ends, and the MCP address it was issued for.
 *
 * An access token lives an hour. A refresh token lives 60 days from its last use and is replaced each time it is
 * used; one that is shown a second time ends its whole connection, because someone else has a copy. The site
 * token does not expire: it ends when it is made again or its connection is ended.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * MCP tokens.
 */
final class WPBun_AI_Builder_Mcp_Tokens {

	const OPTION = WPBun_AI_Builder_Options::MCP_TOKENS;

	const ACCESS  = 'wpbm_a_';
	const REFRESH = 'wpbm_r_';
	const SITE    = 'wpbm_s_';

	const ACCESS_LIFE  = 3600;
	const REFRESH_LIFE = 5184000;

	/**
	 * A new token.
	 *
	 * @param string $prefix One of the three prefixes.
	 */
	public static function make( string $prefix ): string {
		return $prefix . bin2hex( random_bytes( 32 ) );
	}

	/**
	 * What is stored in place of a token.
	 *
	 * @param string $token The token.
	 */
	public static function hash( string $token ): string {
		return hash( 'sha256', $token );
	}

	/**
	 * The Authorization header of the request that runs, wherever the host left it.
	 */
	public static function header(): string {
		foreach ( array( 'HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION' ) as $key ) {
			if ( isset( $_SERVER[ $key ] ) && is_string( $_SERVER[ $key ] ) && '' !== $_SERVER[ $key ] ) {
				return (string) $_SERVER[ $key ]; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Matched against a strict pattern in bearer().
			}
		}
		if ( function_exists( 'getallheaders' ) ) {
			foreach ( (array) getallheaders() as $name => $value ) {
				if ( 'authorization' === strtolower( (string) $name ) && is_string( $value ) ) {
					return $value;
				}
			}
		}

		return '';
	}

	/**
	 * The token of an Authorization header. Never read from the address of a request. A client that puts the bare
	 * token in the header (an `authorization` field without the word Bearer) is understood for this site's own
	 * tokens only, which are recognised by their prefix.
	 *
	 * @param string $header The header.
	 */
	public static function bearer( string $header ): string {
		$header = trim( $header );
		if ( 1 === preg_match( '/^wpbm_[as]_[0-9a-f]{64}$/', $header ) ) {
			return $header;
		}

		return 1 === preg_match( '/^Bearer\s+([A-Za-z0-9._~+\/-]{20,200}=*)$/i', $header, $m ) ? $m[1] : '';
	}

	/**
	 * Every stored row: hash => `c` (connection), `k` (a, r or s), `x` (when it ends, 0 for never), `aud`, `used`.
	 *
	 * @return array[]
	 */
	public static function all(): array {
		$rows = get_option( self::OPTION, array() );

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Store the rows, without those that ended.
	 *
	 * @param array[] $rows The rows.
	 */
	public static function save( array $rows ): void {
		$now = time();
		foreach ( $rows as $hash => $row ) {
			// A used refresh token is kept until it would have ended, so a second showing is noticed.
			if ( ! is_array( $row ) || ( (int) ( $row['x'] ?? 0 ) > 0 && (int) $row['x'] < $now ) ) {
				unset( $rows[ $hash ] );
			}
		}
		update_option( self::OPTION, $rows, false );
	}

	/**
	 * The row of a token that is good now for this MCP address.
	 *
	 * @param string $token The token.
	 * @param string $kind  `a`, `r` or `s`; '' for an access or site token.
	 * @return array|null
	 */
	public static function find( string $token, string $kind = '' ) {
		if ( '' === $token ) {
			return null;
		}
		$row = self::all()[ self::hash( $token ) ] ?? null;
		if ( ! is_array( $row ) || ( (int) ( $row['x'] ?? 0 ) > 0 && (int) $row['x'] < time() ) ) {
			return null;
		}
		$kinds = '' === $kind ? array( 'a', 's' ) : array( $kind );
		// Audience: a token made for another address is not taken.
		if ( ! in_array( $row['k'] ?? '', $kinds, true ) || ( $row['aud'] ?? '' ) !== WPBun_AI_Builder_Mcp::url() ) {
			return null;
		}

		return $row;
	}

	/**
	 * A new access and refresh token for a connection.
	 *
	 * @param string   $connection The connection's id.
	 * @param string[] $scopes     What it may do, for the answer.
	 * @return array The token endpoint's answer.
	 */
	public static function issue( string $connection, array $scopes ): array {
		$rows    = self::all();
		$access  = self::make( self::ACCESS );
		$refresh = self::make( self::REFRESH );
		$base    = array(
			'c'   => $connection,
			'aud' => WPBun_AI_Builder_Mcp::url(),
		);
		// One live access token per connection: the earlier ones end now.
		foreach ( $rows as $hash => $row ) {
			if ( ( $row['c'] ?? '' ) === $connection && 'a' === ( $row['k'] ?? '' ) ) {
				unset( $rows[ $hash ] );
			}
		}
		$rows[ self::hash( $access ) ]  = $base + array(
			'k' => 'a',
			'x' => time() + self::ACCESS_LIFE,
		);
		$rows[ self::hash( $refresh ) ] = $base + array(
			'k'    => 'r',
			'x'    => time() + self::REFRESH_LIFE,
			'used' => false,
		);
		self::save( $rows );

		return array(
			'access_token'  => $access,
			'token_type'    => 'Bearer',
			'expires_in'    => self::ACCESS_LIFE,
			'refresh_token' => $refresh,
			'scope'         => implode( ' ', $scopes ),
		);
	}

	/**
	 * Use a refresh token once. Shown a second time, its connection ends.
	 *
	 * @param string $token The refresh token.
	 * @return string The connection's id, or '' when the token is no good.
	 */
	public static function spend( string $token ): string {
		$rows = self::all();
		$hash = self::hash( $token );
		$row  = $rows[ $hash ] ?? null;
		if ( ! is_array( $row ) || 'r' !== ( $row['k'] ?? '' ) || ( $row['aud'] ?? '' ) !== WPBun_AI_Builder_Mcp::url() ) {
			return '';
		}
		if ( ! empty( $row['used'] ) ) {
			WPBun_AI_Builder_Mcp_Connections::end( (string) $row['c'] );

			return '';
		}
		if ( (int) $row['x'] < time() ) {
			return '';
		}
		$rows[ $hash ]['used'] = true;
		self::save( $rows );

		return (string) $row['c'];
	}

	/**
	 * The site token of a connection, made new: the one before it ends.
	 *
	 * @param string $connection The connection's id.
	 * @return string The token, to show once.
	 */
	public static function site( string $connection ): string {
		$rows  = self::without( $connection );
		$token = self::make( self::SITE );
		$rows[ self::hash( $token ) ] = array(
			'c'   => $connection,
			'k'   => 's',
			'x'   => 0,
			'aud' => WPBun_AI_Builder_Mcp::url(),
		);
		self::save( $rows );

		return $token;
	}

	/**
	 * The rows without those of a connection.
	 *
	 * @param string $connection The connection's id.
	 * @return array[]
	 */
	public static function without( string $connection ): array {
		$rows = self::all();
		foreach ( $rows as $hash => $row ) {
			if ( ( $row['c'] ?? '' ) === $connection ) {
				unset( $rows[ $hash ] );
			}
		}

		return $rows;
	}

	/**
	 * The connection a token of any kind belongs to, whether or not it is still good ('' when unknown).
	 *
	 * @param string $token The token.
	 */
	public static function owner( string $token ): string {
		$row = self::all()[ self::hash( $token ) ] ?? null;

		return is_array( $row ) ? (string) ( $row['c'] ?? '' ) : '';
	}
}
