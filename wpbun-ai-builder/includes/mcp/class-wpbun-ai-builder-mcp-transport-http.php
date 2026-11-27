<?php
/**
 * What the MCP route needs of HTTP beyond JSON-RPC, so every client can talk to it: browsers (CORS and the
 * preflight), the clients that run in someone's cloud (claude.ai, ChatGPT, xAI), and those on the owner's computer.
 *
 * The MCP address answers a browser only from an origin on the list (the site's own, Claude's, ChatGPT's, Grok's,
 * and what the filter `wpbun_ai_builder_mcp_origins` adds), and never with cookies: a token is always needed. The
 * public sign-in documents and the registration and token routes answer any origin, since they read no cookie and
 * hold nothing private.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * HTTP around the MCP route.
 */
final class WPBun_AI_Builder_Mcp_Transport_Http {

	/**
	 * The origins of the hosted clients. A client that is not a browser sends no Origin at all.
	 */
	const ORIGINS = array( 'https://claude.ai', 'https://claude.com', 'https://chatgpt.com', 'https://chat.openai.com', 'https://platform.openai.com', 'https://grok.com', 'https://console.x.ai' );

	/**
	 * The headers a browser may send to the MCP address.
	 */
	const ASK = 'Authorization, Content-Type, Accept, MCP-Protocol-Version, Mcp-Method, Mcp-Name, Mcp-Session-Id, Last-Event-ID';

	/**
	 * The headers a browser may read of an answer.
	 */
	const SHOW = 'WWW-Authenticate, Mcp-Session-Id, MCP-Protocol-Version, Retry-After';

	/**
	 * The origins a browser may call the MCP address from.
	 *
	 * @return string[]
	 */
	public static function origins(): array {
		$parts = wp_parse_url( home_url() );
		$own   = ( $parts['scheme'] ?? 'https' ) . '://' . ( $parts['host'] ?? '' ) . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );

		return array_values( array_filter( (array) apply_filters( 'wpbun_ai_builder_mcp_origins', array_merge( array( $own ), self::ORIGINS ) ), 'is_string' ) );
	}

	/**
	 * Whether an Origin header may call the MCP address. No header (every client that is not a browser): yes.
	 *
	 * @param mixed $origin The header, or null.
	 */
	public static function allowed( $origin ): bool {
		return null === $origin || in_array( strtolower( rtrim( (string) $origin, '/' ) ), array_map( 'strtolower', self::origins() ), true );
	}

	/**
	 * The answer to a browser's preflight (OPTIONS) at the MCP address.
	 *
	 * @param array $request `headers` (lower-case names).
	 */
	public static function preflight( array $request ): array {
		$origin = $request['headers']['origin'] ?? null;
		if ( ! self::allowed( $origin ) ) {
			return WPBun_AI_Builder_Mcp_Reply::make( 403, null, array( 'Vary' => 'Origin' ) );
		}
		$headers = array(
			'Allow'                        => 'POST, OPTIONS',
			'Access-Control-Allow-Methods' => 'POST, GET, DELETE, OPTIONS',
			'Access-Control-Allow-Headers' => self::ASK,
			'Access-Control-Max-Age'       => '600',
		);

		return WPBun_AI_Builder_Mcp_Reply::make( 204, null, self::cors( $origin, $headers ) );
	}

	/**
	 * Headers that let the browser of an allowed origin read the answer. Nothing for a client that is not a browser.
	 *
	 * @param mixed $origin  The Origin header, or null.
	 * @param array $headers The answer's headers.
	 */
	public static function cors( $origin, array $headers ): array {
		if ( null === $origin || ! self::allowed( $origin ) ) {
			return $headers;
		}

		return $headers + array(
			'Access-Control-Allow-Origin'   => rtrim( (string) $origin, '/' ),
			'Access-Control-Expose-Headers' => self::SHOW,
			'Vary'                          => 'Origin',
		);
	}

	/**
	 * A reply of a public route (the sign-in documents, registration, tokens): any origin may read it, without
	 * cookies.
	 *
	 * @param array $reply A reply of WPBun_AI_Builder_Mcp_Reply.
	 */
	public static function open( array $reply ): array {
		$reply['headers'] += array(
			'Access-Control-Allow-Origin'   => '*',
			'Access-Control-Allow-Headers'  => 'Authorization, Content-Type, MCP-Protocol-Version',
			'Access-Control-Allow-Methods'  => 'GET, POST, OPTIONS',
			'Access-Control-Expose-Headers' => 'WWW-Authenticate',
		);

		return $reply;
	}

	/**
	 * What the MCP address answers a method other than POST and OPTIONS: 405. There is no event stream to open
	 * (GET) and no session to end (DELETE); the specification lets a server answer so, and every client then stays
	 * with POST.
	 */
	public static function not_allowed(): array {
		return WPBun_AI_Builder_Mcp_Reply::make( 405, null, array( 'Allow' => 'POST' ) );
	}
}
