<?php
/**
 * A step's heading and one line under it. Drawn by WPBun_AI_Builder_Wizard_Parts::head(), which gives it `$view`:
 *
 *   key     the step
 *   title   the heading
 *   text    the line, or ''
 *
 * Markup only: it reads nothing but `$view` and escapes what it prints. The white space is the page's, as it
 * always was.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;
?>
		<div class="wwz-head">
			<h1 class="wwz-title" id="wwz-h-<?php echo esc_attr( $view['key'] ); ?>" tabindex="-1"><?php echo esc_html( $view['title'] ); ?></h1>
			<?php if ( '' !== $view['text'] ) : ?>
				<p class="wwz-lead"><?php echo esc_html( $view['text'] ); ?></p>
			<?php endif; ?>
		</div>
		<?php
// The white space before this tag ends the markup, as it always did.
