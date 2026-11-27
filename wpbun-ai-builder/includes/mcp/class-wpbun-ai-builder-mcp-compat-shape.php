<?php
/**
 * What makes the answers of the MCP route acceptable to every client the card names (Claude Code, claude.ai and
 * the desktop app, ChatGPT, xAI's Grok), applied to the reply as it leaves the endpoint, so the tools themselves stay
 * as they are. docs/wordpress-builder/mcp-clients.md says which client needs what.
 *
 *  - structuredContent is always a JSON object: a list is carried as {"items": [...]}.
 *  - The answer of a tool that writes always has the fields its outputSchema requires (ok, changed, version,
 *    warnings): ChatGPT and the MCP SDKs check structuredContent against the outputSchema and drop an answer
 *    that does not match.
 *  - The address a client sends as `resource` is compared without a trailing slash or the case of its host.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Answers every client takes.
 */
final class WPBun_AI_Builder_Mcp_Compat_Shape {

	/**
	 * The reply of the MCP route, made acceptable to every client.
	 *
	 * @param array $reply   A reply of WPBun_AI_Builder_Mcp_Reply.
	 * @param array $request The request it answers (`body`).
	 */
	public static function reply( array $reply, array $request ): array {
		$result = $reply['body']['result'] ?? null;
		if ( 200 !== (int) $reply['status'] || ! is_array( $result ) ) {
			return $reply;
		}
		if ( array_key_exists( 'structuredContent', $result ) ) {
			$out = self::object( $result['structuredContent'] );
			if ( self::writes( $request ) ) {
				$out  = $out instanceof stdClass ? array() : $out;
				$out += array(
					'ok'       => true,
					'changed'  => array(),
					'version'  => null,
					'warnings' => array(),
				);
			}
			$reply['body']['result']['structuredContent'] = $out;
		}

		return $reply;
	}

	/**
	 * Whether a request calls a tool that writes (its outputSchema is the one of every writing tool).
	 *
	 * @param array $request The request (`body`).
	 */
	private static function writes( array $request ): bool {
		$message = json_decode( (string) ( $request['body'] ?? '' ), true );
		$name    = is_array( $message ) && 'tools/call' === ( $message['method'] ?? '' ) ? ( $message['params']['name'] ?? null ) : null;
		$tool    = is_string( $name ) ? WPBun_AI_Builder_Mcp_Tools::get( $name ) : null;

		return is_array( $tool ) && 'read' !== $tool['kind'];
	}

	/**
	 * A value as a JSON object: an object stays, a list or a plain value is put under `items` or `value`.
	 *
	 * @param mixed $value structuredContent as a tool answered it.
	 * @return array|stdClass
	 */
	public static function object( $value ) {
		if ( $value instanceof stdClass ) {
			return $value;
		}
		if ( is_array( $value ) ) {
			if ( array() === $value ) {
				return new stdClass();
			}

			return array_keys( $value ) === range( 0, count( $value ) - 1 ) ? array( 'items' => $value ) : $value;
		}

		return array( 'value' => $value );
	}

	/**
	 * Whether an address a client sent as `resource` (RFC 8707) names this MCP address. A trailing slash and the
	 * case of the scheme and host do not count; anything else does.
	 *
	 * @param mixed $sent The address.
	 */
	public static function same_resource( $sent ): bool {
		return is_string( $sent ) && self::plain( $sent ) === self::plain( WPBun_AI_Builder_Mcp::url() );
	}

	/**
	 * An address without its trailing slash, with its scheme and host in lower case.
	 *
	 * @param string $url The address.
	 */
	private static function plain( string $url ): string {
		$parts = wp_parse_url( trim( $url ) );
		if ( ! is_array( $parts ) || ! isset( $parts['scheme'], $parts['host'] ) ) {
			return '';
		}
		$port = isset( $parts['port'] ) ? ':' . $parts['port'] : '';
		$path = rtrim( (string) ( $parts['path'] ?? '' ), '/' );

		return strtolower( $parts['scheme'] . '://' . $parts['host'] ) . $port . $path . ( isset( $parts['query'] ) ? '?' . $parts['query'] : '' );
	}
}
