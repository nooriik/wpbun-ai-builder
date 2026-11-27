<?php
/**
 * The place a field's problem is shown in the setup wizard. Drawn by WPBun_AI_Builder_Wizard_Parts::errors(), which
 * gives it `$view`:
 *
 *   field   the field's name
 *
 * Markup only: it reads nothing but `$view` and escapes what it prints. The white space is the page's, as it
 * always was.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;
?>
		<p class="wwz-error" id="wwz-error-<?php echo esc_attr( $view['field'] ); ?>" data-error-for="<?php echo esc_attr( $view['field'] ); ?>" role="alert" hidden></p>
		<?php
// The white space before this tag ends the markup, as it always did.
