<?php
/**
 * The MCP route, POST /wp-json/wpbun-ai-builder/v1/mcp. Streamable HTTP without a stream and without a session:
 * one JSON-RPC request in, one JSON object out, nothing kept between requests, so it works on any PHP host.
 *
 * In order: the method (OPTIONS is a browser's preflight, WPBun_AI_Builder_Mcp_Transport_Http), HTTPS, the Origin
 * header, the limit of failed sign-ins, the bearer token, the limit of requests, the size, JSON-RPC, then the era. A request whose params._meta names a protocol version, or whose
 * method is server/discover, is of 2026-07-28 (WPBun_AI_Builder_Mcp_Modern); anything else starts with
 * `initialize` (WPBun_AI_Builder_Mcp_Legacy). A cookie is never looked at: a page in a browser cannot call this.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The MCP endpoint.
 */
final class WPBun_AI_Builder_Mcp_Endpoint {

	const META = 'io.modelcontextprotocol/';

	/**
	 * Largest request body, in bytes.
	 */
	const MAX_BODY = 1048576;

	/**
	 * Largest request body of a tools/call of upload_image, in bytes: a picture of 6 MB as base64 (8 MB) with room
	 * for the rest of the request.
	 */
	const MAX_UPLOAD = 8912896;

	/**
	 * Answer one request.
	 *
	 * @param array $request `method`, `headers` (lower-case names), `body`, `ip`.
	 * @return array A reply of WPBun_AI_Builder_Mcp_Reply.
	 */
	public static function handle( array $request ): array {
		$answer = self::answer( $request );
		// A browser of an allowed origin may read the answer (and its WWW-Authenticate); nothing else changes.
		$answer['headers'] = WPBun_AI_Builder_Mcp_Transport_Http::cors( $request['headers']['origin'] ?? null, (array) $answer['headers'] );

		return WPBun_AI_Builder_Mcp_Compat_Shape::reply( $answer, $request );
	}

	/**
	 * The answer, before the headers for a browser.
	 *
	 * @param array $request See handle().
	 */
	private static function answer( array $request ): array {
		$reply = 'WPBun_AI_Builder_Mcp_Reply';
		if ( 'OPTIONS' === $request['method'] ) {
			return WPBun_AI_Builder_Mcp::enabled() ? WPBun_AI_Builder_Mcp_Transport_Http::preflight( $request ) : $reply::make( 404, null );
		}
		if ( 'POST' !== $request['method'] ) {
			return WPBun_AI_Builder_Mcp_Transport_Http::not_allowed();
		}
		$refused = self::door( $request );
		if ( null !== $refused ) {
			return $refused;
		}
		$connection = WPBun_AI_Builder_Mcp_Connections::signed_in( (string) ( $request['headers']['authorization'] ?? '' ) );
		if ( null === $connection ) {
			WPBun_AI_Builder_Mcp_Limits::failed( (string) $request['ip'] );

			return $reply::error( 401, null, -32600, 'Sign in first.', null, array( 'WWW-Authenticate' => $reply::challenge() ) );
		}
		$wait = WPBun_AI_Builder_Mcp_Limits::request( (string) $connection['id'] );
		if ( $wait > 0 ) {
			return $reply::error( 429, null, -32600, 'Too many requests in one minute. Wait ' . $wait . ' seconds.', null, array( 'Retry-After' => (string) $wait ) );
		}
		$message = self::parse( (string) $request['body'] );
		if ( isset( $message['status'] ) ) {
			return $message;
		}
		WPBun_AI_Builder_Mcp_Memory::now()->connection = $connection;
		WPBun_AI_Builder_Mcp_Connections::touch( (string) $connection['id'], (string) $request['ip'] );
		wp_set_current_user( (int) $connection['user'] );
		$params = isset( $message['params'] ) && is_array( $message['params'] ) ? $message['params'] : array();
		$meta   = isset( $params['_meta'] ) && is_array( $params['_meta'] ) ? $params['_meta'] : array();
		$header = (string) ( $request['headers']['mcp-protocol-version'] ?? '' );
		if ( isset( $meta[ self::META . 'protocolVersion' ] ) || 'server/discover' === $message['method'] || in_array( $header, WPBun_AI_Builder_Mcp::MODERN, true ) ) {
			return WPBun_AI_Builder_Mcp_Modern::handle( $message['id'], $message['method'], $params, $meta, $request['headers'] );
		}

		return WPBun_AI_Builder_Mcp_Legacy::handle( $message['id'], $message['method'], $params, $request['headers'] );
	}

	/**
	 * What refuses a request before its token is read.
	 *
	 * @param array $request The request.
	 * @return array|null A reply, or null to go on.
	 */
	private static function door( array $request ) {
		$reply = 'WPBun_AI_Builder_Mcp_Reply';
		if ( ! WPBun_AI_Builder_Mcp::enabled() ) {
			return $reply::error( 404, null, -32600, 'Connecting an app is switched off on this site. The owner switches it on in ' . WPBun_AI_Builder_Mcp_Screen::PLACE . '.' );
		}
		if ( 'https' !== wp_parse_url( home_url(), PHP_URL_SCHEME ) && ! is_ssl() && ! WPBun_AI_Builder_Mcp::local() ) {
			return $reply::error( 403, null, -32600, 'HTTPS is needed. Claude only connects to sites with a certificate.' );
		}
		if ( ! WPBun_AI_Builder_Mcp_Transport_Http::allowed( $request['headers']['origin'] ?? null ) ) {
			return $reply::error( 403, null, -32600, 'This origin may not call the MCP endpoint.' );
		}
		$wait = WPBun_AI_Builder_Mcp_Limits::blocked( (string) $request['ip'] );
		if ( $wait > 0 ) {
			return $reply::error( 429, null, -32600, 'Too many failed sign-ins from this address. Wait ' . $wait . ' seconds.', null, array( 'Retry-After' => (string) $wait ) );
		}
		if ( self::too_big( (string) $request['body'] ) ) {
			return $reply::error( 413, null, -32600, 'The request is larger than 1 MB (8.5 MB for upload_image). Send less at a time.' );
		}

		return null;
	}

	/**
	 * Whether a body is over its limit: 1 MB, or 8.5 MB for a tools/call of upload_image.
	 *
	 * @param string $body The body.
	 */
	private static function too_big( string $body ): bool {
		$size = strlen( $body );
		if ( $size <= self::MAX_BODY ) {
			return false;
		}
		if ( $size > self::MAX_UPLOAD ) {
			return true;
		}
		$json = json_decode( $body, true );

		return ! ( is_array( $json ) && 'tools/call' === ( $json['method'] ?? null ) && 'upload_image' === ( $json['params']['name'] ?? null ) );
	}

	/**
	 * The origins a browser may call from (WPBun_AI_Builder_Mcp_Transport_Http::origins()).
	 *
	 * @return string[]
	 */
	public static function origins(): array {
		return WPBun_AI_Builder_Mcp_Transport_Http::origins();
	}

	/**
	 * Read the body as one JSON-RPC request.
	 *
	 * @param string $body The body.
	 * @return array `id`, `method`, `params`; or a reply (it has `status`) when there is nothing to carry out.
	 */
	private static function parse( string $body ): array {
		$reply   = 'WPBun_AI_Builder_Mcp_Reply';
		$message = json_decode( $body, true );
		if ( ! is_array( $message ) ) {
			return $reply::error( 400, null, -32700, 'The body is not JSON.' );
		}
		$method = $message['method'] ?? null;
		if ( isset( $message[0] ) || '2.0' !== ( $message['jsonrpc'] ?? null ) || ! is_string( $method ) ) {
			return $reply::error( 400, null, -32600, 'Send one JSON-RPC 2.0 request per POST.' );
		}
		if ( ! array_key_exists( 'id', $message ) ) {
			// A notification: nothing to answer.
			return $reply::make( 202, null );
		}
		if ( ! is_string( $message['id'] ) && ! is_int( $message['id'] ) ) {
			return $reply::error( 400, null, -32600, 'The id must be a string or a whole number.' );
		}

		return array(
			'id'     => $message['id'],
			'method' => $method,
			'params' => $message['params'] ?? array(),
		);
	}
}
