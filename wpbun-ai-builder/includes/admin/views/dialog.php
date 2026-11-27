<?php
/**
 * The dialog the builder's screens ask their questions in, as the app's Modal on a native <dialog>. The script
 * fills it (admin/confirm.js). Drawn by WPBun_AI_Builder_Admin_Views::dialog(), which gives it an empty `$view`.
 *
 *   (nothing)
 *
 * Hooks: #wpbun-ai-dialog, [data-dialog-title], [data-dialog-list], [data-dialog-text], [data-dialog-yes],
 * [data-dialog-other], [data-dialog-no].
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

$wpbun_ui = 'WPBun_AI_Builder_Ui';
// The dialog carries its own .wbs wrapper, so the app's look reaches it on any of the builder's screens.
?>
		<div class="wbs">
		<dialog class="<?php echo esc_attr( $wpbun_ui::DIALOG ); ?> max-w-lg" id="wpbun-ai-dialog" aria-labelledby="wpbun-ai-dialog-title">
			<div class="<?php echo esc_attr( $wpbun_ui::DIALOG_HEAD ); ?>">
				<h2 class="<?php echo esc_attr( $wpbun_ui::DIALOG_TITLE ); ?>" id="wpbun-ai-dialog-title" tabindex="-1" data-dialog-title></h2>
			</div>
			<div class="<?php echo esc_attr( $wpbun_ui::DIALOG_BODY ); ?>">
				<ul class="list-disc space-y-1 pl-5" data-dialog-list hidden></ul>
				<p data-dialog-text></p>
			</div>
			<div class="<?php echo esc_attr( $wpbun_ui::DIALOG_FOOT ); ?>">
				<button type="button" class="<?php echo esc_attr( $wpbun_ui::button_class( 'secondary' ) ); ?>" data-dialog-no></button>
				<button type="button" class="<?php echo esc_attr( $wpbun_ui::button_class( 'secondary' ) ); ?>" data-dialog-other hidden></button>
				<button type="button" class="<?php echo esc_attr( $wpbun_ui::button_class( 'primary' ) ); ?>" data-dialog-yes></button>
			</div>
		</dialog>
		</div>
		<?php
// The white space before this tag ends the markup, as it always did.
