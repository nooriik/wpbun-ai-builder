<?php
/**
 * A request of MCP 2025-11-25 or earlier: `initialize`, `notifications/initialized`, `ping`, then the methods.
 * No Mcp-Session-Id is issued (the specification makes it optional), so a later request needs nothing this one
 * left behind. JSON-RPC errors are answered with HTTP 200, except those about the sign-in.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * MCP with a handshake.
 */
final class WPBun_AI_Builder_Mcp_Legacy {

	/**
	 * Answer one request.
	 *
	 * @param string|int $id      The request's id.
	 * @param string     $method  The method.
	 * @param array      $params  Its params.
	 * @param array      $headers The request's headers, lower-case names.
	 */
	public static function handle( $id, string $method, array $params, array $headers ): array {
		$reply  = 'WPBun_AI_Builder_Mcp_Reply';
		$header = $headers['mcp-protocol-version'] ?? null;
		if ( null !== $header && ! in_array( $header, WPBun_AI_Builder_Mcp::LEGACY, true ) ) {
			return $reply::error( 400, $id, -32600, 'Unsupported MCP-Protocol-Version. Supported: ' . implode( ', ', array_merge( WPBun_AI_Builder_Mcp::MODERN, WPBun_AI_Builder_Mcp::LEGACY ) ) . '.' );
		}
		if ( 'initialize' === $method ) {
			$asked = $params['protocolVersion'] ?? '';
			// Which app this is, for MCP > Connected apps (the site token's row) and the history.
			WPBun_AI_Builder_Mcp_Connections::note_app( (string) ( WPBun_AI_Builder_Mcp_Memory::now()->connection['id'] ?? '' ), $params['clientInfo'] ?? null );

			return $reply::result(
				$id,
				array(
					// The client's version when this server has it, else the newest of these.
					'protocolVersion' => in_array( $asked, WPBun_AI_Builder_Mcp::LEGACY, true ) ? $asked : WPBun_AI_Builder_Mcp::LEGACY[0],
					'capabilities'    => WPBun_AI_Builder_Mcp_Methods::capabilities(),
					'serverInfo'      => WPBun_AI_Builder_Mcp_Methods::server_info(),
					'instructions'    => WPBun_AI_Builder_Mcp_Methods::instructions(),
				)
			);
		}
		if ( 'ping' === $method ) {
			return $reply::result( $id, array() );
		}
		$out = WPBun_AI_Builder_Mcp_Methods::dispatch( $method, $params, false );
		if ( isset( $out['error'] ) ) {
			$http = in_array( (int) $out['http'], array( 401, 403, 429 ), true ) ? (int) $out['http'] : 200;

			return $reply::error( $http, $id, (int) $out['error'], (string) $out['message'], null, (array) ( $out['headers'] ?? array() ) );
		}

		return $reply::result( $id, $out['result'] );
	}
}
