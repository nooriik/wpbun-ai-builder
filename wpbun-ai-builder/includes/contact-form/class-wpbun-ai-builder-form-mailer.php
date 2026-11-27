<?php
/**
 * Emailing a message of the contact form to the owner, with wp_mail. When the email fails, the failure is noted for
 * the notice in wp-admin (WPBun_AI_Builder_Messages_Screen); the message itself is kept all the same.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The email of a message.
 */
final class WPBun_AI_Builder_Form_Mailer {

	/**
	 * Where messages go: the owner's choice on the Messages screen, else the email of the brief, else the email of
	 * the site's details, else the site's admin email.
	 */
	public static function recipient(): string {
		$own = get_option( WPBun_AI_Builder_Options::FORM, array() );
		if ( is_array( $own ) && is_string( $own['to'] ?? null ) && is_email( $own['to'] ) ) {
			return $own['to'];
		}
		$brief = get_option( WPBun_AI_Builder_Options::BRIEF, array() );
		$email = is_array( $brief ) && is_array( $brief['contact'] ?? null ) ? (string) ( $brief['contact']['email'] ?? '' ) : '';
		if ( is_email( $email ) ) {
			return $email;
		}
		$site  = get_option( WPBun_AI_Builder_Options::SITE, array() );
		$email = is_array( $site ) && is_string( $site['email'] ?? null ) ? $site['email'] : '';
		if ( is_email( $email ) ) {
			return $email;
		}

		return (string) get_option( 'admin_email', '' );
	}

	/**
	 * Email one message to the owner.
	 *
	 * @param array $values  The clean values.
	 * @param int   $post_id Where the form was.
	 * @param int    $stored  The stored message, or 0.
	 * @param string $to      The form's own address (its block's `recipient`), or '' for the site's.
	 */
	public static function mail( array $values, int $post_id, int $stored, string $to = '' ): bool {
		$to = '' !== $to && is_email( $to ) ? $to : self::recipient();
		if ( ! is_email( $to ) ) {
			self::note_failure( $to );

			return false;
		}
		$name = trim( (string) preg_replace( '/[\r\n"<>]+/', ' ', (string) $values['name'] ) );
		/* translators: %s: the visitor's name. */
		$subject = sprintf( __( 'New message from your website: %s', 'wpbun-ai-builder' ), $name );
		$lines   = self::lines( $values, $post_id, $stored );
		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
		$email   = (string) ( $values['email'] ?? '' );
		if ( '' !== $email && is_email( $email ) ) {
			$headers[] = 'Reply-To: ' . ( '' !== $name ? '"' . $name . '" ' : '' ) . '<' . $email . '>';
		}
		$sent = (bool) wp_mail( $to, $subject, implode( "\n", $lines ), $headers );
		if ( $sent ) {
			delete_option( WPBun_AI_Builder_Options::FORM_MAIL );
		} else {
			self::note_failure( $to );
		}

		return $sent;
	}

	/**
	 * The lines of the email.
	 *
	 * @param array $values  The clean values.
	 * @param int   $post_id Where the form was.
	 * @param int   $stored  The stored message, or 0.
	 * @return string[]
	 */
	private static function lines( array $values, int $post_id, int $stored ): array {
		$lines  = array(
			__( 'Someone sent the contact form on your website.', 'wpbun-ai-builder' ),
			'',
			/* translators: %s: name. */
			sprintf( __( 'Name: %s', 'wpbun-ai-builder' ), $values['name'] ),
		);
		$labels = array(
			/* translators: %s: email address. */
			'email' => __( 'Email: %s', 'wpbun-ai-builder' ),
			/* translators: %s: phone number. */
			'phone' => __( 'Phone: %s', 'wpbun-ai-builder' ),
			/* translators: %s: what the visitor picked. */
			'topic' => __( 'Needs help with: %s', 'wpbun-ai-builder' ),
			/* translators: %s: postcode or town. */
			'place' => __( 'Postcode or town: %s', 'wpbun-ai-builder' ),
		);
		foreach ( $labels as $field => $label ) {
			if ( '' !== (string) ( $values[ $field ] ?? '' ) ) {
				$lines[] = sprintf( $label, $values[ $field ] );
			}
		}
		if ( 'yes' === ( $values['consent'] ?? '' ) ) {
			$lines[] = __( 'Agreed to be contacted: yes', 'wpbun-ai-builder' );
		}
		if ( $post_id > 0 && '' !== (string) get_permalink( $post_id ) ) {
			/* translators: %s: page address. */
			$lines[] = sprintf( __( 'Sent from: %s', 'wpbun-ai-builder' ), get_permalink( $post_id ) );
		}
		$lines[] = '';
		$lines[] = __( 'Message:', 'wpbun-ai-builder' );
		$lines[] = (string) $values['message'];
		if ( $stored > 0 ) {
			$lines[] = '';
			/* translators: %s: address of the Messages screen in wp-admin. */
			$lines[] = sprintf( __( 'This message is also kept in WordPress: %s', 'wpbun-ai-builder' ), WPBun_AI_Builder_Messages_Store::list_url() );
		}

		return $lines;
	}

	/**
	 * Remember that an email could not be sent, for the notice in wp-admin.
	 *
	 * @param string $to Where it was meant to go.
	 */
	private static function note_failure( string $to ): void {
		update_option(
			WPBun_AI_Builder_Options::FORM_MAIL,
			array(
				'at' => time(),
				'to' => $to,
			),
			false
		);
	}
}
