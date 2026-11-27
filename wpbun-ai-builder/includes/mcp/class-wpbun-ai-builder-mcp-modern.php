<?php
/**
 * A request of MCP 2026-07-28: no handshake. Every request names its protocol version and the client's
 * capabilities in params._meta, mirrors them in HTTP headers, and is answered with resultType and serverInfo.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * MCP 2026-07-28.
 */
final class WPBun_AI_Builder_Mcp_Modern {

	/**
	 * Answer one request.
	 *
	 * @param string|int $id      The request's id.
	 * @param string     $method  The method.
	 * @param array      $params  Its params.
	 * @param array      $meta    params._meta.
	 * @param array      $headers The request's headers, lower-case names.
	 */
	public static function handle( $id, string $method, array $params, array $meta, array $headers ): array {
		$reply   = 'WPBun_AI_Builder_Mcp_Reply';
		$prefix  = WPBun_AI_Builder_Mcp_Endpoint::META;
		$version = $meta[ $prefix . 'protocolVersion' ] ?? null;
		if ( ! is_string( $version ) || ! isset( $meta[ $prefix . 'clientCapabilities' ] ) ) {
			return $reply::error( 400, $id, -32602, 'params._meta needs ' . $prefix . 'protocolVersion and ' . $prefix . 'clientCapabilities.' );
		}
		if ( ! in_array( $version, WPBun_AI_Builder_Mcp::MODERN, true ) ) {
			return $reply::error(
				400,
				$id,
				-32022,
				'Unsupported protocol version',
				array(
					'supported' => array_merge( WPBun_AI_Builder_Mcp::MODERN, WPBun_AI_Builder_Mcp::LEGACY ),
					'requested' => substr( $version, 0, 40 ),
				)
			);
		}
		$mirror = array(
			'mcp-protocol-version' => $version,
			'mcp-method'           => $method,
		);
		if ( in_array( $method, array( 'tools/call', 'resources/read', 'prompts/get' ), true ) ) {
			$named              = $params['name'] ?? ( $params['uri'] ?? '' );
			$mirror['mcp-name'] = is_string( $named ) ? $named : '';
		}
		foreach ( $mirror as $header => $expected ) {
			$sent = self::header_value( $headers[ $header ] ?? null );
			if ( $sent !== $expected ) {
				return $reply::error( 400, $id, -32020, 'Header mismatch: ' . $header . ( null === $sent ? ' is missing.' : ' does not match the body.' ) );
			}
		}
		if ( isset( $meta[ $prefix . 'clientInfo' ] ) ) {
			// No `initialize` in this revision: the app names itself in _meta, for MCP > Connected apps.
			WPBun_AI_Builder_Mcp_Connections::note_app( (string) ( WPBun_AI_Builder_Mcp_Memory::now()->connection['id'] ?? '' ), $meta[ $prefix . 'clientInfo' ] );
		}
		$out = WPBun_AI_Builder_Mcp_Methods::dispatch( $method, $params, true );
		if ( isset( $out['error'] ) ) {
			return $reply::error( (int) $out['http'], $id, (int) $out['error'], (string) $out['message'], null, (array) ( $out['headers'] ?? array() ) );
		}
		$result                                  = array( 'resultType' => 'complete' ) + $out['result'];
		$result['_meta'][ $prefix . 'serverInfo' ] = WPBun_AI_Builder_Mcp_Methods::server_info();

		return $reply::result( $id, $result );
	}

	/**
	 * A header value that may be written as =?base64?...?= (Mcp-Name).
	 *
	 * @param mixed $value The header.
	 * @return string|null
	 */
	private static function header_value( $value ) {
		if ( ! is_string( $value ) ) {
			return null;
		}
		if ( 1 === preg_match( '/^=\?base64\?(.*)\?=$/', $value, $m ) ) {
			$decoded = base64_decode( $m[1], true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- The encoding the MCP specification gives for a header value.

			return false === $decoded ? null : $decoded;
		}

		return $value;
	}
}
