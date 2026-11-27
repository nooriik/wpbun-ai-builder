<?php
/**
 * The first screen of WPBun AI Builder, while no website is built: what the build does and the two ways to start.
 * Drawn by WPBun_AI_Builder_Admin::render(), which gives it `$view`:
 *
 *   icon_url     the address of the WPBun icon
 *   blockers     sentences on what stops a build
 *   wizard_url   the setup wizard
 *   form_url     the one-page form
 *
 * The app's class strings (WPBun_AI_Builder_Ui): the header bar, a warning Alert for each blocker, and one card
 * with the steps as a numbered list and the two buttons in its foot. Hooks: data-start, data-wizard, data-one-page.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

$wpbun_ui    = 'WPBun_AI_Builder_Ui';
$wpbun_steps = array(
	__( 'Your business: its name, what it does, and a short description.', 'wpbun-ai-builder' ),
	__( 'How people get in touch. All of it is optional.', 'wpbun-ai-builder' ),
	__( 'A design.', 'wpbun-ai-builder' ),
	__( 'Your logo and colours. Also optional.', 'wpbun-ai-builder' ),
	__( 'A last look at your answers, then the build.', 'wpbun-ai-builder' ),
);
// The welcome banner under the bar ('' once this user closed it).
$wpbun_welcome_html = WPBun_AI_Builder_Admin_Welcome::html();
$wpbun_head_html = WPBun_AI_Builder_Ui::page_head( __( 'Overview', 'wpbun-ai-builder' ), __( 'Build your website from a few answers about your business. You can change every page afterwards.', 'wpbun-ai-builder' ) );
$wpbun_card_html = WPBun_AI_Builder_Ui::card_head( __( 'Build your website', 'wpbun-ai-builder' ), __( 'Answer a few questions, pick a design, and add your logo and colours. The builder then makes your pages, with a header, a footer and a menu.', 'wpbun-ai-builder' ), 'wpbun-ai-start-title' );
if ( array() === $view['blockers'] ) {
	// Round 5: the setup wizard is the way to build; the one-page form stays for whoever prefers it.
	$wpbun_foot_html = WPBun_AI_Builder_Ui::button( __( 'Use the one-page form', 'wpbun-ai-builder' ), 'secondary', array( 'href' => $view['form_url'], 'data-one-page' => '' ) )
		. WPBun_AI_Builder_Ui::button( __( 'Set up your website', 'wpbun-ai-builder' ), 'primary', array( 'href' => $view['wizard_url'], 'data-wizard' => '' ) );
} else {
	$wpbun_foot_html = WPBun_AI_Builder_Ui::button( __( 'Start', 'wpbun-ai-builder' ), 'primary', array( 'disabled' => true ) );
}
?>
		<div class="wrap wpbun-ai wbs" id="wpbun-ai-start">
			<?php echo $wpbun_head_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
			<hr class="wp-header-end">
			<?php echo $wpbun_welcome_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Admin_Welcome. ?>

			<div class="space-y-4">
				<?php foreach ( $view['blockers'] as $wpbun_blocker ) : ?>
					<?php $wpbun_alert_html = WPBun_AI_Builder_Ui::alert( 'warning', esc_html( $wpbun_blocker ), array( 'data-blocker' => '' ) ); ?>
					<?php echo $wpbun_alert_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
				<?php endforeach; ?>

				<section class="<?php echo esc_attr( $wpbun_ui::CARD ); ?>" data-start aria-labelledby="wpbun-ai-start-title">
					<?php echo $wpbun_card_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
					<ol class="space-y-3" data-start-steps>
						<?php foreach ( $wpbun_steps as $wpbun_index => $wpbun_step ) : ?>
							<li class="flex items-start gap-3 text-sm text-[#141B38]">
								<span class="<?php echo esc_attr( $wpbun_ui::STEP_NUM ); ?>" aria-hidden="true"><?php echo esc_html( (string) ( $wpbun_index + 1 ) ); ?></span>
								<span class="pt-0.5"><?php echo esc_html( $wpbun_step ); ?></span>
							</li>
						<?php endforeach; ?>
					</ol>
					<p class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?> mt-4"><?php esc_html_e( 'Every page is made of normal WordPress blocks, so you can change anything in the editor afterwards. You can undo each change the builder makes from this screen.', 'wpbun-ai-builder' ); ?></p>
					<div class="<?php echo esc_attr( $wpbun_ui::CARD_FOOT ); ?>">
						<?php echo $wpbun_foot_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
					</div>
				</section>
			</div>
		</div>
		<?php
// The white space before this tag ends the markup, as it always did.
