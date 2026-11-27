<?php
/**
 * The large preview of a template. Drawn by WPBun_AI_Builder_Wizard_Steps::preview_dialog(), which gives it `$view`:
 *
 *   icons_html    the drawn icons by name (HTML)
 *
 * Markup only: it reads nothing but `$view` and escapes what it prints. The white space is the page's, as it
 * always was.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;
?>
		<div class="wea-overlay wwz-overlay" data-preview-dialog hidden>
			<div class="wea-modal wwz-modal" role="dialog" aria-modal="true" aria-labelledby="wwz-preview-title" aria-describedby="wwz-preview-for">
				<div class="wea-modal__head">
					<div class="wwz-modal__titles">
						<h2 class="wea-modal__title" id="wwz-preview-title" tabindex="-1" data-preview-title></h2>
						<p class="wwz-help" id="wwz-preview-for" data-preview-for></p>
					</div>
					<button type="button" class="wea-iconbtn" data-preview-close aria-label="<?php esc_attr_e( 'Close', 'wpbun-ai-builder' ); ?>" title="<?php esc_attr_e( 'Close', 'wpbun-ai-builder' ); ?>"><?php echo $view['icons_html']['close']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?></button>
				</div>
				<div class="wea-modal__body wwz-modal__body">
					<div class="wwz-shots">
						<div class="wea-seg wwz-shots__switch" role="radiogroup" aria-label="<?php esc_attr_e( 'Screen size', 'wpbun-ai-builder' ); ?>" data-shot-switch>
							<button type="button" class="wea-seg__option" role="radio" aria-checked="true" data-shot="desktop"><?php esc_html_e( 'Desktop', 'wpbun-ai-builder' ); ?></button>
							<button type="button" class="wea-seg__option" role="radio" aria-checked="false" tabindex="-1" data-shot="phone"><?php esc_html_e( 'Phone', 'wpbun-ai-builder' ); ?></button>
						</div>
						<div class="wwz-shots__view" data-shot-view tabindex="0" aria-label="<?php esc_attr_e( 'Screenshot of the home page. Scroll to see all of it.', 'wpbun-ai-builder' ); ?>"><img alt="" data-shot-image></div>
						<p class="wwz-help"><?php esc_html_e( 'Sample text and photos. Your business details go in when you build.', 'wpbun-ai-builder' ); ?></p>
					</div>
					<div class="wwz-plan">
						<p class="wwz-plan__text" data-preview-text></p>
						<h3 class="wwz-plan__title" data-preview-pages-title></h3>
						<ul class="wwz-plan__list" data-preview-pages></ul>
						<p data-preview-demo hidden><a class="wea-link" href="#" target="_blank" rel="noopener"><?php esc_html_e( 'Open the live demo', 'wpbun-ai-builder' ); ?></a></p>
					</div>
				</div>
				<div class="wea-modal__foot">
					<button type="button" class="wea-btn wea-btn--secondary" data-preview-close><?php esc_html_e( 'Close', 'wpbun-ai-builder' ); ?></button>
					<button type="button" class="wea-btn wea-btn--primary" data-preview-use><?php esc_html_e( 'Use this template', 'wpbun-ai-builder' ); ?></button>
				</div>
			</div>
		</div>
		<?php
// The white space before this tag ends the markup, as it always did.
