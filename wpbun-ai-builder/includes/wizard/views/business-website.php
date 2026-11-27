<?php
/**
 * The card "Your current website" of the business step, shown only when the owner chose "Start from a website"
 * (round 10, docs/wordpress-builder/round-10-from-website.md). A part of views/business.php. It reads nothing: the
 * script fills the address WPBun read before, the progress, the summary of what was found and the design that was
 * captured (the preview, the colours, the corners and the fonts), with the switch to the plain look.
 *
 * Markup only. The white space is the page's, as it always was.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;
?>
			<div class="wwz-card wwz-website" data-website-only hidden>
				<h2 class="wwz-card__title"><?php esc_html_e( 'Your current website', 'wpbun-ai-builder' ); ?></h2>

				<div class="wwz-field">
					<label class="wwz-label" for="wwz-website-url"><?php esc_html_e( 'Website address', 'wpbun-ai-builder' ); ?></label>
					<div class="wwz-website__row">
						<input type="url" class="wea-input" id="wwz-website-url" data-website-url maxlength="2000" inputmode="url" autocomplete="url" placeholder="https://example.com" aria-describedby="wwz-website-help">
						<button type="button" class="wea-btn wea-btn--secondary" data-website-read><?php esc_html_e( 'Read my website', 'wpbun-ai-builder' ); ?></button>
					</div>
					<p class="wwz-help" id="wwz-website-help"><?php esc_html_e( 'The public pages at this address are read for your business name, your contact details and the list of your pages.', 'wpbun-ai-builder' ); ?> <span data-website-similar><?php esc_html_e( 'No text and no pictures are copied: every page is written new.', 'wpbun-ai-builder' ); ?></span></p>
					<p class="wwz-website__status" data-website-status role="status" hidden></p>
				</div>

				<div class="wwz-website__found" data-website-found hidden></div>

				<div class="wwz-website__design" data-website-design hidden>
					<h3 class="wwz-website__subtitle"><?php esc_html_e( 'The look of your website', 'wpbun-ai-builder' ); ?></h3>
					<div class="wwz-website__look">
						<img class="wwz-website__shot" data-website-shot alt="<?php esc_attr_e( 'The top of your website’s home page', 'wpbun-ai-builder' ); ?>" hidden>
						<div class="wwz-website__values">
							<div class="wwz-website__swatches" data-website-swatches></div>
							<p class="wwz-website__line" data-website-shape></p>
							<p class="wwz-website__line" data-website-fonts></p>
						</div>
					</div>
					<p class="wwz-help" data-website-similar><?php esc_html_e( 'WPBun takes this design as a guide for the layout and the look of your new website. The words and the pictures will be new.', 'wpbun-ai-builder' ); ?></p>
					<button type="button" class="wea-switch" role="switch" aria-checked="true" data-website-look data-website-similar><span class="wea-switch__track" aria-hidden="true"></span><span><?php esc_html_e( 'Use the look of my website', 'wpbun-ai-builder' ); ?></span></button>
					<p class="wwz-help" data-website-look-note data-website-similar role="status"></p>
				</div>

				<div class="wwz-website__clone" data-website-clone hidden>
					<h3 class="wwz-website__subtitle"><?php esc_html_e( 'A copy of your website', 'wpbun-ai-builder' ); ?></h3>
					<p class="wwz-website__line"><?php esc_html_e( 'Your pages are rebuilt here as blocks you can edit: the same sections, pictures, logo and words. Your browser reads them and this site converts them. Choose which pages to copy.', 'wpbun-ai-builder' ); ?></p>
					<p class="wwz-website__line" data-website-clone-left hidden></p>
					<div data-website-clone-list></div>
					<p class="wwz-website__permission" role="note"><?php esc_html_e( 'Copy a website only if it is yours or you have permission.', 'wpbun-ai-builder' ); ?></p>
					<input type="hidden" name="clone" value="1">
				</div>
				<p class="wwz-website__status" data-website-clone-off role="status" hidden></p>
			</div>
		<?php
// The white space before this tag ends the markup, as it always did.
