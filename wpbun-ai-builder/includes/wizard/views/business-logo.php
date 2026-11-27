<?php
/**
 * The card "Logo" of the business step. A part of views/business.php, which hands its own `$view` on. It reads:
 *
 *   mode          `generated`, `upload` or `none`
 *   modes         the three ways, by key, with their labels
 *   id, url       the logo kept: its attachment and its address, or 0 and ''
 *   mark          the signature of a logo made here, or ''
 *   ai_logo       true when WPBun's AI can design the mark
 *   style         `ai` or `initials`
 *   shape         `square` or `circle`
 *   errors_html   the place of each field's problem, by field (HTML)
 *
 * Markup only: it reads nothing but `$view` and escapes what it prints. The white space is the page's, as it
 * always was.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;
?>
			<div class="wwz-card" data-brand-logo data-mark-id="<?php echo esc_attr( (string) ( '' === $view['mark'] ? 0 : $view['id'] ) ); ?>" data-mark-signature="<?php echo esc_attr( $view['mark'] ); ?>" data-logo-url="<?php echo esc_url( 'upload' === $view['mode'] ? $view['url'] : '' ); ?>">
				<h2 class="wwz-card__title" id="wwz-logo-title"><?php esc_html_e( 'Logo', 'wpbun-ai-builder' ); ?></h2>
				<div class="wwz-seg" role="radiogroup" aria-labelledby="wwz-logo-title">
					<?php
					foreach ( $view['modes'] as $key => $text ) :
						?>
						<label class="wwz-seg__option"><input type="radio" name="logo_mode" value="<?php echo esc_attr( $key ); ?>" <?php checked( $view['mode'], $key ); ?>><span><?php echo esc_html( $text ); ?></span></label>
					<?php endforeach; ?>
				</div>

				<div class="wwz-logo" data-logo-panel="generated" hidden>
					<span class="wwz-logo__tile"><canvas width="512" height="512" data-mark role="img" aria-label="<?php esc_attr_e( 'A logo made from the initials of your business name', 'wpbun-ai-builder' ); ?>"></canvas></span>
					<div class="wwz-logo__side">
						<?php if ( $view['ai_logo'] ) : ?>
							<div class="wwz-seg wwz-seg--small" role="radiogroup" aria-label="<?php esc_attr_e( 'Who makes the logo', 'wpbun-ai-builder' ); ?>" data-logo-style>
								<label class="wwz-seg__option"><input type="radio" name="logo_style" value="ai" <?php checked( $view['style'], 'ai' ); ?>><span><?php esc_html_e( 'Let WPBun design one', 'wpbun-ai-builder' ); ?></span></label>
								<label class="wwz-seg__option"><input type="radio" name="logo_style" value="initials" <?php checked( $view['style'], 'initials' ); ?>><span><?php esc_html_e( 'Use my initials', 'wpbun-ai-builder' ); ?></span></label>
							</div>
							<p class="wwz-help" data-logo-style-help="ai" <?php echo 'ai' === $view['style'] ? '' : 'hidden'; ?>><?php esc_html_e( 'WPBun’s AI draws it in your colours when the build starts.', 'wpbun-ai-builder' ); ?></p>
						<?php else : ?>
							<input type="hidden" name="logo_style" value="initials">
						<?php endif; ?>
						<div class="wwz-seg wwz-seg--small" role="radiogroup" aria-label="<?php esc_attr_e( 'Shape of the logo', 'wpbun-ai-builder' ); ?>" data-logo-shape <?php echo 'ai' === $view['style'] ? 'hidden' : ''; ?>>
							<label class="wwz-seg__option"><input type="radio" name="mark_shape" value="square" <?php checked( $view['shape'], 'square' ); ?>><span><?php esc_html_e( 'Rounded square', 'wpbun-ai-builder' ); ?></span></label>
							<label class="wwz-seg__option"><input type="radio" name="mark_shape" value="circle" <?php checked( $view['shape'], 'circle' ); ?>><span><?php esc_html_e( 'Circle', 'wpbun-ai-builder' ); ?></span></label>
						</div>
						<p class="wwz-help" data-logo-style-help="initials" <?php echo 'ai' === $view['style'] ? 'hidden' : ''; ?>><?php esc_html_e( 'Made from your initials, in your main colour.', 'wpbun-ai-builder' ); ?></p>
					</div>
				</div>
				<div class="wwz-logo" data-logo-panel="upload" hidden>
					<span class="wwz-logo__tile wwz-logo__tile--light" data-logo-preview hidden><img alt="<?php esc_attr_e( 'Your logo', 'wpbun-ai-builder' ); ?>"></span>
					<div class="wwz-logo__side">
						<button type="button" class="wea-btn wea-btn--secondary" data-logo-choose><?php esc_html_e( 'Choose a file', 'wpbun-ai-builder' ); ?></button>
						<p class="wwz-help"><?php esc_html_e( 'PNG, JPG or WebP.', 'wpbun-ai-builder' ); ?></p>
					</div>
				</div>
				<input type="hidden" name="logo_id" value="<?php echo esc_attr( (string) $view['id'] ); ?>" data-logo-id>
				<?php echo $view['errors_html']['logo']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
			</div>
