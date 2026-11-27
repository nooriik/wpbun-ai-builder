<?php
/**
 * What an administrator does with the messages in wp-admin: mark one read or unread, what is known about one (for
 * WPBun_AI_Builder_Messages_One), and save the address messages are emailed to (the field is on the list,
 * WPBun_AI_Builder_Messages_Inbox). Also the notice that an email could not be sent.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The actions, the screen of one message and the notices.
 */
final class WPBun_AI_Builder_Messages_Screen {

	/**
	 * The address that marks a message read or unread.
	 *
	 * @param int  $id   The message.
	 * @param bool $read True for read.
	 */
	public static function toggle_url( int $id, bool $read ): string {
		return wp_nonce_url( admin_url( 'admin-post.php?action=wpbun_message_read&message=' . $id . '&read=' . ( $read ? '1' : '0' ) ), 'wpbun_message_read_' . $id );
	}

	/**
	 * Mark one message read or unread, then back to the list.
	 */
	public static function toggle_read(): void {
		$id = isset( $_GET['message'] ) ? (int) $_GET['message'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked next.
		check_admin_referer( 'wpbun_message_read_' . $id );
		if ( ! current_user_can( WPBun_AI_Builder_Contact_Messages::CAPABILITY ) || WPBun_AI_Builder_Options::POSTS_MESSAGE !== get_post_type( $id ) ) {
			wp_die( esc_html__( 'You are not allowed to change this message.', 'wpbun-ai-builder' ), '', array( 'response' => 403 ) );
		}
		update_post_meta( $id, WPBun_AI_Builder_Contact_Messages::META['read'], '1' === ( $_GET['read'] ?? '' ) ? '1' : '0' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wp_safe_redirect( WPBun_AI_Builder_Messages_Store::list_url() );
		exit;
	}

	/**
	 * Opening a message marks it read.
	 */
	public static function opened(): void {
		$id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Opening a screen; WordPress checks the capability.
		if ( $id > 0 && WPBun_AI_Builder_Options::POSTS_MESSAGE === get_post_type( $id ) && current_user_can( WPBun_AI_Builder_Contact_Messages::CAPABILITY ) ) {
			update_post_meta( $id, WPBun_AI_Builder_Contact_Messages::META['read'], '1' );
		}
	}

	/**
	 * What is known about a message, as rows: label => HTML, escaped here.
	 *
	 * @param WP_Post $post The message.
	 */
	public static function facts( $post ): array {
		$rows  = array(
			__( 'Name', 'wpbun-ai-builder' ) => esc_html( $post->post_title ),
			__( 'Sent', 'wpbun-ai-builder' ) => esc_html( get_the_date( '', $post ) . ' ' . get_the_time( '', $post ) ),
		);
		$email = WPBun_AI_Builder_Messages_Store::detail( $post->ID, 'email' );
		$phone = WPBun_AI_Builder_Messages_Store::detail( $post->ID, 'phone' );
		if ( '' !== $email ) {
			$rows[ __( 'Email', 'wpbun-ai-builder' ) ] = '<a class="' . esc_attr( WPBun_AI_Builder_Ui::LINK ) . '" href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>';
		}
		if ( '' !== $phone ) {
			$rows[ __( 'Phone', 'wpbun-ai-builder' ) ] = '<a class="' . esc_attr( WPBun_AI_Builder_Ui::LINK ) . '" href="' . esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a>';
		}
		foreach ( array(
			'topic' => __( 'Needs help with', 'wpbun-ai-builder' ),
			'place' => __( 'Postcode or town', 'wpbun-ai-builder' ),
		) as $field => $label ) {
			$value = WPBun_AI_Builder_Messages_Store::detail( $post->ID, $field );
			if ( '' !== $value ) {
				$rows[ $label ] = esc_html( $value );
			}
		}
		$page = (int) get_post_meta( $post->ID, WPBun_AI_Builder_Contact_Messages::META['page'], true );
		if ( $page > 0 && '' !== (string) get_permalink( $page ) ) {
			$rows[ __( 'From the page', 'wpbun-ai-builder' ) ] = '<a class="' . esc_attr( WPBun_AI_Builder_Ui::LINK ) . '" href="' . esc_url( (string) get_permalink( $page ) ) . '">' . esc_html( get_the_title( $page ) ) . '</a>';
		}
		if ( 'failed' === WPBun_AI_Builder_Messages_Store::detail( $post->ID, 'mail' ) ) {
			$rows[ __( 'Email to you', 'wpbun-ai-builder' ) ] = '<span class="text-[#92400e]" data-wbm-unsent>' . esc_html__( 'Not sent: this site could not send email when the message came in.', 'wpbun-ai-builder' ) . '</span>';
		}

		return $rows;
	}

	/**
	 * The notice, anywhere in wp-admin's dashboard, the plugin's screens and Submissions, that an email could not be
	 * sent. A WordPress notice, as it shows on WordPress's own screens too.
	 */
	public static function notices(): void {
		if ( ! current_user_can( WPBun_AI_Builder_Contact_Messages::CAPABILITY ) ) {
			return;
		}
		$type    = WPBun_AI_Builder_Options::POSTS_MESSAGE;
		$screen  = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$on_list = $screen && 'edit-' . $type === $screen->id;
		$failed  = get_option( WPBun_AI_Builder_Options::FORM_MAIL, array() );
		if ( is_array( $failed ) && isset( $failed['at'] ) && ( $on_list || ( $screen && in_array( $screen->id, array( 'dashboard', $type ), true ) ) || ( $screen && self::on_plugin( (string) $screen->id ) ) ) ) {
			$to    = (string) ( $failed['to'] ?? '' );
			$where = WPBun_AI_Builder_Messages_Store::list_url();
			$ours  = $on_list || ( $screen && ( $type === $screen->id || self::on_plugin( (string) $screen->id ) ) );
			if ( $ours && WPBun_AI_Builder_Ui_Notice::styled() ) {
				// On the plugin's own screens: the app's warning Alert, with Submissions as its Button.
				$html = WPBun_AI_Builder_Ui_Notice::html(
					'warning',
					__( 'A message from your contact form was not emailed to you', 'wpbun-ai-builder' ),
					/* translators: %s: email address. */
					esc_html( sprintf( __( 'This site could not send email to %s, so the message is kept in Submissions. Ask your web host to set up email sending, or install an SMTP plugin.', 'wpbun-ai-builder' ), $to ) ),
					$on_list ? '' : WPBun_AI_Builder_Ui::button( __( 'Open Submissions', 'wpbun-ai-builder' ), 'secondary', array( 'href' => esc_url( $where ) ) ),
					array( 'class' => 'wpbun-message-mail-failed' )
				);
				echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui_Notice.
				return;
			}
			// On WordPress's own screens (the dashboard): WordPress's notice, as WordPress draws it.
			echo '<div class="notice notice-warning wpbun-message-mail-failed"><p><strong>' . esc_html__( 'A message from your contact form was not emailed to you.', 'wpbun-ai-builder' ) . '</strong> ';
			printf(
				/* translators: 1: email address, 2: link to the messages. */
				esc_html__( 'This site could not send email to %1$s, so the message is kept under %2$s. Ask your web host to set up email sending, or install an SMTP plugin, so messages reach your inbox.', 'wpbun-ai-builder' ),
				'<strong>' . esc_html( $to ) . '</strong>',
				'<a href="' . esc_url( $where ) . '">' . esc_html__( 'Submissions', 'wpbun-ai-builder' ) . '</a>'
			);
			echo '</p></div>';
		}
	}

	/**
	 * Whether a screen is one of the plugin's own.
	 *
	 * @param string $id The screen's id.
	 */
	private static function on_plugin( string $id ): bool {
		$admin = WPBun_AI_Builder_Contact_Form_Above::admin();

		return false !== strpos( $id, $admin::PAGE );
	}

	/**
	 * Save the address messages go to.
	 */
	public static function save_recipient(): void {
		check_admin_referer( 'wpbun_message_to' );
		if ( ! current_user_can( WPBun_AI_Builder_Contact_Messages::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to change this.', 'wpbun-ai-builder' ), '', array( 'response' => 403 ) );
		}
		$to   = isset( $_POST['to'] ) ? sanitize_email( wp_unslash( $_POST['to'] ) ) : '';
		$done = 'bad';
		if ( is_email( $to ) ) {
			update_option( WPBun_AI_Builder_Options::FORM, array( 'to' => $to ), false );
			$done = 'saved';
		}
		wp_safe_redirect( WPBun_AI_Builder_Messages_Store::list_url( '&wpbun_to=' . $done ) );
		exit;
	}
}
