<?php
/**
 * The one-page form that builds the website (?view=build): its frame, the step list and the form. Each step is a
 * file of its own, which reads the same `$view`: flow-business.php, flow-contact.php, flow-design.php,
 * flow-brand.php, flow-review.php, and flow-build.php for the build. Drawn by WPBun_AI_Builder_Admin_Flow::render(),
 * which gives it `$view`:
 *
 *   icon_url      the address of the WPBun icon
 *   blockers      sentences on what stops a build
 *   steps         the steps: key, label, number
 *   dialog_html   the dialog the questions are asked in (HTML)
 *   and what the steps read (listed in each file)
 *
 * The app's class strings (WPBun_AI_Builder_Ui): the header bar, Alerts, the step list in a bar of its own, and
 * each step a card with its buttons in the card's foot. Hooks: data-steps, data-go, data-done, data-form-error,
 * data-flow, data-step, data-next, data-back, data-skip, data-build.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

$wpbun_ui        = 'WPBun_AI_Builder_Ui';
$wpbun_head_html = WPBun_AI_Builder_Ui::page_head( __( 'Overview', 'wpbun-ai-builder' ), __( 'Answer the questions on one page, then build your website.', 'wpbun-ai-builder' ) );
$wpbun_top_html  = '<noscript>' . WPBun_AI_Builder_Ui::alert( 'error', esc_html__( 'This screen needs JavaScript. Turn it on in your browser, then reload the page.', 'wpbun-ai-builder' ) ) . '</noscript>';
foreach ( $view['blockers'] as $wpbun_blocker ) {
	$wpbun_top_html .= WPBun_AI_Builder_Ui::alert( 'warning', esc_html( $wpbun_blocker ), array( 'data-blocker' => '' ) );
}
$wpbun_top_html .= WPBun_AI_Builder_Ui::alert(
	'error',
	'<p></p>',
	array(
		'data-form-error' => '',
		'hidden'          => true,
	)
);
?>
		<div class="wrap wpbun-ai wbs" id="wpbun-ai-flow">
			<?php echo $wpbun_head_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
			<hr class="wp-header-end">

			<nav class="mb-4 rounded-xl border border-[#e5e7eb] bg-white p-2" aria-label="<?php esc_attr_e( 'Steps', 'wpbun-ai-builder' ); ?>" data-steps>
				<ol class="flex gap-1 overflow-x-auto [scrollbar-width:none]">
					<?php foreach ( $view['steps'] as $wpbun_step ) : ?>
						<li class="shrink-0">
							<button type="button" class="<?php echo esc_attr( $wpbun_ui::STEP_TAB ); ?>" data-go="<?php echo esc_attr( $wpbun_step['key'] ); ?>">
								<span class="<?php echo esc_attr( $wpbun_ui::STEP_TAB_NUM ); ?>" aria-hidden="true"><?php echo esc_html( (string) $wpbun_step['number'] ); ?></span>
								<?php echo esc_html( $wpbun_step['label'] ); ?>
							</button>
						</li>
					<?php endforeach; ?>
				</ol>
			</nav>

			<div class="space-y-3 has-[>[data-tone]:not([hidden])]:mb-4"><?php echo $wpbun_top_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?></div>

			<form id="wpbun-ai-form" class="data-[busy=true]:cursor-progress" novalidate data-flow>

<?php require __DIR__ . '/flow-business.php'; ?>

<?php require __DIR__ . '/flow-contact.php'; ?>

<?php require __DIR__ . '/flow-design.php'; ?>

<?php require __DIR__ . '/flow-brand.php'; ?>

<?php require __DIR__ . '/flow-review.php'; ?>
			</form>

<?php require __DIR__ . '/flow-build.php'; ?>

			<?php echo $view['dialog_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
		</div>
		<?php
// The white space before this tag ends the markup, as it always did.
