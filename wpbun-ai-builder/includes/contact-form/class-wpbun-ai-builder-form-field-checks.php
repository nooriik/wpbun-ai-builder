<?php
/**
 * The check of each field a visitor sent with the contact form: cleaned, then held against what the form asks for.
 * One object is one check; it gathers the clean values and, per field, the sentence that says what is wrong. The
 * limits are the constants of WPBun_AI_Builder_Contact_Form_Check, which also cleans a line and a message.
 *
 * Like that class, no WordPress call outside `__()`, `sanitize_text_field()` and `sanitize_textarea_field()`.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The fields of one sent form, checked.
 */
final class WPBun_AI_Builder_Form_Field_Checks {

	/**
	 * The posted fields, unslashed.
	 *
	 * @var array
	 */
	private $raw;

	/**
	 * What WPBun_AI_Builder_Contact_Form_Check::fields() said for this form.
	 *
	 * @var array
	 */
	private $fields;

	/**
	 * The clean values of the fields the form shows.
	 *
	 * @var array
	 */
	private $values = array();

	/**
	 * Field => sentence.
	 *
	 * @var array
	 */
	private $errors = array();

	/**
	 * Check the fields of one form.
	 *
	 * @param array    $raw    The posted fields, unslashed.
	 * @param array    $fields What WPBun_AI_Builder_Contact_Form_Check::fields() said for this form.
	 * @param string[] $topics The topics a visitor may pick.
	 * @return array `values`, `errors`.
	 */
	public static function all( array $raw, array $fields, array $topics ): array {
		$check         = new self();
		$check->raw    = $raw;
		$check->fields = $fields;
		$check->name();
		$check->email();
		$check->phone();
		if ( $fields['either'] && '' === ( $check->values['email'] ?? '' ) && '' === ( $check->values['phone'] ?? '' ) ) {
			$check->errors['email'] = __( 'Enter your email address or your phone number, so we can reply.', 'wpbun-ai-builder' );
		}
		$check->place();
		$check->topic( $topics );
		if ( $fields['message'][0] ) {
			$check->message();
		}
		if ( $fields['consent'][0] ?? false ) {
			$check->consent();
		}

		return array(
			'values' => $check->values,
			'errors' => $check->errors,
		);
	}

	/**
	 * The sentence for a field that is too long.
	 *
	 * @param string $field The field.
	 */
	private static function too_long( string $field ): string {
		/* translators: %d: the most characters. */
		return sprintf( __( 'Keep this under %d characters.', 'wpbun-ai-builder' ), WPBun_AI_Builder_Contact_Form_Check::LIMITS[ $field ] );
	}

	/**
	 * Whether a text is longer than its field may be.
	 *
	 * @param string $field The field.
	 * @param string $text  The text.
	 */
	private static function over( string $field, string $text ): bool {
		return WPBun_AI_Builder_Text::length( $text ) > WPBun_AI_Builder_Contact_Form_Check::LIMITS[ $field ];
	}

	/**
	 * The name: always asked for.
	 */
	private function name(): void {
		$this->values['name'] = WPBun_AI_Builder_Contact_Form_Check::line( $this->raw['name'] ?? '' );
		if ( '' === $this->values['name'] ) {
			$this->errors['name'] = WPBun_AI_Builder_Contact_Form_Check::required( 'name' );
		} elseif ( self::over( 'name', $this->values['name'] ) ) {
			$this->errors['name'] = self::too_long( 'name' );
		}
	}

	/**
	 * The email address, when the form shows it.
	 */
	private function email(): void {
		if ( ! $this->fields['email'][0] ) {
			return;
		}
		$email                 = WPBun_AI_Builder_Contact_Form_Check::line( $this->raw['email'] ?? '' );
		$this->values['email'] = $email;
		if ( '' === $email ) {
			if ( $this->fields['email'][1] ) {
				$this->errors['email'] = WPBun_AI_Builder_Contact_Form_Check::required( 'email' );
			}
		} elseif ( self::over( 'email', $email ) ) {
			$this->errors['email'] = self::too_long( 'email' );
		} elseif ( 1 !== preg_match( '/^[^@\s<>"\',;:()\[\]\\\\]+@[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?(?:\.[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)+$/', $email ) ) {
			$this->errors['email'] = __( 'Enter an email address like name@example.com.', 'wpbun-ai-builder' );
		}
	}

	/**
	 * The phone number, when the form shows it.
	 */
	private function phone(): void {
		if ( ! $this->fields['phone'][0] ) {
			return;
		}
		$phone                 = WPBun_AI_Builder_Contact_Form_Check::line( $this->raw['phone'] ?? '' );
		$this->values['phone'] = $phone;
		if ( '' === $phone ) {
			if ( $this->fields['phone'][1] ) {
				$this->errors['phone'] = WPBun_AI_Builder_Contact_Form_Check::required( 'phone' );
			}
		} elseif ( self::over( 'phone', $phone ) ) {
			$this->errors['phone'] = self::too_long( 'phone' );
		} elseif ( 1 !== preg_match( '/^[0-9+().\/\s-]+$/', $phone ) || (int) preg_match_all( '/\d/', $phone ) < 6 ) {
			$this->errors['phone'] = __( 'Enter a phone number with at least 6 digits.', 'wpbun-ai-builder' );
		}
	}

	/**
	 * The postcode or town, when the form shows it.
	 */
	private function place(): void {
		if ( ! $this->fields['place'][0] ) {
			return;
		}
		$this->values['place'] = WPBun_AI_Builder_Contact_Form_Check::line( $this->raw['place'] ?? '' );
		if ( '' === $this->values['place'] && $this->fields['place'][1] ) {
			$this->errors['place'] = WPBun_AI_Builder_Contact_Form_Check::required( 'place' );
		} elseif ( self::over( 'place', $this->values['place'] ) ) {
			$this->errors['place'] = self::too_long( 'place' );
		}
	}

	/**
	 * What the visitor needs help with, when the form shows it: one of the topics.
	 *
	 * @param string[] $topics The topics a visitor may pick.
	 */
	private function topic( array $topics ): void {
		if ( ! $this->fields['topic'][0] ) {
			return;
		}
		$topic                 = WPBun_AI_Builder_Contact_Form_Check::line( $this->raw['topic'] ?? '' );
		$this->values['topic'] = $topic;
		if ( '' === $topic ) {
			if ( $this->fields['topic'][1] ) {
				$this->errors['topic'] = WPBun_AI_Builder_Contact_Form_Check::required( 'topic' );
			}
		} elseif ( ! in_array( $topic, $topics, true ) ) {
			$this->errors['topic'] = __( 'Pick one of the options.', 'wpbun-ai-builder' );
		}
	}

	/**
	 * The consent box, when the form shows it: it must be ticked. Kept as "yes".
	 */
	private function consent(): void {
		$value = $this->raw['consent'] ?? '';
		if ( in_array( $value, array( '1', 'yes', 'on', 'true' ), true ) ) {
			$this->values['consent'] = 'yes';

			return;
		}
		$this->errors['consent'] = WPBun_AI_Builder_Contact_Form_Check::required( 'consent' );
	}

	/**
	 * The message: always asked for, not too short, not too long, with few links.
	 */
	private function message(): void {
		$message                 = WPBun_AI_Builder_Contact_Form_Check::text( $this->raw['message'] ?? '' );
		$this->values['message'] = $message;
		if ( '' === $message ) {
			$this->errors['message'] = WPBun_AI_Builder_Contact_Form_Check::required( 'message' );
		} elseif ( WPBun_AI_Builder_Text::length( $message ) < WPBun_AI_Builder_Contact_Form_Check::MIN_MESSAGE ) {
			/* translators: %d: the fewest characters. */
			$this->errors['message'] = sprintf( __( 'Write a little more: at least %d characters.', 'wpbun-ai-builder' ), WPBun_AI_Builder_Contact_Form_Check::MIN_MESSAGE );
		} elseif ( self::over( 'message', $message ) ) {
			$this->errors['message'] = self::too_long( 'message' );
		} elseif ( WPBun_AI_Builder_Contact_Form_Check::links( $message ) > WPBun_AI_Builder_Contact_Form_Check::MAX_LINKS ) {
			$this->errors['message'] = __( 'Your message has too many links. Remove some and send it again.', 'wpbun-ai-builder' );
		}
	}
}
