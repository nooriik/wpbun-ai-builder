<?php
/**
 * The bulk actions of WPBun AI Builder > Submissions (WPBun_AI_Builder_Messages_Rows): mark read or unread, export
 * the ticked ones as CSV, move to the Trash, restore, delete for good. Sent to admin-post.php with a nonce, for an
 * administrator only; then back to the list, with a line on what was done. Also: a submission restored from the
 * Trash goes back to private (WordPress would make it a draft, which no list shows).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The bulk actions.
 */
final class WPBun_AI_Builder_Messages_Bulk {

	/**
	 * The admin-post action, also the nonce's.
	 */
	const ACTION = 'wpbun_messages_bulk';

	/**
	 * Carry out the action on the ticked submissions, then back to the list.
	 */
	public static function handle(): void {
		check_admin_referer( self::ACTION );
		if ( ! current_user_can( WPBun_AI_Builder_Contact_Messages::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to change the submissions.', 'wpbun-ai-builder' ), '', array( 'response' => 403 ) );
		}
		$do   = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		$ids  = isset( $_POST['ids'] ) ? array_filter( array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) ) : array();
		$ids  = array_values( array_filter( $ids, static function ( $id ) { return WPBun_AI_Builder_Options::POSTS_MESSAGE === get_post_type( $id ); } ) );
		$back = isset( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : '';
		$back = wp_validate_redirect( $back, WPBun_AI_Builder_Messages_Store::list_url() );
		if ( 'csv' === $do && array() !== $ids ) {
			wp_safe_redirect( WPBun_AI_Builder_Messages_Export::url( $ids ) );
			exit;
		}
		$done = 0;
		foreach ( $ids as $id ) {
			$done += self::one( $do, $id ) ? 1 : 0;
		}
		wp_safe_redirect( add_query_arg( array( 'wbm_done' => $do, 'wbm_count' => $done ), remove_query_arg( 'paged', $back ) ) );
		exit;
	}

	/**
	 * One action on one submission.
	 *
	 * @param string $do What to do.
	 * @param int    $id The submission.
	 */
	private static function one( string $do, int $id ): bool {
		$read = WPBun_AI_Builder_Contact_Messages::META['read'];
		switch ( $do ) {
			case 'read':
			case 'unread':
				update_post_meta( $id, $read, 'read' === $do ? '1' : '0' );

				return true;
			case 'trash':
				return (bool) wp_trash_post( $id );
			case 'untrash':
				return (bool) wp_untrash_post( $id );
			case 'delete':
				return 'trash' === get_post_status( $id ) && (bool) wp_delete_post( $id, true );
		}

		return false;
	}

	/**
	 * A submission restored from the Trash is private again, as before.
	 *
	 * @param string $status   The status WordPress picked.
	 * @param int    $id       The post.
	 * @param string $previous Its status before the Trash.
	 */
	public static function untrash_status( $status, $id, $previous ) {
		return WPBun_AI_Builder_Options::POSTS_MESSAGE === get_post_type( (int) $id ) ? 'private' : $status;
	}

	/**
	 * The line on what was done: after a bulk action, or after WordPress's own Trash, Restore and Delete links.
	 */
	public static function notice(): string {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only shows a sentence after an action.
		$did = array(
			'read'    => isset( $_GET['wbm_done'] ) && 'read' === $_GET['wbm_done'] ? (int) ( $_GET['wbm_count'] ?? 0 ) : null,
			'unread'  => isset( $_GET['wbm_done'] ) && 'unread' === $_GET['wbm_done'] ? (int) ( $_GET['wbm_count'] ?? 0 ) : null,
			'trash'   => isset( $_GET['trashed'] ) ? absint( $_GET['trashed'] ) : ( isset( $_GET['wbm_done'] ) && 'trash' === $_GET['wbm_done'] ? (int) ( $_GET['wbm_count'] ?? 0 ) : null ),
			'untrash' => isset( $_GET['untrashed'] ) ? absint( $_GET['untrashed'] ) : ( isset( $_GET['wbm_done'] ) && 'untrash' === $_GET['wbm_done'] ? (int) ( $_GET['wbm_count'] ?? 0 ) : null ),
			'delete'  => isset( $_GET['deleted'] ) ? absint( $_GET['deleted'] ) : ( isset( $_GET['wbm_done'] ) && 'delete' === $_GET['wbm_done'] ? (int) ( $_GET['wbm_count'] ?? 0 ) : null ),
		);
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		foreach ( $did as $key => $count ) {
			if ( null === $count ) {
				continue;
			}
			if ( $count < 1 ) {
				return WPBun_AI_Builder_Ui::alert( 'warning', esc_html__( 'Nothing was changed. Tick at least one submission and pick an action.', 'wpbun-ai-builder' ), array( 'class' => 'mb-4' ) );
			}

			return WPBun_AI_Builder_Ui::alert( 'success', esc_html( sprintf( self::words( $key, $count ), number_format_i18n( $count ) ) ), array( 'class' => 'mb-4' ) );
		}

		return '';
	}

	/**
	 * What was done, for a count.
	 *
	 * @param string $key   read, unread, trash, untrash or delete.
	 * @param int    $count How many.
	 */
	private static function words( string $key, int $count ): string {
		switch ( $key ) {
			case 'read':
				/* translators: %s: how many. */
				return _n( '%s submission marked as read.', '%s submissions marked as read.', $count, 'wpbun-ai-builder' );
			case 'unread':
				/* translators: %s: how many. */
				return _n( '%s submission marked as unread.', '%s submissions marked as unread.', $count, 'wpbun-ai-builder' );
			case 'trash':
				/* translators: %s: how many. */
				return _n( '%s submission moved to the Trash.', '%s submissions moved to the Trash.', $count, 'wpbun-ai-builder' );
			case 'untrash':
				/* translators: %s: how many. */
				return _n( '%s submission restored.', '%s submissions restored.', $count, 'wpbun-ai-builder' );
		}

		/* translators: %s: how many. */
		return _n( '%s submission deleted for good.', '%s submissions deleted for good.', $count, 'wpbun-ai-builder' );
	}
}
