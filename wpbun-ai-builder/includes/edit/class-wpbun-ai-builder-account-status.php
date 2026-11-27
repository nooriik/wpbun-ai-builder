<?php
/**
 * Whether this site can reach WPBun, as the Edit with AI screen, the site's status and the setup wizard show it. The
 * plugin knows only the site connection itself (WPBun_AI_Builder_Wpbun_Client::connection); a WPBun account adds
 * more through the filter FILTER:
 *
 *   account      bool    the site can ask WPBun's AI: a connection to WPBun, or the free registration with the
 *                        owner's own Claude key (WPBun_AI_Builder_Wpbun_Client::ready)
 *   signed       bool    WPBun may send signed requests to the site's /status and /instructions routes
 *   connect_url  string  the "Connect WPBun account" address for the user who may connect the site, or ''
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The site's connection to WPBun, as the screens show it.
 */
final class WPBun_AI_Builder_Account_Status {

	const FILTER = 'wpbun_ai_builder_account_status';

	/**
	 * The status: `account`, `signed`, `connect_url`.
	 */
	public static function get(): array {
		$status = array(
			'account'     => WPBun_AI_Builder_Wpbun_Client::ready(),
			'signed'      => false,
			'connect_url' => '',
		);
		$more   = function_exists( 'apply_filters' ) ? apply_filters( self::FILTER, $status ) : $status;
		$more   = is_array( $more ) ? $more : array();

		return array(
			'account'     => (bool) ( $more['account'] ?? $status['account'] ),
			'signed'      => (bool) ( $more['signed'] ?? false ),
			'connect_url' => is_string( $more['connect_url'] ?? null ) ? $more['connect_url'] : '',
		);
	}
}
