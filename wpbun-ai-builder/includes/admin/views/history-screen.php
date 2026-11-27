<?php
/**
 * WPBun AI Builder > History. Drawn by WPBun_AI_Builder_History_Screen::render(), which gives it `$view`:
 *
 *   filter, paged, pages, total   the filter shown, the page of it, how many pages and rows it has
 *   counts, names                 each filter's count and name
 *   rows                          the rows of this page (WPBun_AI_Builder_History_Rows, with `when` and `ago`)
 *   keep                          how many versions the site keeps
 *   rest, nonce                   where Undo of a version goes (POST /edit/undo), and its nonce
 *   ajax, ajax_ok                 where Undo of a builder step goes (admin-ajax), and its nonce
 *
 * Hooks: data-history-root (with the addresses and the confirm Modal's words), data-history-undo (a row's Undo:
 * its id, data-source version or log, data-what), data-history-line (the line a failed Undo shows),
 * data-history-filter (a filter tab).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

$wpbun_ui = 'WPBun_AI_Builder_Ui';

$wpbun_head_html = WPBun_AI_Builder_Ui::page_head( __( 'History', 'wpbun-ai-builder' ) );

$wpbun_tabs_html = '';
foreach ( $view['names'] as $wpbun_key => $wpbun_name ) {
	$wpbun_tabs_html .= '<a class="' . esc_attr( $wpbun_ui::FILTER_TAB . ' ' . $wpbun_ui::FILTER_TAB_STATE ) . '" href="' . esc_url( WPBun_AI_Builder_History_Screen::url( $wpbun_key ) ) . '" data-history-filter="' . esc_attr( $wpbun_key ) . '"'
		. ( $wpbun_key === $view['filter'] ? ' aria-current="page"' : '' ) . '>' . esc_html( $wpbun_name )
		. '<span class="' . esc_attr( $wpbun_ui::FILTER_COUNT ) . '">' . esc_html( number_format_i18n( (int) $view['counts'][ $wpbun_key ] ) ) . '</span></a>';
}

$wpbun_line_html = WPBun_AI_Builder_Ui::alert(
	'error',
	'<p data-history-line-text></p>',
	array(
		'data-history-line' => '',
		'tabindex'          => '-1',
		'hidden'            => true,
		'class'             => 'mb-4',
	)
);

$wpbun_paging_html = '';
if ( $view['pages'] > 1 ) {
	$wpbun_links = '';
	for ( $wpbun_n = 1; $wpbun_n <= $view['pages']; $wpbun_n++ ) {
		$wpbun_on     = $wpbun_n === $view['paged'];
		$wpbun_links .= '<a class="' . esc_attr( $wpbun_ui::PAGE_LINK . ' ' . ( $wpbun_on ? $wpbun_ui::PAGE_ACTIVE : $wpbun_ui::PAGE_IDLE ) ) . '" href="' . esc_url( WPBun_AI_Builder_History_Screen::url( $view['filter'], $wpbun_n ) ) . '"' . ( $wpbun_on ? ' aria-current="page"' : '' ) . '>' . esc_html( number_format_i18n( $wpbun_n ) ) . '</a>';
	}
	$wpbun_first        = ( $view['paged'] - 1 ) * WPBun_AI_Builder_History_Rows::PER_PAGE + 1;
	$wpbun_last         = min( $view['total'], $view['paged'] * WPBun_AI_Builder_History_Rows::PER_PAGE );
	$wpbun_paging_html  = '<nav class="mt-4 flex flex-wrap items-center justify-between gap-3" aria-label="' . esc_attr__( 'Pages of the history', 'wpbun-ai-builder' ) . '">';
	/* translators: 1: first row shown, 2: last row shown, 3: how many rows. */
	$wpbun_paging_html .= '<p class="' . esc_attr( $wpbun_ui::PAGE_SUMMARY ) . '">' . esc_html( sprintf( __( '%1$s to %2$s of %3$s', 'wpbun-ai-builder' ), number_format_i18n( $wpbun_first ), number_format_i18n( $wpbun_last ), number_format_i18n( $view['total'] ) ) ) . '</p>';
	$wpbun_paging_html .= '<div class="flex flex-wrap gap-1">' . $wpbun_links . '</div></nav>';
}
?>
<div class="wrap wpbun-ai wbs" id="wpbun-history" data-history-root
	data-rest="<?php echo esc_url( $view['rest'] ); ?>" data-nonce="<?php echo esc_attr( $view['nonce'] ); ?>"
	data-ajax="<?php echo esc_url( $view['ajax'] ); ?>" data-ajax-nonce="<?php echo esc_attr( $view['ajax_ok'] ); ?>"
	data-ask-title="<?php esc_attr_e( 'Undo this change?', 'wpbun-ai-builder' ); ?>"
	data-ask-yes="<?php esc_attr_e( 'Undo', 'wpbun-ai-builder' ); ?>"
	data-ask-no="<?php esc_attr_e( 'Cancel', 'wpbun-ai-builder' ); ?>"
	data-ask-text="<?php esc_attr_e( '"%s" is taken back. The undo is a change of its own, so you can undo it too.', 'wpbun-ai-builder' ); ?>"
	data-failed="<?php esc_attr_e( 'The change could not be undone. Reload this page and try again.', 'wpbun-ai-builder' ); ?>">
	<?php echo $wpbun_head_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
	<hr class="wp-header-end">

	<div>
		<?php echo $wpbun_line_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
		<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
			<nav class="flex min-w-0 max-w-full flex-wrap gap-2" aria-label="<?php esc_attr_e( 'Show changes to', 'wpbun-ai-builder' ); ?>">
				<?php echo $wpbun_tabs_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>
			</nav>
			<p class="text-sm text-[#6b7280]">
				<?php
				/* translators: %s: how many versions the site keeps. */
				echo esc_html( sprintf( __( 'The site keeps the newest %s changes.', 'wpbun-ai-builder' ), number_format_i18n( $view['keep'] ) ) );
				?>
			</p>
		</div>

		<?php if ( array() === $view['rows'] ) : ?>
			<div class="<?php echo esc_attr( $wpbun_ui::CARD ); ?>">
				<?php
				$wpbun_empty_html = 'all' === $view['filter']
					? WPBun_AI_Builder_Ui::empty_state( 'history', __( 'No changes yet', 'wpbun-ai-builder' ), __( 'Each change to your website shows here, with who made it and a way to undo it.', 'wpbun-ai-builder' ) )
					: WPBun_AI_Builder_Ui::empty_state( 'history', __( 'No changes of this kind', 'wpbun-ai-builder' ), '', WPBun_AI_Builder_Ui::button( __( 'Show all changes', 'wpbun-ai-builder' ), 'secondary', array( 'href' => WPBun_AI_Builder_History_Screen::url() ) ) );
				echo $wpbun_empty_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui.
				?>
			</div>
		<?php else : ?>
			<div class="<?php echo esc_attr( $wpbun_ui::TABLE_FRAME ); ?>">
				<table class="w-full">
					<caption class="sr-only"><?php esc_html_e( 'Changes to your website, newest first', 'wpbun-ai-builder' ); ?></caption>
					<thead class="<?php echo esc_attr( $wpbun_ui::TABLE_HEAD ); ?>">
						<tr>
							<th scope="col" class="<?php echo esc_attr( $wpbun_ui::TABLE_TH ); ?>"><?php esc_html_e( 'Change', 'wpbun-ai-builder' ); ?></th>
							<th scope="col" class="<?php echo esc_attr( $wpbun_ui::TABLE_TH ); ?> max-sm:hidden"><?php esc_html_e( 'By', 'wpbun-ai-builder' ); ?></th>
							<th scope="col" class="<?php echo esc_attr( $wpbun_ui::TABLE_TH ); ?> max-sm:hidden"><?php esc_html_e( 'Page', 'wpbun-ai-builder' ); ?></th>
							<th scope="col" class="<?php echo esc_attr( $wpbun_ui::TABLE_TH ); ?> max-sm:hidden"><?php esc_html_e( 'When', 'wpbun-ai-builder' ); ?></th>
							<th scope="col" class="<?php echo esc_attr( $wpbun_ui::TABLE_TH ); ?> text-right"><span class="sr-only"><?php esc_html_e( 'Undo', 'wpbun-ai-builder' ); ?></span></th>
						</tr>
					</thead>
					<tbody class="<?php echo esc_attr( $wpbun_ui::TABLE_BODY ); ?>">
						<?php foreach ( $view['rows'] as $wpbun_row ) : ?>
							<tr class="<?php echo esc_attr( $wpbun_ui::TABLE_ROW ); ?>" data-history-row="<?php echo esc_attr( $wpbun_row['id'] ); ?>">
								<td class="<?php echo esc_attr( $wpbun_ui::TABLE_CELL ); ?> text-[#141B38] sm:min-w-[220px]"><?php echo esc_html( $wpbun_row['what'] ); ?>
									<?php // On a phone the other columns are one grey line under the change. ?>
									<span class="mt-1 block text-sm text-[#6b7280] sm:hidden"><?php echo esc_html( $wpbun_row['by'] . ' · ' . ( '' === $wpbun_row['page'] ? __( 'Whole site', 'wpbun-ai-builder' ) : $wpbun_row['page'] ) . ' · ' . $wpbun_row['ago'] ); ?></span></td>
								<td class="<?php echo esc_attr( $wpbun_ui::TABLE_CELL ); ?> whitespace-nowrap max-sm:hidden" data-by="<?php echo esc_attr( $wpbun_row['by_kind'] ); ?>"><?php echo esc_html( $wpbun_row['by'] ); ?></td>
								<td class="<?php echo esc_attr( $wpbun_ui::TABLE_CELL ); ?> min-w-[120px] max-sm:hidden"><?php echo esc_html( '' === $wpbun_row['page'] ? __( 'Whole site', 'wpbun-ai-builder' ) : $wpbun_row['page'] ); ?></td>
								<td class="<?php echo esc_attr( $wpbun_ui::TABLE_CELL ); ?> whitespace-nowrap max-sm:hidden"><span title="<?php echo esc_attr( $wpbun_row['when'] ); ?>"><?php echo esc_html( $wpbun_row['ago'] ); ?></span></td>
								<td class="<?php echo esc_attr( $wpbun_ui::TABLE_CELL ); ?> text-right">
									<?php if ( $wpbun_row['undone'] ) : ?>
										<?php $wpbun_badge_html = WPBun_AI_Builder_Ui::badge( __( 'Undone', 'wpbun-ai-builder' ), 'neutral' ); ?>
										<?php echo $wpbun_badge_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
									<?php else : ?>
										<button type="button" class="<?php echo esc_attr( $wpbun_ui::button_class( 'secondary' ) ); ?>" data-history-undo="<?php echo esc_attr( $wpbun_row['id'] ); ?>" data-source="<?php echo esc_attr( $wpbun_row['source'] ); ?>" data-what="<?php echo esc_attr( $wpbun_row['what'] ); ?>"><?php esc_html_e( 'Undo', 'wpbun-ai-builder' ); ?><span class="sr-only"> <?php echo esc_html( $wpbun_row['what'] ); ?></span></button>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php echo $wpbun_paging_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>
		<?php endif; ?>
	</div>
</div>
<?php
