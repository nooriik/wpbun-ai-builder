<?php
/**
 * The foot of a step: Back on the left, the way on on the right. Drawn by WPBun_AI_Builder_Wizard_Parts::foot(),
 * which gives it `$view`:
 *
 *   back       the Back label, or '' for none
 *   next       the Continue label
 *   skip       a "Skip" label, or ''
 *   next_key   `data-next` or `data-build`
 *   icons_html    the drawn icons by name (HTML)
 *
 * Markup only: it reads nothing but `$view` and escapes what it prints. The white space is the page's, as it
 * always was.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;
?>
		<div class="wwz-foot">
			<div class="wwz-foot__inner">
				<?php if ( '' !== $view['back'] ) : ?>
					<button type="button" class="wea-btn wea-btn--secondary wea-btn--icon" data-back><?php echo $view['icons_html']['arrow-left']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?><span><?php echo esc_html( $view['back'] ); ?></span></button>
				<?php endif; ?>
				<span class="wwz-foot__space"></span>
				<?php if ( '' !== $view['skip'] ) : ?>
					<button type="button" class="wea-btn wea-btn--ghost" data-skip><?php echo esc_html( $view['skip'] ); ?></button>
				<?php endif; ?>
				<button type="button" class="wea-btn wea-btn--primary wwz-next" <?php echo esc_attr( $view['next_key'] ); ?>><span><?php echo esc_html( $view['next'] ); ?></span><?php echo $view['icons_html']['arrow-right']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?></button>
			</div>
		</div>
		<?php
// The white space before this tag ends the markup, as it always did.
