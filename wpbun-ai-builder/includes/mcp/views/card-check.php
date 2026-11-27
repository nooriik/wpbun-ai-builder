<?php
/**
 * Step 3 of MCP: check the connection. The administrator's browser asks for the sign-in document the way an
 * app would (WPBun_AI_Builder_Mcp_Self_Test); the result says what is in the way and how to fix it. The lines for
 * the root of the domain are shown with the failure they fix, and folded away under the button otherwise.
 *
 * @package WPBun_AI_Builder
 *
 * @var array $view See WPBun_AI_Builder_Mcp_Card::state(): `test`, `rules`, `permalinks`.
 */

defined( 'ABSPATH' ) || exit;

$wpbun_result = is_array( $view['test'] ) ? $view['test'] : null;
$wpbun_why    = null === $wpbun_result ? '' : (string) ( $wpbun_result['why'] ?? '' );
$wpbun_ui     = 'WPBun_AI_Builder_Ui';
// The lines for the root of the domain, as HTML (escaped here).
$wpbun_rules = static function ( array $rules ): string {
	$label = 'WPBun_AI_Builder_Ui';

	return '<p>' . esc_html__( 'Apps look for the sign-in under /.well-known/ at the root of your domain. When WordPress is in a folder, or your host keeps /.well-known/ for itself, add one of these at the root of the domain. They send only those addresses to WordPress.', 'wpbun-ai-builder' ) . '</p>'
		. '<p class="' . esc_attr( $label::ROW_LABEL ) . '">' . esc_html__( 'Apache (.htaccess at the root):', 'wpbun-ai-builder' ) . '</p>'
		. WPBun_AI_Builder_Mcp_Card::copy_html( $rules['apache'], __( 'Copy the Apache lines', 'wpbun-ai-builder' ) )
		. '<p class="' . esc_attr( $label::ROW_LABEL ) . '">' . esc_html__( 'nginx (inside the server block):', 'wpbun-ai-builder' ) . '</p>'
		. WPBun_AI_Builder_Mcp_Card::copy_html( $rules['nginx'], __( 'Copy the nginx lines', 'wpbun-ai-builder' ) )
		. '<p class="' . esc_attr( $label::ROW_HINT ) . '">' . esc_html__( 'Cannot change the root? Claude Code and the xAI API still connect with a site token.', 'wpbun-ai-builder' ) . '</p>';
};
$wpbun_check_html = WPBun_AI_Builder_Ui::button( __( 'Check the connection', 'wpbun-ai-builder' ), 'secondary', array( 'data-mcp' => 'test' ) );
?>
<section class="<?php echo esc_attr( $wpbun_ui::CARD ); ?>" aria-labelledby="wbm-check-title">
	<div class="<?php echo esc_attr( $wpbun_ui::CARD_HEAD ); ?>" data-wbs-card-head>
		<div class="min-w-0">
			<h2 class="<?php echo esc_attr( $wpbun_ui::CARD_TITLE ); ?> flex items-center gap-2" id="wbm-check-title"><span class="<?php echo esc_attr( $wpbun_ui::STEP_NUM ); ?>" aria-hidden="true">3</span><?php esc_html_e( 'Check the connection', 'wpbun-ai-builder' ); ?></h2>
			<p class="<?php echo esc_attr( $wpbun_ui::CARD_SUBTITLE ); ?>"><?php esc_html_e( 'This browser asks the site for the sign-in the way an app does. Nothing leaves your computer.', 'wpbun-ai-builder' ); ?></p>
		</div>
		<?php echo $wpbun_check_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
	</div>
	<div class="space-y-3 empty:hidden" data-mcp-result><?php if ( null !== $wpbun_result ) : ?>
			<?php
			$wpbun_tone      = $wpbun_result['ok'] ? ( 'local' === $wpbun_why ? 'info' : 'success' ) : 'error';
			$wpbun_said_html = WPBun_AI_Builder_Ui::alert( $wpbun_tone, '<p><strong class="font-medium">' . esc_html( $wpbun_result['ok'] ? __( 'Passed.', 'wpbun-ai-builder' ) : __( 'Not ready.', 'wpbun-ai-builder' ) ) . '</strong> ' . esc_html( $wpbun_result['text'] ) . '</p>', array( 'data-mcp-said' => '' ) );
			echo $wpbun_said_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			?>
			<?php if ( 'permalinks' === $wpbun_why ) : ?>
				<?php $wpbun_fix_html = WPBun_AI_Builder_Ui::button( __( 'Open Permalinks', 'wpbun-ai-builder' ), 'secondary', array( 'href' => $view['permalinks'] ) ); ?>
				<p><?php echo $wpbun_fix_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?></p>
			<?php elseif ( 'root' === $wpbun_why ) : ?>
				<?php $wpbun_root_html = $wpbun_rules( $view['rules'] ); ?>
				<div class="<?php echo esc_attr( $wpbun_ui::DISCLOSURE_PANEL ); ?> !mt-3"><?php echo $wpbun_root_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in $wpbun_rules. ?></div>
			<?php endif; ?>
		<?php endif; ?></div>
	<?php if ( 'root' !== $wpbun_why ) : ?>
		<?php $wpbun_fold_html = WPBun_AI_Builder_Ui::disclosure( __( 'An app cannot find the sign-in?', 'wpbun-ai-builder' ), $wpbun_rules( $view['rules'] ) ); ?>
		<div class="mt-4 border-t border-[#e5e7eb] pt-4"><?php echo $wpbun_fold_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?></div>
	<?php endif; ?>
</section>
