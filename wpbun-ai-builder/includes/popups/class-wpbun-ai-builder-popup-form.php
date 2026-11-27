<?php
/**
 * The contact form of a ready-made popup (estimate, newsletter): the block's attributes from set_popup's `texts`.
 *
 *   fields        the fields after the name: email, phone, place, topic, message, consent ("phone, consent")
 *   required      which of them must be filled ("phone"); a consent box is always required
 *   choices       the topics a visitor picks from, comma or line separated ("Painting, Roofing")
 *   consent       the words beside the consent box
 *   placeholders  hints inside the empty fields: "email: you@example.com; message: What needs doing?"
 *   recipient     where this form's messages go, instead of the site's address
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The form of a ready-made popup.
 */
final class WPBun_AI_Builder_Popup_Form {

	/**
	 * The fields a popup form may show besides the name: field => the end of its attribute names.
	 */
	const FIELDS = array(
		'email'   => 'Email',
		'phone'   => 'Phone',
		'place'   => 'Place',
		'topic'   => 'Topic',
		'message' => 'Message',
		'consent' => 'Consent',
	);

	/**
	 * The fields that take a hint (the contact form's PLACEHOLDERS; this folder sits below the form's and does not
	 * name it).
	 */
	const HINTS = array( 'name', 'email', 'phone', 'place', 'topic', 'message' );

	/**
	 * The block's attributes for a design's form.
	 *
	 * @param string $design The design: estimate or newsletter.
	 * @param array  $words  Its words.
	 * @return array|WP_Error
	 */
	public static function attrs( string $design, array $words ) {
		$attrs = array( 'submitLabel' => (string) ( $words['button'] ?? '' ) ) + self::switches( $design, $words );
		$extra = self::extras( $words );
		if ( is_wp_error( $extra ) ) {
			return $extra;
		}
		if ( ! empty( $extra['topics'] ) && ! $attrs['showTopic'] ) {
			$attrs['showTopic'] = true;
		}

		return $attrs + $extra;
	}

	/**
	 * Which fields show and which are required: the design's own (an estimate asks for email, phone and a
	 * message, a newsletter only for an email), or texts.fields and texts.required.
	 *
	 * @param string $design The design.
	 * @param array  $words  Its words.
	 */
	private static function switches( string $design, array $words ): array {
		$own   = 'newsletter' === $design ? 'email' : 'email, phone, message';
		$show  = self::list( (string) ( $words['fields'] ?? $own ) );
		$need  = self::list( (string) ( $words['required'] ?? ( 'newsletter' === $design ? 'email' : '' ) ) );
		$attrs = array();
		foreach ( self::FIELDS as $field => $name ) {
			$attrs[ 'show' . $name ] = in_array( $field, $show, true );
			if ( ! in_array( $field, array( 'message', 'consent' ), true ) && $attrs[ 'show' . $name ] && in_array( $field, $need, true ) ) {
				$attrs[ 'require' . $name ] = true;
			}
		}

		return $attrs;
	}

	/**
	 * The topics, the consent words, the placeholders and the recipient, each only when given.
	 *
	 * @param array $words The design's words.
	 * @return array|WP_Error
	 */
	private static function extras( array $words ) {
		$out     = array();
		$choices = array_values( array_filter( array_map( 'trim', preg_split( '/[,\n]+/', (string) ( $words['choices'] ?? '' ) ) ?: array() ), 'strlen' ) );
		if ( array() !== $choices ) {
			$out['topics'] = implode( "\n", array_slice( $choices, 0, 12 ) );
		}
		if ( '' !== (string) ( $words['consent'] ?? '' ) ) {
			$out['consentLabel'] = (string) $words['consent'];
		}
		$recipient = trim( (string) ( $words['recipient'] ?? '' ) );
		if ( '' !== $recipient ) {
			$out['recipient'] = strtolower( $recipient );
			if ( strlen( $recipient ) > 200 || ! is_email( $recipient ) ) {
				return new WP_Error( 'wpbun_bad_popup', 'texts.recipient is an email address like office@example.com; leave it out to send to the site\'s address.' );
			}
		}
		$hints = self::placeholders( (string) ( $words['placeholders'] ?? '' ) );

		return is_wp_error( $hints ) ? $hints : $out + $hints;
	}

	/**
	 * "email: you@example.com; message: What needs doing?" as the attributes `emailPlaceholder`...
	 *
	 * @param string $text What was given.
	 * @return array|WP_Error
	 */
	private static function placeholders( string $text ) {
		$out = array();
		foreach ( array_filter( array_map( 'trim', explode( ';', $text ) ), 'strlen' ) as $pair ) {
			$parts = array_map( 'trim', explode( ':', $pair, 2 ) );
			$field = strtolower( $parts[0] );
			if ( 2 !== count( $parts ) || ! in_array( $field, self::HINTS, true ) ) {
				return new WP_Error( 'wpbun_bad_popup', 'texts.placeholders is "field: hint; field: hint" with fields from ' . implode( ', ', self::HINTS ) . '.' );
			}
			$out[ $field . 'Placeholder' ] = $parts[1];
		}

		return $out;
	}

	/**
	 * "phone, Email" as array( 'phone', 'email' ).
	 *
	 * @param string $text The list.
	 * @return string[]
	 */
	private static function list( string $text ): array {
		return array_map( 'trim', explode( ',', strtolower( $text ) ) );
	}
}
