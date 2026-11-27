<?php
/**
 * The markup of WPBun AI Builder > Popups. Drawn by WPBun_AI_Builder_Popups_Screen::render(), which gives it
 * `$view`: cards (WPBun_AI_Builder_Popups_Cards::card() each), designs (WPBun_AI_Builder_Popups_Designs_Offer::all()),
 * notice (`kind`, `text`, or null), trash (how many in the Trash), max (most popups).
 *
 * The app's class strings (WPBun_AI_Builder_Ui): the list is its DataTable, the row's Duplicate and Trash its
 * ActionMenu, the empty list its EmptyState and Add new its Modal with option tiles. Hooks: data-wbp-*.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

$wpbun_ui   = 'WPBun_AI_Builder_Ui';
$wpbun_post = admin_url( 'admin-post.php' );
$wpbun_full = count( $view['cards'] ) >= $view['max'];
/*
 * The popup's small drawing: a page with the popup's shape on it, in the Name column ($small) and on the design
 * tiles. The box of each kind: in the middle (modal), in a corner, a bar at the top or bottom, or the whole page.
 */
$wpbun_shot = static function ( string $kind, bool $small = false ): string {
	$boxes  = array(
		'modal'  => 'top-1/2 left-1/2 w-[40%] -translate-x-1/2 -translate-y-1/2 flex-col',
		'corner' => 'right-[6%] bottom-[8%] w-[32%] flex-col',
		'top'    => 'inset-x-0 top-0 flex-row items-center !rounded-none',
		'bottom' => 'inset-x-0 bottom-0 flex-row items-center !rounded-none',
		'full'   => 'inset-1 flex-col items-center justify-center',
	);
	$bar    = in_array( $kind, array( 'top', 'bottom' ), true ) ? ' flex-1' : ( 'full' === $kind ? ' w-2/5' : '' );
	$line   = 'block rounded-[3px] bg-[#e5e7eb] ' . ( $small ? 'h-0.5' : 'h-1.5' );
	$dash   = 'block rounded-sm ' . ( $small ? 'h-0.5' : 'h-1' );
	$page   = $small ? 'absolute inset-x-1.5 inset-y-[5px] flex flex-col gap-[3px] rounded bg-white p-1 shadow-sm' : 'absolute inset-[12%] flex flex-col gap-[8%] rounded bg-white p-[8%] shadow-sm';
	$shade  = in_array( $kind, array( 'modal', 'full' ), true ) ? '<span class="absolute inset-0 rounded-[inherit] bg-[#141B38]/[0.18]"></span>' : '';
	$box    = 'absolute flex rounded-[3px] border border-[#e5e7eb] bg-white shadow-popover ' . ( $small ? 'gap-px p-0.5 ' : 'gap-[3px] p-[4%] ' ) . ( $boxes[ $kind ] ?? $boxes['modal'] );

	return '<span class="' . esc_attr( $page ) . '" aria-hidden="true"><span class="' . esc_attr( $line ) . ' w-[70%]"></span><span class="' . esc_attr( $line ) . ' w-[45%]"></span><span class="' . esc_attr( $line ) . ' w-[70%]"></span>'
		. $shade . '<span class="' . esc_attr( $box ) . '"><span class="' . esc_attr( $dash . ' bg-[#0057A5] w-full' . $bar ) . '"></span><span class="' . esc_attr( $dash . ' bg-[#d1d5db] w-3/5' . $bar ) . '"></span></span></span>';
};
$wpbun_right = '';
if ( $view['trash'] > 0 ) {
	/* translators: %d: popups in the Trash. */
	$wpbun_right .= WPBun_AI_Builder_Ui::button( sprintf( __( 'Trash (%d)', 'wpbun-ai-builder' ), $view['trash'] ), 'link', array( 'href' => admin_url( 'edit.php?post_type=' . WPBun_AI_Builder_Options::POSTS_POPUP . '&post_status=trash' ) ) );
}
$wpbun_add    = array(
	'data-wbp-add' => '',
	'disabled'     => $wpbun_full,
	'title'        => $wpbun_full ? __( 'This site has the most popups it can have. Move one to the Trash first.', 'wpbun-ai-builder' ) : null,
);
$wpbun_right .= WPBun_AI_Builder_Ui::button( __( 'Add new popup', 'wpbun-ai-builder' ), 'primary', $wpbun_add );
$wpbun_html   = WPBun_AI_Builder_Ui::page_head( __( 'Popups', 'wpbun-ai-builder' ), __( 'Forms, offers and news over your pages. Turn one on, change it in the editor, or start from a design.', 'wpbun-ai-builder' ), $wpbun_right );
$wpbun_th     = $wpbun_ui::TABLE_TH;
$wpbun_td     = $wpbun_ui::TABLE_CELL;
?>
<div class="wrap wpbun-ai wbs" id="wpbun-popups">
	<?php echo $wpbun_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
	<hr class="wp-header-end">
	<?php if ( null !== $view['notice'] ) : ?>
		<?php $wpbun_html = WPBun_AI_Builder_Ui::alert( $view['notice']['kind'], esc_html( $view['notice']['text'] ), array( 'class' => 'mb-4' ) ); echo $wpbun_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
	<?php endif; ?>

	<?php if ( array() === $view['cards'] ) : ?>
		<section class="<?php echo esc_attr( $wpbun_ui::CARD ); ?>" data-wbp-empty>
			<?php
			$wpbun_html = WPBun_AI_Builder_Ui::empty_state(
				'layers',
				__( 'No popups yet', 'wpbun-ai-builder' ),
				__( 'Ask for an email address, offer a free quote or share news. Pick a design to start; it stays off until you turn it on.', 'wpbun-ai-builder' ),
				WPBun_AI_Builder_Ui::button( __( 'Add new popup', 'wpbun-ai-builder' ), 'primary', array( 'data-wbp-add' => '' ) )
			);
			echo $wpbun_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui.
			?>
		</section>
	<?php else : ?>
		<div class="<?php echo esc_attr( $wpbun_ui::TABLE_FRAME ); ?> relative" data-wbp-list>
			<table class="min-w-full">
				<thead class="<?php echo esc_attr( $wpbun_ui::TABLE_HEAD ); ?>">
					<tr>
						<th scope="col" class="<?php echo esc_attr( $wpbun_th ); ?>"><?php esc_html_e( 'Name', 'wpbun-ai-builder' ); ?></th>
						<th scope="col" class="<?php echo esc_attr( $wpbun_th ); ?>"><?php esc_html_e( 'Kind', 'wpbun-ai-builder' ); ?></th>
						<th scope="col" class="<?php echo esc_attr( $wpbun_th ); ?>"><?php esc_html_e( 'Opens', 'wpbun-ai-builder' ); ?></th>
						<th scope="col" class="<?php echo esc_attr( $wpbun_th ); ?>"><?php esc_html_e( 'Where it shows', 'wpbun-ai-builder' ); ?></th>
						<th scope="col" class="<?php echo esc_attr( $wpbun_th ); ?> !text-right"><?php esc_html_e( 'Shown', 'wpbun-ai-builder' ); ?></th>
						<th scope="col" class="<?php echo esc_attr( $wpbun_th ); ?> !text-right"><?php esc_html_e( 'Closed', 'wpbun-ai-builder' ); ?></th>
						<th scope="col" class="<?php echo esc_attr( $wpbun_th ); ?> !text-right"><?php esc_html_e( 'Form sent', 'wpbun-ai-builder' ); ?></th>
						<th scope="col" class="<?php echo esc_attr( $wpbun_th ); ?>"><?php esc_html_e( 'On', 'wpbun-ai-builder' ); ?></th>
						<th scope="col" class="<?php echo esc_attr( $wpbun_th ); ?>"><span class="sr-only"><?php esc_html_e( 'Actions', 'wpbun-ai-builder' ); ?></span></th>
					</tr>
				</thead>
				<tbody class="<?php echo esc_attr( $wpbun_ui::TABLE_BODY ); ?>">
					<?php foreach ( $view['cards'] as $card ) : ?>
						<tr class="<?php echo esc_attr( $wpbun_ui::TABLE_ROW ); ?>" data-wbp-row data-on="<?php echo esc_attr( $card['on'] ? 'true' : 'false' ); ?>">
							<td class="<?php echo esc_attr( $wpbun_td ); ?>">
								<div class="flex items-center gap-3">
									<a class="relative block h-10 w-14 shrink-0 overflow-hidden rounded-md border border-[#e5e7eb] bg-[#f3f4f6]" href="<?php echo esc_url( $card['edit'] ); ?>" tabindex="-1" aria-hidden="true"><?php $wpbun_html = $wpbun_shot( $card['kind'], true ); echo $wpbun_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?></a>
									<span class="flex min-w-0 flex-col">
										<a class="<?php echo esc_attr( $wpbun_ui::TABLE_NAME ); ?> hover:text-[#0057A5] hover:underline" href="<?php echo esc_url( $card['edit'] ); ?>" data-wbp-name><?php echo esc_html( $card['title'] ); ?></a>
										<code class="<?php echo esc_attr( $wpbun_ui::TABLE_SUB ); ?> whitespace-nowrap bg-transparent p-0 font-mono">#popup-<?php echo esc_html( $card['name'] ); ?></code>
									</span>
								</div>
							</td>
							<td class="<?php echo esc_attr( $wpbun_td ); ?> whitespace-nowrap"><?php echo esc_html( $card['kind_label'] ); ?></td>
							<td class="<?php echo esc_attr( $wpbun_td ); ?> min-w-[140px]"><?php echo esc_html( $card['ways'] ); ?></td>
							<td class="<?php echo esc_attr( $wpbun_td ); ?> min-w-[160px]"><?php echo esc_html( $card['where'] ); ?></td>
							<td class="<?php echo esc_attr( $wpbun_td ); ?> text-right tabular-nums"><?php echo esc_html( number_format_i18n( $card['numbers']['shown'] ) ); ?></td>
							<td class="<?php echo esc_attr( $wpbun_td ); ?> text-right tabular-nums"><?php echo esc_html( number_format_i18n( $card['numbers']['closed'] ) ); ?></td>
							<td class="<?php echo esc_attr( $wpbun_td ); ?> text-right tabular-nums"><?php echo esc_html( number_format_i18n( $card['numbers']['sent'] ) ); ?></td>
							<td class="<?php echo esc_attr( $wpbun_td ); ?>">
								<form method="post" action="<?php echo esc_url( $wpbun_post ); ?>" class="flex">
									<?php $wpbun_html = WPBun_AI_Builder_Popups_Actions::fields( 'wpbun_popup_switch', $card['id'] ); echo $wpbun_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
									<button type="submit" class="group <?php echo esc_attr( $wpbun_ui::SWITCH_TRACK ); ?>" role="switch" aria-checked="<?php echo esc_attr( $card['on'] ? 'true' : 'false' ); ?>" data-wbp-switch>
										<span aria-hidden="true" class="<?php echo esc_attr( $wpbun_ui::SWITCH_KNOB ); ?>"></span>
										<span class="sr-only">
										<?php
										/* translators: %s: popup title. */
										echo esc_html( sprintf( __( 'Show %s on the website', 'wpbun-ai-builder' ), $card['title'] ) );
										?>
										</span>
									</button>
								</form>
							</td>
							<td class="<?php echo esc_attr( $wpbun_td ); ?> text-right">
								<div class="flex items-center justify-end gap-2">
									<?php
									$wpbun_html  = WPBun_AI_Builder_Ui::button( __( 'Edit', 'wpbun-ai-builder' ), 'secondary', array( 'href' => $card['edit'] ) );
									$wpbun_html .= '<a class="' . esc_attr( WPBun_AI_Builder_Ui::button_class( 'secondary' ) ) . '" href="' . esc_url( $card['preview'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Preview', 'wpbun-ai-builder' ) . '<span class="sr-only">' . esc_html__( '(opens in a new tab)', 'wpbun-ai-builder' ) . '</span></a>';
									echo $wpbun_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui and above.
									?>
									<details class="relative" data-wbp-menu>
										<summary class="<?php echo esc_attr( $wpbun_ui::MENU_TRIGGER ); ?>" title="<?php esc_attr_e( 'More', 'wpbun-ai-builder' ); ?>">
											<?php $wpbun_html = WPBun_AI_Builder_Ui::icon( 'more' ); echo $wpbun_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A fixed icon. ?>
											<span class="sr-only">
											<?php
											/* translators: %s: popup title. */
											echo esc_html( sprintf( __( 'More for %s', 'wpbun-ai-builder' ), $card['title'] ) );
											?>
											</span>
										</summary>
										<div class="<?php echo esc_attr( $wpbun_ui::MENU_PANEL ); ?>">
											<form method="post" action="<?php echo esc_url( $wpbun_post ); ?>">
												<?php $wpbun_html = WPBun_AI_Builder_Popups_Actions::fields( 'wpbun_popup_duplicate', $card['id'] ); echo $wpbun_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
												<button type="submit" class="<?php echo esc_attr( $wpbun_ui::MENU_ITEM ); ?>" <?php disabled( $wpbun_full ); ?>><?php esc_html_e( 'Duplicate', 'wpbun-ai-builder' ); ?></button>
											</form>
											<form method="post" action="<?php echo esc_url( $wpbun_post ); ?>" data-wbp-trash>
												<?php $wpbun_html = WPBun_AI_Builder_Popups_Actions::fields( 'wpbun_popup_trash', $card['id'] ); echo $wpbun_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
												<?php /* translators: %s: popup title. */ ?>
												<button type="submit" class="<?php echo esc_attr( $wpbun_ui::MENU_ITEM_DANGER ); ?>" data-confirm-title="<?php echo esc_attr( sprintf( __( 'Move %s to the Trash?', 'wpbun-ai-builder' ), $card['title'] ) ); ?>" data-confirm-text="<?php esc_attr_e( 'It stops showing on your website. You can restore it from the Trash.', 'wpbun-ai-builder' ); ?>" data-confirm-yes="<?php esc_attr_e( 'Move to Trash', 'wpbun-ai-builder' ); ?>" data-confirm-no="<?php esc_attr_e( 'Cancel', 'wpbun-ai-builder' ); ?>"><?php esc_html_e( 'Move to Trash', 'wpbun-ai-builder' ); ?></button>
											</form>
										</div>
									</details>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>

	<dialog class="<?php echo esc_attr( $wpbun_ui::DIALOG ); ?> max-w-4xl" aria-labelledby="wbp-designs-title" aria-describedby="wbp-designs-text" data-wbp-designs>
		<div class="<?php echo esc_attr( $wpbun_ui::DIALOG_HEAD ); ?>">
			<h2 class="<?php echo esc_attr( $wpbun_ui::DIALOG_TITLE ); ?>" id="wbp-designs-title" tabindex="-1" data-wbp-title><?php esc_html_e( 'Start a popup', 'wpbun-ai-builder' ); ?></h2>
			<button type="button" class="<?php echo esc_attr( $wpbun_ui::BUTTON_BASE . ' h-9 w-9 ' . $wpbun_ui::BUTTON_VARIANT['ghost'] . ' -mr-2' ); ?>" aria-label="<?php esc_attr_e( 'Close', 'wpbun-ai-builder' ); ?>" data-wbp-close>
				<?php $wpbun_html = WPBun_AI_Builder_Ui::icon( 'x' ); echo $wpbun_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A fixed icon. ?>
			</button>
		</div>
		<div class="<?php echo esc_attr( $wpbun_ui::DIALOG_BODY ); ?>">
			<p class="text-sm text-[#6b7280]" id="wbp-designs-text"><?php esc_html_e( 'Pick a design. The editor opens on it, and it stays off until you turn it on.', 'wpbun-ai-builder' ); ?></p>
			<ul class="!mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
				<?php foreach ( $view['designs'] as $key => $design ) : ?>
					<li class="flex">
						<form method="post" action="<?php echo esc_url( $wpbun_post ); ?>" class="flex w-full">
							<?php $wpbun_html = WPBun_AI_Builder_Popups_Actions::fields( 'wpbun_popup_add' ); echo $wpbun_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
							<input type="hidden" name="design" value="<?php echo esc_attr( $key ); ?>">
							<button type="submit" class="<?php echo esc_attr( $wpbun_ui::TILE ); ?> disabled:cursor-not-allowed disabled:bg-[#f9fafb] disabled:opacity-60 disabled:hover:border-[#e5e7eb]" data-ui="tile" data-wbp-design <?php disabled( ! $design['ready'] ); ?>>
								<span class="<?php echo esc_attr( $wpbun_ui::TILE_MEDIA ); ?> !aspect-auto h-[120px] bg-[#f3f4f6]"><?php $wpbun_html = $wpbun_shot( $design['kind'] ); echo $wpbun_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?></span>
								<span class="flex min-w-0 flex-1 flex-col gap-1 p-3">
									<span class="text-sm font-medium leading-5 text-[#141B38]"><?php echo esc_html( $design['name'] ); ?></span>
									<span class="text-sm leading-5 text-[#6b7280]"><?php echo esc_html( $design['about'] ); ?></span>
								</span>
							</button>
						</form>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</dialog>
</div>
