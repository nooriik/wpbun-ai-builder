<?php
/**
 * The template's pages, with a switch each. Drawn by the script from the picked template's page list.
 * Drawn by WPBun_AI_Builder_Wizard_Steps::pages(), which gives it `$view`:
 *
 *   provider_note   where the words of the pages come from
 *   theme_ready     true when the site already uses the Hello WPBun theme
 *   head_html, foot_html   the heading and the foot (HTML)
 *
 * Markup only: it reads nothing but `$view` and escapes what it prints. The white space is the page's, as it
 * always was.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;
?>
		<section class="wwz-step" data-step="pages" aria-labelledby="wwz-h-pages" hidden>
			<?php echo $view['head_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
			<div class="wwz-pages" data-pages></div>
			<div class="wea-banner wea-banner--warning wwz-banner" data-pages-links role="status" hidden><span></span></div>
			<div class="wwz-card wwz-card--quiet">
				<p class="wwz-card__text" data-provider-note><?php echo esc_html( $view['provider_note'] ); ?></p>
				<p class="wwz-card__text" data-sample-trade-note hidden></p>
				<p class="wwz-card__text" data-theme-note<?php echo $view['theme_ready'] ? ' hidden' : ''; ?>><?php esc_html_e( 'Your site switches to the Hello WPBun theme, which the templates need.', 'wpbun-ai-builder' ); ?></p>
			</div>
			<p class="wwz-help" role="status" aria-live="polite" data-logo-note hidden></p>
			<?php echo $view['foot_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
		</section>
		<?php
// The white space before this tag ends the markup, as it always did.
