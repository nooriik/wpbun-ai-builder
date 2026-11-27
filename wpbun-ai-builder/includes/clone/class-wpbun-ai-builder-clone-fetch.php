<?php
/**
 * Round 11, the site clone: one guarded GET of the owner's website. Every address is checked by
 * WPBun_AI_Builder_Clone_Guard before it is asked, a redirect is followed by hand (each hop checked again, five at
 * most), the request goes to the address that was checked (so a name cannot change its answer in between), and
 * never more is read than the caller allows, in no more time than it allows. The request names the plugin, sends no
 * cookie and nothing of this site.
 *
 * Tests put a function in its place with use_seam(); no request leaves then.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Guarded requests to the source of a clone.
 */
final class WPBun_AI_Builder_Clone_Fetch {

	const REDIRECTS = 5;

	/**
	 * The function asked in place of a request, for tests: fn( string $url ): array {code, body, type, location}, or {unreachable: true} for a website that does not answer.
	 *
	 * @var callable|null
	 */
	private static $seam = null;

	/**
	 * The host, port and address the next request is pinned to.
	 *
	 * @var array|null
	 */
	private static $pin = null;

	/**
	 * Use another function for the requests (tests). Null for real requests.
	 *
	 * @param callable|null $seam The function.
	 */
	public static function use_seam( $seam ): void {
		self::$seam = $seam;
	}

	/**
	 * Get an address.
	 *
	 * @param string $url     The address.
	 * @param int    $bytes   The most bytes of the body.
	 * @param int    $seconds The most seconds, redirects included.
	 * @return array|WP_Error `url` (where the answer came from), `body`, `type` (the content type, lower case, no parameters).
	 */
	public static function get( string $url, int $bytes, int $seconds ) {
		$until = microtime( true ) + $seconds;
		for ( $hop = 0; $hop <= self::REDIRECTS; $hop++ ) {
			$checked = WPBun_AI_Builder_Clone_Guard::check( $url );
			if ( is_wp_error( $checked ) ) {
				return $checked;
			}
			$left = (int) ceil( $until - microtime( true ) );
			if ( $left < 1 ) {
				break;
			}
			$got = self::once( $url, $checked, $bytes, $left );
			if ( is_wp_error( $got ) ) {
				return $got;
			}
			if ( $got['code'] >= 300 && $got['code'] < 400 && '' !== $got['location'] ) {
				$url = self::join( $url, $got['location'] );
				continue;
			}
			if ( 200 !== $got['code'] ) {
				/* translators: %s: HTTP status code. */
				return new WP_Error( 'wpbun_clone_status', sprintf( __( 'The website answered with an error (%s) for this page.', 'wpbun-ai-builder' ), (string) $got['code'] ) );
			}
			if ( strlen( $got['body'] ) > $bytes ) {
				return new WP_Error( 'wpbun_clone_large', __( 'This file of the website is too large to read.', 'wpbun-ai-builder' ) );
			}

			return array(
				'url'  => $url,
				'body' => $got['body'],
				'type' => strtolower( trim( (string) strtok( $got['type'], ';' ) ) ),
			);
		}

		return new WP_Error( 'wpbun_clone_slow', __( 'The website took too long to answer, or sent this page around in a circle. Try again.', 'wpbun-ai-builder' ) );
	}

	/**
	 * One request, no redirect followed.
	 *
	 * @param string $url     The address.
	 * @param array  $checked What the guard answered for it.
	 * @param int    $bytes   The most bytes read.
	 * @param int    $seconds Seconds.
	 * @return array|WP_Error code, body, type, location.
	 */
	private static function once( string $url, array $checked, int $bytes, int $seconds ) {
		if ( null !== self::$seam ) {
			$out = (array) call_user_func( self::$seam, $url );
			if ( ! empty( $out['unreachable'] ) ) {
				return new WP_Error( 'wpbun_clone_unreachable', __( 'The website did not answer. Check the address, then try again.', 'wpbun-ai-builder' ) );
			}

			return array(
				'code'     => (int) ( $out['code'] ?? 0 ),
				'body'     => (string) ( $out['body'] ?? '' ),
				'type'     => (string) ( $out['type'] ?? '' ),
				'location' => (string) ( $out['location'] ?? '' ),
			);
		}
		self::$pin = '' !== $checked['ip'] ? $checked : null;
		add_action( 'http_api_curl', array( __CLASS__, 'pin' ), 10, 1 );
		$answer = wp_remote_get(
			$url,
			array(
				'timeout'             => max( 1, min( 30, $seconds ) ),
				'redirection'         => 0,
				'limit_response_size' => $bytes + 1,
				'user-agent'          => 'Mozilla/5.0 (compatible; WPBun-AI-Builder/' . WPBUN_AI_BUILDER_VERSION . ')',
				'cookies'             => array(),
				'headers'             => array( 'Accept' => 'text/html,application/xhtml+xml,text/css,image/*,font/*,*/*;q=0.5' ),
				// A let-through test host is on this computer; every other address was checked to be public.
				'reject_unsafe_urls'  => '' !== $checked['ip'],
				'sslverify'           => true,
			)
		);
		remove_action( 'http_api_curl', array( __CLASS__, 'pin' ), 10 );
		self::$pin = null;
		if ( is_wp_error( $answer ) ) {
			return new WP_Error( 'wpbun_clone_unreachable', __( 'The website did not answer. Check the address, then try again.', 'wpbun-ai-builder' ) );
		}

		return array(
			'code'     => (int) wp_remote_retrieve_response_code( $answer ),
			'body'     => (string) wp_remote_retrieve_body( $answer ),
			'type'     => (string) wp_remote_retrieve_header( $answer, 'content-type' ),
			'location' => (string) wp_remote_retrieve_header( $answer, 'location' ),
		);
	}

	/**
	 * Send the request to the address the guard checked, whatever the name answers a moment later.
	 *
	 * @param resource|object $handle The cURL handle.
	 */
	public static function pin( $handle ): void {
		if ( null !== self::$pin && defined( 'CURLOPT_RESOLVE' ) ) {
			$ip = false !== strpos( self::$pin['ip'], ':' ) ? '[' . self::$pin['ip'] . ']' : self::$pin['ip'];
			curl_setopt( $handle, CURLOPT_RESOLVE, array( self::$pin['host'] . ':' . self::$pin['port'] . ':' . $ip ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_setopt -- WordPress's own handle, on its hook.
			if ( defined( 'CURLOPT_PROTOCOLS' ) ) {
				curl_setopt( $handle, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS ); // phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_setopt
			}
		}
	}

	/**
	 * An address written on a page, as a whole address: relative to the page it stands on.
	 *
	 * @param string $base The page's address.
	 * @param string $href What is written.
	 * @return string The address, or '' when it is not an http(s) address.
	 */
	public static function join( string $base, string $href ): string {
		$href = trim( $href );
		if ( '' === $href || 1 === preg_match( '/^(data|javascript|vbscript|blob|file|about|mailto|tel):/i', $href ) || '#' === $href[0] ) {
			return '';
		}
		if ( 1 === preg_match( '#^https?://#i', $href ) ) {
			return $href;
		}
		$at = wp_parse_url( $base );
		if ( ! is_array( $at ) || empty( $at['host'] ) || 1 === preg_match( '/^[a-z][a-z0-9+.-]*:/i', $href ) ) {
			return '';
		}
		$origin = strtolower( (string) ( $at['scheme'] ?? 'https' ) ) . '://' . $at['host'] . ( isset( $at['port'] ) ? ':' . $at['port'] : '' );
		if ( 0 === strpos( $href, '//' ) ) {
			return strtolower( (string) ( $at['scheme'] ?? 'https' ) ) . ':' . $href;
		}
		if ( '/' === $href[0] ) {
			return $origin . $href;
		}
		if ( '?' === $href[0] ) {
			return $origin . (string) ( $at['path'] ?? '/' ) . $href;
		}
		$folder = (string) preg_replace( '#/[^/]*$#', '/', (string) ( $at['path'] ?? '/' ) );
		$path   = array();
		$rest   = (string) strtok( $href, '?#' );
		$tail   = substr( $href, strlen( $rest ) );
		foreach ( explode( '/', $folder . $rest ) as $i => $bit ) {
			if ( '..' === $bit ) {
				if ( count( $path ) > 1 ) {
					array_pop( $path );
				}
			} elseif ( '.' !== $bit ) {
				$path[] = $bit;
			}
		}

		return $origin . implode( '/', $path ) . ( false === strpos( $tail, '#' ) ? $tail : (string) strtok( $tail, '#' ) );
	}
}
