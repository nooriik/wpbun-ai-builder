<?php
/**
 * The step "Logo and colours" of the one-page form. A step of views/flow.php, which hands its own `$view` on. It reads:
 *
 *   brand_fields_html   the logo and colour fields (HTML)
 *
 * A card with the fields and the buttons in its foot. Hooks: data-logo-title (in the fields), data-back,
 * data-skip, data-next.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

$wpbun_ui = 'WPBun_AI_Builder_Ui';
?>
				<?php // ---------------------------------------------------------------- Logo and colours ?>
				<section class="<?php echo esc_attr( $wpbun_ui::CARD ); ?>" data-step="brand" aria-labelledby="wpbun-ai-h-brand" hidden>
					<div class="<?php echo esc_attr( $wpbun_ui::CARD_HEAD ); ?>" data-wbs-card-head>
						<div class="min-w-0">
							<h2 class="<?php echo esc_attr( $wpbun_ui::CARD_TITLE ); ?> focus:outline-none" id="wpbun-ai-h-brand" tabindex="-1"><?php esc_html_e( 'Logo and colours', 'wpbun-ai-builder' ); ?></h2>
							<p class="<?php echo esc_attr( $wpbun_ui::CARD_SUBTITLE ); ?>"><?php esc_html_e( 'Both are optional. Without them, your website shows its name in place of a logo and uses the colours of the design.', 'wpbun-ai-builder' ); ?></p>
						</div>
					</div>

					<?php echo $view['brand_fields_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>

					<div class="<?php echo esc_attr( $wpbun_ui::CARD_FOOT ); ?>">
						<button type="button" class="<?php echo esc_attr( $wpbun_ui::button_class( 'secondary' ) ); ?> mr-auto" data-back><?php esc_html_e( 'Back', 'wpbun-ai-builder' ); ?></button>
						<button type="button" class="<?php echo esc_attr( $wpbun_ui::button_class( 'secondary' ) ); ?>" data-skip><?php esc_html_e( 'Skip for now', 'wpbun-ai-builder' ); ?></button>
						<button type="button" class="<?php echo esc_attr( $wpbun_ui::button_class( 'primary' ) ); ?>" data-next><?php esc_html_e( 'Continue', 'wpbun-ai-builder' ); ?></button>
					</div>
				</section>
