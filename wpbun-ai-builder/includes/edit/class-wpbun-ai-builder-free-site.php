<?php
/**
 * This site's registration at WPBun for the AI without a WPBun account (the free plugin).
 *
 * The first time the owner saves their Claude key (Settings > AI, which says first what is sent to WPBun), the site
 * registers: one unsigned POST to WPBun's /register with the site's address and name. WPBun answers with a site id
 * (`wpf_…`) and a site key. They sign every AI request of this site, exactly as a connected account's do, and let
 * WPBun limit how often a site asks. They are kept in the option OPTION (autoload off), apart from the WPBun
 * account's connection (`wpbun_ai_builder_connection`). Nothing is sent to WPBun before that save.
 *
 * WPBun's half: App\Services\WordPressBuilder\Connect\SiteConnect::register.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The free site's id and key at WPBun.
 */
final class WPBun_AI_Builder_Free_Site {

	const OPTION = WPBun_AI_Builder_Options::FREE_SITE;

	const ROUTE = '/api/wordpress-builder/v1/register';

	/**
	 * WPBun's privacy page: what WPBun does with what a site sends. Linked where the owner saves the key.
	 */
	const PRIVACY_URL = 'https://wpbun.com/privacy';

	/**
	 * Seconds to wait for the registration.
	 */
	const TIMEOUT = 20;

	/**
	 * Where WPBun is: WPBUN_AI_BUILDER_ENDPOINT from wp-config.php, else WPBun's own address. Null when that address
	 * may not be called (plain http other than on this computer).
	 */
	public static function endpoint(): ?string {
		$endpoint = defined( 'WPBUN_AI_BUILDER_ENDPOINT' ) ? (string) WPBUN_AI_BUILDER_ENDPOINT : WPBun_AI_Builder_Wpbun_Client::DEFAULT_ENDPOINT;
		$endpoint = untrailingslashit( trim( $endpoint ) );

		return WPBun_AI_Builder_Wpbun_Client::allowed( $endpoint ) ? $endpoint : null;
	}

	/**
	 * The registration, or null when this site has none for the current address of WPBun.
	 *
	 * @return array|null `endpoint`, `site_id`, `site_key`, `kind` (free).
	 */
	public static function get() {
		$stored   = get_option( self::OPTION, array() );
		$endpoint = self::endpoint();
		if ( ! is_array( $stored ) || null === $endpoint || ( $stored['endpoint'] ?? '' ) !== $endpoint || ! self::usable( $stored['site_id'] ?? null, $stored['site_key'] ?? null ) ) {
			return null;
		}

		return array(
			'endpoint' => $endpoint,
			'site_id'  => (string) $stored['site_id'],
			'site_key' => (string) $stored['site_key'],
			'kind'     => 'free',
		);
	}

	/**
	 * Register this site at WPBun, once: an existing registration is kept. Call it only after the owner agreed.
	 *
	 * @return array|WP_Error The registration (get()), or why there is none: wpbun_unreachable, wpbun_busy,
	 *                        wpbun_failed.
	 */
	public static function register() {
		$have = self::get();
		if ( null !== $have ) {
			return $have;
		}
		$endpoint = self::endpoint();
		if ( null === $endpoint ) {
			return new WP_Error( 'wpbun_failed', 'The WPBun address may not be called.' );
		}
		$sent = WPBun_AI_Builder_Wpbun_Client::post(
			$endpoint . self::ROUTE,
			(string) wp_json_encode(
				array(
					'v'         => 1,
					'site_url'  => home_url(),
					'site_name' => (string) get_bloginfo( 'name' ),
				)
			),
			self::TIMEOUT
		);
		if ( is_wp_error( $sent ) ) {
			error_log( 'WPBun AI Builder: the site registration did not reach WPBun (' . $sent->get_error_code() . ')' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log

			return new WP_Error( 'wpbun_unreachable', 'WPBun could not be reached.' );
		}
		$status = (int) wp_remote_retrieve_response_code( $sent );
		$answer = json_decode( (string) wp_remote_retrieve_body( $sent ), true );
		if ( 200 !== $status || ! is_array( $answer ) || 'registered' !== ( $answer['status'] ?? '' ) || ! self::usable( $answer['site_id'] ?? null, $answer['site_key'] ?? null ) ) {
			error_log( 'WPBun AI Builder: the site registration answered ' . $status ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log

			return new WP_Error( 429 === $status ? 'wpbun_busy' : 'wpbun_failed', 'WPBun did not register this site.' );
		}
		update_option(
			self::OPTION,
			array(
				'endpoint' => $endpoint,
				'site_id'  => (string) $answer['site_id'],
				'site_key' => (string) $answer['site_key'],
				'kind'     => 'free',
				'at'       => time(),
			),
			false
		);

		return self::get();
	}

	/**
	 * Forget the registration.
	 */
	public static function forget(): void {
		delete_option( self::OPTION );
	}

	/**
	 * Whether an id and a key can sign requests.
	 *
	 * @param mixed $site_id  The id.
	 * @param mixed $site_key The key.
	 */
	private static function usable( $site_id, $site_key ): bool {
		return is_string( $site_id ) && 1 === preg_match( '/^[A-Za-z0-9_-]{4,64}$/', $site_id ) && is_string( $site_key ) && strlen( $site_key ) >= 32 && strlen( $site_key ) <= 256;
	}
}
