<?php
/**
 * The step "Tell us about your business" of the one-page form. A step of views/flow.php, which hands its own `$view` on. It reads:
 *
 *   name          the website name
 *   limits        the longest a name and a description may be
 *   kinds         the common kinds of business: key, label
 *   pick          the pill picked, or ''
 *   chosen        the kind found through "Other": pick, type, other, label
 *   options       every kind of business once: type, kind, label, also
 *   language      the language picked
 *   languages     the languages: code, label
 *   description   what is being built
 *   errors_html   the place of each field's problem, by field (HTML)
 *
 * A card with the app's fields (FieldLabel, TextInput, Select, Textarea), the kinds as pills and the search behind
 * Other… as a listbox. Hooks: data-pill, data-business-*, data-language-note, data-next.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

$wpbun_ui   = 'WPBun_AI_Builder_Ui';
$wpbun_hint = $wpbun_ui::ROW_HINT;
?>
				<?php // ---------------------------------------------------------------- Business ?>
				<section class="<?php echo esc_attr( $wpbun_ui::CARD ); ?>" data-step="business" aria-labelledby="wpbun-ai-h-business">
					<div class="<?php echo esc_attr( $wpbun_ui::CARD_HEAD ); ?>" data-wbs-card-head>
						<div class="min-w-0">
							<h2 class="<?php echo esc_attr( $wpbun_ui::CARD_TITLE ); ?> focus:outline-none" id="wpbun-ai-h-business" tabindex="-1"><?php esc_html_e( 'Tell us about your business', 'wpbun-ai-builder' ); ?></h2>
							<p class="<?php echo esc_attr( $wpbun_ui::CARD_SUBTITLE ); ?>"><?php esc_html_e( 'The builder writes your pages from these answers.', 'wpbun-ai-builder' ); ?></p>
						</div>
					</div>

					<div class="max-w-2xl space-y-6">
						<div class="<?php echo esc_attr( $wpbun_ui::FIELD ); ?>">
							<label class="<?php echo esc_attr( $wpbun_ui::LABEL ); ?>" for="wpbun-ai-name"><?php esc_html_e( 'Website name', 'wpbun-ai-builder' ); ?></label>
							<input type="text" class="<?php echo esc_attr( $wpbun_ui::INPUT ); ?>" id="wpbun-ai-name" name="name" value="<?php echo esc_attr( $view['name'] ); ?>" maxlength="<?php echo esc_attr( (string) $view['limits']['name_max'] ); ?>" placeholder="<?php esc_attr_e( 'Northside Bakery', 'wpbun-ai-builder' ); ?>" autocomplete="organization" aria-describedby="wpbun-ai-name-help">
							<p class="<?php echo esc_attr( $wpbun_hint ); ?>" id="wpbun-ai-name-help"><?php esc_html_e( 'The name of your business or project. It goes in the header, the page titles and search results.', 'wpbun-ai-builder' ); ?></p>
							<?php echo $view['errors_html']['name']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
						</div>

						<div class="<?php echo esc_attr( $wpbun_ui::FIELD ); ?>">
							<p class="<?php echo esc_attr( $wpbun_ui::LABEL ); ?>" id="wpbun-ai-business-label"><?php esc_html_e( 'Kind of business', 'wpbun-ai-builder' ); ?></p>
							<fieldset class="flex flex-wrap gap-2 pt-1" name="business" aria-labelledby="wpbun-ai-business-label">
								<?php foreach ( $view['kinds'] as $kind ) : ?>
									<label class="relative inline-flex" data-pill>
										<input type="radio" class="peer sr-only" name="business_pick" value="<?php echo esc_attr( (string) $kind['key'] ); ?>" <?php checked( $view['pick'], (string) $kind['key'] ); ?>>
										<span class="<?php echo esc_attr( $wpbun_ui::PILL_TEXT ); ?>"><?php echo esc_html( (string) $kind['label'] ); ?></span>
									</label>
								<?php endforeach; ?>
								<?php // The kind found through "Other…": a pill like the rest, shown once there is one. ?>
								<label class="relative inline-flex" data-pill data-business-chosen<?php if ( '' === $view['chosen']['pick'] ) : ?> hidden<?php endif; ?>>
									<input type="radio" class="peer sr-only" name="business_pick" value="<?php echo esc_attr( '' === $view['chosen']['pick'] ? 'more' : $view['chosen']['pick'] ); ?>" <?php checked( '' !== $view['chosen']['pick'] ); ?>>
									<span class="<?php echo esc_attr( $wpbun_ui::PILL_TEXT ); ?>" data-business-chosen-label><?php echo esc_html( $view['chosen']['label'] ); ?></span>
								</label>
								<button type="button" class="<?php echo esc_attr( $wpbun_ui::PILL_BUTTON ); ?>" data-business-open aria-expanded="false" aria-controls="wpbun-ai-business-search"><?php esc_html_e( 'Other…', 'wpbun-ai-builder' ); ?></button>
							</fieldset>
							<input type="hidden" name="business_type" value="<?php echo esc_attr( $view['chosen']['type'] ); ?>">
							<input type="hidden" name="business_other" value="<?php echo esc_attr( $view['chosen']['other'] ); ?>">
							<?php echo $view['errors_html']['business']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>

							<?php // ---- the search behind "Other…": every kind once, and the customer's own words ?>
							<div class="<?php echo esc_attr( $wpbun_ui::INSET ); ?> mt-3 space-y-2" id="wpbun-ai-business-search" data-business-search hidden>
								<label class="<?php echo esc_attr( $wpbun_ui::LABEL ); ?>" for="wpbun-ai-business-find"><?php esc_html_e( 'Search all kinds of business', 'wpbun-ai-builder' ); ?></label>
								<input type="text" class="<?php echo esc_attr( $wpbun_ui::INPUT ); ?>" id="wpbun-ai-business-find" data-business-find role="combobox" aria-autocomplete="list" aria-expanded="true" aria-controls="wpbun-ai-business-list" aria-describedby="wpbun-ai-business-find-help" autocomplete="off" autocapitalize="off" spellcheck="false" maxlength="<?php echo esc_attr( (string) $view['limits']['other_max'] ); ?>" placeholder="<?php esc_attr_e( 'Florist, plumber, hotel', 'wpbun-ai-builder' ); ?>">
								<ul class="max-h-60 overflow-y-auto rounded-md border border-[#e5e7eb] bg-white py-1 shadow-sm" id="wpbun-ai-business-list" role="listbox" aria-labelledby="wpbun-ai-business-label" data-business-list>
									<?php foreach ( $view['options'] as $index => $option ) : ?>
										<li class="<?php echo esc_attr( $wpbun_ui::OPTION ); ?>" role="option" id="wpbun-ai-business-option-<?php echo esc_attr( (string) $index ); ?>" aria-selected="false" data-business-option data-type="<?php echo esc_attr( $option['type'] ); ?>" data-kind="<?php echo esc_attr( $option['kind'] ); ?>" data-words="<?php echo esc_attr( implode( ' / ', array_merge( array( $option['label'] ), $option['also'] ) ) ); ?>"<?php if ( '' !== $option['kind'] ) : ?> hidden<?php endif; ?>><?php echo esc_html( $option['label'] ); ?></li>
									<?php endforeach; ?>
									<li class="<?php echo esc_attr( $wpbun_ui::OPTION ); ?> font-medium" role="option" id="wpbun-ai-business-option-own" aria-selected="false" data-business-own hidden></li>
								</ul>
								<p class="<?php echo esc_attr( $wpbun_hint ); ?>" id="wpbun-ai-business-find-help"><?php esc_html_e( 'Type to search, then pick with the arrow keys and Enter. Not in the list? Keep your own words.', 'wpbun-ai-builder' ); ?></p>
								<p class="sr-only" role="status" aria-live="polite" data-business-count></p>
							</div>
							<?php echo $view['errors_html']['business_type']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
							<?php echo $view['errors_html']['business_other']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
						</div>

						<div class="<?php echo esc_attr( $wpbun_ui::FIELD ); ?>">
							<label class="<?php echo esc_attr( $wpbun_ui::LABEL ); ?>" for="wpbun-ai-language"><?php esc_html_e( 'Language', 'wpbun-ai-builder' ); ?></label>
							<select class="<?php echo esc_attr( $wpbun_ui::SELECT ); ?> block w-full sm:w-72" id="wpbun-ai-language" name="language" aria-describedby="wpbun-ai-language-help">
								<?php foreach ( $view['languages'] as $option ) : ?>
									<option value="<?php echo esc_attr( $option['code'] ); ?>" <?php selected( $view['language'], $option['code'] ); ?>><?php echo esc_html( $option['label'] ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="<?php echo esc_attr( $wpbun_hint ); ?>" id="wpbun-ai-language-help"><?php esc_html_e( 'The language your website is written in.', 'wpbun-ai-builder' ); ?></p>
							<p class="rounded-md bg-[#fffbeb] px-3 py-2 text-sm font-medium text-[#92400e]" data-language-note data-tone="warning" role="status" hidden></p>
							<?php echo $view['errors_html']['language']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
						</div>

						<div class="<?php echo esc_attr( $wpbun_ui::FIELD ); ?>">
							<label class="<?php echo esc_attr( $wpbun_ui::LABEL ); ?>" for="wpbun-ai-description"><?php esc_html_e( 'What are you building?', 'wpbun-ai-builder' ); ?></label>
							<textarea class="<?php echo esc_attr( $wpbun_ui::TEXTAREA ); ?>" rows="4" id="wpbun-ai-description" name="description" maxlength="<?php echo esc_attr( (string) $view['limits']['description_max'] ); ?>" placeholder="<?php esc_attr_e( 'A plumber in Cedar Falls. Emergency leak repairs, boiler servicing and bathroom fitting. Visitors should call or ask for a quote.', 'wpbun-ai-builder' ); ?>" aria-describedby="wpbun-ai-description-help"><?php echo esc_textarea( $view['description'] ); ?></textarea>
							<p class="<?php echo esc_attr( $wpbun_hint ); ?>" id="wpbun-ai-description-help"><?php esc_html_e( 'What you do, where, and what visitors should do.', 'wpbun-ai-builder' ); ?></p>
							<?php echo $view['errors_html']['description']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
						</div>
					</div>

					<div class="<?php echo esc_attr( $wpbun_ui::CARD_FOOT ); ?>">
						<button type="button" class="<?php echo esc_attr( $wpbun_ui::button_class( 'primary' ) ); ?>" data-next><?php esc_html_e( 'Continue', 'wpbun-ai-builder' ); ?></button>
					</div>
				</section>
