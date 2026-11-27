<?php
/**
 * The table of WPBun AI Builder > Submissions (WPBun_AI_Builder_Messages_Inbox), as the app's DataTable: a box to
 * tick on each row, who it is from (name, email, phone), the message, the form, the page, New / Read / Not emailed
 * as badges, the date, and the row's ActionMenu. Above it the bulk bar, sent to admin-post.php
 * (WPBun_AI_Builder_Messages_Bulk) with a nonce. An empty list is the app's EmptyState.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The rows of the list.
 */
final class WPBun_AI_Builder_Messages_Rows {

	/**
	 * The bulk bar and the table, or the empty state.
	 *
	 * @param WP_Query $query The submissions of this page.
	 * @param array    $state view, search, page.
	 */
	public static function table( WP_Query $query, array $state ): void {
		if ( ! $query->have_posts() ) {
			self::nothing( $state );

			return;
		}
		$th = WPBun_AI_Builder_Ui::TABLE_TH;
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="space-y-3" data-wbm-bulk>';
		echo '<input type="hidden" name="action" value="' . esc_attr( WPBun_AI_Builder_Messages_Bulk::ACTION ) . '"><input type="hidden" name="back" value="' . esc_attr( WPBun_AI_Builder_Messages_Inbox::url( $state ) ) . '">';
		wp_nonce_field( WPBun_AI_Builder_Messages_Bulk::ACTION );
		self::bulk_bar( $state );
		echo '<div class="' . esc_attr( WPBun_AI_Builder_Ui::TABLE_FRAME ) . ' relative"><table class="min-w-full"><thead class="' . esc_attr( WPBun_AI_Builder_Ui::TABLE_HEAD ) . '"><tr>';
		echo '<th scope="col" class="' . esc_attr( $th ) . ' w-10 !pr-0"><input type="checkbox" class="' . esc_attr( WPBun_AI_Builder_Ui::CHECKBOX ) . '" aria-label="' . esc_attr__( 'Select all on this page', 'wpbun-ai-builder' ) . '" data-wbm-all></th>';
		foreach ( array( __( 'From', 'wpbun-ai-builder' ), __( 'Message', 'wpbun-ai-builder' ), __( 'Form', 'wpbun-ai-builder' ), __( 'Page', 'wpbun-ai-builder' ), __( 'Status', 'wpbun-ai-builder' ), __( 'Date', 'wpbun-ai-builder' ) ) as $label ) {
			echo '<th scope="col" class="' . esc_attr( $th ) . '">' . esc_html( $label ) . '</th>';
		}
		echo '<th scope="col" class="' . esc_attr( $th ) . '"><span class="sr-only">' . esc_html__( 'Actions', 'wpbun-ai-builder' ) . '</span></th></tr></thead><tbody class="' . esc_attr( WPBun_AI_Builder_Ui::TABLE_BODY ) . '">';
		foreach ( $query->posts as $post ) {
			self::row( $post, 'trash' === $state['view'] );
		}
		echo '</tbody></table></div></form>';
	}

	/**
	 * The bulk bar: what to do with the ticked ones, and Apply.
	 *
	 * @param array $state view, search, page.
	 */
	private static function bulk_bar( array $state ): void {
		$actions = 'trash' === $state['view']
			? array(
				'untrash' => __( 'Restore', 'wpbun-ai-builder' ),
				'delete'  => __( 'Delete permanently', 'wpbun-ai-builder' ),
			)
			: array(
				'read'   => __( 'Mark as read', 'wpbun-ai-builder' ),
				'unread' => __( 'Mark as unread', 'wpbun-ai-builder' ),
				'csv'    => __( 'Export as CSV', 'wpbun-ai-builder' ),
				'trash'  => __( 'Move to Trash', 'wpbun-ai-builder' ),
			);
		echo '<div class="flex flex-wrap items-center gap-2"><label class="sr-only" for="wbm-do">' . esc_html__( 'With the ticked submissions', 'wpbun-ai-builder' ) . '</label>';
		echo '<select id="wbm-do" name="do" class="' . esc_attr( WPBun_AI_Builder_Ui::SELECT ) . ' w-52" data-wbm-do><option value="">' . esc_html__( 'Bulk actions', 'wpbun-ai-builder' ) . '</option>';
		foreach ( $actions as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '">' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo WPBun_AI_Builder_Ui::button( __( 'Apply', 'wpbun-ai-builder' ), 'secondary', array( 'type' => 'submit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui.
		echo '<span class="' . esc_attr( WPBun_AI_Builder_Ui::ROW_HINT ) . ' empty:hidden" role="status" aria-live="polite" data-wbm-said></span>';
		$confirm = array(
			'data-wbm-confirm-title' => __( 'Delete these submissions for good?', 'wpbun-ai-builder' ),
			'data-wbm-confirm-text'  => __( 'They are removed from this site and cannot be brought back.', 'wpbun-ai-builder' ),
			'data-wbm-confirm-yes'   => __( 'Delete permanently', 'wpbun-ai-builder' ),
			'data-wbm-confirm-no'    => __( 'Cancel', 'wpbun-ai-builder' ),
			'data-wbm-none'          => __( 'Tick at least one submission first.', 'wpbun-ai-builder' ),
			'data-wbm-pick'          => __( 'Pick what to do with the ticked submissions first.', 'wpbun-ai-builder' ),
		);
		echo '<span hidden' . WPBun_AI_Builder_Ui::attrs( $confirm ) . ' data-wbm-words></span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui.
	}

	/**
	 * One row.
	 *
	 * @param WP_Post $post  The submission.
	 * @param bool    $trash Whether the list is the Trash.
	 */
	private static function row( WP_Post $post, bool $trash ): void {
		$id    = (int) $post->ID;
		$read  = '1' === WPBun_AI_Builder_Messages_Store::detail( $id, 'read' );
		$td    = WPBun_AI_Builder_Ui::TABLE_CELL;
		$name  = '' === trim( $post->post_title ) ? __( '(no name)', 'wpbun-ai-builder' ) : $post->post_title;
		$topic = WPBun_AI_Builder_Messages_Store::detail( $id, 'topic' );
		$from  = WPBun_AI_Builder_Messages_Store::detail( $id, 'from' );
		echo '<tr class="' . esc_attr( WPBun_AI_Builder_Ui::TABLE_ROW ) . '" data-wbm-row="' . esc_attr( (string) $id ) . '" data-read="' . ( $read ? 'true' : 'false' ) . '">';
		/* translators: %s: who sent it. */
		echo '<td class="' . esc_attr( $td ) . ' w-10 !pr-0"><input type="checkbox" name="ids[]" value="' . esc_attr( (string) $id ) . '" class="' . esc_attr( WPBun_AI_Builder_Ui::CHECKBOX ) . '" aria-label="' . esc_attr( sprintf( __( 'Select %s', 'wpbun-ai-builder' ), $name ) ) . '" data-wbm-pick></td>';
		echo '<td class="' . esc_attr( $td ) . ' min-w-[200px]"><a class="' . esc_attr( WPBun_AI_Builder_Ui::TABLE_NAME ) . ' hover:text-[#0057A5] hover:underline" href="' . esc_url( WPBun_AI_Builder_Messages_One::url( $id ) ) . '">' . esc_html( $name ) . '</a>' . self::contact( $id ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in contact().
		echo '<td class="' . esc_attr( $td ) . ' min-w-[240px] max-w-md"><p class="line-clamp-2 text-sm text-gray-700">' . ( '' === $topic ? '' : '<span class="font-medium text-[#141B38]">' . esc_html( $topic ) . '</span> ' ) . esc_html( wp_html_excerpt( (string) $post->post_content, 140, '…' ) ) . '</p></td>';
		echo '<td class="' . esc_attr( $td ) . ' whitespace-nowrap">' . esc_html( WPBun_AI_Builder_Messages_Store::form_name( $id ) ) . '</td>';
		echo '<td class="' . esc_attr( $td ) . ' whitespace-nowrap">' . ( '' === $from ? '' : '<a class="' . esc_attr( WPBun_AI_Builder_Ui::LINK ) . '" href="' . esc_url( home_url( $from ) ) . '">' . esc_html( $from ) . '</a>' ) . '</td>';
		echo '<td class="' . esc_attr( $td ) . '"><span class="flex flex-wrap gap-1.5">' . WPBun_AI_Builder_Ui::badge( $read ? __( 'Read', 'wpbun-ai-builder' ) : __( 'New', 'wpbun-ai-builder' ), $read ? 'neutral' : 'info' ) . ( 'failed' === WPBun_AI_Builder_Messages_Store::detail( $id, 'mail' ) ? WPBun_AI_Builder_Ui::badge( __( 'Not emailed', 'wpbun-ai-builder' ), 'warning' ) : '' ) . '</span></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui.
		echo '<td class="' . esc_attr( $td ) . ' whitespace-nowrap tabular-nums text-gray-600">' . esc_html( get_the_date( '', $post ) ) . '<span class="block text-gray-500">' . esc_html( get_the_time( '', $post ) ) . '</span></td>';
		echo '<td class="' . esc_attr( $td ) . ' text-right">' . self::menu( $post, $read, $trash, $name ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in menu().
	}

	/**
	 * Under the name: the email address and the phone number, each a link.
	 *
	 * @param int $id The submission.
	 */
	private static function contact( int $id ): string {
		$out = '';
		foreach ( array( 'email' => 'mailto:', 'phone' => 'tel:' ) as $field => $scheme ) {
			$value = WPBun_AI_Builder_Messages_Store::detail( $id, $field );
			if ( '' !== $value ) {
				$to   = 'phone' === $field ? preg_replace( '/[^0-9+]/', '', $value ) : $value;
				$out .= '<a class="block truncate text-sm text-gray-500 hover:text-[#0057A5] hover:underline" href="' . esc_url( $scheme . $to ) . '">' . esc_html( $value ) . '</a>';
			}
		}

		return $out;
	}

	/**
	 * The row's ActionMenu: Open, Mark as read or unread, Reply by email and Move to Trash; in the Trash, Restore and
	 * Delete permanently (WordPress's own links, with their nonces).
	 *
	 * @param WP_Post $post  The submission.
	 * @param bool    $read  Whether it was read.
	 * @param bool    $trash Whether the list is the Trash.
	 * @param string  $name  Who sent it.
	 */
	private static function menu( WP_Post $post, bool $read, bool $trash, string $name ): string {
		$id    = (int) $post->ID;
		$items = array( array( __( 'Open', 'wpbun-ai-builder' ), WPBun_AI_Builder_Messages_One::url( $id ), false ) );
		if ( $trash ) {
			$items[] = array( __( 'Restore', 'wpbun-ai-builder' ), wp_nonce_url( admin_url( 'post.php?post=' . $id . '&action=untrash' ), 'untrash-post_' . $id ), false );
			$items[] = array( __( 'Delete permanently', 'wpbun-ai-builder' ), (string) get_delete_post_link( $id, '', true ), true );
		} else {
			$items[] = array( $read ? __( 'Mark as unread', 'wpbun-ai-builder' ) : __( 'Mark as read', 'wpbun-ai-builder' ), WPBun_AI_Builder_Messages_Screen::toggle_url( $id, ! $read ), false );
			$email   = WPBun_AI_Builder_Messages_Store::detail( $id, 'email' );
			if ( '' !== $email ) {
				$items[] = array( __( 'Reply by email', 'wpbun-ai-builder' ), 'mailto:' . $email, false );
			}
			$items[] = array( __( 'Move to Trash', 'wpbun-ai-builder' ), (string) get_delete_post_link( $id ), true );
		}
		$out = '';
		foreach ( $items as $item ) {
			$out .= '<a class="' . esc_attr( $item[2] ? WPBun_AI_Builder_Ui::MENU_ITEM_DANGER : WPBun_AI_Builder_Ui::MENU_ITEM ) . '" href="' . esc_url( $item[1], array( 'http', 'https', 'mailto' ) ) . '">' . esc_html( $item[0] ) . '</a>';
		}
		/* translators: %s: who sent it. */
		$label = sprintf( __( 'Actions for %s', 'wpbun-ai-builder' ), $name );

		return '<details class="relative inline-block text-left" data-wbm-menu><summary class="' . esc_attr( WPBun_AI_Builder_Ui::MENU_TRIGGER ) . '" title="' . esc_attr__( 'More', 'wpbun-ai-builder' ) . '">' . WPBun_AI_Builder_Ui::icon( 'more' ) . '<span class="sr-only">' . esc_html( $label ) . '</span></summary><div class="' . esc_attr( WPBun_AI_Builder_Ui::MENU_PANEL ) . '">' . $out . '</div></details>';
	}

	/**
	 * Nothing to list: why, and what to do.
	 *
	 * @param array $state view, search, page.
	 */
	private static function nothing( array $state ): void {
		if ( '' !== $state['search'] ) {
			$words = array( __( 'No submissions match your search', 'wpbun-ai-builder' ), __( 'Try a name, an email address or a word from the message.', 'wpbun-ai-builder' ) );
		} elseif ( 'trash' === $state['view'] ) {
			$words = array( __( 'The Trash is empty', 'wpbun-ai-builder' ), __( 'Submissions you move to the Trash show here until you delete them.', 'wpbun-ai-builder' ) );
		} elseif ( 'unread' === $state['view'] ) {
			$words = array( __( 'You have read every submission', 'wpbun-ai-builder' ), __( 'New ones show here until you open them.', 'wpbun-ai-builder' ) );
		} else {
			$words = array( __( 'No submissions yet', 'wpbun-ai-builder' ), __( 'When a visitor sends a form on your website or in a popup, it shows here and is emailed to you.', 'wpbun-ai-builder' ) );
		}
		echo '<section class="' . esc_attr( WPBun_AI_Builder_Ui::CARD ) . '" data-wbm-empty>' . WPBun_AI_Builder_Ui::empty_state( 'inbox', $words[0], $words[1] ) . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui.
	}
}
