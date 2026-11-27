<?php
/**
 * Steps 1 and 2 of MCP: choose your app (one tile each), then that app's steps with what to copy. Without
 * JavaScript the tiles are hidden and every app's steps are shown one under the other.
 *
 * @package WPBun_AI_Builder
 *
 * @var array $view See WPBun_AI_Builder_Mcp_Card::state(): `url`, `command`, `with_token`, `xai`, `remote`,
 *                  `unreachable`.
 */

defined( 'ABSPATH' ) || exit;

$wpbun_apps = array(
	'code'    => array( __( 'Claude Code', 'wpbun-ai-builder' ), __( 'Claude in a terminal on your computer.', 'wpbun-ai-builder' ), false ),
	'claude'  => array( __( 'claude.ai and Claude Desktop', 'wpbun-ai-builder' ), __( 'Add this site as a connector in Claude.', 'wpbun-ai-builder' ), true ),
	'chatgpt' => array( __( 'ChatGPT', 'wpbun-ai-builder' ), __( 'Add this site as an app in Developer mode.', 'wpbun-ai-builder' ), true ),
	'grok'    => array( __( 'Grok', 'wpbun-ai-builder' ), __( 'Add this site as a custom connector on grok.com.', 'wpbun-ai-builder' ), true ),
);
$wpbun_steps = array(
	'claude'  => array(
		__( 'In claude.ai or Claude Desktop, open Settings, then Connectors.', 'wpbun-ai-builder' ),
		__( 'Choose Add custom connector. Name it after your site and paste the address.', 'wpbun-ai-builder' ),
		__( 'If Advanced settings asks how Claude signs in, choose Register automatically.', 'wpbun-ai-builder' ),
		__( 'Choose Add, then Connect. This site opens and asks you to approve. Approve as an administrator.', 'wpbun-ai-builder' ),
		__( 'In a chat, turn the connector on in the tools menu. Then ask Claude to work on your site.', 'wpbun-ai-builder' ),
	),
	'chatgpt' => array(
		__( 'On chatgpt.com, open Settings, then Apps (Plugins in some versions). Under Advanced settings, turn on Developer mode.', 'wpbun-ai-builder' ),
		__( 'Choose Create (Add custom MCP server). Name it after your site and paste the address.', 'wpbun-ai-builder' ),
		__( 'For Authentication choose OAuth, then Create. This site opens and asks you to approve. Approve as an administrator.', 'wpbun-ai-builder' ),
		__( 'In a new chat, pick the app from the + menu. Then ask ChatGPT to work on your site.', 'wpbun-ai-builder' ),
	),
	'grok'    => array(
		__( 'On grok.com, open Connectors. Choose New Connector, then Custom.', 'wpbun-ai-builder' ),
		__( 'Paste the address and sign in when asked. This site opens and asks you to approve.', 'wpbun-ai-builder' ),
	),
);
$wpbun_notes = array(
	'claude'  => __( 'A connector added on claude.ai also works in Claude Desktop and the mobile app. On Team and Enterprise plans, an owner of the organisation adds it. The free plan allows one custom connector.', 'wpbun-ai-builder' ),
	'chatgpt' => __( 'ChatGPT asks you before each change to the site. Changes need a Business, Enterprise or Edu plan. On Plus and Pro, ChatGPT may only read.', 'wpbun-ai-builder' ),
);
$wpbun_ui    = 'WPBun_AI_Builder_Ui';
$wpbun_copy  = static function ( string $text, string $label ): void {
	$wpbun_copy_html = WPBun_AI_Builder_Mcp_Card::copy_html( $text, $label );
	echo '<div class="mt-2">' . $wpbun_copy_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in copy_html().
};
$wpbun_fold  = static function ( string $summary, string $panel_html ): void {
	$wpbun_fold_html = WPBun_AI_Builder_Ui::disclosure( $summary, $panel_html );
	echo '<div class="mt-4 border-t border-[#e5e7eb] pt-4">' . $wpbun_fold_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui.
};
$wpbun_num   = static function ( string $n ): void {
	echo '<span class="' . esc_attr( WPBun_AI_Builder_Ui::STEP_NUM ) . '" aria-hidden="true">' . esc_html( $n ) . '</span>';
};
$wpbun_steps_ol = 'list-decimal space-y-3 pl-5 text-sm text-[#141B38] marker:text-[#6b7280]';
?>
<section class="<?php echo esc_attr( $wpbun_ui::CARD ); ?>" aria-labelledby="wbm-pick-title" data-mcp-pick hidden>
	<div class="<?php echo esc_attr( $wpbun_ui::CARD_HEAD ); ?>" data-wbs-card-head>
		<h2 class="<?php echo esc_attr( $wpbun_ui::CARD_TITLE ); ?> flex items-center gap-2" id="wbm-pick-title"><?php $wpbun_num( '1' ); ?><?php esc_html_e( 'Choose your app', 'wpbun-ai-builder' ); ?></h2>
	</div>
	<div class="grid grid-cols-1 gap-3 sm:grid-cols-2" role="radiogroup" aria-labelledby="wbm-pick-title">
		<?php foreach ( $wpbun_apps as $wpbun_key => $wpbun_app ) : ?>
			<label class="<?php echo esc_attr( $wpbun_ui::CHOICE ); ?> flex cursor-pointer items-start gap-3" data-picked="<?php echo 'code' === $wpbun_key ? 'true' : 'false'; ?>">
				<input type="radio" class="<?php echo esc_attr( $wpbun_ui::RADIO ); ?> mt-3" name="wbm-app" value="<?php echo esc_attr( $wpbun_key ); ?>" data-mcp-app<?php checked( 'code', $wpbun_key ); ?>>
				<?php $wpbun_logo_html = WPBun_AI_Builder_Mcp_Card::logo_html( $wpbun_key, $wpbun_app[0] ); ?>
				<?php echo $wpbun_logo_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in logo_html(). ?>
				<span class="flex min-w-0 flex-col gap-1">
					<span class="<?php echo esc_attr( $wpbun_ui::ROW_LABEL ); ?>"><?php echo esc_html( $wpbun_app[0] ); ?></span>
					<span class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?>"><?php echo esc_html( $wpbun_app[1] ); ?></span>
					<?php if ( $wpbun_app[2] ) : ?>
						<?php $wpbun_tag_html = WPBun_AI_Builder_Ui::badge( __( 'Needs a public HTTPS site', 'wpbun-ai-builder' ), $view['remote'] ? 'neutral' : 'warning' ); ?>
						<span class="mt-1"><?php echo $wpbun_tag_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?></span>
					<?php endif; ?>
				</span>
			</label>
		<?php endforeach; ?>
	</div>
</section>

<section class="<?php echo esc_attr( $wpbun_ui::CARD ); ?>" aria-labelledby="wbm-steps-title" data-mcp-steps>
	<h2 class="sr-only" id="wbm-steps-title"><?php esc_html_e( 'Steps for your app', 'wpbun-ai-builder' ); ?></h2>
	<div class="space-y-5 divide-y divide-[#e5e7eb] [&>:not([hidden])~:not([hidden])]:pt-5">
	<?php foreach ( $wpbun_apps as $wpbun_key => $wpbun_app ) : ?>
		<div data-mcp-panel="<?php echo esc_attr( $wpbun_key ); ?>">
			<div class="<?php echo esc_attr( $wpbun_ui::CARD_HEAD ); ?>" data-wbs-card-head>
				<h3 class="<?php echo esc_attr( $wpbun_ui::CARD_TITLE ); ?> flex items-center gap-2">
					<?php $wpbun_num( '2' ); ?>
					<?php
					/* translators: %s: an app's name such as ChatGPT. */
					echo esc_html( sprintf( __( 'Connect %s', 'wpbun-ai-builder' ), $wpbun_app[0] ) );
					?>
				</h3>
			</div>
			<?php if ( $wpbun_app[2] && '' !== $view['unreachable'] ) : ?>
				<?php $wpbun_warn_html = WPBun_AI_Builder_Ui::alert( 'warning', '<p>' . esc_html( $view['unreachable'] ) . '</p>', array( 'class' => 'mb-4' ) ); ?>
				<?php echo $wpbun_warn_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>
			<?php endif; ?>
			<?php if ( 'code' === $wpbun_key ) : ?>
				<ol class="<?php echo esc_attr( $wpbun_steps_ol ); ?>">
					<li>
						<?php esc_html_e( 'Run this in a terminal on your computer:', 'wpbun-ai-builder' ); ?>
						<?php $wpbun_copy( $view['command'], __( 'Copy the command', 'wpbun-ai-builder' ) ); ?>
					</li>
					<li><?php esc_html_e( 'In Claude Code, type /mcp, choose my-site and sign in. This site opens and asks you to approve.', 'wpbun-ai-builder' ); ?></li>
				</ol>
				<p class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?> mt-3"><?php esc_html_e( 'Already have a server called my-site? Use another name. Claude Code does not add a second server with the same name.', 'wpbun-ai-builder' ); ?></p>
				<?php
				$wpbun_token_html = '<ol class="' . esc_attr( $wpbun_steps_ol ) . '"><li>' . esc_html__( 'Make a site token under Site token, below.', 'wpbun-ai-builder' ) . ' <a class="' . esc_attr( $wpbun_ui::LINK ) . '" href="#wbm-token-title">' . esc_html__( 'Go to Site token', 'wpbun-ai-builder' ) . '</a></li><li>'
					. esc_html__( 'Run this, with your token in place of YOUR-SITE-TOKEN:', 'wpbun-ai-builder' ) . '<div class="mt-2">' . WPBun_AI_Builder_Mcp_Card::copy_html( $view['with_token'], __( 'Copy the command with a site token', 'wpbun-ai-builder' ) ) . '</div></li></ol>';
				$wpbun_fold( __( 'No browser on that computer?', 'wpbun-ai-builder' ), $wpbun_token_html );
				?>
			<?php else : ?>
				<ol class="<?php echo esc_attr( $wpbun_steps_ol ); ?>">
					<?php foreach ( $wpbun_steps[ $wpbun_key ] as $wpbun_i => $wpbun_step ) : ?>
						<li>
							<?php echo esc_html( $wpbun_step ); ?>
							<?php if ( 1 === $wpbun_i ) : ?>
								<?php $wpbun_copy( $view['url'], __( 'Copy the address', 'wpbun-ai-builder' ) ); ?>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ol>
				<?php if ( isset( $wpbun_notes[ $wpbun_key ] ) ) : ?>
					<p class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?> mt-3"><?php echo esc_html( $wpbun_notes[ $wpbun_key ] ); ?></p>
				<?php endif; ?>
				<?php
				if ( 'grok' === $wpbun_key ) {
					$wpbun_xai_html = '<p>' . esc_html__( 'Add the site as a remote MCP tool with a site token. Make one under Site token, below, and put it in place of YOUR-SITE-TOKEN:', 'wpbun-ai-builder' ) . '</p>'
						. WPBun_AI_Builder_Mcp_Card::copy_html( $view['xai'], __( 'Copy the xAI tool definition', 'wpbun-ai-builder' ) );
					$wpbun_fold( __( 'Using the xAI API instead?', 'wpbun-ai-builder' ), $wpbun_xai_html );
				}
				?>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
	</div>
</section>
