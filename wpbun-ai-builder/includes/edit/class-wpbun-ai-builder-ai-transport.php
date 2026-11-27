<?php
/**
 * How an AI request of this site reaches WPBun: who signs it, and whether the owner's own Claude key goes with it.
 *
 *   a WPBun account (Pro)   the account's site connection (WPBun_AI_Builder_Wpbun_Client::connection()); WPBun
 *                           uses the key it keeps for the site, or credits. The key on this site is not sent.
 *   no account (free)       the free registration (WPBun_AI_Builder_Free_Site) and the owner's key from this site
 *                           (WPBun_AI_Builder_Own_Key), sent in the header X-WPBun-Own-Key with each request.
 *
 * The filter FILTER may change the route (Pro); what it returns is checked like the rest: an address that may be
 * called, an id and a key, and an own key of the right shape or none.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The route of the AI requests.
 */
final class WPBun_AI_Builder_Ai_Transport {

	const FILTER = 'wpbun_ai_builder_ai_transport';

	/**
	 * The route, or null when this site has no way to ask WPBun's AI yet.
	 *
	 * @return array|null `endpoint`, `site_id`, `site_key`, `own_key` ('' when none is sent), `kind` (account | free).
	 */
	public static function get() {
		$route = self::own();
		$route = function_exists( 'apply_filters' ) ? apply_filters( self::FILTER, $route ) : $route;

		return self::checked( $route );
	}

	/**
	 * Whether the AI runs without a WPBun account on this site: no account connection.
	 */
	public static function free(): bool {
		return null === WPBun_AI_Builder_Wpbun_Client::connection();
	}

	/**
	 * The plugin's own route: the account connection first, else the free registration with the owner's key.
	 *
	 * @return array|null
	 */
	private static function own() {
		$account = WPBun_AI_Builder_Wpbun_Client::connection();
		if ( null !== $account ) {
			return $account + array(
				'own_key' => '',
				'kind'    => 'account',
			);
		}
		$site = WPBun_AI_Builder_Free_Site::get();
		$key  = null === $site ? '' : WPBun_AI_Builder_Own_Key::key();
		if ( null === $site || '' === $key ) {
			return null;
		}

		return array(
			'endpoint' => $site['endpoint'],
			'site_id'  => $site['site_id'],
			'site_key' => $site['site_key'],
			'own_key'  => $key,
			'kind'     => 'free',
		);
	}

	/**
	 * A route as it may be used, or null.
	 *
	 * @param mixed $route The route.
	 * @return array|null
	 */
	private static function checked( $route ) {
		if ( ! is_array( $route ) ) {
			return null;
		}
		$endpoint = untrailingslashit( (string) ( $route['endpoint'] ?? '' ) );
		$site_id  = (string) ( $route['site_id'] ?? '' );
		$site_key = (string) ( $route['site_key'] ?? '' );
		$own_key  = (string) ( $route['own_key'] ?? '' );
		if ( ! WPBun_AI_Builder_Wpbun_Client::allowed( $endpoint ) || 1 !== preg_match( '/^[A-Za-z0-9_-]{4,64}$/', $site_id ) || strlen( $site_key ) < 32 || ( '' !== $own_key && ! WPBun_AI_Builder_Own_Key::valid( $own_key ) ) ) {
			return null;
		}

		return array(
			'endpoint' => $endpoint,
			'site_id'  => $site_id,
			'site_key' => $site_key,
			'own_key'  => $own_key,
			'kind'     => 'free' === ( $route['kind'] ?? '' ) ? 'free' : 'account',
		);
	}
}
