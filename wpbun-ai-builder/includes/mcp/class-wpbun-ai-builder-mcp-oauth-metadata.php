<?php
/**
 * The two documents a client reads to find the sign-in pages (RFC 9728 and RFC 8414). Clients look for them at
 * the root of the domain, under /.well-known/, with the path of the MCP address or of the issuer after it; they
 * are also served under the REST address, where a client is sent by the 401 answer of the MCP route.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The sign-in documents.
 */
final class WPBun_AI_Builder_Mcp_Oauth_Metadata {

	/**
	 * What protects the MCP address.
	 */
	public static function resource(): array {
		return array(
			'resource'                 => WPBun_AI_Builder_Mcp::url(),
			'authorization_servers'    => array( WPBun_AI_Builder_Mcp::issuer() ),
			'scopes_supported'         => WPBun_AI_Builder_Mcp::SCOPES,
			'bearer_methods_supported' => array( 'header' ),
			'resource_name'            => wp_specialchars_decode( (string) get_option( 'blogname', '' ), ENT_QUOTES ),
		);
	}

	/**
	 * Where a client registers, asks for approval and gets its tokens.
	 */
	public static function server(): array {
		$issuer = WPBun_AI_Builder_Mcp::issuer();

		return array(
			'issuer'                                => $issuer,
			'authorization_endpoint'                => admin_url( 'admin.php?page=' . WPBun_AI_Builder_Mcp::APPROVE_PAGE ),
			'token_endpoint'                        => $issuer . '/token',
			'registration_endpoint'                 => $issuer . '/register',
			'revocation_endpoint'                   => $issuer . '/revoke',
			'response_types_supported'              => array( 'code' ),
			'response_modes_supported'              => array( 'query' ),
			'grant_types_supported'                 => array( 'authorization_code', 'refresh_token' ),
			'code_challenge_methods_supported'      => array( 'S256' ),
			'token_endpoint_auth_methods_supported' => array( 'none' ),
			'revocation_endpoint_auth_methods_supported' => array( 'none' ),
			'scopes_supported'                      => WPBun_AI_Builder_Mcp::SCOPES,
			'authorization_response_iss_parameter_supported' => true,
			'client_id_metadata_document_supported' => false,
		);
	}

	/**
	 * The addresses at the root of the domain and the document each one serves.
	 *
	 * @return string[] Path => `resource` or `server`.
	 */
	public static function paths(): array {
		$mcp    = '/' . trim( (string) wp_parse_url( WPBun_AI_Builder_Mcp::url(), PHP_URL_PATH ), '/' );
		$issuer = '/' . trim( (string) wp_parse_url( WPBun_AI_Builder_Mcp::issuer(), PHP_URL_PATH ), '/' );

		return array(
			'/.well-known/oauth-protected-resource'             => 'resource',
			'/.well-known/oauth-protected-resource' . $mcp      => 'resource',
			'/.well-known/oauth-authorization-server'           => 'server',
			'/.well-known/oauth-authorization-server' . $issuer => 'server',
			'/.well-known/openid-configuration'                 => 'server',
			'/.well-known/openid-configuration' . $issuer       => 'server',
		);
	}

	/**
	 * Serve a document at the root of the domain, when the address asked for is one of them and connecting is on.
	 * Anything else is left to WordPress.
	 */
	public static function serve(): void {
		$asked = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( (string) $_SERVER['REQUEST_URI'], PHP_URL_PATH ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Compared with fixed paths only.
		$which = self::paths()[ rtrim( $asked, '/' ) ] ?? '';
		if ( '' === $which || ! WPBun_AI_Builder_Mcp::enabled() ) {
			return;
		}
		WPBun_AI_Builder_Mcp_Reply::send( self::document( $which ) );
		exit;
	}

	/**
	 * A document as a reply.
	 *
	 * @param string $which `resource` or `server`.
	 */
	public static function document( string $which ): array {
		return WPBun_AI_Builder_Mcp_Transport_Http::open( WPBun_AI_Builder_Mcp_Reply::make( 200, 'server' === $which ? self::server() : self::resource(), array( 'Cache-Control' => 'public, max-age=300' ) ) );
	}

	/**
	 * The REST route of the resource document.
	 *
	 * @return WP_REST_Response
	 */
	public static function resource_route() {
		return WPBun_AI_Builder_Mcp::answer( self::document( 'resource' ) );
	}

	/**
	 * The REST route of the server document.
	 *
	 * @return WP_REST_Response
	 */
	public static function server_route() {
		return WPBun_AI_Builder_Mcp::answer( self::document( 'server' ) );
	}
}
