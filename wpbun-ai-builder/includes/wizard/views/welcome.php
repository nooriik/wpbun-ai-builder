<?php
/**
 * Welcome: what happens, and the ways to start. Drawn by WPBun_AI_Builder_Wizard_Steps::welcome(), which gives it `$view`:
 *
 *   ai             true on a site connected to WPBun
 *   settings_url   the AI tab of Settings: the owner's Claude key, or the WPBun account's Connect button
 *   connect_url    the Connect WPBun account flow (admin-post.php with a nonce), '' for who may not connect
 *   pro            the short "Get Free WPBun Pro" card (title, points, price, button, url), or null
 *   admin_url      where "set up later" goes
 *   icons_html    the drawn icons by name (HTML)
 *
 * Markup only: it reads nothing but `$view` and escapes what it prints. The white space is the page's, as it
 * always was.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;
?>
		<section class="wwz-step wwz-step--welcome" data-step="welcome" aria-labelledby="wwz-h-welcome" hidden>
			<div class="wwz-welcome">
				<h1 class="wwz-title wwz-title--big" id="wwz-h-welcome" tabindex="-1"><?php esc_html_e( 'Let’s build your website', 'wpbun-ai-builder' ); ?></h1>
				<p class="wwz-lead"><?php esc_html_e( 'Pick a template, add your details, and WPBun builds your pages. You can change everything later.', 'wpbun-ai-builder' ); ?></p>

				<div class="wwz-choices" role="group" aria-label="<?php esc_attr_e( 'How to start', 'wpbun-ai-builder' ); ?>">
					<button type="button" class="wwz-choice wwz-choice--main" data-start="template">
						<span class="wwz-choice__icon"><?php echo $view['icons_html']['template']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?></span>
						<span class="wwz-choice__words">
							<span class="wwz-choice__title"><?php esc_html_e( 'Choose a template', 'wpbun-ai-builder' ); ?></span>
							<span class="wwz-choice__text"><?php esc_html_e( 'Start from a finished design with its pages and sections, then make it yours.', 'wpbun-ai-builder' ); ?></span>
						</span>
						<?php echo $view['icons_html']['arrow-right']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
					</button>
					<?php if ( $view['ai'] ) : ?>
						<button type="button" class="wwz-choice" data-start="ai">
							<span class="wwz-choice__icon wwz-choice__icon--ai"><?php echo $view['icons_html']['sparkles']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?></span>
							<span class="wwz-choice__words">
								<span class="wwz-choice__title"><?php esc_html_e( 'Describe your business and let the AI write it', 'wpbun-ai-builder' ); ?></span>
								<span class="wwz-choice__text"><?php esc_html_e( 'Tell WPBun what you do. The AI writes the words of every page for you.', 'wpbun-ai-builder' ); ?></span>
							</span>
							<?php echo $view['icons_html']['arrow-right']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
						</button>
					<?php endif; ?>
					<?php // Round 8: a plain design with the pages and sections picked for the business (docs/wordpress-builder/round-8-from-scratch.md). ?>
					<button type="button" class="wwz-choice" data-start="scratch">
						<span class="wwz-choice__icon"><?php echo $view['icons_html']['sparkles']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?></span>
						<span class="wwz-choice__words">
							<span class="wwz-choice__title"><?php esc_html_e( 'Start from scratch', 'wpbun-ai-builder' ); ?></span>
							<span class="wwz-choice__text"><?php esc_html_e( 'A clean design with the pages your business needs. You pick the colours and fonts.', 'wpbun-ai-builder' ); ?></span>
						</span>
						<?php echo $view['icons_html']['arrow-right']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
					</button>
					<?php // Round 9: the clean design with the layout and look of a screenshot (docs/wordpress-builder/round-9-from-screenshot.md). ?>
					<div class="wwz-choice-box<?php echo $view['ai'] ? '' : ' is-off'; ?>">
						<button type="button" class="wwz-choice" data-start="design"<?php echo $view['ai'] ? '' : ' disabled aria-describedby="wwz-design-needs"'; ?>>
							<span class="wwz-choice__icon"><?php echo $view['icons_html']['eye']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?></span>
							<span class="wwz-choice__words">
								<span class="wwz-choice__title"><?php esc_html_e( 'Start from a design', 'wpbun-ai-builder' ); ?></span>
								<span class="wwz-choice__text"><?php esc_html_e( 'Upload a screenshot of a page you like. WPBun follows its layout and look, with your own words and pictures.', 'wpbun-ai-builder' ); ?></span>
							</span>
							<?php echo $view['icons_html']['arrow-right']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
						</button>
						<?php if ( ! $view['ai'] ) : ?>
							<p class="wwz-choice-needs" id="wwz-design-needs">
								<?php if ( '' !== ( $view['connect_url'] ?? '' ) ) : ?>
									<span><?php esc_html_e( 'Connect your WPBun account to use AI. WPBun reads the screenshot.', 'wpbun-ai-builder' ); ?></span>
									<a class="wea-link" data-connect href="<?php echo esc_url( $view['connect_url'] ); ?>"><?php esc_html_e( 'Connect WPBun account', 'wpbun-ai-builder' ); ?></a>
								<?php else : ?>
									<span><?php esc_html_e( 'Add your Claude API key to use AI. WPBun reads the screenshot.', 'wpbun-ai-builder' ); ?></span>
									<a class="wea-link" data-connect href="<?php echo esc_url( $view['settings_url'] ); ?>"><?php esc_html_e( 'Add your Claude key', 'wpbun-ai-builder' ); ?></a>
								<?php endif; ?>
							</p>
						<?php endif; ?>
					</div>
					<?php // Round 10: the clean design for a business read from a website the owner has (docs/wordpress-builder/round-10-from-website.md). ?>
					<button type="button" class="wwz-choice" data-start="website">
						<span class="wwz-choice__icon"><?php echo $view['icons_html']['external']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?></span>
						<span class="wwz-choice__words">
							<span class="wwz-choice__title"><?php esc_html_e( 'Start from a website', 'wpbun-ai-builder' ); ?></span>
							<span class="wwz-choice__text"><?php esc_html_e( 'Paste the link of a website you have. Its pages are rebuilt here as blocks you can edit. You choose which pages.', 'wpbun-ai-builder' ); ?></span>
						</span>
						<?php echo $view['icons_html']['arrow-right']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
					</button>
				</div>
				<?php if ( ! empty( $view['pro'] ) ) : ?>
					<aside class="wwz-pro" data-pro-card aria-labelledby="wwz-pro-title">
						<h2 class="wwz-pro__title" id="wwz-pro-title"><?php echo esc_html( $view['pro']['title'] ); ?></h2>
						<ul class="wwz-pro__list">
							<?php foreach ( $view['pro']['points'] as $wpbun_point ) : ?>
								<li><?php echo esc_html( $wpbun_point ); ?></li>
							<?php endforeach; ?>
						</ul>
						<p class="wwz-pro__price"><?php echo esc_html( $view['pro']['price'] ); ?></p>
						<a class="wea-btn wea-btn--secondary" href="<?php echo esc_url( $view['pro']['url'] ); ?>" target="_blank" rel="noopener" data-pro-signup><?php echo esc_html( $view['pro']['button'] ); ?></a>
					</aside>
				<?php endif; ?>
				<p class="wwz-later"><a class="wea-link" href="<?php echo esc_url( $view['admin_url'] ); ?>" data-later><?php esc_html_e( 'Skip, I’ll set up later', 'wpbun-ai-builder' ); ?></a></p>
				<p class="wwz-note" data-built-note hidden><?php esc_html_e( 'This site already has a website built with WPBun. Building again changes the pages, the header, the footer, the menu and the colours. Each change can be undone from the WPBun AI Builder overview.', 'wpbun-ai-builder' ); ?></p>
			</div>
		</section>
		<?php
// The white space before this tag ends the markup, as it always did.
