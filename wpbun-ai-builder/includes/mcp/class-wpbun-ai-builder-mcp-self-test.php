<?php
/**
 * The self-test of the card: whether a client can find this site's sign-in pages. The administrator's browser asks
 * for the document at the root of the domain, the way Claude would (the site itself makes no request), and this
 * says in plain words what is in the way.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The self-test.
 */
final class WPBun_AI_Builder_Mcp_Self_Test {

	/**
	 * Run the test.
	 *
	 * @param bool $found Whether the administrator's browser got the sign-in document at the root of the domain.
	 * @return array `why` (off, permalinks, https, root, local, ready), `ok`, `text`.
	 */
	public static function run( bool $found ): array {
		if ( ! WPBun_AI_Builder_Mcp::enabled() ) {
			return self::line( 'off', false, __( 'Connecting is switched off. Switch it on first.', 'wpbun-ai-builder' ) );
		}
		if ( '' === (string) get_option( 'permalink_structure', '' ) ) {
			return self::line( 'permalinks', false, __( 'Switch permalinks to any setting except Plain (WordPress: Settings > Permalinks), then come back.', 'wpbun-ai-builder' ) );
		}
		$local = WPBun_AI_Builder_Mcp::local();
		if ( ! $local && 'https' !== wp_parse_url( home_url(), PHP_URL_SCHEME ) ) {
			return self::line( 'https', false, __( 'Claude only connects to sites with HTTPS. Add a certificate, then come back.', 'wpbun-ai-builder' ) );
		}
		if ( ! $found ) {
			return self::line( 'root', false, __( 'The root of this domain does not answer the sign-in addresses (/.well-known/). claude.ai and ChatGPT usually still find them through the site, but some apps do not. To be sure, add the lines below at the root of the domain, or use a site token with Claude Code.', 'wpbun-ai-builder' ) );
		}
		if ( $local ) {
			return self::line( 'local', true, __( 'This site runs on your computer. Claude Code on this computer can connect. claude.ai, the Claude desktop app, ChatGPT and Grok connect from the internet and cannot reach it.', 'wpbun-ai-builder' ) );
		}

		return self::line( 'ready', true, __( 'Ready. Apps can find the sign-in pages of this site.', 'wpbun-ai-builder' ) );
	}

	/**
	 * The address the administrator's browser asks for.
	 */
	public static function probe(): string {
		return WPBun_AI_Builder_Mcp_Discovery_Root::probe();
	}

	/**
	 * One line of the test.
	 *
	 * @param string $why  Which line: the screen shows the fix for it.
	 * @param bool   $ok   Whether Claude can connect.
	 * @param string $text What to say.
	 */
	private static function line( string $why, bool $ok, string $text ): array {
		return array(
			'why'  => $why,
			'ok'   => $ok,
			'text' => $text,
		);
	}
}
