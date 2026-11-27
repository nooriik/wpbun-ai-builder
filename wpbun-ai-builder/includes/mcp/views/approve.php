<?php
/**
 * The approve screen: which app asks, as whom, what it may do, where the owner goes afterwards. Drawn with the app's
 * class strings (WPBun_AI_Builder_Ui): the header bar, an Alert when the app's name and address disagree, and one card
 * with the permissions as rows with the app's checkboxes, where the owner goes next, and Cancel and Approve in its foot.
 *
 * @package WPBun_AI_Builder
 *
 * @var array $view `app` (the name it gave itself), `known` (Claude, ChatGPT... when its address is theirs, else ''),
 *                   `doubt`, `site`, `user`, `host`, `local`, `scopes` (name, title, line, big, fixed, ticked), `hidden`,
 *                   `nonce`, `action`, `place` (where to disconnect).
 */

defined( 'ABSPATH' ) || exit;

$wpbun_ui   = 'WPBun_AI_Builder_Ui';
$wpbun_name = '' !== $view['known'] ? $view['known'] : $view['app'];
if ( '' !== $view['known'] && $view['known'] === $view['app'] ) {
	/* translators: 1: an app such as ChatGPT, 2: the administrator's name. */
	$wpbun_sub = sprintf( __( '%1$s asks to work on this website as you (%2$s).', 'wpbun-ai-builder' ), $view['known'], $view['user'] );
} elseif ( '' !== $view['known'] ) {
	/* translators: 1: an app such as ChatGPT, 2: the name it registered, 3: the administrator's name. */
	$wpbun_sub = sprintf( __( '%1$s (registered as "%2$s") asks to work on this website as you (%3$s).', 'wpbun-ai-builder' ), $view['known'], $view['app'], $view['user'] );
} else {
	/* translators: 1: the name the app gave itself, 2: the administrator's name. */
	$wpbun_sub = sprintf( __( '%1$s asks to work on this website as you (%2$s). That is the name the app gave itself.', 'wpbun-ai-builder' ), $view['app'], $view['user'] );
}
// The bar says only "Connect an app", so it fits a phone; the question and who asks are the first lines of the page.
// One question on this screen: no strip above the bar.
add_filter( 'wpbun_ai_builder_shell_strip', static function () { return ''; }, 99 );
$wpbun_head_html = WPBun_AI_Builder_Ui::page_head( __( 'Connect an app', 'wpbun-ai-builder' ) );
/* translators: 1: an app such as ChatGPT, 2: the site's name. */
$wpbun_question = sprintf( __( 'Connect %1$s to %2$s?', 'wpbun-ai-builder' ), $wpbun_name, $view['site'] );
$wpbun_doubt_html = '';
if ( $view['doubt'] ) {
	/* translators: 1: the name the app gave itself, 2: a host name. */
	$wpbun_doubt_html = WPBun_AI_Builder_Ui::alert( 'warning', '<p>' . esc_html( sprintf( __( 'This app calls itself "%1$s", but it sends you to %2$s, which is not that app\'s address. Cancel unless you set this up yourself.', 'wpbun-ai-builder' ), $view['app'], $view['host'] ) ) . '</p>', array( 'role' => 'alert' ) );
}
$wpbun_card_head_html = WPBun_AI_Builder_Ui::card_head( __( 'What it may do', 'wpbun-ai-builder' ), __( 'Tick what this app may do on this website.', 'wpbun-ai-builder' ), 'wpbun-approve-title' );
if ( $view['local'] ) {
	$wpbun_where = __( 'an app on this computer', 'wpbun-ai-builder' );
	$wpbun_check = __( 'Approve only if you started this just now from an app on this computer, such as Claude Code.', 'wpbun-ai-builder' );
} else {
	$wpbun_where = $view['host'];
	/* translators: %s: an app such as ChatGPT. */
	$wpbun_check = '' !== $view['known'] ? sprintf( __( 'This is %s\'s address. Approve only if you started this there just now.', 'wpbun-ai-builder' ), $view['known'] ) : __( 'Approve only if you know this address.', 'wpbun-ai-builder' );
}
$wpbun_cancel_html  = WPBun_AI_Builder_Ui::button( __( 'Cancel', 'wpbun-ai-builder' ), 'secondary', array( 'type' => 'submit', 'name' => 'decision', 'value' => 'cancel' ) );
$wpbun_approve_html = WPBun_AI_Builder_Ui::button( __( 'Approve', 'wpbun-ai-builder' ), 'primary', array( 'type' => 'submit', 'name' => 'decision', 'value' => 'approve' ) );
?>
<div class="wrap wbs" data-mcp-approve>
	<?php echo $wpbun_head_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
	<hr class="wp-header-end">
	<div class="max-w-3xl">
		<div class="space-y-4">
		<div data-mcp-approve-question>
			<h2 class="text-xl font-semibold text-[#141B38] break-words"><?php echo esc_html( $wpbun_question ); ?></h2>
			<p class="mt-1 text-[15px] text-[#4b5563] break-words"><?php echo esc_html( $wpbun_sub ); ?></p>
		</div>
		<?php echo $wpbun_doubt_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
		<form class="<?php echo esc_attr( $wpbun_ui::CARD ); ?>" method="post" action="<?php echo esc_url( $view['action'] ); ?>">
			<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( $view['nonce'] ); ?>">
			<?php foreach ( $view['hidden'] as $wpbun_field => $wpbun_value ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $wpbun_field ); ?>" value="<?php echo esc_attr( $wpbun_value ); ?>">
			<?php endforeach; ?>
			<?php echo $wpbun_card_head_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
			<div class="<?php echo esc_attr( $wpbun_ui::ROWS ); ?>" role="group" aria-labelledby="wpbun-approve-title">
				<?php foreach ( $view['scopes'] as $wpbun_scope ) : ?>
					<?php
					$wpbun_id       = 'wpbun-approve-' . $wpbun_scope['name'];
					$wpbun_big_html = ! empty( $wpbun_scope['big'] ) ? WPBun_AI_Builder_Ui::badge( __( 'Bigger permission', 'wpbun-ai-builder' ), 'warning' ) : '';
					?>
					<label class="flex cursor-pointer items-center justify-between gap-4 py-4 first:pt-0 last:pb-0" for="<?php echo esc_attr( $wpbun_id ); ?>" data-scope="<?php echo esc_attr( $wpbun_scope['name'] ); ?>">
						<span class="min-w-0">
							<span class="<?php echo esc_attr( $wpbun_ui::ROW_LABEL ); ?> flex flex-wrap items-center gap-2"><?php echo esc_html( $wpbun_scope['title'] ); ?><?php echo $wpbun_big_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?></span>
							<span class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?> block"><?php echo esc_html( $wpbun_scope['line'] ); ?></span>
						</span>
						<span class="<?php echo esc_attr( $wpbun_ui::ROW_CONTROL ); ?>">
							<input type="checkbox" class="<?php echo esc_attr( $wpbun_ui::CHECKBOX ); ?>" id="<?php echo esc_attr( $wpbun_id ); ?>" name="scopes[]" value="<?php echo esc_attr( $wpbun_scope['name'] ); ?>" <?php checked( $wpbun_scope['ticked'] ); ?> <?php disabled( $wpbun_scope['fixed'] ); ?>>
						</span>
					</label>
				<?php endforeach; ?>
			</div>
			<div class="<?php echo esc_attr( $wpbun_ui::INSET ); ?> mt-5 space-y-1">
				<p>
					<?php esc_html_e( 'After you approve, you go back to', 'wpbun-ai-builder' ); ?>
					<span class="font-medium"><?php echo esc_html( $wpbun_where ); ?></span>.
					<?php echo esc_html( $wpbun_check ); ?>
				</p>
				<p class="text-[#6b7280]">
					<?php
					/* translators: %s: where the screen is, such as "WPBun AI Builder > MCP". */
					echo esc_html( sprintf( __( 'You can change what it may do, or disconnect it, at any time in %s.', 'wpbun-ai-builder' ), $view['place'] ) );
					?>
				</p>
			</div>
			<div class="<?php echo esc_attr( $wpbun_ui::CARD_FOOT ); ?>">
				<?php echo $wpbun_cancel_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
				<?php echo $wpbun_approve_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
			</div>
		</form>
		</div>
	</div>
</div>
