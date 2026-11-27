<?php
/**
 * The template gallery. The cards are drawn by the script, a page at a time, from WPBun's template repository; a
 * template is downloaded when it is picked (docs/wordpress-builder/template-repository.md). Drawn by WPBun_AI_Builder_Wizard_Steps::template(),
 * which gives it `$view`:
 *
 *   design        the template picked before, or ''
 *   head_html     the heading (HTML)
 *   foot_html     the foot (HTML)
 *   errors_html   the place of each field's problem, by field (HTML)
 *   icons_html    the drawn icons by name (HTML)
 *
 * Markup only: it reads nothing but `$view` and escapes what it prints. The white space is the page's, as it
 * always was.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;
?>
		<section class="wwz-step" data-step="template" aria-labelledby="wwz-h-template" hidden>
			<?php echo $view['head_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>

			<div class="wwz-gallery-tools">
				<div class="wwz-search" role="search">
					<?php echo $view['icons_html']['search']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
					<label for="wwz-template-search" class="wea-sr"><?php esc_html_e( 'Search templates', 'wpbun-ai-builder' ); ?></label>
					<input type="search" class="wea-input wwz-search__input" id="wwz-template-search" data-template-search placeholder="<?php esc_attr_e( 'Search templates: plumber, café, studio…', 'wpbun-ai-builder' ); ?>" autocomplete="off">
				</div>
				<div class="wwz-filters" role="group" aria-label="<?php esc_attr_e( 'Filter templates by kind of business', 'wpbun-ai-builder' ); ?>" data-template-filters hidden></div>
			</div>
			<p class="wea-sr" role="status" aria-live="polite" data-template-count></p>
			<div class="wea-inset wwz-offline" data-template-offline hidden>
				<p class="wea-inset__text" data-template-offline-text></p>
				<button type="button" class="wea-btn wea-btn--secondary" data-template-retry><?php esc_html_e( 'Try again', 'wpbun-ai-builder' ); ?></button>
			</div>

			<div class="wwz-grid" role="radiogroup" aria-labelledby="wwz-h-template" aria-describedby="wwz-error-design" data-template-grid></div>
			<div class="wea-empty wwz-empty" data-template-empty hidden>
				<p class="wea-empty__title" data-template-empty-title></p>
				<p class="wea-empty__text"><?php esc_html_e( 'Try the kind of business, such as plumber or electrician.', 'wpbun-ai-builder' ); ?></p>
				<button type="button" class="wea-btn wea-btn--secondary" data-template-clear><?php esc_html_e( 'Clear the search', 'wpbun-ai-builder' ); ?></button>
			</div>
			<input type="hidden" name="design" value="<?php echo esc_attr( $view['design'] ); ?>" data-design>
			<?php echo $view['errors_html']['design']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>

			<div class="wwz-pager" data-template-pager hidden>
				<button type="button" class="wea-btn wea-btn--secondary" data-template-prev><?php esc_html_e( 'Previous', 'wpbun-ai-builder' ); ?></button>
				<span class="wwz-pager__where" data-template-page></span>
				<button type="button" class="wea-btn wea-btn--secondary" data-template-next><?php esc_html_e( 'Next', 'wpbun-ai-builder' ); ?></button>
			</div>

			<?php echo $view['foot_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
		</section>
		<?php
// The white space before this tag ends the markup, as it always did.
