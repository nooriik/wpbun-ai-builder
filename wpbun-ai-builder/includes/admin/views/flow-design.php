<?php
/**
 * The step "Pick a design" of the one-page form. A step of views/flow.php, which hands its own `$view` on. It reads:
 *
 *   designs   the designs on this site: slug, name, best_for, search (the words the search looks in), preview (the
 *             address of its picture, or '')
 *   picked    the design picked
 *   errors_html   the place of each field's problem, by field (HTML)
 *
 * A card with the designs as the app's OptionCard media tiles in its grid, each with a radio; the picked one is
 * white with the brand border and ring (the owner's rule). Hooks: data-design-card, data-design-name,
 * data-design-search, data-design-empty, data-back, data-next.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

$wpbun_ui   = 'WPBun_AI_Builder_Ui';
$wpbun_tile = $wpbun_ui::TILE . ' cursor-pointer has-[:checked]:border-[#0057A5] has-[:checked]:ring-1 has-[:checked]:ring-[#0057A5]';
?>
				<?php // ---------------------------------------------------------------- Design ?>
				<section class="<?php echo esc_attr( $wpbun_ui::CARD ); ?>" data-step="design" aria-labelledby="wpbun-ai-h-design" hidden>
					<div class="<?php echo esc_attr( $wpbun_ui::CARD_HEAD ); ?>" data-wbs-card-head>
						<div class="min-w-0">
							<h2 class="<?php echo esc_attr( $wpbun_ui::CARD_TITLE ); ?> focus:outline-none" id="wpbun-ai-h-design" tabindex="-1"><?php esc_html_e( 'Pick a design', 'wpbun-ai-builder' ); ?></h2>
							<p class="<?php echo esc_attr( $wpbun_ui::CARD_SUBTITLE ); ?>"><?php esc_html_e( 'The design sets the layout of your pages. Your logo and colours come next, and you can change every section in the editor later.', 'wpbun-ai-builder' ); ?></p>
						</div>
						<?php if ( count( $view['designs'] ) > 6 ) : ?>
							<div class="w-full sm:w-64">
								<label for="wpbun-ai-design-search" class="sr-only"><?php esc_html_e( 'Search designs', 'wpbun-ai-builder' ); ?></label>
								<input type="search" class="<?php echo esc_attr( $wpbun_ui::INPUT ); ?>" id="wpbun-ai-design-search" data-design-search placeholder="<?php esc_attr_e( 'Search designs', 'wpbun-ai-builder' ); ?>">
							</div>
						<?php endif; ?>
					</div>
					<?php if ( count( $view['designs'] ) > 6 ) : ?>
						<p class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?> mb-4" data-design-empty role="status" hidden><?php esc_html_e( 'No design matches that. Try another word.', 'wpbun-ai-builder' ); ?></p>
					<?php endif; ?>
					<fieldset class="<?php echo esc_attr( $wpbun_ui::GRID ); ?>">
						<legend class="sr-only"><?php esc_html_e( 'Designs', 'wpbun-ai-builder' ); ?></legend>
						<?php foreach ( $view['designs'] as $design ) : ?>
							<?php // One design. ?>
							<label class="<?php echo esc_attr( $wpbun_tile ); ?>" data-design-card data-search="<?php echo esc_attr( $design['search'] ); ?>">
								<span class="<?php echo esc_attr( $wpbun_ui::TILE_MEDIA ); ?>">
									<?php if ( '' !== $design['preview'] ) : ?>
										<img class="h-full w-full object-cover object-top" src="<?php echo esc_url( $design['preview'] ); ?>" alt="" loading="lazy" decoding="async">
									<?php endif; ?>
								</span>
								<span class="<?php echo esc_attr( $wpbun_ui::TILE_BODY ); ?>">
									<span class="flex items-center gap-2">
										<input type="radio" class="<?php echo esc_attr( $wpbun_ui::RADIO ); ?>" name="design" value="<?php echo esc_attr( $design['slug'] ); ?>" <?php checked( $view['picked'], $design['slug'] ); ?>>
										<span class="<?php echo esc_attr( $wpbun_ui::TILE_TITLE ); ?>" data-design-name><?php echo esc_html( $design['name'] ); ?></span>
									</span>
									<span class="<?php echo esc_attr( $wpbun_ui::TILE_TEXT ); ?>">
										<?php
										/* translators: %s: who a design is for, for example "Electricians, plumbers and other local trades". */
										echo esc_html( sprintf( __( 'Best for: %s', 'wpbun-ai-builder' ), $design['best_for'] ) );
										?>
									</span>
								</span>
							</label>
						<?php endforeach; ?>
					</fieldset>
					<?php echo $view['errors_html']['design']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
					<div class="<?php echo esc_attr( $wpbun_ui::CARD_FOOT ); ?>">
						<button type="button" class="<?php echo esc_attr( $wpbun_ui::button_class( 'secondary' ) ); ?> mr-auto" data-back><?php esc_html_e( 'Back', 'wpbun-ai-builder' ); ?></button>
						<button type="button" class="<?php echo esc_attr( $wpbun_ui::button_class( 'primary' ) ); ?>" data-next><?php esc_html_e( 'Continue', 'wpbun-ai-builder' ); ?></button>
					</div>
				</section>
