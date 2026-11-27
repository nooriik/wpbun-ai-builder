<?php
/**
 * WPBun AI Builder > Submissions, drawn by the plugin in the WPBun app's look (the class strings of
 * WPBun_AI_Builder_Ui): the header bar with Export CSV, where submissions are emailed, All / Unread / Trash, search,
 * the app's DataTable with bulk actions, and paging. The address stays WordPress's list of the post type
 * (edit.php?post_type=wpbun_message), so the menu and every link to it keep working; on that screen WordPress's own
 * list table is not drawn: load-edit.php prints the page and stops.
 *
 * The rows: WPBun_AI_Builder_Messages_Rows. The bulk actions: WPBun_AI_Builder_Messages_Bulk (admin-post.php, with a
 * nonce). One submission: WPBun_AI_Builder_Messages_One. Hooks for scripts and tests: data-wbm-*.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The list of submissions.
 */
final class WPBun_AI_Builder_Messages_Inbox {

	/**
	 * Submissions on one page.
	 */
	const PER_PAGE = 20;

	/**
	 * On the list of submissions: print the plugin's page in wp-admin's frame, and stop.
	 */
	public static function take_over(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( null === $screen || 'edit-' . WPBun_AI_Builder_Options::POSTS_MESSAGE !== $screen->id || ! current_user_can( WPBun_AI_Builder_Contact_Messages::CAPABILITY ) ) {
			return;
		}
		$GLOBALS['title'] = __( 'Submissions', 'wpbun-ai-builder' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The title of wp-admin's own page.
		add_filter( 'screen_options_show_screen', '__return_false' );
		require_once ABSPATH . 'wp-admin/admin-header.php';
		self::render( self::state() );
		require ABSPATH . 'wp-admin/admin-footer.php';
		exit;
	}

	/**
	 * What the address asks for: the view (all, unread, trash), the search and the page.
	 *
	 * @return array{view: string, search: string, page: int}
	 */
	public static function state(): array {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only picks what to list.
		$view = isset( $_GET['post_status'] ) && 'trash' === $_GET['post_status'] ? 'trash' : ( isset( $_GET['wpbun_unread'] ) ? 'unread' : 'all' );

		return array(
			'view'   => $view,
			'search' => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
			'page'   => isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1,
		);
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * The address of the list for a state.
	 *
	 * @param array $state view, search, page.
	 */
	public static function url( array $state ): string {
		$args = array(
			'post_status'  => 'trash' === ( $state['view'] ?? '' ) ? 'trash' : null,
			'wpbun_unread' => 'unread' === ( $state['view'] ?? '' ) ? '1' : null,
			's'            => '' !== ( $state['search'] ?? '' ) ? $state['search'] : null,
			'paged'        => ( $state['page'] ?? 1 ) > 1 ? (int) $state['page'] : null,
		);

		return add_query_arg( array_filter( $args, 'is_scalar' ), WPBun_AI_Builder_Messages_Store::list_url() );
	}

	/**
	 * The submissions of a state, newest first.
	 *
	 * @param array $state view, search, page.
	 */
	public static function query( array $state ): WP_Query {
		$args = array(
			'post_type'      => WPBun_AI_Builder_Options::POSTS_MESSAGE,
			'post_status'    => 'trash' === $state['view'] ? 'trash' : 'private',
			'posts_per_page' => self::PER_PAGE,
			'paged'          => $state['page'],
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		if ( '' !== $state['search'] ) {
			$args['s'] = $state['search'];
		}
		if ( 'unread' === $state['view'] ) {
			$args['meta_key']   = WPBun_AI_Builder_Contact_Messages::META['read']; // phpcs:ignore WordPress.DB.SlowDBQuery -- A short list of private posts.
			$args['meta_value'] = '0'; // phpcs:ignore WordPress.DB.SlowDBQuery
		}

		return new WP_Query( $args );
	}

	/**
	 * The page.
	 *
	 * @param array $state view, search, page.
	 */
	public static function render( array $state ): void {
		$query     = self::query( $state );
		$head_html = WPBun_AI_Builder_Ui::page_head(
			__( 'Submissions', 'wpbun-ai-builder' ),
			__( 'What visitors sent through the forms on your website and in your popups. Open one to read it and reply.', 'wpbun-ai-builder' ),
			WPBun_AI_Builder_Ui::button( __( 'Export CSV', 'wpbun-ai-builder' ), 'secondary', array( 'href' => WPBun_AI_Builder_Messages_Export::url() ) )
		);
		echo '<div class="wrap wbs" id="wpbun-messages" data-wbm-root>' . $head_html . '<hr class="wp-header-end">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui.
		echo WPBun_AI_Builder_Messages_Bulk::notice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui.
		echo '<div class="space-y-4">';
		self::recipient_card();
		self::toolbar( $state );
		WPBun_AI_Builder_Messages_Rows::table( $query, $state );
		self::paging( $query, $state );
		echo '</div></div>';
	}

	/**
	 * All, Unread and Trash with their counts on the left, the search on the right.
	 *
	 * @param array $state view, search, page.
	 */
	private static function toolbar( array $state ): void {
		$counts = wp_count_posts( WPBun_AI_Builder_Options::POSTS_MESSAGE );
		$views  = array(
			'all'    => array( __( 'All', 'wpbun-ai-builder' ), (int) ( $counts->private ?? 0 ) ),
			'unread' => array( __( 'Unread', 'wpbun-ai-builder' ), WPBun_AI_Builder_Messages_Store::unread() ),
			'trash'  => array( __( 'Trash', 'wpbun-ai-builder' ), (int) ( $counts->trash ?? 0 ) ),
		);
		echo '<div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"><nav class="flex flex-wrap gap-2" aria-label="' . esc_attr__( 'Show', 'wpbun-ai-builder' ) . '" data-wbm-views>';
		foreach ( $views as $view => $one ) {
			$current = $view === $state['view'];
			echo '<a class="' . esc_attr( WPBun_AI_Builder_Ui::FILTER_TAB . ' ' . WPBun_AI_Builder_Ui::FILTER_TAB_STATE ) . '" href="' . esc_url( self::url( array( 'view' => $view ) ) ) . '" data-view="' . esc_attr( $view ) . '"' . ( $current ? ' aria-current="page"' : '' ) . '>' . esc_html( $one[0] ) . '<span class="' . esc_attr( WPBun_AI_Builder_Ui::FILTER_COUNT ) . '">' . esc_html( number_format_i18n( $one[1] ) ) . '</span></a>';
		}
		echo '</nav><form method="get" action="' . esc_url( admin_url( 'edit.php' ) ) . '" role="search" class="w-full sm:w-72" data-wbm-search>';
		echo '<input type="hidden" name="post_type" value="' . esc_attr( WPBun_AI_Builder_Options::POSTS_MESSAGE ) . '">';
		if ( 'all' !== $state['view'] ) {
			echo 'trash' === $state['view'] ? '<input type="hidden" name="post_status" value="trash">' : '<input type="hidden" name="wpbun_unread" value="1">';
		}
		echo '<label class="sr-only" for="wbm-search">' . esc_html__( 'Search submissions', 'wpbun-ai-builder' ) . '</label>';
		echo '<div class="flex h-9 items-center rounded-md border border-[#d4d4d8] bg-white text-[#141B38] shadow-sm transition-shadow [&:has(input:focus)]:border-[#3D8BD9] [&:has(input:focus)]:ring [&:has(input:focus)]:ring-[#E7F4FF]"><span class="flex shrink-0 items-center pl-3 text-[#6b7280]">' . WPBun_AI_Builder_Ui::icon( 'search' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A fixed icon.
		echo '<input type="search" id="wbm-search" name="s" value="' . esc_attr( $state['search'] ) . '" placeholder="' . esc_attr__( 'Search by name, email or words', 'wpbun-ai-builder' ) . '" class="h-full w-full min-w-0 rounded-[inherit] !border-none bg-transparent !px-3 !py-0 text-sm text-[#27272a] !shadow-none placeholder:text-[#6b7280] focus:outline-none focus:ring-0"></div></form></div>';
	}

	/**
	 * "Showing 1–20 of 45" and the pages, as the app's Pagination.
	 *
	 * @param WP_Query $query The list.
	 * @param array    $state view, search, page.
	 */
	private static function paging( WP_Query $query, array $state ): void {
		$total = (int) $query->found_posts;
		$pages = (int) $query->max_num_pages;
		if ( $total < 1 ) {
			return;
		}
		$first = ( $state['page'] - 1 ) * self::PER_PAGE + 1;
		$last  = min( $total, $state['page'] * self::PER_PAGE );
		/* translators: 1: first row, 2: last row, 3: all rows. */
		echo '<div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between" data-wbm-paging><p class="' . esc_attr( WPBun_AI_Builder_Ui::PAGE_SUMMARY ) . '">' . esc_html( sprintf( __( 'Showing %1$s–%2$s of %3$s', 'wpbun-ai-builder' ), number_format_i18n( $first ), number_format_i18n( $last ), number_format_i18n( $total ) ) ) . '</p>';
		if ( $pages > 1 ) {
			echo '<nav class="inline-flex flex-wrap items-center gap-1" aria-label="' . esc_attr__( 'Pages', 'wpbun-ai-builder' ) . '">';
			self::page_link( $state, $state['page'] - 1, $pages, 'chevron-left', __( 'Previous page', 'wpbun-ai-builder' ) );
			for ( $n = max( 1, $state['page'] - 2 ); $n <= min( $pages, $state['page'] + 2 ); $n++ ) {
				$class = WPBun_AI_Builder_Ui::PAGE_LINK . ' ' . ( $n === $state['page'] ? WPBun_AI_Builder_Ui::PAGE_ACTIVE : WPBun_AI_Builder_Ui::PAGE_IDLE );
				echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( self::url( array( 'page' => $n ) + $state ) ) . '"' . ( $n === $state['page'] ? ' aria-current="page"' : '' ) . '>' . esc_html( number_format_i18n( $n ) ) . '</a>';
			}
			self::page_link( $state, $state['page'] + 1, $pages, 'chevron-right', __( 'Next page', 'wpbun-ai-builder' ) );
			echo '</nav>';
		}
		echo '</div>';
	}

	/**
	 * Previous or Next: a link, or a grey box at either end.
	 *
	 * @param array  $state view, search, page.
	 * @param int    $to    The page it goes to.
	 * @param int    $pages How many pages.
	 * @param string $icon  Its icon.
	 * @param string $label What it says to a screen reader.
	 */
	private static function page_link( array $state, int $to, int $pages, string $icon, string $label ): void {
		$icon_html = WPBun_AI_Builder_Ui::icon( $icon ) . '<span class="sr-only">' . esc_html( $label ) . '</span>';
		if ( $to < 1 || $to > $pages ) {
			echo '<span class="' . esc_attr( WPBun_AI_Builder_Ui::PAGE_LINK . ' ' . WPBun_AI_Builder_Ui::PAGE_OFF ) . '" aria-disabled="true">' . $icon_html . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.

			return;
		}
		echo '<a class="' . esc_attr( WPBun_AI_Builder_Ui::PAGE_LINK . ' ' . WPBun_AI_Builder_Ui::PAGE_IDLE ) . '" href="' . esc_url( self::url( array( 'page' => $to ) + $state ) ) . '">' . $icon_html . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	}

	/**
	 * Where submissions are emailed, with the field to change it: a card with one row.
	 */
	private static function recipient_card(): void {
		$to = WPBun_AI_Builder_Form_Mailer::recipient();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only shows a sentence after a save.
		$saved = isset( $_GET['wpbun_to'] ) ? sanitize_key( wp_unslash( $_GET['wpbun_to'] ) ) : '';
		$said  = array(
			'saved' => array( 'text-[#166534]', 'status', __( 'Saved. New submissions go to this address.', 'wpbun-ai-builder' ) ),
			'bad'   => array( 'text-[#991b1b]', 'alert', __( 'That is not an email address. Nothing was changed.', 'wpbun-ai-builder' ) ),
		);
		echo '<section class="' . esc_attr( WPBun_AI_Builder_Ui::CARD ) . '" data-wbm-to><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="' . esc_attr( WPBun_AI_Builder_Ui::ROW ) . '">';
		echo '<input type="hidden" name="action" value="wpbun_message_to">';
		wp_nonce_field( 'wpbun_message_to' );
		echo '<div class="min-w-0"><label class="' . esc_attr( WPBun_AI_Builder_Ui::ROW_LABEL ) . '" for="wpbun-message-to">' . esc_html__( 'Where submissions are emailed', 'wpbun-ai-builder' ) . '</label>';
		echo '<p class="' . esc_attr( WPBun_AI_Builder_Ui::ROW_HINT ) . '">' . esc_html__( 'Every submission is also kept here, even when the email does not arrive.', 'wpbun-ai-builder' ) . '</p>';
		if ( isset( $said[ $saved ] ) ) {
			echo '<p class="mt-1 text-sm ' . esc_attr( $said[ $saved ][0] ) . '" role="' . esc_attr( $said[ $saved ][1] ) . '" data-wbm-to-said>' . esc_html( $said[ $saved ][2] ) . '</p>';
		}
		echo '</div><div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-center"><input type="email" id="wpbun-message-to" name="to" class="' . esc_attr( WPBun_AI_Builder_Ui::INPUT ) . ' sm:w-72" value="' . esc_attr( $to ) . '" required' . ( 'bad' === $saved ? ' aria-invalid="true"' : '' ) . '>';
		echo WPBun_AI_Builder_Ui::button( __( 'Save address', 'wpbun-ai-builder' ), 'secondary', array( 'type' => 'submit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui.
		echo '</div></form></section>';
	}
}
