<?php
/**
 * The screen WPBun AI Builder > MCP, as one flow: whether connecting is on, choose your app, follow its
 * steps, check the connection, what an app may do, the site token, the connected apps; beside it, what leaves the
 * site. Markup only: it reads nothing but `$view` and escapes what it prints.
 *
 * A button with `data-ask-*` is asked about in the screen's dialog first (assets/src/mcp/card.js).
 *
 * @package WPBun_AI_Builder
 *
 * @var array $view See WPBun_AI_Builder_Mcp_Card::state().
 */

defined( 'ABSPATH' ) || exit;

$wpbun_names = array();
foreach ( $view['connections'] as $wpbun_row ) {
	$wpbun_names[] = $wpbun_row['short'];
}
$wpbun_ui     = 'WPBun_AI_Builder_Ui';
$wpbun_switch = $view['enabled']
	? WPBun_AI_Builder_Ui::button(
		__( 'Switch off', 'wpbun-ai-builder' ),
		'secondary',
		array(
			'data-mcp'       => 'switch',
			'data-on'        => '0',
			'data-ask-title' => __( 'Switch off connecting?', 'wpbun-ai-builder' ),
			'data-ask-text'  => __( 'No app can read or change this site until you switch it on again. Connected apps keep their approval.', 'wpbun-ai-builder' ),
			'data-ask-yes'   => __( 'Switch off', 'wpbun-ai-builder' ),
		)
	)
	: WPBun_AI_Builder_Ui::button( __( 'Switch on', 'wpbun-ai-builder' ), 'primary', array( 'data-mcp' => 'switch', 'data-on' => '1' ) );
$wpbun_badge_html  = WPBun_AI_Builder_Ui::badge( $view['enabled'] ? __( 'On', 'wpbun-ai-builder' ) : __( 'Off', 'wpbun-ai-builder' ), $view['enabled'] ? 'success' : 'neutral' );
$wpbun_switch_html = $wpbun_switch;
?>
<div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,1fr)_320px]" id="wbm">
	<div class="min-w-0 space-y-4">
		<section class="<?php echo esc_attr( $wpbun_ui::CARD ); ?>" aria-labelledby="wbm-state-title">
			<div class="<?php echo esc_attr( $wpbun_ui::CARD_HEAD ); ?>" data-wbs-card-head>
				<div class="min-w-0">
					<h2 class="<?php echo esc_attr( $wpbun_ui::CARD_TITLE ); ?> flex flex-wrap items-center gap-2" id="wbm-state-title">
						<?php echo esc_html( $view['enabled'] ? __( 'Connecting is on', 'wpbun-ai-builder' ) : __( 'Connecting is off', 'wpbun-ai-builder' ) ); ?>
						<?php echo $wpbun_badge_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
					</h2>
					<p class="<?php echo esc_attr( $wpbun_ui::CARD_SUBTITLE ); ?>">
						<?php
						if ( ! $view['enabled'] ) {
							esc_html_e( 'No app can read or change this site. Switch on, then connect an app and approve it.', 'wpbun-ai-builder' );
						} elseif ( array() === $wpbun_names ) {
							esc_html_e( 'Apps can connect once you approve them. No app is connected yet.', 'wpbun-ai-builder' );
						} else {
							/* translators: %s: a list of app names such as "Claude, Site token". */
							echo esc_html( sprintf( _n( 'Connected: %s.', 'Connected: %s.', count( $wpbun_names ), 'wpbun-ai-builder' ), implode( ', ', $wpbun_names ) ) );
						}
						?>
					</p>
				</div>
				<?php echo $wpbun_switch_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
			</div>
			<?php if ( '' !== $view['message'] ) : ?>
				<?php $wpbun_message_html = WPBun_AI_Builder_Ui::alert( 'info', '<p>' . esc_html( $view['message'] ) . '</p>', array( 'data-mcp-message' => '', 'class' => 'mb-4' ) ); ?>
				<?php echo $wpbun_message_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>
			<?php endif; ?>
			<?php if ( $view['enabled'] ) : ?>
				<p class="<?php echo esc_attr( $wpbun_ui::ROW_LABEL ); ?> mb-2" id="wbm-url-label"><?php esc_html_e( 'Address for the app (MCP server URL)', 'wpbun-ai-builder' ); ?></p>
				<?php $wpbun_url_html = WPBun_AI_Builder_Mcp_Card::copy_html( $view['url'], __( 'Copy the address', 'wpbun-ai-builder' ) ); ?>
				<?php echo $wpbun_url_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in copy_html(). ?>
			<?php endif; ?>
		</section>

		<?php if ( $view['enabled'] ) : ?>
			<?php
			// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- The views escape everything they print.
			echo WPBun_AI_Builder_Mcp_Card::view( 'card-clients', $view );
			echo WPBun_AI_Builder_Mcp_Card::view( 'card-check', $view );
			echo WPBun_AI_Builder_Mcp_Card::view( 'card-access', $view );
			// phpcs:enable
			?>
		<?php endif; ?>
		<?php echo WPBun_AI_Builder_Mcp_Card::view( 'card-apps', $view ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The view escapes everything it prints. ?>
	</div>

	<aside class="<?php echo esc_attr( $wpbun_ui::CARD ); ?> space-y-3 lg:sticky lg:top-12" aria-labelledby="wbm-side-title">
		<h2 class="<?php echo esc_attr( $wpbun_ui::CARD_TITLE ); ?>" id="wbm-side-title"><?php esc_html_e( 'What leaves this site', 'wpbun-ai-builder' ); ?></h2>
		<p class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?>"><?php esc_html_e( 'What the app reads goes to your account with that app: Anthropic for Claude, OpenAI for ChatGPT, xAI for Grok. It does not go to WPBun.', 'wpbun-ai-builder' ); ?></p>
		<?php if ( '' !== $view['catalogue'] ) : ?>
		<p class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?>">
			<?php
			/* translators: %s: a host name such as app.wpbun.com. */
			echo esc_html( sprintf( __( 'One exception: a design this site does not have yet is downloaded from WPBun\'s public template list (%s). Nothing about your site is sent with it.', 'wpbun-ai-builder' ), $view['catalogue'] ) );
			?>
		</p>
		<?php endif; ?>
		<h2 class="<?php echo esc_attr( $wpbun_ui::CARD_TITLE ); ?> border-t border-[#e5e7eb] pt-4"><?php esc_html_e( 'What an app cannot do', 'wpbun-ai-builder' ); ?></h2>
		<p class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?>"><?php esc_html_e( 'It cannot delete pages, posts or pictures. It cannot read passwords, keys or other users\' details.', 'wpbun-ai-builder' ); ?></p>
		<p class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?>"><?php esc_html_e( 'Every change it makes is in the version history, where you can undo it. The newest 100 changes are kept.', 'wpbun-ai-builder' ); ?></p>
	</aside>
</div>
