<?php
/**
 * The one place this plugin calls out: a signed request from this site's PHP to WPBun, for "Edit with AI".
 *
 * The plugin holds no model key and calls no model. It sends the customer's message and the page as an outline to
 * WPBun, and WPBun answers with instructions (WPBun_AI_Builder_Protocol2). The browser never talks to WPBun.
 *
 * Where WPBun is and who this site is come from the connection: three constants in wp-config.php, or the option
 * `wpbun_ai_builder_connection` (array with `endpoint`, `site_id`, `site_key`) that the connect step will write.
 *
 *   WPBUN_AI_BUILDER_ENDPOINT   the address of WPBun (default https://app.wpbun.com)
 *   WPBUN_AI_BUILDER_SITE_ID    this site's id at WPBun
 *   WPBUN_AI_BUILDER_SITE_KEY   this site's key: signs every request, never sent
 *
 * Without a WPBun account the free plugin signs with its own registration and sends the owner's Claude key with
 * each AI request (WPBun_AI_Builder_Ai_Transport picks which). Until a site has either, edit() answers `needs_key`
 * (no account) or `not_connected`.
 * Nothing is sent to an address that is not https, except to this computer (127.0.0.1, localhost) for development.
 *
 * WPBun's half of the signature is App\Services\WordPressBuilder\Edit\SiteRequestSignature.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Signed client for WPBun's "Edit with AI" route.
 */
final class WPBun_AI_Builder_Wpbun_Client {

	const OPTION = WPBun_AI_Builder_Options::CONNECTION;

	const ROUTE = '/api/wordpress-builder/v1/edit';

	const CONTEXT = 'wpbun-ai-builder/v1/edit';

	const DEFAULT_ENDPOINT = 'https://app.wpbun.com';

	/**
	 * The setup wizard's copy step (and its "rewrite these texts" mode): its own route and signing context
	 * (docs/wordpress-builder/round-6-ai-build.md).
	 */
	const COPY_ROUTE = '/api/wordpress-builder/v1/copy';

	const COPY_CONTEXT = 'wpbun-ai-builder/v1/copy';

	/**
	 * The site's own Claude key (round 7, kept by the WPBun account's Settings): sent once to WPBun to store, or removed there.
	 * Its own route and signing context. The key is never kept on this site.
	 */
	const KEY_ROUTE = '/api/wordpress-builder/v1/key';

	const KEY_CONTEXT = 'wpbun-ai-builder/v1/key';

	/**
	 * Seconds to wait for the copy of a whole website: one model request and at most one repair.
	 */
	const COPY_TIMEOUT = 170;

	/**
	 * Seconds to wait for WPBun: a turn that builds a page takes the model a while.
	 */
	const TIMEOUT = 150;

	/**
	 * Seconds the "Test connection" button of the Settings screen waits.
	 */
	const TEST_TIMEOUT = 10;

	/**
	 * The connection, or null when this site is not connected to WPBun.
	 *
	 * @return array|null `endpoint`, `site_id`, `site_key`.
	 */
	public static function connection() {
		$stored   = get_option( self::OPTION, array() );
		$stored   = is_array( $stored ) ? $stored : array();
		$endpoint = defined( 'WPBUN_AI_BUILDER_ENDPOINT' ) ? (string) WPBUN_AI_BUILDER_ENDPOINT : (string) ( $stored['endpoint'] ?? self::DEFAULT_ENDPOINT );
		$site_id  = defined( 'WPBUN_AI_BUILDER_SITE_ID' ) ? (string) WPBUN_AI_BUILDER_SITE_ID : (string) ( $stored['site_id'] ?? '' );
		$site_key = defined( 'WPBUN_AI_BUILDER_SITE_KEY' ) ? (string) WPBUN_AI_BUILDER_SITE_KEY : (string) ( $stored['site_key'] ?? '' );
		$endpoint = untrailingslashit( trim( $endpoint ) );
		if ( 1 !== preg_match( '/^[A-Za-z0-9_-]{4,64}$/', $site_id ) || strlen( $site_key ) < 32 || ! self::allowed( $endpoint ) ) {
			return null;
		}
		// An address saved on the Settings screen must be WPBun's own (audit 1): the site key, and the owner's own
		// Claude key, go only there. wp-config.php may name any allowed address.
		if ( ! defined( 'WPBUN_AI_BUILDER_ENDPOINT' ) && ! self::is_wpbun( $endpoint ) ) {
			return null;
		}

		return array(
			'endpoint' => $endpoint,
			'site_id'  => $site_id,
			'site_key' => $site_key,
		);
	}

	/**
	 * Whether this site can ask WPBun's AI: a WPBun account's connection, or the free registration with the owner's
	 * own Claude key (WPBun_AI_Builder_Ai_Transport).
	 */
	public static function ready(): bool {
		return null !== WPBun_AI_Builder_Ai_Transport::get();
	}

	/**
	 * Whether this site's AI runs without a WPBun account (the owner's own key on this site).
	 */
	public static function free(): bool {
		return WPBun_AI_Builder_Ai_Transport::free();
	}

	/**
	 * The error of an AI request that has no route: add the key (no account), or connect the account.
	 */
	private static function no_route(): WP_Error {
		return self::free()
			? new WP_Error( 'wpbun_needs_key', 'Add your Claude API key first.' )
			: new WP_Error( 'wpbun_not_connected', 'This site is not connected to WPBun.' );
	}

	/**
	 * Whether an address is WPBun's own (audit 1): https on the host of DEFAULT_ENDPOINT, or a WPBun running on this
	 * computer (127.0.0.1 or localhost, http or https) for development. Any other host is refused, so a changed
	 * address can never send the site key or the owner's Claude key to someone else.
	 *
	 * @param string $endpoint The address.
	 */
	public static function is_wpbun( string $endpoint ): bool {
		if ( ! self::allowed( $endpoint ) ) {
			return false;
		}
		$host = strtolower( (string) wp_parse_url( $endpoint, PHP_URL_HOST ) );
		$ours = strtolower( (string) wp_parse_url( self::DEFAULT_ENDPOINT, PHP_URL_HOST ) );
		$port = wp_parse_url( $endpoint, PHP_URL_PORT );

		return in_array( $host, array( '127.0.0.1', 'localhost' ), true )
			|| ( $host === $ours && 'https' === strtolower( (string) wp_parse_url( $endpoint, PHP_URL_SCHEME ) ) && ( null === $port || 443 === (int) $port ) );
	}

	/**
	 * Whether an address may be called: https anywhere, plain http only on this computer.
	 *
	 * @param string $endpoint The address.
	 */
	public static function allowed( string $endpoint ): bool {
		$parts = wp_parse_url( $endpoint );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['query'] ) ) {
			return false;
		}
		$scheme = strtolower( (string) ( $parts['scheme'] ?? '' ) );

		return 'https' === $scheme || ( 'http' === $scheme && in_array( $parts['host'], array( '127.0.0.1', 'localhost' ), true ) );
	}

	/**
	 * The signature header for a body.
	 *
	 * @param string $key       The site key.
	 * @param string $site_id   The site id.
	 * @param int    $timestamp Unix seconds.
	 * @param string $body      The exact bytes sent.
	 */
	public static function sign( string $key, string $site_id, int $timestamp, string $body, string $context = self::CONTEXT ): string {
		return 'v1=' . hash_hmac( 'sha256', $context . "\n" . $timestamp . "\n" . $site_id . "\n" . hash( 'sha256', $body ), $key );
	}

	/**
	 * Ask WPBun what to do for one chat message.
	 *
	 * @param array $payload The request (see docs/wordpress-builder/round-4-edit-with-ai.md).
	 * @return array|WP_Error WPBun's answer: `status`, `code`, `reply`, `instructions`, `reads`, `usage`.
	 */
	public static function edit( array $payload ) {
		$connection = WPBun_AI_Builder_Ai_Transport::get();
		if ( null === $connection ) {
			return self::no_route();
		}
		// Round 9: the quality picked for edits in Settings, as a token (`fast`, `balanced`, `best`), never a model id.
		// Automatic sends none, and WPBun decides by the kind of message, as before.
		$settings = WPBun_AI_Builder_Edit_Above::settings();
		$model    = class_exists( $settings ) ? $settings::edit_model() : '';
		if ( '' !== $model ) {
			$payload['model'] = $model;
		}
		$sent = self::send( $connection, $payload, self::TIMEOUT );
		if ( is_wp_error( $sent ) ) {
			// The reason goes to the PHP error log; the screen gets one sentence.
			error_log( 'WPBun AI Builder: WPBun could not be reached (' . $sent->get_error_code() . ')' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log

			return new WP_Error( 'wpbun_unreachable', 'WPBun could not be reached.' );
		}
		$status = (int) wp_remote_retrieve_response_code( $sent );
		$answer = json_decode( (string) wp_remote_retrieve_body( $sent ), true );
		if ( ! is_array( $answer ) || ! is_string( $answer['status'] ?? null ) ) {
			error_log( 'WPBun AI Builder: WPBun answered ' . $status . ' without a usable body' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log

			// WPBun did answer (a 404 or 503 page, say), so this is not "could not be reached": the chat says the fault
			// is at WPBun (Edit_Chat::sentence( 'wpbun_error' )), not the site's internet.
			return new WP_Error( 401 === $status ? 'wpbun_not_connected' : 'wpbun_wpbun_error', 'WPBun gave no usable answer.' );
		}

		return $answer;
	}

	/**
	 * Ask WPBun for the words of a website (mode `build`) or new words for a few texts (mode `rewrite`).
	 *
	 * @param array $payload The request: v, mode, design, brief, and for a rewrite ask and texts.
	 * @return array|WP_Error WPBun's answer (status done) or a WP_Error whose code says why: wpbun_not_connected,
	 *                        wpbun_needs_key, wpbun_unreachable, wpbun_timeout, wpbun_no_credits, wpbun_over_cap, wpbun_disabled,
	 *                        wpbun_failed. The error data holds WPBun's own sentence when it gave one.
	 */
	public static function copy( array $payload ) {
		$connection = WPBun_AI_Builder_Ai_Transport::get();
		if ( null === $connection ) {
			return self::no_route();
		}
		$sent = self::send( $connection, $payload, in_array( $payload['mode'] ?? '', array( 'rewrite', 'logo' ), true ) ? 60 : self::COPY_TIMEOUT, self::COPY_ROUTE, self::COPY_CONTEXT );
		if ( is_wp_error( $sent ) ) {
			$text = $sent->get_error_message();
			error_log( 'WPBun AI Builder: the copy request did not reach WPBun (' . $sent->get_error_code() . ')' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log

			return new WP_Error( false !== stripos( $text, 'timed out' ) || false !== strpos( $text, 'cURL error 28' ) ? 'wpbun_timeout' : 'wpbun_unreachable', 'WPBun could not be reached.' );
		}
		$status = (int) wp_remote_retrieve_response_code( $sent );
		$answer = json_decode( (string) wp_remote_retrieve_body( $sent ), true );
		if ( 200 === $status && is_array( $answer ) && 'done' === ( $answer['status'] ?? '' ) ) {
			return $answer;
		}
		$code  = is_array( $answer ) && is_string( $answer['code'] ?? null ) ? $answer['code'] : '';
		$said  = is_array( $answer ) && is_string( $answer['message'] ?? null ) ? sanitize_text_field( $answer['message'] ) : '';
		$error = 'wpbun_failed';
		if ( 0 === strpos( $code, 'own_key_' ) ) {
			// The site's own Claude key was refused (round 7): WPBun's sentence says so and offers credits.
			$error = 'wpbun_own_key';
		} elseif ( 401 === $status ) {
			$error = 'wpbun_not_connected';
		} elseif ( 402 === $status && 'needs_key' === $code ) {
			// A free site sent no usable key (it was removed, or the salts changed): Settings > AI.
			$error = 'wpbun_needs_key';
		} elseif ( 402 === $status && 'over_cap' === $code ) {
			$error = 'wpbun_over_cap';
		} elseif ( 402 === $status ) {
			$error = 'wpbun_no_credits';
		} elseif ( 503 === $status ) {
			$error = 'wpbun_disabled';
		} elseif ( ! is_array( $answer ) ) {
			$error = 'wpbun_unreachable';
		}
		error_log( 'WPBun AI Builder: the copy request answered ' . $status . ' ' . sanitize_key( $code ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log

		return new WP_Error( $error, 'WPBun did not write the pages.', array( 'message' => $said, 'status' => $status, 'code' => sanitize_key( $code ) ) );
	}

	/**
	 * Ask WPBun whether it knows this site, for the Settings screen. The body is a test that is not a chat message,
	 * so WPBun checks the signature (and the credits) and then refuses it as an incomplete request (422
	 * `bad_request`) without calling a model. The signature is checked first: a wrong key is 401 `not_connected`.
	 *
	 * @return array `code` (connected | no_credits | needs_key | key_problem | not_connected | rejected | timeout |
	 *               unreachable | unexpected),
	 *               `status` (the HTTP status, 0 when there was no answer).
	 */
	public static function test(): array {
		$connection = WPBun_AI_Builder_Ai_Transport::get();
		if ( null === $connection ) {
			return array(
				'code'   => self::free() ? 'needs_key' : 'not_connected',
				'status' => 0,
			);
		}
		$sent = self::send(
			$connection,
			array(
				'v'    => 1,
				'test' => true,
			),
			self::TEST_TIMEOUT
		);
		if ( is_wp_error( $sent ) ) {
			$text = $sent->get_error_message();

			return array(
				'code'   => false !== stripos( $text, 'timed out' ) || false !== stripos( $text, 'timeout' ) || false !== strpos( $text, 'cURL error 28' ) ? 'timeout' : 'unreachable',
				'status' => 0,
			);
		}
		$status = (int) wp_remote_retrieve_response_code( $sent );
		$answer = json_decode( (string) wp_remote_retrieve_body( $sent ), true );
		$code   = is_array( $answer ) && is_string( $answer['code'] ?? null ) ? $answer['code'] : '';
		if ( ( 422 === $status && 'bad_request' === $code ) || ( 200 === $status && is_array( $answer ) ) ) {
			$code = 'connected';
		} elseif ( 402 === $status && 'out_of_credits' === $code ) {
			$code = 'no_credits';
		} elseif ( 402 === $status && 'needs_key' === $code ) {
			$code = 'needs_key';
		} elseif ( 0 === strpos( $code, 'own_key_' ) ) {
			// The owner's own key was refused at Anthropic.
			$code = 'key_problem';
		} elseif ( 401 === $status ) {
			$code = 'rejected';
		} else {
			$code = 'unexpected';
		}

		return array(
			'code'   => $code,
			'status' => $status,
		);
	}

	/**
	 * Store, remove or ask about the site's own Claude key at WPBun (round 7). The key travels in this one request
	 * only, over the signed connection; nothing of it is logged or kept here.
	 *
	 * @param array $payload {v: 1, action: store|remove|status, key?}.
	 * @param int   $timeout Seconds to wait (a store waits for Anthropic's check of the key).
	 * @return array|WP_Error `status` (HTTP) and `body` (WPBun's answer), or why there was no answer.
	 */
	public static function key( array $payload, int $timeout = 30 ) {
		$connection = self::connection();
		if ( null === $connection ) {
			return new WP_Error( 'wpbun_not_connected', 'This site is not connected to WPBun.' );
		}
		$sent = self::send( $connection, $payload, $timeout, self::KEY_ROUTE, self::KEY_CONTEXT );
		if ( is_wp_error( $sent ) ) {
			error_log( 'WPBun AI Builder: the key request did not reach WPBun (' . $sent->get_error_code() . ')' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log

			return new WP_Error( 'wpbun_unreachable', 'WPBun could not be reached.' );
		}
		$answer = json_decode( (string) wp_remote_retrieve_body( $sent ), true );

		return array(
			'status' => (int) wp_remote_retrieve_response_code( $sent ),
			'body'   => is_array( $answer ) ? $answer : array(),
		);
	}

	/**
	 * The one signed request: the payload as JSON, the three headers, no redirects. A free site's route also carries
	 * the owner's Claude key in X-WPBun-Own-Key (never in the signed body, never logged).
	 *
	 * @param array $connection `endpoint`, `site_id`, `site_key`, and `own_key` on a free site.
	 * @param array $payload    The body.
	 * @param int    $timeout    Seconds to wait.
	 * @param string $route      The route (the edit route unless named).
	 * @param string $context    The signing context of that route.
	 * @return array|WP_Error What wp_remote_post() answered.
	 */
	public static function send( array $connection, array $payload, int $timeout, string $route = self::ROUTE, string $context = self::CONTEXT ) {
		$body    = (string) wp_json_encode( $payload );
		$time    = time();
		$headers = array(
			'X-WPBun-Site'      => $connection['site_id'],
			'X-WPBun-Timestamp' => (string) $time,
			'X-WPBun-Signature' => self::sign( $connection['site_key'], $connection['site_id'], $time, $body, $context ),
		);
		if ( '' !== (string) ( $connection['own_key'] ?? '' ) ) {
			$headers['X-WPBun-Own-Key'] = (string) $connection['own_key'];
		}

		return self::post( $connection['endpoint'] . $route, $body, $timeout, $headers );
	}

	/**
	 * The one request of this plugin to WPBun: JSON, no redirects. Signed (send()) or not (the connect code's
	 * exchange of "Connect WPBun account", which is checked by PKCE instead).
	 *
	 * @param string $url     WPBun's address and route.
	 * @param string $body    The JSON body.
	 * @param int    $timeout Seconds to wait.
	 * @param array  $headers More headers.
	 * @return array|WP_Error What wp_remote_post() answered.
	 */
	public static function post( string $url, string $body, int $timeout, array $headers = array() ) {
		return wp_remote_post(
			$url,
			array(
				'timeout'     => $timeout,
				'redirection' => 0,
				'headers'     => array(
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
				) + $headers,
				'body'        => $body,
			)
		);
	}
}
