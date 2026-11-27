<?php
/**
 * Connect Claude: an MCP server inside the plugin (docs/wordpress-builder/round-12-mcp.md). Claude is the model,
 * the plugin is the hands: a tool call becomes a request of the plugin's own instruction protocols, run as the
 * WordPress user who approved the connection. Nothing here calls WPBun.
 *
 * This class is the door: the names, the addresses, whether the owner switched it on, the hooks and the routes.
 *
 *   WPBun_AI_Builder_Mcp_Endpoint   the MCP route: sign-in, limits, JSON-RPC, both protocol eras
 *   WPBun_AI_Builder_Mcp_Methods    tools, resources and prompts
 *   WPBun_AI_Builder_Mcp_Tools      the tool list; the Mcp_Tools_* classes carry the calls out
 *   WPBun_AI_Builder_Mcp_Oauth_*    the sign-in for claude.ai, the desktop app and Claude Code
 *   WPBun_AI_Builder_Mcp_Screen     the screen WPBun AI Builder > MCP (what it shows: Mcp_Card)
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The MCP server's door.
 */
final class WPBun_AI_Builder_Mcp {

	/**
	 * Protocol revisions served: the ones without a handshake, and the ones that start with `initialize`.
	 */
	const MODERN = array( '2026-07-28' );
	const LEGACY = array( '2025-11-25', '2025-06-18', '2025-03-26', '2024-11-05' );

	/**
	 * What a connection may be allowed. `read` is always given; `publish` is the owner's separate tick.
	 */
	const SCOPES = array( 'read', 'edit', 'build', 'settings', 'publish', 'addons' );

	/**
	 * The wp-admin screen where the owner approves an app.
	 */
	const APPROVE_PAGE = 'wpbun-ai-builder-connect';

	/**
	 * Whether the owner switched "Allow Claude to connect" on.
	 */
	public static function enabled(): bool {
		return true === WPBun_AI_Builder_Settings::get( 'mcp_enabled' );
	}

	/**
	 * The address the owner gives Claude. Every token is issued for exactly this string.
	 */
	public static function url(): string {
		return rest_url( WPBun_AI_Builder_Mcp_Memory::now()->space . '/mcp' );
	}

	/**
	 * The authorization server's name: the base of the sign-in routes.
	 */
	public static function issuer(): string {
		return rest_url( WPBun_AI_Builder_Mcp_Memory::now()->space . '/oauth' );
	}

	/**
	 * Whether this site can only be reached from the computer it runs on.
	 */
	public static function local(): bool {
		$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );

		return in_array( $host, array( 'localhost', '127.0.0.1', '[::1]', '::1' ), true ) || '.localhost' === substr( $host, -10 );
	}

	/**
	 * Whether WordPress lives in a folder of its domain, where the sign-in documents cannot be served.
	 */
	public static function subfolder(): bool {
		return '' !== trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
	}

	/**
	 * The hooks of wp-admin: the approve screen. Called only on a screen of the plugin. The screen MCP
	 * boots on every wp-admin request, for its menu entry (WPBun_AI_Builder_Mcp_Screen::boot()).
	 */
	public static function boot_admin(): void {
		add_action( 'admin_menu', array( 'WPBun_AI_Builder_Mcp_Oauth_Authorize', 'page' ), 40 );
	}

	/**
	 * The sign-in documents at the root of the site. Called only for an address under /.well-known/o.
	 */
	public static function boot_discovery(): void {
		add_action( 'parse_request', array( 'WPBun_AI_Builder_Mcp_Oauth_Metadata', 'serve' ), 1 );
	}

	/**
	 * The routes. The screen's own are always there (they switch the feature on); the rest only when it is on.
	 *
	 * @param string $space The REST namespace.
	 */
	public static function register( string $space ): void {
		WPBun_AI_Builder_Mcp_Memory::now()->space = $space;
		WPBun_AI_Builder_Mcp_Card_Rest::register( $space );
		if ( ! self::enabled() ) {
			return;
		}
		// The MCP route answers before WordPress checks the body, so a body that is not JSON gets a JSON-RPC error.
		// Before WordPress answers OPTIONS itself (priority 10), so a browser's preflight gets the MCP headers.
		add_filter( 'rest_pre_dispatch', array( __CLASS__, 'early' ), 9, 3 );
		add_filter( 'big_image_size_threshold', array( 'WPBun_AI_Builder_Mcp_Media', 'threshold' ) );
		$open = array(
			'/mcp'                                  => array( 'GET, POST, DELETE', array( __CLASS__, 'route' ) ),
			'/mcp/resource'                         => array( 'GET', array( 'WPBun_AI_Builder_Mcp_Oauth_Metadata', 'resource_route' ) ),
			'/oauth/.well-known/openid-configuration' => array( 'GET', array( 'WPBun_AI_Builder_Mcp_Oauth_Metadata', 'server_route' ) ),
			'/oauth/.well-known/oauth-authorization-server' => array( 'GET', array( 'WPBun_AI_Builder_Mcp_Oauth_Metadata', 'server_route' ) ),
			'/oauth/register'                       => array( 'POST', array( 'WPBun_AI_Builder_Mcp_Oauth_Clients', 'route' ) ),
			'/oauth/token'                          => array( 'POST', array( 'WPBun_AI_Builder_Mcp_Oauth_Token', 'token_route' ) ),
			'/oauth/revoke'                         => array( 'POST', array( 'WPBun_AI_Builder_Mcp_Oauth_Token', 'revoke_route' ) ),
		);
		foreach ( $open as $route => $how ) {
			register_rest_route(
				$space,
				$route,
				array(
					'methods'             => $how[0],
					'callback'            => $how[1],
					// Each route checks its own caller: a bearer token, a code, or nothing (the public documents).
					'permission_callback' => '__return_true',
				)
			);
		}
	}

	/**
	 * Answer a request to the MCP route before WordPress dispatches it.
	 *
	 * @param mixed           $result  What an earlier filter answered.
	 * @param WP_REST_Server  $server  The server.
	 * @param WP_REST_Request $request The request.
	 * @return mixed
	 */
	public static function early( $result, $server, $request ) {
		unset( $server );
		if ( null !== $result || ! $request instanceof WP_REST_Request || '/' . WPBun_AI_Builder_Mcp_Memory::now()->space . '/mcp' !== untrailingslashit( $request->get_route() ) ) {
			return $result;
		}

		return self::route( $request );
	}

	/**
	 * The MCP route. The answer is written by serve(), so WordPress wraps nothing around it.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response
	 */
	public static function route( $request ) {
		return self::answer( WPBun_AI_Builder_Mcp_Endpoint::handle( self::read( $request ) ) );
	}

	/**
	 * Keep a reply for serve() and give WordPress something to carry.
	 *
	 * @param array $reply `status`, `headers`, `body`.
	 * @return WP_REST_Response
	 */
	public static function answer( array $reply ) {
		WPBun_AI_Builder_Mcp_Memory::now()->reply = $reply;
		add_filter( 'rest_pre_serve_request', array( __CLASS__, 'serve' ), 99 );

		return new WP_REST_Response( null, (int) $reply['status'] );
	}

	/**
	 * What the endpoint needs of a request, as plain values.
	 *
	 * @param WP_REST_Request $request The request.
	 */
	public static function read( $request ): array {
		$headers = array();
		foreach ( array( 'origin', 'mcp-protocol-version', 'mcp-method', 'mcp-name', 'content-type' ) as $name ) {
			$value = $request->get_header( str_replace( '-', '_', $name ) );
			if ( is_string( $value ) ) {
				$headers[ $name ] = $value;
			}
		}
		$token = WPBun_AI_Builder_Mcp_Tokens::header();
		if ( '' !== $token ) {
			$headers['authorization'] = $token;
		}

		return array(
			'method'  => (string) $request->get_method(),
			'headers' => $headers,
			'body'    => (string) $request->get_body(),
			'form'    => (array) $request->get_body_params(),
			'ip'      => isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Used as a counter's key only.
		);
	}

	/**
	 * Write the kept reply: headers, then the status (PHP turns a status into 401 when a WWW-Authenticate header is
	 * added after it), then the body. No CORS header: a page in a browser is not a client of this server.
	 *
	 * @param mixed $served Whether something else wrote the answer.
	 * @return bool True: the answer is written.
	 */
	public static function serve( $served ) {
		$reply = WPBun_AI_Builder_Mcp_Memory::now()->reply;
		if ( null === $reply || $served ) {
			return $served;
		}
		WPBun_AI_Builder_Mcp_Reply::send( $reply );

		return true;
	}
}
