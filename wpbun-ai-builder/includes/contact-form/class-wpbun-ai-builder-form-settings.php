<?php
/**
 * The settings of a contact form: the block's attributes as the form uses them, with the owner's words or the
 * defaults, the switches as booleans, and the fingerprint a sent form is checked against. The names and limits are
 * the constants of the door, WPBun_AI_Builder_Contact_Form.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The settings of a form.
 */
final class WPBun_AI_Builder_Form_Settings {

	/**
	 * The words a form uses when the owner set none.
	 */
	public static function defaults(): array {
		return array(
			'nameLabel'    => __( 'Your name', 'wpbun-ai-builder' ),
			'emailLabel'   => __( 'Email', 'wpbun-ai-builder' ),
			'phoneLabel'   => __( 'Phone', 'wpbun-ai-builder' ),
			'placeLabel'   => __( 'Postcode or town', 'wpbun-ai-builder' ),
			'topicLabel'   => __( 'What do you need help with?', 'wpbun-ai-builder' ),
			'messageLabel' => __( 'Message', 'wpbun-ai-builder' ),
			'submitLabel'  => __( 'Send message', 'wpbun-ai-builder' ),
			'successNote'  => __( 'Thanks, your message is on its way. We will reply soon.', 'wpbun-ai-builder' ),
			'privacyNote'  => __( 'We use your details only to reply.', 'wpbun-ai-builder' ),
			'consentLabel' => __( 'I agree that you contact me about my request.', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * The block's attributes, for register_block_type.
	 */
	public static function attributes(): array {
		$out = array();
		foreach ( array_keys( WPBun_AI_Builder_Contact_Form::TEXTS ) as $name ) {
			$out[ $name ] = array(
				'type'    => 'string',
				'default' => '',
			);
		}
		foreach ( WPBun_AI_Builder_Contact_Form::SWITCHES as $name => $default ) {
			$out[ $name ] = array(
				'type'    => 'boolean',
				'default' => $default,
			);
		}
		foreach ( array_merge( array( 'topics', 'recipient' ), self::placeholder_names() ) as $name ) {
			$out[ $name ] = array(
				'type'    => 'string',
				'default' => '',
			);
		}

		return $out;
	}

	/**
	 * The attributes as the form uses them: every text filled (the owner's words or the default), every switch a
	 * boolean, and the topics a clean list.
	 *
	 * @param mixed $attrs The block's attributes.
	 */
	public static function settings( $attrs ): array {
		$attrs = is_array( $attrs ) ? $attrs : array();
		$out   = array();
		foreach ( self::defaults() as $name => $default ) {
			$value        = isset( $attrs[ $name ] ) && is_string( $attrs[ $name ] ) ? trim( wp_strip_all_tags( $attrs[ $name ] ) ) : '';
			$out[ $name ] = '' === $value ? $default : WPBun_AI_Builder_Text::cut( $value, WPBun_AI_Builder_Contact_Form::TEXTS[ $name ] );
		}
		foreach ( WPBun_AI_Builder_Contact_Form::SWITCHES as $name => $default ) {
			$out[ $name ] = isset( $attrs[ $name ] ) && is_bool( $attrs[ $name ] ) ? $attrs[ $name ] : $default;
		}
		$out['topics'] = isset( $attrs['topics'] ) && is_string( $attrs['topics'] ) ? $attrs['topics'] : '';
		foreach ( WPBun_AI_Builder_Contact_Form::PLACEHOLDERS as $field => $most ) {
			$value                        = isset( $attrs[ $field . 'Placeholder' ] ) && is_string( $attrs[ $field . 'Placeholder' ] ) ? trim( wp_strip_all_tags( $attrs[ $field . 'Placeholder' ] ) ) : '';
			$out[ $field . 'Placeholder' ] = WPBun_AI_Builder_Text::cut( $value, $most );
		}
		$out['recipient'] = self::recipient( $attrs['recipient'] ?? '' );

		return $out;
	}

	/**
	 * The attributes of the placeholders: `namePlaceholder`...
	 *
	 * @return string[]
	 */
	public static function placeholder_names(): array {
		return array_map( static fn ( string $field ): string => $field . 'Placeholder', array_keys( WPBun_AI_Builder_Contact_Form::PLACEHOLDERS ) );
	}

	/**
	 * Where this form's messages go instead of the site's address: an email address, or '' for the site's.
	 *
	 * @param mixed $value The attribute.
	 */
	public static function recipient( $value ): string {
		$value = is_string( $value ) ? strtolower( trim( $value ) ) : '';

		return '' !== $value && strlen( $value ) <= 200 && is_email( $value ) ? $value : '';
	}

	/**
	 * The settings added after forms were already on sites (placeholders, the consent box, the recipient), with the
	 * value that leaves them out. A form that does not use them keeps the fingerprint it always had.
	 */
	private static function added(): array {
		$out = array(
			'consentLabel' => self::defaults()['consentLabel'],
			'showConsent'  => false,
			'recipient'    => '',
		);
		foreach ( self::placeholder_names() as $name ) {
			$out[ $name ] = '';
		}

		return $out;
	}

	/**
	 * The fingerprint of a form's settings: a sent form is checked against the settings of the block it came from.
	 *
	 * @param array $attrs The block's attributes.
	 */
	public static function fingerprint( array $attrs ): string {
		$settings = self::settings( $attrs );
		foreach ( self::added() as $name => $unused ) {
			if ( $settings[ $name ] === $unused ) {
				unset( $settings[ $name ] );
			}
		}
		ksort( $settings );

		return substr( md5( (string) wp_json_encode( $settings ) ), 0, 12 );
	}

	/**
	 * The switches of a form, for the preview's settings panel.
	 *
	 * @param array $settings What settings() gave.
	 */
	public static function switches( array $settings ): array {
		$out = array();
		foreach ( array_keys( WPBun_AI_Builder_Contact_Form::SWITCHES ) as $name ) {
			$out[ $name ] = (bool) $settings[ $name ];
		}

		return $out;
	}
}
