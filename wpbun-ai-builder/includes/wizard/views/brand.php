<?php
/**
 * The colours, with the home page of the picked template drawn in them; for "Start from a design" the screenshot
 * takes their place. Drawn by WPBun_AI_Builder_Wizard_Steps::brand(), which gives it `$view`:
 *
 *   mode          `own` or `design`
 *   start         `design` when the owner starts from a screenshot, else ''
 *   values        what each field starts with, by field
 *   fonts         the font pairing picked
 *   pairings      the font pairings, by key, with their labels
 *   head_html, foot_html   the heading and the foot (HTML)
 *   errors_html   the place of each field's problem, by field (HTML)
 *
 * Markup only: it reads nothing but `$view` and escapes what it prints. The white space is the page's, as it
 * always was.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;
?>
		<section class="wwz-step wwz-step--wide" data-step="brand" aria-labelledby="wwz-h-brand" hidden>
			<?php echo $view['head_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
			<input type="hidden" name="start" value="<?php echo esc_attr( $view['start'] ); ?>" data-start-kind>

			<?php // Round 9, Start from a design: the screenshot takes the place of the colours and the fonts. ?>
			<div class="wwz-card wwz-design" data-design-only hidden>
				<h2 class="wwz-card__title"><label for="wwz-reference"><?php esc_html_e( 'Your screenshot', 'wpbun-ai-builder' ); ?></label></h2>
				<p class="wwz-card__text"><?php esc_html_e( 'A screenshot of a page you like, the whole page if you can. WPBun follows its layout and look, with your own words and pictures.', 'wpbun-ai-builder' ); ?></p>
				<div class="wwz-design__row">
					<input type="file" class="wwz-design__file" id="wwz-reference" data-reference-file accept="image/png,image/jpeg,image/webp" aria-describedby="wwz-reference-help">
					<button type="button" class="wea-btn wea-btn--ghost" data-reference-remove hidden><?php esc_html_e( 'Remove', 'wpbun-ai-builder' ); ?></button>
				</div>
				<p class="wwz-design__state" data-reference-state role="status"></p>
				<?php echo $view['errors_html']['reference']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
				<p class="wwz-help" id="wwz-reference-help"><?php esc_html_e( 'PNG, JPG or WebP, up to 12 MB. WPBun reads the picture once and does not keep it.', 'wpbun-ai-builder' ); ?></p>
			</div>

			<?php // Round 10, Start from a website: the colours and the fonts follow the owner's website. ?>
			<div class="wwz-card" data-website-look-only hidden>
				<h2 class="wwz-card__title"><?php esc_html_e( 'Colours and fonts follow your website', 'wpbun-ai-builder' ); ?></h2>
				<p class="wwz-card__text"><?php esc_html_e( 'WPBun uses the colours, corners and closest fonts it read from your website. To pick your own, go back to Business and turn off “Use the look of my website”.', 'wpbun-ai-builder' ); ?></p>
			</div>

			<div class="wwz-brand" data-design-hide>
				<div class="wwz-card wwz-brand__form">
					<h2 class="wwz-card__title" id="wwz-colours-title"><?php esc_html_e( 'Colours', 'wpbun-ai-builder' ); ?></h2>
					<p class="wwz-card__text"><?php esc_html_e( 'The colour of the buttons, links and highlights.', 'wpbun-ai-builder' ); ?></p>
					<div class="wwz-seg" role="radiogroup" aria-labelledby="wwz-colours-title">
						<label class="wwz-seg__option"><input type="radio" name="colour_mode" value="design" <?php checked( $view['mode'], 'design' ); ?>><span data-design-colours="<?php esc_attr_e( 'Suggested colours', 'wpbun-ai-builder' ); ?>"><?php esc_html_e( "The template's colours", 'wpbun-ai-builder' ); ?></span></label>
						<label class="wwz-seg__option"><input type="radio" name="colour_mode" value="own" <?php checked( $view['mode'], 'own' ); ?>><span><?php esc_html_e( 'My colours', 'wpbun-ai-builder' ); ?></span></label>
					</div>

					<div class="wwz-colours" data-colour-panel hidden>
						<div class="wwz-field">
							<label class="wwz-label" for="wwz-primary"><?php esc_html_e( 'Main colour', 'wpbun-ai-builder' ); ?></label>
							<div class="wwz-colour">
								<input type="color" class="wwz-colour__pick" data-colour-pick="primary" aria-label="<?php esc_attr_e( 'Pick the main colour', 'wpbun-ai-builder' ); ?>">
								<input type="text" class="wea-input wwz-colour__code" id="wwz-primary" name="primary" value="<?php echo esc_attr( $view['values']['primary'] ); ?>" maxlength="7" placeholder="#1a6fe0" autocomplete="off" spellcheck="false">
							</div>
							<?php echo $view['errors_html']['primary']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
						</div>
						<div class="wwz-field">
							<label class="wwz-label" for="wwz-accent"><?php esc_html_e( 'Second colour', 'wpbun-ai-builder' ); ?></label>
							<div class="wwz-colour">
								<input type="color" class="wwz-colour__pick" data-colour-pick="accent" aria-label="<?php esc_attr_e( 'Pick the second colour', 'wpbun-ai-builder' ); ?>">
								<input type="text" class="wea-input wwz-colour__code" id="wwz-accent" name="accent" value="<?php echo esc_attr( $view['values']['accent'] ); ?>" maxlength="7" placeholder="#fdd835" autocomplete="off" spellcheck="false" aria-describedby="wwz-accent-help">
								<button type="button" class="wea-btn wea-btn--ghost wwz-colour__clear" data-accent-clear><?php esc_html_e( 'Clear', 'wpbun-ai-builder' ); ?></button>
							</div>
							<p class="wwz-help" id="wwz-accent-help"><?php esc_html_e( 'Optional.', 'wpbun-ai-builder' ); ?></p>
							<?php echo $view['errors_html']['accent']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
						</div>
						<div class="wwz-detect">
							<button type="button" class="wea-btn wea-btn--secondary" data-detect><?php esc_html_e( 'Detect from logo', 'wpbun-ai-builder' ); ?></button>
							<p class="wwz-help" data-detect-note role="status"></p>
						</div>
						<div class="wea-banner wea-banner--warning" data-contrast role="status" hidden><span></span></div>
					</div>
					<p class="wwz-help wwz-fonts" data-fonts-note></p>

					<?php // Round 8: the font pairing of a site started from scratch (set_brand `fonts`). ?>
					<div class="wwz-pairing" data-scratch-only hidden>
						<h2 class="wwz-card__title" id="wwz-fonts-title"><?php esc_html_e( 'Fonts', 'wpbun-ai-builder' ); ?></h2>
						<div class="wwz-seg" role="radiogroup" aria-labelledby="wwz-fonts-title">
							<?php
							foreach ( $view['pairings'] as $key => $label ) :
								?>
								<label class="wwz-seg__option wwz-pairing__option wwz-pairing__option--<?php echo esc_attr( $key ); ?>"><input type="radio" name="fonts" value="<?php echo esc_attr( $key ); ?>" <?php checked( $view['fonts'], $key ); ?>><span><?php echo esc_html( $label ); ?></span></label>
							<?php endforeach; ?>
						</div>
					</div>
				</div>

				<div class="wwz-preview" data-brand-preview>
					<div class="wwz-preview__bar">
						<span class="wwz-preview__dots" aria-hidden="true"><span></span><span></span><span></span></span>
						<span class="wwz-preview__label" data-preview-label><?php esc_html_e( 'Preview of your home page', 'wpbun-ai-builder' ); ?></span>
						<span class="wwz-preview__state" data-preview-state role="status"></span>
					</div>
					<div class="wwz-preview__frame">
						<iframe title="<?php esc_attr_e( 'Preview of your home page with your colours', 'wpbun-ai-builder' ); ?>" data-preview-frame tabindex="-1" loading="lazy" sandbox="allow-same-origin"></iframe>
					</div>
				</div>
			</div>

			<?php echo $view['foot_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
		</section>
		<?php
// The white space before this tag ends the markup, as it always did.
