<?php
/**
 * The rules of the contact form (round 8, docs/wordpress-builder/round-8-contact-form.md): which fields a form asks
 * for, the signed form token, the spam checks and the check of what a visitor sent (field by field in
 * WPBun_AI_Builder_Form_Field_Checks). No WordPress call outside `__()`, `sanitize_text_field()` and
 * `sanitize_textarea_field()`, so wordpress/tests/contact-form.php runs it as plain PHP.
 *
 * Spam protection, with no outside service:
 *   - a honeypot field (`website_url`) people never see or reach with the keyboard; a form that fills it is answered
 *     like a person (success) and nothing is stored or sent;
 *   - a minimum fill time: a form sent under MIN_SECONDS after its token was issued, or with a script-measured time
 *     under that, is asked to wait and send again;
 *   - a signed token (HMAC-SHA256 with the site's salt) that names the form and when it was issued, good for
 *     TOKEN_LIFE seconds; a changed or expired token is refused and the answer carries a new one;
 *   - at most MAX_LINKS links in the message;
 *   - a per-address limit (WPBun_AI_Builder_Contact_Form_Send::RATE).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Contact form rules.
 */
final class WPBun_AI_Builder_Contact_Form_Check {

	/**
	 * Seconds a person needs at least between the form being ready and sending it.
	 */
	const MIN_SECONDS = 3;

	/**
	 * Seconds a form token is good for.
	 */
	const TOKEN_LIFE = 43200;

	/**
	 * Links a message may hold.
	 */
	const MAX_LINKS = 2;

	/**
	 * The fewest characters of a message.
	 */
	const MIN_MESSAGE = 10;

	/**
	 * The most characters of each field.
	 */
	const LIMITS = array(
		'name'    => 120,
		'email'   => 190,
		'phone'   => 40,
		'topic'   => 120,
		'place'   => 100,
		'message' => 5000,
		'consent' => 3,
	);

	/**
	 * The name of the honeypot field.
	 */
	const HONEYPOT = 'website_url';

	/**
	 * Which fields a form shows and which it requires, from the block's attributes. Name and message are always
	 * shown and always required. Email and phone: a field that shows alone is required; when both show, one of
	 * them is enough unless the owner made one required. The topic shows only when there are topics to pick from.
	 *
	 * @param array $attrs  The block's attributes.
	 * @param int   $topics How many topics there are to pick from.
	 * @return array field => array( show, required ), plus `either` (true when email or phone is enough).
	 */
	public static function fields( array $attrs, int $topics = 0 ): array {
		$flag  = static function ( string $name, bool $default ) use ( $attrs ): bool {
			return isset( $attrs[ $name ] ) && is_bool( $attrs[ $name ] ) ? $attrs[ $name ] : $default;
		};
		$email = $flag( 'showEmail', true );
		$phone = $flag( 'showPhone', false );
		if ( ! $email && ! $phone ) {
			// A form nobody can be answered from is never drawn: email comes back.
			$email = true;
		}
		$need_email = $email && ( ! $phone || $flag( 'requireEmail', false ) );
		$need_phone = $phone && ( ! $email || $flag( 'requirePhone', false ) );
		$topic      = $flag( 'showTopic', false ) && $topics > 0;
		$place      = $flag( 'showPlace', false );

		return array(
			'name'    => array( true, true ),
			'email'   => array( $email, $need_email ),
			'phone'   => array( $phone, $need_phone ),
			'place'   => array( $place, $place && $flag( 'requirePlace', false ) ),
			'topic'   => array( $topic, $topic && $flag( 'requireTopic', false ) ),
			'message' => array( $flag( 'showMessage', true ), $flag( 'showMessage', true ) ),
			'consent' => array( $flag( 'showConsent', false ), $flag( 'showConsent', false ) ),
			'either'  => $email && $phone && ! $need_email && ! $need_phone,
		);
	}

	/**
	 * A form token: `v1.<issued>.<form>.<signature>`.
	 *
	 * @param string $secret The site's secret for forms.
	 * @param string $form   Which form: `<post id>-<fingerprint of its settings>`.
	 * @param int    $now    The time.
	 */
	public static function token( string $secret, string $form, int $now ): string {
		$form = self::form_id( $form );

		return 'v1.' . $now . '.' . $form . '.' . self::sign( $secret, $now . '.' . $form );
	}

	/**
	 * Read a token back.
	 *
	 * @param string $secret The site's secret for forms.
	 * @param mixed  $token  What came back.
	 * @param int    $now    The time.
	 * @return array `ok`, `form`, `issued`, `problem` ('' or `bad` or `expired`).
	 */
	public static function read_token( string $secret, $token, int $now ): array {
		$bad = array(
			'ok'      => false,
			'form'    => '',
			'issued'  => 0,
			'problem' => 'bad',
		);
		if ( ! is_string( $token ) || strlen( $token ) > 200 || 1 !== preg_match( '/^v1\.(\d{9,11})\.([0-9]{1,12}-[a-f0-9]{1,16})\.([a-f0-9]{32})$/', $token, $m ) ) {
			return $bad;
		}
		if ( ! hash_equals( self::sign( $secret, $m[1] . '.' . $m[2] ), $m[3] ) ) {
			return $bad;
		}
		$issued = (int) $m[1];
		if ( $issued > $now + 60 ) {
			return $bad;
		}

		return array(
			'ok'      => $now - $issued <= self::TOKEN_LIFE,
			'form'    => $m[2],
			'issued'  => $issued,
			'problem' => $now - $issued <= self::TOKEN_LIFE ? '' : 'expired',
		);
	}

	/**
	 * A form id as a token holds it: digits, a hyphen and a short fingerprint.
	 *
	 * @param string $form The form id.
	 */
	public static function form_id( string $form ): string {
		return 1 === preg_match( '/^[0-9]{1,12}-[a-f0-9]{1,16}$/', $form ) ? $form : '0-0';
	}

	/**
	 * The signature of a token.
	 *
	 * @param string $secret The secret.
	 * @param string $data   What is signed.
	 */
	private static function sign( string $secret, string $data ): string {
		return substr( hash_hmac( 'sha256', 'wpbun-contact-form|' . $data, $secret ), 0, 32 );
	}

	/**
	 * How many links a text holds: addresses that start with http://, https:// or www.
	 *
	 * @param string $text The text.
	 */
	public static function links( string $text ): int {
		return (int) preg_match_all( '#(https?://|www\.)#i', $text );
	}

	/**
	 * One line of text: no tags, no line breaks, no control characters, cut to its limit.
	 *
	 * @param mixed $value What came in.
	 */
	public static function line( $value ): string {
		$value = is_string( $value ) ? $value : '';
		$value = (string) preg_replace( '/[\x00-\x1F\x7F]+/u', ' ', $value );

		return trim( sanitize_text_field( $value ) );
	}

	/**
	 * A message: no tags, line breaks kept, at most two empty lines in a row.
	 *
	 * @param mixed $value What came in.
	 */
	public static function text( $value ): string {
		$value = is_string( $value ) ? str_replace( array( "\r\n", "\r" ), "\n", $value ) : '';
		$value = (string) preg_replace( '/[\x00-\x08\x0B-\x1F\x7F]+/u', '', $value );
		$value = sanitize_textarea_field( $value );

		return trim( (string) preg_replace( "/\n{3,}/", "\n\n", $value ) );
	}

	/**
	 * Check what a visitor sent.
	 *
	 * @param array    $raw    The posted fields, unslashed.
	 * @param array    $fields What fields() said for this form.
	 * @param string[] $topics The topics a visitor may pick.
	 * @param array    $token  What read_token() said.
	 * @param int      $now    The time.
	 * @return array `spam` (true: answer like a success, keep nothing), `problem` ('' or `bad`, `expired`, `fast`),
	 *               `errors` (field => sentence), `values` (the clean values of the fields the form shows).
	 */
	public static function check( array $raw, array $fields, array $topics, array $token, int $now ): array {
		$out = array(
			'spam'    => false,
			'problem' => '',
			'errors'  => array(),
			'values'  => array(),
		);

		// The honeypot first: a bot learns nothing from the answer.
		$trap = $raw[ self::HONEYPOT ] ?? '';
		if ( ! is_string( $trap ) || '' !== trim( $trap ) ) {
			$out['spam'] = true;

			return $out;
		}
		if ( ! $token['ok'] ) {
			$out['problem'] = 'expired' === $token['problem'] ? 'expired' : 'bad';

			return $out;
		}
		$elapsed = $raw['_elapsed'] ?? '';
		$elapsed = is_string( $elapsed ) && 1 === preg_match( '/^\d{1,10}$/', $elapsed ) ? (int) $elapsed : null;
		if ( $now - (int) $token['issued'] < self::MIN_SECONDS || ( null !== $elapsed && $elapsed < self::MIN_SECONDS * 1000 ) ) {
			$out['problem'] = 'fast';

			return $out;
		}

		$found         = WPBun_AI_Builder_Form_Field_Checks::all( $raw, $fields, $topics );
		$out['values'] = $found['values'];
		$out['errors'] = $found['errors'];

		return $out;
	}

	/**
	 * What a required field left empty says (the same words in the browser and on the server).
	 *
	 * @param string $field The field.
	 */
	public static function required( string $field ): string {
		switch ( $field ) {
			case 'name':
				return __( 'Enter your name.', 'wpbun-ai-builder' );
			case 'email':
				return __( 'Enter your email address, so we can reply.', 'wpbun-ai-builder' );
			case 'phone':
				return __( 'Enter your phone number, so we can call you back.', 'wpbun-ai-builder' );
			case 'place':
				return __( 'Enter your postcode or town.', 'wpbun-ai-builder' );
			case 'topic':
				return __( 'Pick what you need help with.', 'wpbun-ai-builder' );
			case 'consent':
				return __( 'Tick the box to agree, then send the form.', 'wpbun-ai-builder' );
			default:
				return __( 'Write your message.', 'wpbun-ai-builder' );
		}
	}

	/**
	 * The sentence for a problem with the whole form.
	 *
	 * @param string $problem `bad`, `expired`, `fast` or `rate`.
	 */
	public static function problem( string $problem ): string {
		switch ( $problem ) {
			case 'expired':
				return __( 'This form was open for a long time, so it was refreshed. Send it again.', 'wpbun-ai-builder' );
			case 'fast':
				return __( 'That was very quick. Wait a few seconds, then send it again.', 'wpbun-ai-builder' );
			case 'rate':
				return __( 'You have sent several messages in a short time. Wait an hour before you send another, or call or email us directly.', 'wpbun-ai-builder' );
			case 'fields':
				return __( 'Some details need a look. Check the fields marked below, then send it again.', 'wpbun-ai-builder' );
			default:
				return __( 'This form could not be checked. Reload the page and send it again.', 'wpbun-ai-builder' );
		}
	}
}
