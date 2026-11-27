<?php
/**
 * The build: the steps the server planned, one request each. Drawn by WPBun_AI_Builder_Wizard_Steps::build(), which gives it `$view`:
 *
 *   bunny_html   the bunny, working (HTML)
 *
 * Markup only: it reads nothing but `$view` and escapes what it prints. The white space is the page's, as it
 * always was.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;
?>
		<section class="wwz-step wwz-step--build" data-step="build" aria-labelledby="wwz-h-build" hidden>
			<div class="wwz-progress" data-progress-root data-status="running">
				<span class="wwz-progress__stage" data-stage><?php echo $view['bunny_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?></span>
				<h1 class="wwz-title" id="wwz-h-build" tabindex="-1" data-build-title aria-live="polite"><?php esc_html_e( 'Building your website', 'wpbun-ai-builder' ); ?></h1>
				<p class="wwz-progress__sub"><span data-build-design></span> <span aria-hidden="true">·</span> <span class="wwz-progress__time" data-build-time aria-label="<?php esc_attr_e( 'Time on this page', 'wpbun-ai-builder' ); ?>"></span></p>
				<p class="wwz-progress__text" data-build-text><?php esc_html_e( 'Keep this window open. It takes about a minute.', 'wpbun-ai-builder' ); ?></p>
				<div class="wwz-progress__box">
					<div class="wwz-progress__bar" role="progressbar" aria-label="<?php esc_attr_e( 'Build steps done', 'wpbun-ai-builder' ); ?>" aria-valuemin="0" aria-valuemax="1" aria-valuenow="0" data-build-bar><span class="wwz-progress__fill" data-build-fill></span></div>
					<p class="wwz-progress__count" data-build-count></p>
					<ol class="wwz-progress__list" data-build-list></ol>
				</div>
				<div class="wea-banner wea-banner--error wwz-progress__failed" data-build-failed role="alert" hidden><span data-build-failed-text></span></div>
			</div>
		</section>
		<?php
// The white space before this tag ends the markup, as it always did.
