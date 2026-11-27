<?php
/**
 * The card "Your business" of the business step. A part of views/business.php, which hands its own `$view` on. It reads:
 *
 *   values        what each field starts with, by field
 *   limits        the longest a name, a description and an own kind of business may be
 *   kinds         the common kinds of business: key, label
 *   also          other names of a common kind, by key
 *   full          the long list of kinds: type, label, also
 *   current       the option picked: `kind:<key>`, `type:<type>`, `other` or ''
 *   pick, type, label   the three hidden fields: the pill, the type of the long list, the owner's own words
 *   language      the language picked
 *   languages     the languages: code, label
 *   services      the services, separated by commas
 *   errors_html   the place of each field's problem, by field (HTML)
 *
 * Markup only: it reads nothing but `$view` and escapes what it prints. The white space is the page's, as it
 * always was.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;
?>
			<div class="wwz-card">
				<h2 class="wwz-card__title"><?php esc_html_e( 'Your business', 'wpbun-ai-builder' ); ?></h2>

				<div class="wwz-field">
					<label class="wwz-label" for="wwz-name"><?php esc_html_e( 'Website name', 'wpbun-ai-builder' ); ?></label>
					<input type="text" class="wea-input" id="wwz-name" name="name" value="<?php echo esc_attr( $view['values']['name'] ); ?>" maxlength="<?php echo esc_attr( (string) $view['limits']['name_max'] ); ?>" placeholder="<?php esc_attr_e( 'Northside Bakery', 'wpbun-ai-builder' ); ?>" autocomplete="organization" required>
					<?php echo $view['errors_html']['name']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
				</div>

				<div class="wwz-field">
					<label class="wwz-label" for="wwz-business"><?php esc_html_e( 'Kind of business', 'wpbun-ai-builder' ); ?></label>
					<?php // One dropdown: the common kinds, then the full list. It has no name: the three fields under it are posted. ?>
					<select class="wea-select wwz-select" id="wwz-business" data-business-select data-max="<?php echo esc_attr( (string) $view['limits']['other_max'] ); ?>">
						<option value="" disabled <?php selected( $view['current'], '' ); ?>><?php esc_html_e( 'Pick the closest one', 'wpbun-ai-builder' ); ?></option>
						<?php if ( 'other' === $view['pick'] ) : ?>
							<option value="other" data-words="<?php echo esc_attr( $view['label'] ); ?>" selected><?php echo esc_html( $view['label'] ); ?></option>
						<?php endif; ?>
						<optgroup label="<?php esc_attr_e( 'Common', 'wpbun-ai-builder' ); ?>">
							<?php foreach ( $view['kinds'] as $kind ) : ?>
								<option value="<?php echo esc_attr( 'kind:' . (string) $kind['key'] ); ?>" data-words="<?php echo esc_attr( implode( ' / ', array_merge( array( (string) $kind['label'] ), $view['also'][ (string) $kind['key'] ] ?? array() ) ) ); ?>" <?php selected( $view['current'], 'kind:' . (string) $kind['key'] ); ?>><?php echo esc_html( (string) $kind['label'] ); ?></option>
							<?php endforeach; ?>
						</optgroup>
						<optgroup label="<?php esc_attr_e( 'All kinds of business', 'wpbun-ai-builder' ); ?>">
							<?php foreach ( $view['full'] as $option ) : ?>
								<option value="<?php echo esc_attr( 'type:' . $option['type'] ); ?>" data-words="<?php echo esc_attr( implode( ' / ', array_merge( array( $option['label'] ), $option['also'] ) ) ); ?>" <?php selected( $view['current'], 'type:' . $option['type'] ); ?>><?php echo esc_html( $option['label'] ); ?></option>
							<?php endforeach; ?>
						</optgroup>
					</select>
					<input type="hidden" name="business_pick" value="<?php echo esc_attr( $view['pick'] ); ?>">
					<input type="hidden" name="business_type" value="<?php echo esc_attr( 'more' === $view['pick'] ? $view['type'] : '' ); ?>">
					<input type="hidden" name="business_other" value="<?php echo esc_attr( 'other' === $view['pick'] ? $view['label'] : '' ); ?>">
					<?php echo $view['errors_html']['business']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
					<?php echo $view['errors_html']['business_type']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
					<?php echo $view['errors_html']['business_other']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
				</div>

				<div class="wwz-field">
					<label class="wwz-label" for="wwz-language"><?php esc_html_e( 'Language', 'wpbun-ai-builder' ); ?></label>
					<select class="wea-select wwz-select" id="wwz-language" name="language">
						<?php foreach ( $view['languages'] as $option ) : ?>
							<option value="<?php echo esc_attr( $option['code'] ); ?>" <?php selected( $view['language'], $option['code'] ); ?>><?php echo esc_html( $option['label'] ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="wwz-note" data-language-note role="status" hidden></p>
					<?php echo $view['errors_html']['language']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
				</div>

				<div class="wwz-field">
					<label class="wwz-label" for="wwz-description"><?php esc_html_e( 'What are you building?', 'wpbun-ai-builder' ); ?></label>
					<p class="wwz-help" id="wwz-description-help"><?php esc_html_e( 'What you do, where, and what visitors should do next.', 'wpbun-ai-builder' ); ?></p>
					<textarea class="wea-textarea" rows="4" id="wwz-description" name="description" maxlength="<?php echo esc_attr( (string) $view['limits']['description_max'] ); ?>" placeholder="<?php esc_attr_e( 'A plumber in Cedar Falls. Emergency leak repairs, boiler servicing and bathroom fitting. Visitors should call or ask for a quote.', 'wpbun-ai-builder' ); ?>" aria-describedby="wwz-description-help wwz-description-count"><?php echo esc_textarea( $view['values']['description'] ); ?></textarea>
					<p class="wwz-count" id="wwz-description-count" data-description-count aria-hidden="true"></p>
					<?php echo $view['errors_html']['description']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
				</div>

				<div class="wwz-field">
					<label class="wwz-label" for="wwz-services"><?php esc_html_e( 'Your services (optional)', 'wpbun-ai-builder' ); ?></label>
					<p class="wwz-help" id="wwz-services-help"><?php esc_html_e( 'Separate them with commas. Each one gets its own page.', 'wpbun-ai-builder' ); ?></p>
					<input type="text" class="wea-input" id="wwz-services" name="services" value="<?php echo esc_attr( $view['services'] ); ?>" maxlength="600" placeholder="<?php esc_attr_e( 'Leak repairs, Boiler servicing, Bathroom fitting', 'wpbun-ai-builder' ); ?>" aria-describedby="wwz-services-help">
					<?php echo $view['errors_html']['services']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
				</div>

				<div class="wwz-field">
					<label class="wwz-label" for="wwz-notes"><?php esc_html_e( 'Anything customers should know? (optional)', 'wpbun-ai-builder' ); ?></label>
					<p class="wwz-help" id="wwz-notes-help"><?php esc_html_e( 'Prices from, brands you fit, guarantees, emergency call-outs. Only write what is true. The AI uses it as it is and adds nothing.', 'wpbun-ai-builder' ); ?></p>
					<textarea class="wea-textarea" rows="3" id="wwz-notes" name="notes" maxlength="500" aria-describedby="wwz-notes-help"><?php echo esc_textarea( $view['values']['notes'] ); ?></textarea>
					<?php echo $view['errors_html']['notes']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
				</div>
			</div>
