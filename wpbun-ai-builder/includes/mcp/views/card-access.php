<?php
/**
 * What an app may do, and the site token. The switches are the token's permissions; an app that signs in shows the
 * same list on the approve screen, where Read, Edit and Build start on (WPBun_AI_Builder_Mcp_Card::PICKED).
 *
 * @package WPBun_AI_Builder
 *
 * @var array $view See WPBun_AI_Builder_Mcp_Card::state(): `permissions`, `picked`, `token`, `has_token`.
 */

defined( 'ABSPATH' ) || exit;

$wpbun_ui = 'WPBun_AI_Builder_Ui';
if ( $view['has_token'] ) {
	$wpbun_token_html = WPBun_AI_Builder_Ui::button(
		__( 'Make a new site token', 'wpbun-ai-builder' ),
		'primary',
		array(
			'data-mcp'       => 'token',
			'data-ask-title' => __( 'Make a new site token?', 'wpbun-ai-builder' ),
			'data-ask-text'  => __( 'The token you made before stops working at once. Apps that use it lose access.', 'wpbun-ai-builder' ),
			'data-ask-yes'   => __( 'Make a new token', 'wpbun-ai-builder' ),
		)
	);
} else {
	$wpbun_token_html = WPBun_AI_Builder_Ui::button( __( 'Make a site token', 'wpbun-ai-builder' ), 'primary', array( 'data-mcp' => 'token' ) );
}
?>
<section class="<?php echo esc_attr( $wpbun_ui::CARD ); ?>" aria-labelledby="wbm-access-title">
	<?php $wpbun_head_html = WPBun_AI_Builder_Ui::card_head( __( 'What an app may do', 'wpbun-ai-builder' ), __( 'An app that signs in shows this list on the approve screen. You choose there, for that app. A site token gets what is on here.', 'wpbun-ai-builder' ), 'wbm-access-title' ); ?>
	<?php echo $wpbun_head_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
	<div class="<?php echo esc_attr( $wpbun_ui::ROWS ); ?>">
		<?php foreach ( $view['permissions'] as $wpbun_scope ) : ?>
			<?php
			$wpbun_on     = $wpbun_scope['fixed'] || in_array( $wpbun_scope['name'], $view['picked'], true );
			$wpbun_id     = 'wbm-scope-' . $wpbun_scope['name'];
			$wpbun_toggle = WPBun_AI_Builder_Ui::toggle(
				$wpbun_on,
				array(
					'aria-labelledby'  => $wpbun_id,
					'aria-describedby' => $wpbun_id . '-line',
					'data-mcp-scope'   => $wpbun_scope['name'],
					'disabled'         => $wpbun_scope['fixed'],
				)
			);
			$wpbun_big_html    = $wpbun_scope['big'] ? WPBun_AI_Builder_Ui::badge( __( 'Bigger permission', 'wpbun-ai-builder' ), 'warning' ) : '';
			$wpbun_toggle_html = $wpbun_toggle;
			?>
			<div class="<?php echo esc_attr( $wpbun_ui::ROW ); ?>">
				<div class="min-w-0">
					<h3 class="<?php echo esc_attr( $wpbun_ui::ROW_LABEL ); ?> flex flex-wrap items-center gap-2" id="<?php echo esc_attr( $wpbun_id ); ?>"><?php echo esc_html( $wpbun_scope['title'] ); ?><?php echo $wpbun_big_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?></h3>
					<p class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?>" id="<?php echo esc_attr( $wpbun_id ); ?>-line"><?php echo esc_html( $wpbun_scope['line'] ); ?></p>
				</div>
				<div class="<?php echo esc_attr( $wpbun_ui::ROW_CONTROL ); ?>"><?php echo $wpbun_toggle_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?></div>
			</div>
		<?php endforeach; ?>
	</div>
</section>

<section class="<?php echo esc_attr( $wpbun_ui::CARD ); ?>" aria-labelledby="wbm-token-title">
	<div class="<?php echo esc_attr( $wpbun_ui::CARD_HEAD ); ?>" data-wbs-card-head>
		<div class="min-w-0">
			<h2 class="<?php echo esc_attr( $wpbun_ui::CARD_TITLE ); ?>" id="wbm-token-title" tabindex="-1"><?php esc_html_e( 'Site token', 'wpbun-ai-builder' ); ?></h2>
			<p class="<?php echo esc_attr( $wpbun_ui::CARD_SUBTITLE ); ?>"><?php esc_html_e( 'A long password for Claude Code or the xAI API, for when signing in with a browser is not possible. Whoever has it can do what is on above, as you.', 'wpbun-ai-builder' ); ?></p>
		</div>
	</div>
	<?php if ( '' !== $view['token'] ) : ?>
		<?php
		$wpbun_made_html = WPBun_AI_Builder_Ui::alert(
			'warning',
			'<p data-mcp-made-note>' . esc_html__( 'Copy this token now. It is shown once.', 'wpbun-ai-builder' ) . '</p>'
				. '<div class="flex flex-col gap-2 pt-1 sm:flex-row sm:items-start"><code class="' . esc_attr( WPBun_AI_Builder_Ui::CODE ) . ' bg-white" data-mcp-text data-mcp-made>' . esc_html( $view['token'] ) . '</code>'
				. WPBun_AI_Builder_Ui::button( __( 'Copy', 'wpbun-ai-builder' ), 'secondary', array( 'data-mcp' => 'copy', 'aria-label' => __( 'Copy the site token', 'wpbun-ai-builder' ) ) ) . '</div>',
			array( 'class' => 'mb-4' )
		);
		echo $wpbun_made_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		?>
	<?php endif; ?>
	<p class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?>"><?php esc_html_e( 'A new token replaces the one before. Apps that use the old token stop working.', 'wpbun-ai-builder' ); ?></p>
	<div class="<?php echo esc_attr( $wpbun_ui::CARD_FOOT ); ?>"><?php echo $wpbun_token_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?></div>
</section>
