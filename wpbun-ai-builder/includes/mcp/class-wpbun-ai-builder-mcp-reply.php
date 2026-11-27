<?php
/**
 * The answers of the MCP server: a JSON-RPC result or error with its HTTP status and headers, kept as a plain
 * array (`status`, `headers`, `body`) until it is written, so every part can be tested without a web server.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * MCP replies.
 */
final class WPBun_AI_Builder_Mcp_Reply {

	/**
	 * A reply.
	 *
	 * @param int   $status  HTTP status.
	 * @param mixed $body    What is sent as JSON; null for no body.
	 * @param array $headers Header name => value.
	 */
	public static function make( int $status, $body, array $headers = array() ): array {
		return array(
			'status'  => $status,
			'headers' => $headers,
			'body'    => $body,
		);
	}

	/**
	 * A JSON-RPC error.
	 *
	 * @param int             $http    HTTP status.
	 * @param string|int|null $id      The request's id, or null when it could not be read.
	 * @param int             $code    JSON-RPC error code.
	 * @param string          $message One sentence.
	 * @param mixed           $data    More, or null.
	 * @param array           $headers Header name => value.
	 */
	public static function error( int $http, $id, int $code, string $message, $data = null, array $headers = array() ): array {
		$error = array(
			'code'    => $code,
			'message' => $message,
		);
		if ( null !== $data ) {
			$error['data'] = $data;
		}
		$body = array( 'jsonrpc' => '2.0' );
		if ( null !== $id ) {
			$body['id'] = $id;
		}
		$body['error'] = $error;

		return self::make( $http, $body, $headers );
	}

	/**
	 * A JSON-RPC result.
	 *
	 * @param string|int $id     The request's id.
	 * @param array      $result The result; an empty one is sent as {}.
	 */
	public static function result( $id, array $result ): array {
		return self::make(
			200,
			array(
				'jsonrpc' => '2.0',
				'id'      => $id,
				'result'  => array() === $result ? new stdClass() : $result,
			)
		);
	}

	/**
	 * The challenge of a request without a usable token: where the sign-in is described.
	 *
	 * @param string $more More parameters, starting with a comma.
	 */
	public static function challenge( string $more = '' ): string {
		return 'Bearer resource_metadata="' . WPBun_AI_Builder_Mcp::url() . '/resource", scope="read edit build"' . $more;
	}

	/**
	 * An answer of the sign-in routes that failed (RFC 6749, 5.2).
	 *
	 * @param int    $status HTTP status.
	 * @param string $error  The error's code.
	 * @param string $about  One sentence.
	 */
	public static function oauth_error( int $status, string $error, string $about ): array {
		return self::make(
			$status,
			array(
				'error'             => $error,
				'error_description' => $about,
			)
		);
	}

	/**
	 * Write a reply and nothing else. The status goes after the headers.
	 *
	 * @param array $reply `status`, `headers`, `body`.
	 */
	public static function send( array $reply ): void {
		if ( ! headers_sent() ) {
			foreach ( array( 'Access-Control-Allow-Origin', 'Access-Control-Allow-Methods', 'Access-Control-Allow-Credentials', 'Access-Control-Expose-Headers', 'Access-Control-Allow-Headers', 'Link', 'X-WP-Nonce' ) as $name ) {
				header_remove( $name );
			}
			foreach ( (array) $reply['headers'] as $name => $value ) {
				header( $name . ': ' . str_replace( array( "\r", "\n" ), ' ', (string) $value ) );
			}
			if ( null !== $reply['body'] ) {
				header( 'Content-Type: application/json' );
			}
			if ( ! isset( $reply['headers']['Cache-Control'] ) ) {
				header( 'Cache-Control: no-store' );
			}
			status_header( (int) $reply['status'] );
		}
		if ( null !== $reply['body'] ) {
			echo wp_json_encode( $reply['body'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON, sent as application/json.
		}
	}
}
