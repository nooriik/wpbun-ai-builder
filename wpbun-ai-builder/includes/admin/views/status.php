<?php
/**
 * The overview of WPBun AI Builder once the website is built: whether it is online, the design, the logo and the
 * colours (read here, changed in Edit with AI), the pages, and the recent changes with their undo. Drawn by
 * WPBun_AI_Builder_Admin_Status::render(), which gives it `$view`:
 *
 *   site_name, design_slug   what the script reads from the wrapper
 *   icon_url       the address of the WPBun icon
 *   build_url      the one-page form
 *   notice         the sentence kept from the last change, or null
 *   live, state    whether the site is online, and the sentence that says so
 *   write          the titles of the pages the owner still has to write
 *   plain_links    true when the site uses plain links
 *   permalinks_url, home_url   where the links go
 *   online, meant  the pages online, and the pages meant to be
 *   design_name    the design's name, or "None"
 *   theme_ready    true when the site uses the Hello WPBun theme
 *   logo           the address of the logo, or ''
 *   design_cover   the template's cover picture, or ''
 *   fonts          the fonts: heading, body ('' when not known)
 *   shown, own     the colours shown, and whether they are the owner's own
 *   pages          the built pages: id, title, address, status, status_name, front, own_words, edited, edit, view,
 *                  ai (the address of Edit with AI, or '')
 *   sample         true when a page built again gets the sample text
 *   look_url       Edit with AI, where the logo and colours are changed
 *   changes        the recent changes: what, when, undone, id
 *   answers        the sentence on whose answers the site was built from, or ''
 *   dialog_html    the dialog the questions are asked in (HTML)
 *
 * The app's class strings (WPBun_AI_Builder_Ui): the header bar, Alerts, the website card with its badge and
 * buttons, the pages and the changes as DataTables, and the design card (WPBun_AI_Builder_Admin_Look) on the right
 * (under the rest on a narrow screen). Hooks: data-status-* (data-status-line="error" and "info" for the script's line), data-online*, data-publish, data-rebuild, data-undo,
 * data-chip, data-change-look, data-build-again and data-history-link (WPBun AI Builder > History, every change).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

$wpbun_ui   = 'WPBun_AI_Builder_Ui';
$wpbun_th   = $wpbun_ui::TABLE_TH;
$wpbun_td   = $wpbun_ui::TABLE_CELL;
$wpbun_link = $wpbun_ui::LINK;

// The welcome banner under the bar ('' once this user closed it).
$wpbun_welcome_html = WPBun_AI_Builder_Admin_Welcome::html();
$wpbun_head_html = WPBun_AI_Builder_Ui::page_head(
	__( 'Overview', 'wpbun-ai-builder' ),
	'',
	WPBun_AI_Builder_Ui::button( __( 'Build again', 'wpbun-ai-builder' ), 'secondary', array( 'href' => $view['build_url'], 'data-build-again' => '' ) )
);
$wpbun_alerts_html = '<noscript>' . WPBun_AI_Builder_Ui::alert( 'error', esc_html__( 'The buttons on this screen need JavaScript. Turn it on in your browser, then reload the page.', 'wpbun-ai-builder' ) ) . '</noscript>';
if ( null !== $view['notice'] ) {
	$wpbun_alerts_html .= WPBun_AI_Builder_Ui::alert( 'success', esc_html( $view['notice'] ), array( 'data-status-notice' => '' ) );
}
// The line a script shows after a click: a problem (error), or a plain note such as "nothing was changed" (info).
foreach ( array( 'error', 'info' ) as $wpbun_tone ) {
	$wpbun_alerts_html .= WPBun_AI_Builder_Ui::alert(
		$wpbun_tone,
		'<p data-status-line-text></p>',
		array(
			'data-status-line' => $wpbun_tone,
			'tabindex'         => '-1',
			'hidden'           => true,
		)
	);
}

// The website card: online or not, and the buttons that change it.
$wpbun_badge_html = WPBun_AI_Builder_Ui::badge( $view['live'] ? __( 'Online', 'wpbun-ai-builder' ) : __( 'Not online', 'wpbun-ai-builder' ), $view['live'] ? 'success' : 'neutral' );
$wpbun_site_html  = WPBun_AI_Builder_Ui::card_head( __( 'Your website', 'wpbun-ai-builder' ), '', 'wpbun-ai-site-title', $wpbun_badge_html );
$wpbun_buttons_html    = '';
if ( $view['online'] > 0 ) {
	$wpbun_buttons_html .= WPBun_AI_Builder_Ui::button( __( 'Unpublish my website', 'wpbun-ai-builder' ), 'secondary', array( 'data-publish' => 'draft' ) );
}
if ( ! $view['live'] || $view['online'] < $view['meant'] ) {
	$wpbun_buttons_html .= WPBun_AI_Builder_Ui::button( __( 'Publish my website', 'wpbun-ai-builder' ), $view['live'] ? 'secondary' : 'primary', array( 'data-publish' => 'publish' ) );
}
if ( $view['live'] ) {
	$wpbun_buttons_html .= WPBun_AI_Builder_Ui::button( __( 'View your website', 'wpbun-ai-builder' ), 'primary', array( 'href' => $view['home_url'] ) );
}
$wpbun_plain_html = '';
if ( $view['plain_links'] ) {
	$wpbun_plain_html = WPBun_AI_Builder_Ui::alert(
		'warning',
		'<p>' . esc_html__( 'This site uses plain links, so the links in the menu do not open. Under Settings, Permalinks, pick Post name.', 'wpbun-ai-builder' ) . '</p><p><a class="underline" href="' . esc_url( $view['permalinks_url'] ) . '">' . esc_html__( 'Open Permalinks', 'wpbun-ai-builder' ) . '</a></p>'
	);
}

// The home page, small, at the top of the website card (an "Offline" badge over it while the site is offline).
$wpbun_preview_html = '<div class="mb-5">' . WPBun_AI_Builder_Admin_Look::preview( $view['home_url'], ! $view['live'], __( 'View your website (opens in a new tab)', 'wpbun-ai-builder' ) ) . '</div>';

// The design, the logo, the colours and the fonts: WPBun_AI_Builder_Admin_Look.
$wpbun_look_html = WPBun_AI_Builder_Admin_Look::html( $view );
?>
		<div class="wrap wpbun-ai wbs" id="wpbun-ai-status" data-site-name="<?php echo esc_attr( $view['site_name'] ); ?>" data-design="<?php echo esc_attr( $view['design_slug'] ); ?>">
			<?php echo $wpbun_head_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
			<hr class="wp-header-end">
			<?php echo $wpbun_welcome_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Admin_Welcome. ?>

			<div class="space-y-3 has-[>[data-tone]:not([hidden])]:mb-4"><?php echo $wpbun_alerts_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?></div>

			<div class="flex flex-col gap-4 xl:flex-row xl:gap-5">
				<div class="min-w-0 flex-1 space-y-5">

					<section class="<?php echo esc_attr( $wpbun_ui::CARD ); ?>" aria-labelledby="wpbun-ai-site-title" data-online="<?php echo esc_attr( $view['live'] ? 'yes' : 'no' ); ?>">
						<?php echo $wpbun_site_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
						<?php echo $wpbun_preview_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Admin_Look. ?>
						<div class="space-y-3">
							<p class="text-sm text-[#141B38]" data-online-text><?php echo esc_html( $view['state'] ); ?></p>
							<?php if ( array() !== $view['write'] ) : ?>
								<p class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?>" data-own-words>
									<?php
									/* translators: %s: page titles. */
									echo esc_html( sprintf( __( 'Still for you to write: %s. Each one is a draft with notes on what to put there. Publish it from the editor when the text is yours. The footer links to it from then on.', 'wpbun-ai-builder' ), implode( ', ', $view['write'] ) ) );
									?>
								</p>
							<?php endif; ?>
							<?php echo $wpbun_plain_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
						</div>
						<div class="<?php echo esc_attr( $wpbun_ui::CARD_FOOT ); ?>" data-online-buttons><?php echo $wpbun_buttons_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?></div>
					</section>

					<section aria-labelledby="wpbun-ai-pages-title" data-status-pages>
						<h2 class="<?php echo esc_attr( $wpbun_ui::SECTION_TITLE ); ?>" id="wpbun-ai-pages-title"><?php esc_html_e( 'Pages', 'wpbun-ai-builder' ); ?></h2>
						<p class="<?php echo esc_attr( $wpbun_ui::SECTION_HINT ); ?>">
							<?php
							echo esc_html(
								$view['sample']
									? __( "Build again puts the design's sample text back on that page, with your business name. The AI assistant is not connected yet.", 'wpbun-ai-builder' )
									: __( 'Build again writes that page again from your answers.', 'wpbun-ai-builder' )
							);
							?>
						</p>
						<div class="<?php echo esc_attr( $wpbun_ui::TABLE_FRAME ); ?> relative">
							<table class="min-w-full" aria-labelledby="wpbun-ai-pages-title">
								<thead class="<?php echo esc_attr( $wpbun_ui::TABLE_HEAD ); ?>">
									<tr>
										<th scope="col" class="<?php echo esc_attr( $wpbun_th ); ?>"><?php esc_html_e( 'Page', 'wpbun-ai-builder' ); ?></th>
										<th scope="col" class="<?php echo esc_attr( $wpbun_th ); ?>"><?php esc_html_e( 'Status', 'wpbun-ai-builder' ); ?></th>
										<th scope="col" class="<?php echo esc_attr( $wpbun_th ); ?> text-right"><span class="sr-only"><?php esc_html_e( 'Actions', 'wpbun-ai-builder' ); ?></span></th>
									</tr>
								</thead>
								<tbody class="<?php echo esc_attr( $wpbun_ui::TABLE_BODY ); ?>">
								<?php foreach ( $view['pages'] as $wpbun_page ) : ?>
									<?php $wpbun_live = 'publish' === $wpbun_page['status']; ?>
									<tr class="<?php echo esc_attr( $wpbun_ui::TABLE_ROW ); ?>" data-status-page="<?php echo esc_attr( (string) $wpbun_page['id'] ); ?>">
										<td class="<?php echo esc_attr( $wpbun_td ); ?> min-w-[160px]">
											<p class="<?php echo esc_attr( $wpbun_ui::TABLE_NAME ); ?>"><?php echo esc_html( $wpbun_page['title'] ); ?></p>
											<p class="<?php echo esc_attr( $wpbun_ui::TABLE_SUB ); ?> font-mono break-all" data-address><?php echo esc_html( $wpbun_page['address'] ); ?></p>
											<?php if ( $wpbun_page['front'] ) : ?>
												<p class="<?php echo esc_attr( $wpbun_ui::TABLE_SUB ); ?>"><?php echo esc_html( $wpbun_live ? __( 'The first page visitors see', 'wpbun-ai-builder' ) : __( 'Becomes the first page visitors see', 'wpbun-ai-builder' ) ); ?></p>
											<?php endif; ?>
										</td>
										<td class="<?php echo esc_attr( $wpbun_td ); ?> whitespace-nowrap">
											<?php $wpbun_badge_html = WPBun_AI_Builder_Ui::badge( $wpbun_page['status_name'], $wpbun_live ? 'success' : 'neutral' ); ?>
											<?php echo $wpbun_badge_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
											<?php if ( $wpbun_page['own_words'] ) : ?>
												<p class="<?php echo esc_attr( $wpbun_ui::TABLE_SUB ); ?> mt-1"><?php esc_html_e( 'For you to write', 'wpbun-ai-builder' ); ?></p>
											<?php endif; ?>
											<?php if ( $wpbun_page['edited'] ) : ?>
												<p class="<?php echo esc_attr( $wpbun_ui::TABLE_SUB ); ?> mt-1"><?php esc_html_e( 'Edited by hand', 'wpbun-ai-builder' ); ?></p>
											<?php endif; ?>
										</td>
										<td class="<?php echo esc_attr( $wpbun_td ); ?>">
											<?php $wpbun_menu_html = WPBun_AI_Builder_Admin_Status::page_actions( $wpbun_page ); ?>
											<?php echo $wpbun_menu_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Admin_Status. ?>
										</td>
									</tr>
								<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					</section>

					<section aria-labelledby="wpbun-ai-changes-title" data-status-changes>
						<h2 class="<?php echo esc_attr( $wpbun_ui::SECTION_TITLE ); ?>" id="wpbun-ai-changes-title"><?php esc_html_e( 'Latest changes', 'wpbun-ai-builder' ); ?></h2>
						<?php if ( array() === $view['changes'] ) : ?>
							<div class="<?php echo esc_attr( $wpbun_ui::CARD ); ?> mt-3">
								<?php $wpbun_empty_html = WPBun_AI_Builder_Ui::empty_state( 'layers', __( 'No changes yet', 'wpbun-ai-builder' ), __( 'Each change the builder makes shows here, with a way to undo it.', 'wpbun-ai-builder' ) ); ?>
								<?php echo $wpbun_empty_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
							</div>
						<?php else : ?>
							<p class="<?php echo esc_attr( $wpbun_ui::SECTION_HINT ); ?>"><?php esc_html_e( 'The newest 5. Undo takes one of them back. History has every change, with who made it.', 'wpbun-ai-builder' ); ?></p>
							<div class="<?php echo esc_attr( $wpbun_ui::TABLE_FRAME ); ?> relative">
								<table class="min-w-full" aria-labelledby="wpbun-ai-changes-title">
									<thead class="<?php echo esc_attr( $wpbun_ui::TABLE_HEAD ); ?>">
										<tr>
											<th scope="col" class="<?php echo esc_attr( $wpbun_th ); ?>"><?php esc_html_e( 'Change', 'wpbun-ai-builder' ); ?></th>
											<th scope="col" class="<?php echo esc_attr( $wpbun_th ); ?>"><?php esc_html_e( 'When', 'wpbun-ai-builder' ); ?></th>
											<th scope="col" class="<?php echo esc_attr( $wpbun_th ); ?> text-right"><span class="sr-only"><?php esc_html_e( 'Undo', 'wpbun-ai-builder' ); ?></span></th>
										</tr>
									</thead>
									<tbody class="<?php echo esc_attr( $wpbun_ui::TABLE_BODY ); ?>">
									<?php foreach ( array_slice( $view['changes'], 0, 5 ) as $wpbun_change ) : ?>
										<tr class="<?php echo esc_attr( $wpbun_ui::TABLE_ROW ); ?>">
											<td class="<?php echo esc_attr( $wpbun_td ); ?> min-w-[200px] text-[#141B38]"><?php echo esc_html( $wpbun_change['what'] ); ?></td>
											<td class="<?php echo esc_attr( $wpbun_td ); ?> whitespace-nowrap"><?php echo esc_html( $wpbun_change['when'] ); ?></td>
											<td class="<?php echo esc_attr( $wpbun_td ); ?> text-right">
												<?php if ( $wpbun_change['undone'] ) : ?>
													<?php $wpbun_badge_html = WPBun_AI_Builder_Ui::badge( __( 'Undone', 'wpbun-ai-builder' ), 'neutral' ); ?>
													<?php echo $wpbun_badge_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
												<?php else : ?>
													<button type="button" class="<?php echo esc_attr( $wpbun_ui::button_class( 'secondary' ) ); ?>" data-undo="<?php echo esc_attr( $wpbun_change['id'] ); ?>"><?php esc_html_e( 'Undo', 'wpbun-ai-builder' ); ?><span class="sr-only"> <?php echo esc_html( $wpbun_change['what'] ); ?></span></button>
												<?php endif; ?>
											</td>
										</tr>
									<?php endforeach; ?>
									</tbody>
								</table>
							</div>
							<p class="mt-3"><a class="<?php echo esc_attr( $wpbun_ui::LINK ); ?> text-sm font-semibold" href="<?php echo esc_url( WPBun_AI_Builder_History_Screen::url() ); ?>" data-history-link><?php esc_html_e( 'See all history', 'wpbun-ai-builder' ); ?></a></p>
						<?php endif; ?>
					</section>
				</div>

				<div class="w-full shrink-0 space-y-5 xl:w-[340px]">
					<?php echo $wpbun_look_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Admin_Look. ?>
				</div>
			</div>

			<?php echo $view['dialog_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
		</div>
		<?php
// The white space before this tag ends the markup, as it always did.
