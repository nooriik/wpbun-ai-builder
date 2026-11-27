<?php
/**
 * The frame of the setup wizard: the top bar with the step list, the banners, the form that holds the steps, and
 * the dialogs. Drawn by WPBun_AI_Builder_Wizard_Screen::render(), which gives it `$view`:
 *
 *   theme                 `dark` or `light`
 *   step                  the step shown first
 *   icon_url              the address of the WPBun icon
 *   steps                 the steps the list counts: key, label, number
 *   admin_url             where Exit goes
 *   blockers              sentences on what stops a build
 *   form_html             the steps inside the form (HTML)
 *   after_html            the build and the done step (HTML)
 *   preview_dialog_html   the large preview of a template (HTML)
 *   confirm_dialog_html   the question before a build (HTML)
 *   icons_html    the drawn icons by name (HTML)
 *
 * Markup only: it reads nothing but `$view` and escapes what it prints. The white space is the page's, as it
 * always was.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;
?>
		<div id="wpbun-wizard" class="wpbun-edit-ai wpbun-wizard" data-theme="<?php echo esc_attr( $view['theme'] ); ?>" data-step="<?php echo esc_attr( $view['step'] ); ?>">
			<a class="wwz-skip" href="#wwz-main"><?php esc_html_e( 'Skip to the step', 'wpbun-ai-builder' ); ?></a>
			<header class="wwz-top">
				<div class="wwz-top__start">
					<span class="wwz-tile" aria-hidden="true"><img src="<?php echo esc_url( $view['icon_url'] ); ?>" alt="" width="18" height="18"></span>
					<span class="wwz-top__title"><span class="wwz-top__brand">WPBun</span><span class="wwz-top__sep" aria-hidden="true">/</span><span class="wwz-top__name"><?php esc_html_e( 'Set up your website', 'wpbun-ai-builder' ); ?></span></span>
				</div>

				<nav class="wwz-steps" aria-label="<?php esc_attr_e( 'Setup steps', 'wpbun-ai-builder' ); ?>" data-steps>
					<ol>
						<?php foreach ( $view['steps'] as $step ) : ?>
							<li class="wwz-steps__item" data-for="<?php echo esc_attr( $step['key'] ); ?>">
								<button type="button" class="wwz-steps__button" data-go="<?php echo esc_attr( $step['key'] ); ?>" disabled>
									<span class="wwz-steps__number" aria-hidden="true"><span class="wwz-steps__digit"><?php echo esc_html( (string) $step['number'] ); ?></span><?php echo $view['icons_html']['check']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?></span>
									<span class="wwz-steps__label"><?php echo esc_html( $step['label'] ); ?></span>
									<span class="wea-sr" data-step-state></span>
								</button>
							</li>
						<?php endforeach; ?>
					</ol>
					<p class="wwz-steps__small" data-steps-small></p>
				</nav>

				<div class="wwz-top__end">
					<a class="wea-btn wea-btn--secondary wea-btn--icon wwz-exit" href="<?php echo esc_url( $view['admin_url'] ); ?>" data-exit>
						<?php echo $view['icons_html']['exit']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?><span class="wwz-exit__long"><?php esc_html_e( 'Exit to WordPress', 'wpbun-ai-builder' ); ?></span><span class="wwz-exit__short"><?php esc_html_e( 'Exit', 'wpbun-ai-builder' ); ?></span>
					</a>
				</div>
				<div class="wwz-bar" aria-hidden="true"><span class="wwz-bar__fill" data-bar></span></div>
			</header>

			<main class="wwz-main" id="wwz-main" tabindex="-1">
				<noscript><div class="wea-banner wea-banner--error wwz-banner"><span><?php esc_html_e( 'The setup needs JavaScript. Switch it on in your browser, then reload this page.', 'wpbun-ai-builder' ); ?></span></div></noscript>
				<?php foreach ( $view['blockers'] as $blocker ) : ?>
					<div class="wea-banner wea-banner--warning wwz-banner" data-blocker><span><?php echo esc_html( $blocker ); ?></span></div>
				<?php endforeach; ?>
				<div class="wea-banner wea-banner--error wwz-banner" data-form-error role="alert" hidden><span></span></div>
				<p class="wea-sr" data-live role="status" aria-live="polite"></p>

				<form id="wwz-form" class="wwz-form" novalidate data-form>
					<?php
					echo $view['form_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made.
					?>
				</form>
				<?php
				echo $view['after_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made.
				?>
			</main>

			<?php echo $view['preview_dialog_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
			<?php echo $view['confirm_dialog_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
		</div>
		<?php
// The white space before this tag ends the markup, as it always did.
