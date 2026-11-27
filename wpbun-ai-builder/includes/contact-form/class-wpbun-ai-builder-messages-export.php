<?php
/**
 * The submissions as a CSV file for a spreadsheet: all of them (Export CSV in the page header) or the ones ticked (the
 * bulk action "Export as CSV"). Only an administrator; the file is made on request and never kept on the server.
 * A cell that starts like a spreadsheet formula (=, +, -, @) gets a ' in front, so opening the file runs nothing.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Submissions as CSV.
 */
final class WPBun_AI_Builder_Messages_Export {

	/**
	 * The admin-post action.
	 */
	const ACTION = 'wpbun_messages_csv';

	/**
	 * The most rows in one file.
	 */
	const MOST = 5000;

	/**
	 * The address of the file: all submissions, or the ones given.
	 *
	 * @param int[] $ids The submissions; none for all.
	 */
	public static function url( array $ids = array() ): string {
		$ids = array_values( array_filter( array_map( 'intval', $ids ) ) );

		return wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION . ( array() === $ids ? '' : '&ids=' . implode( ',', $ids ) ) ), self::ACTION );
	}

	/**
	 * The bulk action: to the file of the ones ticked.
	 *
	 * @param string $back   Where WordPress goes back to.
	 * @param string $action The action.
	 * @param int[]  $ids    The submissions.
	 * @return string
	 */
	public static function bulk( $back, $action, $ids ) {
		return 'wpbun_csv' === $action ? self::url( (array) $ids ) : $back;
	}

	/**
	 * Send the file.
	 */
	public static function send(): void {
		check_admin_referer( self::ACTION );
		if ( ! current_user_can( WPBun_AI_Builder_Contact_Messages::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to export the submissions.', 'wpbun-ai-builder' ), '', array( 'response' => 403 ) );
		}
		$ids = isset( $_GET['ids'] ) ? array_filter( array_map( 'intval', explode( ',', sanitize_text_field( wp_unslash( $_GET['ids'] ) ) ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked above.
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="submissions-' . gmdate( 'Y-m-d' ) . '.csv"' );
		echo self::csv( self::rows( $ids ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A CSV file, not HTML.
		exit;
	}

	/**
	 * The rows: a heading row, then one row for each submission, newest first.
	 *
	 * @param int[] $ids The submissions; none for all (not those in the Trash).
	 * @return array[]
	 */
	public static function rows( array $ids ): array {
		$posts = get_posts(
			array(
				'post_type'   => WPBun_AI_Builder_Options::POSTS_MESSAGE,
				'post_status' => array() === $ids ? 'private' : 'any',
				'numberposts' => self::MOST,
				'orderby'     => 'date',
				'order'       => 'DESC',
			) + ( array() === $ids ? array() : array( 'post__in' => $ids ) )
		);
		$rows  = array( array( 'Date', 'Name', 'Email', 'Phone', 'Topic', 'Town', 'Message', 'Agreed to contact', 'Form', 'Sent from', 'Read', 'Emailed' ) );
		foreach ( $posts as $post ) {
			if ( array() !== $ids && ! in_array( (int) $post->ID, $ids, true ) ) {
				continue;
			}
			$id     = (int) $post->ID;
			$rows[] = array(
				(string) $post->post_date,
				(string) $post->post_title,
				WPBun_AI_Builder_Messages_Store::detail( $id, 'email' ),
				WPBun_AI_Builder_Messages_Store::detail( $id, 'phone' ),
				WPBun_AI_Builder_Messages_Store::detail( $id, 'topic' ),
				WPBun_AI_Builder_Messages_Store::detail( $id, 'place' ),
				(string) $post->post_content,
				WPBun_AI_Builder_Messages_Store::detail( $id, 'consent' ),
				WPBun_AI_Builder_Messages_Store::form_name( $id ),
				WPBun_AI_Builder_Messages_Store::detail( $id, 'from' ),
				'1' === WPBun_AI_Builder_Messages_Store::detail( $id, 'read' ) ? 'yes' : 'no',
				'failed' === WPBun_AI_Builder_Messages_Store::detail( $id, 'mail' ) ? 'no' : 'yes',
			);
		}

		return $rows;
	}

	/**
	 * Rows as CSV text, with a byte order mark so a spreadsheet reads the letters right.
	 *
	 * @param array[] $rows The rows.
	 */
	public static function csv( array $rows ): string {
		$out = "\xEF\xBB\xBF";
		foreach ( $rows as $row ) {
			$cells = array();
			foreach ( $row as $cell ) {
				$cell    = (string) $cell;
				$cell    = 1 === preg_match( '/^[=+\-@\t\r]/', $cell ) ? "'" . $cell : $cell;
				$cells[] = '"' . str_replace( '"', '""', $cell ) . '"';
			}
			$out .= implode( ',', $cells ) . "\r\n";
		}

		return $out;
	}
}
