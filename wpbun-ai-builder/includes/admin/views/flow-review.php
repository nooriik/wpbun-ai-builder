<?php
/**
 * The step "Review and build" of the one-page form. The script fills the summary. A step of views/flow.php, which hands its own `$view` on. It reads:
 *
 *   provider_note   where the words of the pages come from
 *   blockers        sentences on what stops a build
 *
 * A card with the answers as label and value rows (the script fills them), an info Alert on where the words come
 * from, and Build my website in the card's foot. Hooks: data-summary, data-provider-note, data-theme-note,
 * data-back, data-build.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

$wpbun_ui            = 'WPBun_AI_Builder_Ui';
$wpbun_provider_html = WPBun_AI_Builder_Ui::alert( 'info', '<p data-provider-note>' . esc_html( $view['provider_note'] ) . '</p>' );
?>
				<?php // ---------------------------------------------------------------- Review and build ?>
				<section class="<?php echo esc_attr( $wpbun_ui::CARD ); ?>" data-step="review" aria-labelledby="wpbun-ai-h-review" hidden>
					<div class="<?php echo esc_attr( $wpbun_ui::CARD_HEAD ); ?>" data-wbs-card-head>
						<div class="min-w-0">
							<h2 class="<?php echo esc_attr( $wpbun_ui::CARD_TITLE ); ?> focus:outline-none" id="wpbun-ai-h-review" tabindex="-1"><?php esc_html_e( 'Check your answers', 'wpbun-ai-builder' ); ?></h2>
							<p class="<?php echo esc_attr( $wpbun_ui::CARD_SUBTITLE ); ?>"><?php esc_html_e( 'To change an answer, go back to its step.', 'wpbun-ai-builder' ); ?></p>
						</div>
					</div>
					<table class="mb-4 w-full text-sm [&_td]:py-3 [&_td]:align-top [&_td]:text-[#6b7280] [&_th]:w-40 [&_th]:py-3 [&_th]:pr-4 [&_th]:text-left [&_th]:align-top [&_th]:font-medium [&_th]:text-[#141B38]">
						<tbody class="divide-y divide-[#e5e7eb]" data-summary></tbody>
					</table>
					<div class="space-y-3">
						<?php echo $wpbun_provider_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
						<p class="rounded-md bg-[#fffbeb] p-4 text-sm font-medium text-[#92400e]" data-theme-note data-tone="warning" hidden></p>
					</div>
					<div class="<?php echo esc_attr( $wpbun_ui::CARD_FOOT ); ?>">
						<button type="button" class="<?php echo esc_attr( $wpbun_ui::button_class( 'secondary' ) ); ?> mr-auto" data-back><?php esc_html_e( 'Back', 'wpbun-ai-builder' ); ?></button>
						<button type="button" class="<?php echo esc_attr( $wpbun_ui::button_class( 'primary' ) ); ?>" data-build <?php disabled( array() !== $view['blockers'] ); ?>><?php esc_html_e( 'Build my website', 'wpbun-ai-builder' ); ?></button>
					</div>
				</section>
