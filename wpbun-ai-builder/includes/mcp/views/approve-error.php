<?php
/**
 * The approve screen when nothing can be approved: the header bar, the reason as the app's error Alert, and a way
 * back to the app that names where it leads.
 *
 * @package WPBun_AI_Builder
 *
 * @var array $view `message`; `back` (a link back to the app, or ''), `host` (where that link leads).
 */

defined( 'ABSPATH' ) || exit;

// One question on this screen: no strip above the bar.
add_filter( 'wpbun_ai_builder_shell_strip', static function () { return ''; }, 99 );
$wpbun_head_html  = WPBun_AI_Builder_Ui::page_head( __( 'Connect an app', 'wpbun-ai-builder' ) );
$wpbun_alert_html = WPBun_AI_Builder_Ui::alert( 'error', '<p>' . esc_html( $view['message'] ) . '</p>' );
$wpbun_back_html  = '';
if ( '' !== ( $view['back'] ?? '' ) ) {
	$wpbun_back_html = WPBun_AI_Builder_Ui::button(
		/* translators: %s: a host name such as chatgpt.com. */
		sprintf( __( 'Go back to %s', 'wpbun-ai-builder' ), $view['host'] ),
		'secondary',
		array(
			'href' => esc_url( $view['back'] ),
			'rel'  => 'noreferrer',
		)
	);
}
?>
<div class="wrap wbs" data-mcp-approve="error">
	<?php echo $wpbun_head_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
	<hr class="wp-header-end">
	<div class="max-w-3xl">
		<div class="space-y-4">
		<p class="text-[15px] text-[#4b5563]"><?php esc_html_e( 'An app asked to work on this website. It cannot be approved.', 'wpbun-ai-builder' ); ?></p>
		<?php echo $wpbun_alert_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
		<?php if ( '' !== $wpbun_back_html ) : ?>
			<div><?php echo $wpbun_back_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?></div>
		<?php endif; ?>
		</div>
	</div>
</div>
