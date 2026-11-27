<?php
/**
 * The apps the card names, recognised by where they ask the owner to be sent back after approving. The name an
 * app registers is its own claim; the address it is sent back to is not, because the code goes there. So the
 * approve screen names "ChatGPT" only when the address is ChatGPT's, and warns when an app calls itself Claude,
 * ChatGPT or Grok but sends the owner somewhere else.
 *
 * Addresses from each vendor's documentation (docs/wordpress-builder/mcp-clients.md). Grok's callback is not
 * documented: Grok is named once its address is known (seen in a real connection) and added here. The filter
 * `wpbun_ai_builder_mcp_known_redirects` adds others (address prefix => name).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Known apps.
 */
final class WPBun_AI_Builder_Mcp_Clients_Known {

	/**
	 * Address prefix of a sign-in callback => the app's name.
	 */
	const REDIRECTS = array(
		'https://claude.ai/api/mcp/auth_callback'               => 'Claude',
		'https://claude.com/api/mcp/auth_callback'              => 'Claude',
		'https://chatgpt.com/connector_platform_oauth_redirect' => 'ChatGPT',
		'https://chatgpt.com/connector/oauth/'                  => 'ChatGPT',
	);

	/**
	 * Names an app may give itself that belong to one of the apps above.
	 */
	const CLAIMS = array( 'claude', 'anthropic', 'chatgpt', 'openai', 'grok', 'xai' );

	/**
	 * The known callbacks.
	 *
	 * @return string[] Prefix => name.
	 */
	public static function redirects(): array {
		$more = apply_filters( 'wpbun_ai_builder_mcp_known_redirects', array() );

		return self::REDIRECTS + array_filter( is_array( $more ) ? $more : array(), 'is_string' );
	}

	/**
	 * Who an approval sends the code to.
	 *
	 * @param string $redirect The redirect address the app asked for.
	 * @param string $claimed  The name the app registered.
	 * @return array `name` (the app's real name when known, else ''), `host`, `local` (this computer), `doubt`
	 *               (the app claims a known name but is not that app).
	 */
	public static function who( string $redirect, string $claimed ): array {
		$host  = strtolower( (string) wp_parse_url( $redirect, PHP_URL_HOST ) );
		$local = in_array( $host, WPBun_AI_Builder_Mcp_Oauth_Clients::LOOPBACK, true );
		$name  = '';
		foreach ( self::redirects() as $prefix => $label ) {
			if ( 0 === strpos( $redirect, (string) $prefix ) ) {
				$name = (string) $label;
				break;
			}
		}

		return array(
			'name'  => $name,
			'host'  => $host,
			'local' => $local,
			// An app on this computer may be Claude Code: it calls itself "Claude Code" with a loopback address.
			'doubt' => '' === $name && ! $local && self::claims( $claimed ),
		);
	}

	/**
	 * Whether a name sounds like one of the known apps.
	 *
	 * @param string $claimed The name.
	 */
	public static function claims( string $claimed ): bool {
		$plain = preg_replace( '/[^a-z]/', '', strtolower( $claimed ) );
		foreach ( self::CLAIMS as $word ) {
			if ( false !== strpos( (string) $plain, $word ) ) {
				return true;
			}
		}

		return false;
	}
}
