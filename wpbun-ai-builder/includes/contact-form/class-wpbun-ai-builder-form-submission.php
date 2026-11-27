<?php
/**
 * One contact form that was sent, whichever way it came in: checked (WPBun_AI_Builder_Contact_Form_Check), counted
 * against the visitor's address, stored first (WPBun_AI_Builder_Messages_Store), then emailed
 * (WPBun_AI_Builder_Form_Mailer). When the email fails, the visitor still sees the success: the message is kept.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Check, store and send one form.
 */
final class WPBun_AI_Builder_Form_Submission {

	/**
	 * The site's secret for form tokens.
	 */
	public static function secret(): string {
		return function_exists( 'wp_salt' ) ? wp_salt( 'nonce' ) . '|wpbun-contact-form' : 'wpbun-contact-form';
	}

	/**
	 * Check, store and send one form.
	 *
	 * @param array $raw The posted fields, unslashed.
	 * @return array `ok`, `message`, `errors`, `values`, `problem`, `token` (a new one, or ''), `form`, `stored` (post
	 *               id or 0), `mailed` (bool).
	 */
	public static function handle( array $raw ): array {
		$now    = time();
		$token  = WPBun_AI_Builder_Contact_Form_Check::read_token( self::secret(), $raw['_wpbun_form'] ?? null, $now );
		$form   = $token['form'];
		$set    = WPBun_AI_Builder_Form_Settings::settings( WPBun_AI_Builder_Form_Locator::attrs_for( $form ) );
		$topics = WPBun_AI_Builder_Form_Choices::topics( $set );
		$fields = WPBun_AI_Builder_Contact_Form_Check::fields( $set, count( $topics ) );
		$check  = WPBun_AI_Builder_Contact_Form_Check::check( $raw, $fields, $topics, $token, $now );
		$out    = array(
			'ok'      => false,
			'message' => '',
			'errors'  => array(),
			'values'  => $check['values'],
			'problem' => $check['problem'],
			'token'   => '',
			'form'    => $form,
			'stored'  => 0,
			'mailed'  => false,
			'from'    => self::from( $raw['_wpbun_back'] ?? '' ),
		);
		$stopped = self::stopped( $out, $check, (string) $set['successNote'], $now );
		if ( null !== $stopped ) {
			return $stopped;
		}
		WPBun_AI_Builder_Form_Rate_Limit::add();

		return self::keep( $out, (string) $set['successNote'], (string) $set['recipient'] );
	}

	/**
	 * The answer for a form that goes no further: spam, a problem with the whole form, fields that need a look, or
	 * too many messages from this address. Null when the message is to be kept.
	 *
	 * @param array  $out     The answer so far.
	 * @param array  $check   What the check said.
	 * @param string $success The words shown after sending.
	 * @param int    $now     The time.
	 * @return array|null
	 */
	private static function stopped( array $out, array $check, string $success, int $now ) {
		if ( $check['spam'] ) {
			// Answered like a person, so a bot learns nothing. Counted against its address all the same.
			WPBun_AI_Builder_Form_Rate_Limit::add();
			$out['ok']      = true;
			$out['message'] = $success;

			return $out;
		}
		if ( '' !== $check['problem'] ) {
			$out['message'] = WPBun_AI_Builder_Contact_Form_Check::problem( $check['problem'] );
			if ( in_array( $check['problem'], array( 'expired', 'bad' ), true ) ) {
				$out['token'] = WPBun_AI_Builder_Contact_Form_Check::token( self::secret(), '' === $out['form'] ? '0-0' : $out['form'], $now );
			}

			return $out;
		}
		if ( array() !== $check['errors'] ) {
			$out['problem'] = 'fields';
			$out['errors']  = $check['errors'];
			$out['message'] = WPBun_AI_Builder_Contact_Form_Check::problem( 'fields' );

			return $out;
		}
		if ( WPBun_AI_Builder_Form_Rate_Limit::reached() ) {
			$out['problem'] = 'rate';
			$out['message'] = WPBun_AI_Builder_Contact_Form_Check::problem( 'rate' );

			return $out;
		}

		return null;
	}

	/**
	 * Store the message, email it, and say how that went.
	 *
	 * @param array  $out     The answer so far: `values` and `form` are read.
	 * @param string $success The words shown after sending.
	 * @param string $to      This form's own address for messages, or '' for the site's.
	 */
	private static function keep( array $out, string $success, string $to = '' ): array {
		$post_id       = (int) strtok( $out['form'], '-' );
		$out['stored'] = WPBun_AI_Builder_Messages_Store::store( $out['values'], $post_id, (string) $out['form'], (string) $out['from'] );
		$out['mailed'] = WPBun_AI_Builder_Form_Mailer::mail( $out['values'], $post_id, $out['stored'], $to );
		if ( $out['stored'] > 0 ) {
			WPBun_AI_Builder_Messages_Store::mailed( $out['stored'], $out['mailed'] );
		}
		$out['ok']      = $out['stored'] > 0 || $out['mailed'];
		$out['message'] = $out['ok'] ? $success : __( 'Your message could not be sent. Call or email us directly, or try again later.', 'wpbun-ai-builder' );
		if ( ! $out['ok'] ) {
			$out['problem'] = 'lost';
		}

		return $out;
	}

	/**
	 * The path of the page a form was sent from (the address it goes back to), when it is on this site; else ''.
	 *
	 * @param mixed $back What the form sent.
	 */
	private static function from( $back ): string {
		$back = is_string( $back ) ? $back : '';
		$host = (string) parse_url( home_url(), PHP_URL_HOST ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Also loaded without WordPress in tests.
		$url  = parse_url( $back ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url
		if ( ! is_array( $url ) || ( isset( $url['host'] ) && strtolower( (string) $url['host'] ) !== strtolower( $host ) ) ) {
			return '';
		}

		return substr( sanitize_text_field( (string) ( $url['path'] ?? '/' ) ), 0, 300 );
	}
}
