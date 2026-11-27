<?php
/**
 * The sign-in documents at the root of the domain. A client that knows only the MCP address looks for them at
 * `<origin>/.well-known/oauth-protected-resource<path>` and `<origin>/.well-known/oauth-authorization-server<issuer
 * path>`. WordPress answers them itself (WPBun_AI_Builder_Mcp_Oauth_Metadata::serve) when it serves the root of its
 * domain. When it does not (WordPress in a folder, or a host that keeps /.well-known/ for itself), clients that
 * follow the hint in the 401 answer and the OpenID form after the issuer (claude.ai, ChatGPT, the MCP SDKs) still
 * find them under /wp-json/; for the others an administrator adds the lines below at the root.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The root of the domain.
 */
final class WPBun_AI_Builder_Mcp_Discovery_Root {

	/**
	 * The scheme, host and port of the site, without a path.
	 */
	public static function origin(): string {
		$parts = wp_parse_url( home_url() );

		return ( $parts['scheme'] ?? 'https' ) . '://' . ( $parts['host'] ?? '' ) . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
	}

	/**
	 * The folder WordPress lives in, with a slash before it; '' at the root.
	 */
	public static function folder(): string {
		$path = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );

		return '' === $path ? '' : '/' . $path;
	}

	/**
	 * The address a client asks first for the protected-resource document, at the root of the domain.
	 */
	public static function probe(): string {
		return self::origin() . array_keys( WPBun_AI_Builder_Mcp_Oauth_Metadata::paths() )[1];
	}

	/**
	 * Where WordPress's front controller is, from the root of the domain.
	 */
	private static function front(): string {
		return self::folder() . '/index.php';
	}

	/**
	 * Lines for the web server at the root of the domain, so the root /.well-known/ addresses of this site reach
	 * WordPress. Only the three document names under this site's own path are passed; nothing else changes.
	 *
	 * @return string[] `apache` (.htaccess at the root), `nginx` (inside the server block).
	 */
	public static function rules(): array {
		$folder = ltrim( self::folder(), '/' );
		$under  = '' === $folder ? '' : preg_quote( $folder, '#' ) . '/';
		$names  = '(oauth-protected-resource|oauth-authorization-server|openid-configuration)';

		return array(
			'apache' => "RewriteEngine On\nRewriteRule ^\\.well-known/" . $names . '(/' . $under . '.*)?$ ' . self::front() . ' [L]',
			'nginx'  => 'location ~ ^/\\.well-known/' . $names . '(/' . $under . '.*)?$ { rewrite ^ ' . self::front() . ' last; }',
		);
	}
}
