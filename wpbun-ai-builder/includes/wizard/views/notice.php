<?php
/**
 * The notice that asks to set the website up, on the other screens of wp-admin: the WPBun app's Alert (info) with
 * the app's Buttons (WPBun_AI_Builder_Ui_Notice). Drawn by WPBun_AI_Builder_Wizard::notice(), which gives it `$view`:
 *
 *   started   true when this person has answers kept
 *   url       the setup wizard
 *   hide      the address that hides the notice
 *
 * Markup only: it reads nothing but `$view` and escapes what it prints. Hooks: .wpbun-ai-setup-notice,
 * [data-setup-go], [data-setup-hide]. The white space is the page's, as it always was.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

// As the app's Alert: its action is a white secondary Button, and Hide this is its dismiss IconButton (ghost, an X).
$wpbun_go_html   = WPBun_AI_Builder_Ui::button(
	$view['started'] ? __( 'Continue setting up', 'wpbun-ai-builder' ) : __( 'Set up your website', 'wpbun-ai-builder' ),
	'secondary',
	array(
		'href'          => esc_url( $view['url'] ),
		'data-setup-go' => '',
	)
);
$wpbun_hide_html = '<a' . WPBun_AI_Builder_Ui::attrs(
	array(
		'class'           => WPBun_AI_Builder_Ui::BUTTON_BASE . ' h-9 w-9 ' . WPBun_AI_Builder_Ui::BUTTON_VARIANT['ghost'],
		'href'            => esc_url( $view['hide'] ),
		'aria-label'      => __( 'Hide this', 'wpbun-ai-builder' ),
		'title'           => __( 'Hide this', 'wpbun-ai-builder' ),
		'data-setup-hide' => '',
	)
) . '>' . WPBun_AI_Builder_Ui::icon( 'x' ) . '</a>';
$wpbun_notice_html = WPBun_AI_Builder_Ui_Notice::html(
	'info',
	$view['started'] ? __( 'Your website is not built yet', 'wpbun-ai-builder' ) : __( 'Build your website with WPBun', 'wpbun-ai-builder' ),
	esc_html( $view['started'] ? __( 'Your answers are saved. Pick up where you stopped.', 'wpbun-ai-builder' ) : __( 'Pick a template and add your business details. WPBun builds your pages and publishes them.', 'wpbun-ai-builder' ) ),
	$wpbun_go_html . $wpbun_hide_html,
	array( 'class' => 'wpbun-ai-setup-notice' )
);
?>
		<?php echo $wpbun_notice_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui_Notice. ?>
		<?php
// The white space before this tag ends the markup, as it always did.
