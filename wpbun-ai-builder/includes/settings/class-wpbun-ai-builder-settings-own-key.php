<?php
/**
 * Settings > AI without a WPBun account: the owner's own Claude key, kept on this site (WPBun_AI_Builder_Own_Key).
 *
 * The card says, before the first save, what is sent to WPBun (CONSENT, with a link to WPBun's privacy page).
 * Saving the key is the owner's yes: the site then registers at WPBun once (WPBun_AI_Builder_Free_Site) and the key
 * is stored, encrypted. Nothing is sent to WPBun before that. Routes, under wpbun-ai-builder/v1/settings, each with
 * WPBun_AI_Builder_Settings_Rest::permission:
 *
 *   POST /settings/own-key          {key}: register the site (first time), then store the key
 *   POST /settings/own-key/remove   forget the key
 *   POST /settings/own-key/test     the signed test request ({"v":1,"test":true} to /edit) and what came of it
 *
 * Each answer carries the card's own view (`own_key`, view()), which the screen puts in place of the old one. No
 * answer holds the key; the screen gets its hint only.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The free AI card's view and routes.
 */
final class WPBun_AI_Builder_Settings_Own_Key {

	/**
	 * The routes of the card.
	 */
	const ROUTES = array(
		'/settings/own-key'        => array( array( 'POST', array( __CLASS__, 'save' ) ) ),
		'/settings/own-key/remove' => array( array( 'POST', array( __CLASS__, 'remove' ) ) ),
		'/settings/own-key/test'   => array( array( 'POST', array( __CLASS__, 'test' ) ) ),
	);

	/**
	 * What the card shows. Never the key.
	 */
	public static function view(): array {
		return WPBun_AI_Builder_Own_Key::view() + array(
			'registered'  => null !== WPBun_AI_Builder_Free_Site::get(),
			'can_store'   => WPBun_AI_Builder_Own_Key::can_store(),
			'privacy_url' => WPBun_AI_Builder_Free_Site::PRIVACY_URL,
			'consent'     => self::consent(),
		);
	}

	/**
	 * The sentence shown before the key is saved: what is sent to WPBun, and that WPBun does not keep the key.
	 */
	public static function consent(): string {
		return __( 'Saving your key registers this site with WPBun (its address and name). When you use AI, this site sends WPBun your business details or the page text you ask about, with your Claude key for that one request. WPBun passes them to Anthropic and does not keep your key.', 'wpbun-ai-builder' );
	}

	/**
	 * POST /settings/own-key.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function save( $request ) {
		$key = WPBun_AI_Builder_Settings_Rest::body( $request )['key'] ?? null;
		$key = is_string( $key ) ? trim( $key ) : '';
		if ( '' === $key ) {
			return self::error( 422, __( 'Paste your Claude API key first.', 'wpbun-ai-builder' ), true );
		}
		if ( ! WPBun_AI_Builder_Own_Key::valid( $key ) ) {
			return self::error( 422, __( 'That is not a Claude API key. It starts with sk-ant-. Copy it again from console.anthropic.com.', 'wpbun-ai-builder' ), true );
		}
		if ( ! WPBun_AI_Builder_Own_Key::can_store() ) {
			return self::error( 500, __( 'This server cannot encrypt your key, so it was not saved. Ask your host to turn on the PHP sodium extension.', 'wpbun-ai-builder' ) );
		}
		// Saving is the owner's yes: the first save registers this site at WPBun.
		$site = WPBun_AI_Builder_Free_Site::register();
		if ( is_wp_error( $site ) ) {
			unset( $key );

			return self::error( 502, 'wpbun_busy' === $site->get_error_code() ? __( 'WPBun had too many requests from this server. Your key was not saved. Try again in an hour.', 'wpbun-ai-builder' ) : __( 'WPBun could not be reached, so your key was not saved. Try again in a minute.', 'wpbun-ai-builder' ) );
		}
		$stored = WPBun_AI_Builder_Own_Key::store( $key );
		unset( $key );
		if ( is_wp_error( $stored ) ) {
			return self::error( 500, __( 'Your key could not be saved. Try again.', 'wpbun-ai-builder' ) );
		}

		return self::answer( __( 'Saved. AI on this site now uses your Claude key.', 'wpbun-ai-builder' ) );
	}

	/**
	 * POST /settings/own-key/remove.
	 */
	public static function remove(): WP_REST_Response {
		WPBun_AI_Builder_Own_Key::remove();

		return self::answer( __( 'Your key was removed from this site. AI is off until you add a key again.', 'wpbun-ai-builder' ) );
	}

	/**
	 * POST /settings/own-key/test.
	 */
	public static function test(): WP_REST_Response {
		$test = WPBun_AI_Builder_Wpbun_Client::test();
		$code = $test['code'];
		if ( 'rejected' === $code ) {
			// WPBun does not know this registration any more: the next save registers the site again.
			WPBun_AI_Builder_Free_Site::forget();
		}
		$said = array(
			'connected'   => array( 'success', __( 'Connected. WPBun accepted this site and your key.', 'wpbun-ai-builder' ) ),
			'needs_key'   => array( 'error', __( 'Add your Claude API key first, then test again.', 'wpbun-ai-builder' ) ),
			'key_problem' => array( 'error', __( 'Anthropic did not accept your key. Copy it again from console.anthropic.com and save it.', 'wpbun-ai-builder' ) ),
			'rejected'    => array( 'error', __( 'WPBun did not know this site. Save your key again to register it.', 'wpbun-ai-builder' ) ),
			'timeout'     => array( 'error', __( 'WPBun did not answer in time. Try again in a minute.', 'wpbun-ai-builder' ) ),
			'unreachable' => array( 'error', __( 'WPBun could not be reached. Check that this site can reach the internet, then try again.', 'wpbun-ai-builder' ) ),
		);
		/* translators: %d: HTTP status code. */
		$other = array( 'error', sprintf( __( 'WPBun gave an answer this plugin did not expect (HTTP %d). Try again in a minute.', 'wpbun-ai-builder' ), (int) $test['status'] ) );
		$line  = $said[ $code ] ?? $other;

		return new WP_REST_Response(
			array(
				'ok'      => 'connected' === $code,
				'code'    => $code,
				'tone'    => $line[0],
				'message' => $line[1],
				'own_key' => self::view(),
			),
			200
		);
	}

	/**
	 * A good answer with the card's view.
	 *
	 * @param string $message The sentence.
	 */
	private static function answer( string $message ): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'ok'      => true,
				'message' => $message,
				'own_key' => self::view(),
			),
			200
		);
	}

	/**
	 * An error for the screen, with the key field marked when it is about what was typed.
	 *
	 * @param int    $status  HTTP status.
	 * @param string $message The sentence.
	 * @param bool   $field   True to mark the key field.
	 */
	private static function error( int $status, string $message, bool $field = false ): WP_Error {
		return new WP_Error(
			'wpbun_own_key',
			$message,
			array_filter(
				array(
					'status' => $status,
					'fields' => $field ? array( 'own_key' => $message ) : null,
				)
			)
		);
	}
}
