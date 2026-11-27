<?php
/**
 * The connected apps of MCP: one row each, with how it connected, what it may do, who approved it and when,
 * when it was last used, and its last actions, publishing and Disconnect. Shown also while connecting is off, so an
 * app can still be disconnected.
 *
 * @package WPBun_AI_Builder
 *
 * @var array $view See WPBun_AI_Builder_Mcp_Card::state(): `connections`, `log`.
 */

defined( 'ABSPATH' ) || exit;

$wpbun_open = is_array( $view['log'] ) ? (string) $view['log']['id'] : '';
$wpbun_ui   = 'WPBun_AI_Builder_Ui';
// The buttons of one app: Last actions, publishing on or off, Disconnect (each asks first but Last actions).
$wpbun_acts = static function ( array $row, bool $open, string $log_id ): string {
	$ui  = 'WPBun_AI_Builder_Ui';
	$out = $ui::button(
		__( 'Last actions', 'wpbun-ai-builder' ),
		'secondary',
		array(
			'data-mcp'      => 'log',
			'data-id'       => $open ? '' : $row['id'],
			'data-key'      => $row['id'],
			'aria-expanded' => $open ? 'true' : 'false',
			'aria-controls' => $log_id,
		)
	);
	/* translators: %s: an app's name. */
	$stop = sprintf( __( 'Stop publishing for %s?', 'wpbun-ai-builder' ), $row['short'] );
	/* translators: %s: an app's name. */
	$let  = sprintf( __( 'Let %s publish?', 'wpbun-ai-builder' ), $row['short'] );
	$out .= $row['publish']
		? $ui::button( __( 'Stop publishing', 'wpbun-ai-builder' ), 'secondary', array( 'data-mcp' => 'publish', 'data-may' => '0', 'data-id' => $row['id'], 'data-ask-title' => $stop, 'data-ask-text' => __( 'What it makes from now on stays a draft until you publish it.', 'wpbun-ai-builder' ), 'data-ask-yes' => __( 'Stop publishing', 'wpbun-ai-builder' ) ) )
		: $ui::button( __( 'Allow publishing', 'wpbun-ai-builder' ), 'secondary', array( 'data-mcp' => 'publish', 'data-may' => '1', 'data-id' => $row['id'], 'data-ask-title' => $let, 'data-ask-text' => __( 'It can put pages and posts live for visitors without asking you.', 'wpbun-ai-builder' ), 'data-ask-yes' => __( 'Allow publishing', 'wpbun-ai-builder' ), 'data-ask-plain' => '1' ) );
	/* translators: %s: an app's name. */
	$end  = sprintf( __( 'Disconnect %s?', 'wpbun-ai-builder' ), $row['short'] );
	$out .= $ui::button( __( 'Disconnect', 'wpbun-ai-builder' ), 'danger-outline', array( 'data-mcp' => 'end', 'data-id' => $row['id'], 'data-ask-title' => $end, 'data-ask-text' => __( 'It can no longer read or change this site. To use it again, connect it again.', 'wpbun-ai-builder' ), 'data-ask-yes' => __( 'Disconnect', 'wpbun-ai-builder' ) ) );

	return $out;
};
$wpbun_fact = 'min-w-0';
?>
<section class="<?php echo esc_attr( $wpbun_ui::CARD ); ?>" aria-labelledby="wbm-apps-title">
	<?php
	$wpbun_head_html = WPBun_AI_Builder_Ui::card_head(
		__( 'Connected apps', 'wpbun-ai-builder' ),
		array() === $view['connections']
			? __( 'No app is connected yet.', 'wpbun-ai-builder' )
			/* translators: %d: how many apps. */
			: sprintf( _n( '%d app can work on this site.', '%d apps can work on this site.', count( $view['connections'] ), 'wpbun-ai-builder' ), count( $view['connections'] ) ),
		'wbm-apps-title'
	);
	echo $wpbun_head_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui.
	?>
	<?php if ( array() !== $view['connections'] ) : ?>
		<ul class="<?php echo esc_attr( $wpbun_ui::ROWS ); ?>">
			<?php foreach ( $view['connections'] as $wpbun_row ) : ?>
				<?php
				$wpbun_id        = 'wbm-log-' . preg_replace( '/[^A-Za-z0-9_-]/', '', $wpbun_row['id'] );
				$wpbun_is_open   = $wpbun_open === $wpbun_row['id'];
				// The site token: the logo of the app that last used it, or a key until one has said which app it is.
				$wpbun_logo_html = '' === $wpbun_row['app'] ? WPBun_AI_Builder_Mcp_Card::key_html() : WPBun_AI_Builder_Mcp_Card::logo_html( WPBun_AI_Builder_Mcp_Card::app_of( $wpbun_row['app'] ), $wpbun_row['app'] );
				$wpbun_kind_html = $wpbun_row['site'] ? '' : WPBun_AI_Builder_Ui::badge( __( 'Sign-in', 'wpbun-ai-builder' ), 'neutral' );
				$wpbun_acts_html = $wpbun_acts( $wpbun_row, $wpbun_is_open, $wpbun_id );
				?>
				<li class="space-y-4 py-4 last:pb-0">
					<div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
						<div class="flex min-w-0 flex-1 items-center gap-3">
							<?php echo $wpbun_logo_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in logo_html() and key_html(). ?>
							<div class="min-w-0">
								<p class="flex flex-wrap items-center gap-2">
									<span class="<?php echo esc_attr( $wpbun_ui::ROW_LABEL ); ?> break-words" data-mcp-app-name><?php echo esc_html( $wpbun_row['name'] ); ?></span>
									<?php echo $wpbun_kind_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
								</p>
								<?php if ( $wpbun_row['site'] ) : ?>
									<p class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?>" data-mcp-token-line><?php esc_html_e( 'An app that connects with your site token instead of signing in, and works on the site as you.', 'wpbun-ai-builder' ); ?></p>
								<?php endif; ?>
							</div>
						</div>
						<div class="flex flex-wrap gap-2 md:shrink-0 md:justify-end"><?php echo $wpbun_acts_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?></div>
					</div>
					<dl class="grid grid-cols-1 gap-3 sm:grid-cols-3">
						<div class="<?php echo esc_attr( $wpbun_fact ); ?>"><dt class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?>"><?php esc_html_e( 'May', 'wpbun-ai-builder' ); ?></dt><dd class="<?php echo esc_attr( $wpbun_ui::ROW_VALUE ); ?>"><?php echo esc_html( $wpbun_row['can'] ); ?></dd></div>
						<div class="<?php echo esc_attr( $wpbun_fact ); ?>">
							<dt class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?>"><?php echo esc_html( $wpbun_row['site'] ? __( 'Made', 'wpbun-ai-builder' ) : __( 'Approved', 'wpbun-ai-builder' ) ); ?></dt>
							<dd class="<?php echo esc_attr( $wpbun_ui::ROW_VALUE ); ?>">
								<?php
								/* translators: 1: an administrator's name, 2: a date. */
								echo esc_html( '' === $wpbun_row['by'] ? $wpbun_row['made'] : sprintf( __( 'by %1$s on %2$s', 'wpbun-ai-builder' ), $wpbun_row['by'], $wpbun_row['made'] ) );
								?>
							</dd>
						</div>
						<div class="<?php echo esc_attr( $wpbun_fact ); ?>"><dt class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?>"><?php esc_html_e( 'Last used', 'wpbun-ai-builder' ); ?></dt><dd class="<?php echo esc_attr( $wpbun_ui::ROW_VALUE ); ?>"><?php echo esc_html( $wpbun_row['used'] ); ?></dd></div>
					</dl>
					<div class="<?php echo esc_attr( $wpbun_ui::INSET ); ?>" id="<?php echo esc_attr( $wpbun_id ); ?>" <?php echo $wpbun_is_open ? '' : 'hidden'; ?>>
						<?php if ( $wpbun_is_open ) : ?>
							<?php if ( array() === $view['log']['rows'] ) : ?>
								<p class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?>"><?php esc_html_e( 'This app has done nothing yet.', 'wpbun-ai-builder' ); ?></p>
							<?php else : ?>
								<ul class="divide-y divide-[#e5e7eb]">
									<?php foreach ( $view['log']['rows'] as $wpbun_action ) : ?>
										<li class="flex flex-wrap items-baseline gap-x-3 gap-y-1 py-2 first:pt-0 last:pb-0">
											<span class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?> tabular-nums">
												<?php
												/* translators: %s: a time span such as "5 minutes". */
												echo esc_html( sprintf( __( '%s ago', 'wpbun-ai-builder' ), $wpbun_action['when'] ) );
												?>
											</span>
											<code class="font-mono text-sm text-[#141B38]"><?php echo esc_html( $wpbun_action['tool'] ); ?></code>
											<span class="min-w-0 break-words"><?php echo esc_html( $wpbun_action['thing'] ); ?></span>
											<span class="<?php echo esc_attr( 'ok' === $wpbun_action['result'] ? 'text-[#166534]' : 'text-[#991b1b]' ); ?>" data-result="<?php echo esc_attr( 'ok' === $wpbun_action['result'] ? 'ok' : 'failed' ); ?>"><?php echo esc_html( $wpbun_action['result'] ); ?></span>
										</li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
						<?php endif; ?>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</section>
