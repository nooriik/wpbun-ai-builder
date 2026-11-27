<?php
/**
 * The place a field's problem is shown on the builder's screens. Drawn by WPBun_AI_Builder_Admin_Views::error(), which gives it
 * `$view`:
 *
 *   field   the field's name
 *
 * The app's field error (FIELD_ERROR). Hook: data-error-for.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;
?>
		<p class="<?php echo esc_attr( WPBun_AI_Builder_Ui::FIELD_ERROR ); ?>" id="wpbun-ai-error-<?php echo esc_attr( $view['field'] ); ?>" data-error-for="<?php echo esc_attr( $view['field'] ); ?>" role="alert" hidden></p>
		<?php
// The white space before this tag ends the markup, as it always did.
