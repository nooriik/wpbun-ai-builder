<?php
/**
 * The build of the one-page form: the script lists the steps and runs them. A step of views/flow.php, which hands its own `$view` on. It reads:
 *
 *   (nothing)
 *
 * A card with the steps as a list (admin/flow-build.js draws each step with the app's class strings), and the
 * links at the end in the card's foot. Hooks: data-build-view, data-build-title, data-build-text, data-build-live,
 * data-progress, data-build-links.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

$wpbun_ui = 'WPBun_AI_Builder_Ui';
?>
			<?php // ---------------------------------------------------------------- The build ?>
			<section class="<?php echo esc_attr( $wpbun_ui::CARD ); ?>" data-build-view aria-labelledby="wpbun-ai-h-build" hidden>
				<div class="<?php echo esc_attr( $wpbun_ui::CARD_HEAD ); ?>" data-wbs-card-head>
					<div class="min-w-0">
						<h2 class="<?php echo esc_attr( $wpbun_ui::CARD_TITLE ); ?> focus:outline-none" id="wpbun-ai-h-build" tabindex="-1" data-build-title><?php esc_html_e( 'Building your website', 'wpbun-ai-builder' ); ?></h2>
						<p class="<?php echo esc_attr( $wpbun_ui::CARD_SUBTITLE ); ?>" data-build-text><?php esc_html_e( 'Keep this page open until the last step is done. It takes about a minute.', 'wpbun-ai-builder' ); ?></p>
					</div>
				</div>
				<p class="sr-only" data-build-live role="status" aria-live="polite"></p>
				<ol class="<?php echo esc_attr( $wpbun_ui::ROWS ); ?>" data-progress></ol>
				<div class="<?php echo esc_attr( $wpbun_ui::CARD_FOOT ); ?>" data-build-links hidden></div>
			</section>
