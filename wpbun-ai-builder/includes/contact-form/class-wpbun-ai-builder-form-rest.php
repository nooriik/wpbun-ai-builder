<?php
/**
 * The two ways a contact form comes in, and what the page it came from is told:
 *   - `POST /wp-json/wpbun-ai-builder/v1/contact-form`: the form's script sends it with fetch and shows the answer
 *     in place (JSON: `ok`, `message`, `errors` field => sentence, `token` when a new one is needed);
 *   - `POST /wp-admin/admin-post.php` with `action=wpbun_contact_form`: the same form without JavaScript. The
 *     visitor is sent back to the page with `?wpbun_form=<id>`, and the form draws the success, or the errors with
 *     what was typed (kept 10 minutes in a transient).
 *
 * The callbacks of the routes are the methods of the door, WPBun_AI_Builder_Contact_Form_Send, as before.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The routes of the contact form and their answers.
 */
final class WPBun_AI_Builder_Form_Rest {

	/**
	 * The transient that keeps the answer for a form sent without JavaScript, before its random key.
	 */
	const BACK = 'wpbun_cf_back_';

	/**
	 * The REST routes: send, a new token (the script asks for one when the page was cached long ago), and the
	 * switches of a form saved from the preview.
	 */
	public static function routes(): void {
		$rest = WPBun_AI_Builder_Contact_Form_Above::rest();
		$door = 'WPBun_AI_Builder_Contact_Form_Send';
		register_rest_route(
			$rest::ROUTE_NAMESPACE,
			'/contact-form',
			array(
				'methods'             => 'POST',
				'callback'            => array( $door, 'rest' ),
				// A contact form is for everyone: the token, the spam checks and the limit per address guard it.
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			$rest::ROUTE_NAMESPACE,
			'/contact-form/token',
			array(
				'methods'             => 'GET',
				'callback'            => array( $door, 'fresh_token' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'form' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
		register_rest_route(
			$rest::ROUTE_NAMESPACE,
			'/contact-form/settings',
			array(
				'methods'             => 'POST',
				'callback'            => array( $door, 'save_switches' ),
				'permission_callback' => static function () {
					return current_user_can( 'edit_pages' ) || current_user_can( 'edit_posts' );
				},
			)
		);
	}

	/**
	 * A new token for a form whose page was drawn long ago.
	 *
	 * @param WP_REST_Request $request The request.
	 */
	public static function fresh_token( $request ) {
		$form = WPBun_AI_Builder_Contact_Form_Check::form_id( (string) $request->get_param( 'form' ) );
		$out  = new WP_REST_Response( array( 'token' => WPBun_AI_Builder_Contact_Form_Check::token( WPBun_AI_Builder_Form_Submission::secret(), $form, time() ) ) );
		$out->header( 'Cache-Control', 'no-store' );

		return $out;
	}

	/**
	 * The form sent by the script.
	 *
	 * @param WP_REST_Request $request The request.
	 */
	public static function rest( $request ) {
		$raw    = $request->get_body_params();
		$raw    = is_array( $raw ) && array() !== $raw ? $raw : (array) $request->get_json_params();
		$result = WPBun_AI_Builder_Form_Submission::handle( $raw );
		$status = $result['ok'] ? 200 : ( 'rate' === $result['problem'] ? 429 : 400 );
		$body   = array(
			'ok'      => $result['ok'],
			'message' => $result['message'],
			'errors'  => (object) $result['errors'],
		);
		if ( '' !== $result['token'] ) {
			$body['token'] = $result['token'];
		}
		$out = new WP_REST_Response( $body, $status );
		$out->header( 'Cache-Control', 'no-store' );

		return $out;
	}

	/**
	 * The form sent without JavaScript: handle it, keep the answer for the page, go back to the page.
	 */
	public static function post(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- A public form: the signed form token is checked in WPBun_AI_Builder_Form_Submission::handle().
		$raw    = wp_unslash( $_POST );
		$raw    = is_array( $raw ) ? $raw : array();
		$result = WPBun_AI_Builder_Form_Submission::handle( $raw );
		$back   = is_string( $raw['_wpbun_back'] ?? null ) ? wp_validate_redirect( $raw['_wpbun_back'], home_url( '/' ) ) : home_url( '/' );
		$anchor = '';
		if ( false !== strpos( $back, '#' ) ) {
			$anchor = substr( $back, strpos( $back, '#' ) );
			$back   = substr( $back, 0, strpos( $back, '#' ) );
		}
		$key = strtolower( wp_generate_password( 20, false, false ) );
		set_transient(
			self::BACK . $key,
			array(
				'form'    => $result['form'],
				'sent'    => $result['ok'],
				'problem' => $result['ok'] ? '' : $result['problem'],
				'errors'  => $result['errors'],
				'values'  => $result['ok'] ? array() : $result['values'],
			),
			10 * MINUTE_IN_SECONDS
		);
		wp_safe_redirect( add_query_arg( WPBun_AI_Builder_Contact_Form_Send::RETURN_ARG, $key, $back ) . ( 1 === preg_match( '/^#[A-Za-z0-9_-]{1,60}$/', $anchor ) ? $anchor : '' ), 303 );
		exit;
	}

	/**
	 * What a form sent without JavaScript left for the page it came back to, when it is this form.
	 *
	 * @param string $form The form's id.
	 */
	public static function returned( string $form ): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only: a random key to a short-lived answer.
		$key = isset( $_GET[ WPBun_AI_Builder_Contact_Form_Send::RETURN_ARG ] ) ? sanitize_key( wp_unslash( $_GET[ WPBun_AI_Builder_Contact_Form_Send::RETURN_ARG ] ) ) : '';
		if ( 1 !== preg_match( '/^[a-z0-9]{20}$/', $key ) ) {
			return array();
		}
		$back = get_transient( self::BACK . $key );
		if ( ! is_array( $back ) || ( $back['form'] ?? '' ) !== $form ) {
			return array();
		}
		if ( ! headers_sent() ) {
			nocache_headers();
		}

		return $back;
	}
}
