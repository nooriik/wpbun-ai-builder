<?php
/**
 * Done: a look at the home page and the ways on. Drawn by WPBun_AI_Builder_Wizard_Steps::done(), which gives it `$view`:
 *
 *   home_url   the address of the site
 *   icons_html    the drawn icons by name (HTML)
 *
 * Markup only: it reads nothing but `$view` and escapes what it prints. The white space is the page's, as it
 * always was.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;
?>
		<section class="wwz-step wwz-step--done" data-step="done" aria-labelledby="wwz-h-done" hidden>
			<div class="wwz-done">
				<div class="wwz-done__shot" aria-hidden="true">
					<div class="wwz-preview__bar"><span class="wwz-preview__dots"><span></span><span></span><span></span></span><span class="wwz-preview__label" data-done-address></span></div>
					<div class="wwz-done__frame"><iframe title="" tabindex="-1" data-done-frame loading="lazy"></iframe></div>
				</div>
				<div class="wwz-done__words">
					<span class="wwz-done__tick" aria-hidden="true"><?php echo $view['icons_html']['check']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?></span>
					<h1 class="wwz-title wwz-title--big" id="wwz-h-done" tabindex="-1"><?php esc_html_e( 'Your website is ready', 'wpbun-ai-builder' ); ?></h1>
					<p class="wwz-lead" data-done-text><?php esc_html_e( 'Your pages are published and your home page is the first page visitors see.', 'wpbun-ai-builder' ); ?></p>
					<div class="wwz-done__actions">
						<a class="wea-btn wea-btn--primary wea-btn--icon" href="<?php echo esc_url( $view['home_url'] ); ?>" target="_blank" rel="noopener" data-done-view><?php echo $view['icons_html']['external']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?><span><?php esc_html_e( 'View your website', 'wpbun-ai-builder' ); ?></span><span class="wea-sr"><?php esc_html_e( '(opens in a new tab)', 'wpbun-ai-builder' ); ?></span></a>
						<a class="wea-btn wea-btn--secondary" href="#" data-done-edit><?php esc_html_e( 'Edit with AI', 'wpbun-ai-builder' ); ?></a>
					</div>
					<p class="wwz-note" data-done-more hidden></p>
					<div class="wwz-done__clone" data-done-clone hidden>
						<h2 class="wwz-card__title"><?php esc_html_e( 'The other pages you chose', 'wpbun-ai-builder' ); ?></h2>
						<div data-done-clone-list></div>
					</div>
					<h2 class="wwz-card__title wwz-done__next-title"><?php esc_html_e( 'Next steps', 'wpbun-ai-builder' ); ?></h2>
					<ul class="wwz-next-steps" data-done-next></ul>
				</div>
			</div>
		</section>
		<?php
// The white space before this tag ends the markup, as it always did.
