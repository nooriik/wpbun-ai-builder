<?php
/**
 * The plugin's requests for files and lists of WPBun (the template catalogue, a template's package). One place, so
 * every request goes out the same way: the plugin's own user agent and nothing of this site (WordPress's user agent
 * names the site's address), no cookies, and never more read than the caller allows.
 *
 * Tests put a function in its place with use_seam(); get() then asks that function and no request leaves.
 * The signed requests of Edit with AI are not here: WPBun_AI_Builder_WPBun_Client posts those.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * GET requests.
 */
final class WPBun_AI_Builder_Http {

	/**
	 * The function asked in place of a request, for tests: fn( string $url, int $max_bytes, int $timeout ): array
	 * {code, body, error}.
	 *
	 * @var callable|null
	 */
	private static $seam = null;

	/**
	 * Use another function for get() (tests). Null for real requests.
	 *
	 * @param callable|null $seam The function.
	 */
	public static function use_seam( $seam ): void {
		self::$seam = $seam;
	}

	/**
	 * The user agent of every request: the plugin and its version.
	 */
	public static function agent(): string {
		return 'WPBun-AI-Builder/' . WPBUN_AI_BUILDER_VERSION;
	}

	/**
	 * One GET that follows no redirect.
	 *
	 * @param string $url       The address.
	 * @param int    $max_bytes The most bytes read.
	 * @param int    $timeout   Seconds.
	 * @return array code, body, error ('' when an answer came).
	 */
	public static function get( string $url, int $max_bytes, int $timeout ): array {
		if ( null !== self::$seam ) {
			$out = call_user_func( self::$seam, $url, $max_bytes, $timeout );

			return array(
				'code'  => (int) ( $out['code'] ?? 0 ),
				'body'  => substr( (string) ( $out['body'] ?? '' ), 0, $max_bytes + 1 ),
				'error' => (string) ( $out['error'] ?? '' ),
			);
		}
		$answer = self::send( $url, $max_bytes + 1, $timeout, 0, 'application/json, application/zip' );
		if ( is_wp_error( $answer ) ) {
			return array(
				'code'  => 0,
				'body'  => '',
				'error' => $answer->get_error_message(),
			);
		}

		return array(
			'code'  => (int) wp_remote_retrieve_response_code( $answer ),
			'body'  => (string) wp_remote_retrieve_body( $answer ),
			'error' => '',
		);
	}

	/**
	 * One GET as WordPress answers it. The seam of the tests is not asked.
	 *
	 * @param string $url       The address.
	 * @param int    $limit     The most bytes read.
	 * @param int    $timeout   Seconds.
	 * @param int    $redirects How many redirects to follow.
	 * @param string $accept    The Accept header.
	 * @return array|WP_Error What wp_remote_get() answered.
	 */
	public static function send( string $url, int $limit, int $timeout, int $redirects, string $accept ) {
		return wp_remote_get(
			$url,
			array(
				'timeout'             => $timeout,
				'redirection'         => $redirects,
				'user-agent'          => self::agent(),
				'headers'             => array( 'Accept' => $accept ),
				'cookies'             => array(),
				'limit_response_size' => $limit,
			)
		);
	}
}
