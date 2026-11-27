<?php
/**
 * One submission, drawn by the plugin in the WPBun app's look: the header bar (who sent it, when, through which
 * form, with Reply by email, Mark as unread and the way back), the message in a card, and what is known about the
 * sender in a card beside it, with Move to Trash. Read only. The address stays WordPress's post.php?post=…&action=edit
 * (so every link to it keeps working); on that screen WordPress's editor is not drawn: load-post.php prints this
 * page and stops. Opening it marks the submission read (WPBun_AI_Builder_Messages_Screen::opened, which runs first).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The page of one submission.
 */
final class WPBun_AI_Builder_Messages_One {

	/**
	 * The address of a submission's page.
	 *
	 * @param int $id The submission.
	 */
	public static function url( int $id ): string {
		return admin_url( 'post.php?post=' . $id . '&action=edit' );
	}

	/**
	 * On the page of a submission: print the plugin's page in wp-admin's frame, and stop.
	 */
	public static function take_over(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Opening a screen; the capability is checked.
		$id   = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		$post = $id > 0 ? get_post( $id ) : null;
		if ( ! $post instanceof WP_Post || WPBun_AI_Builder_Options::POSTS_MESSAGE !== $post->post_type || ! current_user_can( WPBun_AI_Builder_Contact_Messages::CAPABILITY ) ) {
			return;
		}
		$GLOBALS['title'] = __( 'Submission', 'wpbun-ai-builder' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The title of wp-admin's own page.
		add_filter( 'screen_options_show_screen', '__return_false' );
		require_once ABSPATH . 'wp-admin/admin-header.php';
		self::render( $post );
		require ABSPATH . 'wp-admin/admin-footer.php';
		exit;
	}

	/**
	 * The page.
	 *
	 * @param WP_Post $post The submission.
	 */
	public static function render( WP_Post $post ): void {
		$id   = (int) $post->ID;
		$form = WPBun_AI_Builder_Messages_Store::form_name( $id );
		/* translators: 1: date, 2: time. */
		$sent = sprintf( __( 'Sent %1$s at %2$s', 'wpbun-ai-builder' ), get_the_date( '', $post ), get_the_time( '', $post ) );
		/* translators: 1: when it was sent, 2: the form's name. */
		$sent  = '' === $form ? $sent : sprintf( __( '%1$s through %2$s', 'wpbun-ai-builder' ), $sent, $form );
		$name  = '' === trim( $post->post_title ) ? __( 'Submission', 'wpbun-ai-builder' ) : $post->post_title;
		$email = WPBun_AI_Builder_Messages_Store::detail( $id, 'email' );
		$right = WPBun_AI_Builder_Ui::button( __( 'All submissions', 'wpbun-ai-builder' ), 'secondary', array( 'href' => WPBun_AI_Builder_Messages_Store::list_url() ) );
		if ( 'trash' !== $post->post_status ) {
			$right .= WPBun_AI_Builder_Ui::button( __( 'Mark as unread', 'wpbun-ai-builder' ), 'secondary', array( 'href' => WPBun_AI_Builder_Messages_Screen::toggle_url( $id, false ) ) );
		}
		if ( '' !== $email ) {
			/* translators: %s: site name. */
			$subject = sprintf( __( 'Your message to %s', 'wpbun-ai-builder' ), wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ) );
			$right  .= WPBun_AI_Builder_Ui::button( __( 'Reply by email', 'wpbun-ai-builder' ), 'primary', array( 'href' => 'mailto:' . $email . '?subject=' . rawurlencode( $subject ) ) );
		}
		$head_html = WPBun_AI_Builder_Ui::page_head( $name, $sent, '<div class="flex flex-wrap gap-2">' . $right . '</div>' );
		echo '<div class="wrap wbs" id="wpbun-message" data-wbm-one="' . esc_attr( (string) $id ) . '">' . $head_html . '<hr class="wp-header-end">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui.
		if ( 'trash' === $post->post_status ) {
			echo WPBun_AI_Builder_Ui::alert( 'warning', esc_html__( 'This submission is in the Trash. Restore it from the Trash list to keep it.', 'wpbun-ai-builder' ), array( 'class' => 'mb-4' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui.
		}
		echo '<div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-3">';
		echo '<section class="' . esc_attr( WPBun_AI_Builder_Ui::CARD ) . ' lg:col-span-2" aria-labelledby="wbm-message-title" data-wbm-body>' . WPBun_AI_Builder_Ui::card_head( __( 'Message', 'wpbun-ai-builder' ), '', 'wbm-message-title' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui.
		echo '<p class="whitespace-pre-wrap break-words text-sm leading-6 text-[#141B38]">' . esc_html( (string) $post->post_content ) . '</p></section>';
		self::details( $post );
		echo '</div></div>';
	}

	/**
	 * Who sent it and from where, as label and value rows, with Move to Trash under them.
	 *
	 * @param WP_Post $post The submission.
	 */
	private static function details( WP_Post $post ): void {
		echo '<section class="' . esc_attr( WPBun_AI_Builder_Ui::CARD ) . '" aria-labelledby="wbm-details-title" data-wbm-details>' . WPBun_AI_Builder_Ui::card_head( __( 'Details', 'wpbun-ai-builder' ), '', 'wbm-details-title' ) . '<dl class="space-y-3">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui.
		foreach ( WPBun_AI_Builder_Messages_Screen::facts( $post ) as $label => $html ) {
			echo '<div class="min-w-0"><dt class="text-sm text-[#6b7280]">' . esc_html( $label ) . '</dt><dd class="mt-0.5 break-words text-sm text-[#141B38]">' . $html . '</dd></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when the rows were made.
		}
		echo '</dl>';
		if ( 'trash' !== $post->post_status ) {
			echo '<div class="mt-4 border-t border-[#f3f4f6] pt-4">' . WPBun_AI_Builder_Ui::button( __( 'Move to Trash', 'wpbun-ai-builder' ), 'danger-outline', array( 'href' => (string) get_delete_post_link( $post->ID ) ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui.
		}
		echo '</section>';
	}
}
