<?php
/**
 * The card "How people reach you" of the business step. A part of views/business.php, which hands its own `$view` on. It reads:
 *
 *   values        what each field starts with, by field
 *   countries     the country codes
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
				<h2 class="wwz-card__title"><?php esc_html_e( 'How people reach you', 'wpbun-ai-builder' ); ?></h2>
				<p class="wwz-card__text"><?php esc_html_e( 'All optional.', 'wpbun-ai-builder' ); ?></p>

				<div class="wwz-row">
					<div class="wwz-field">
						<label class="wwz-label" for="wwz-phone"><?php esc_html_e( 'Phone number', 'wpbun-ai-builder' ); ?></label>
						<input type="tel" class="wea-input" id="wwz-phone" name="phone" value="<?php echo esc_attr( $view['values']['phone'] ); ?>" maxlength="30" placeholder="<?php esc_attr_e( 'As you want it shown', 'wpbun-ai-builder' ); ?>" autocomplete="tel">
						<?php echo $view['errors_html']['phone']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
					</div>
					<div class="wwz-field">
						<label class="wwz-label" for="wwz-email"><?php esc_html_e( 'Email', 'wpbun-ai-builder' ); ?></label>
						<input type="email" class="wea-input" id="wwz-email" name="email" value="<?php echo esc_attr( $view['values']['email'] ); ?>" maxlength="120" placeholder="<?php esc_attr_e( 'hello@yourbusiness.com', 'wpbun-ai-builder' ); ?>" autocomplete="email" autocapitalize="none" spellcheck="false">
						<?php echo $view['errors_html']['email']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
					</div>
				</div>

				<div class="wwz-field">
					<label class="wwz-label" for="wwz-street"><?php esc_html_e( 'Street', 'wpbun-ai-builder' ); ?></label>
					<input type="text" class="wea-input" id="wwz-street" name="street" value="<?php echo esc_attr( $view['values']['street'] ); ?>" maxlength="120" autocomplete="street-address">
					<?php echo $view['errors_html']['street']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
				</div>
				<div class="wwz-row wwz-row--three">
					<div class="wwz-field">
						<label class="wwz-label" for="wwz-city"><?php esc_html_e( 'Town or city', 'wpbun-ai-builder' ); ?></label>
						<input type="text" class="wea-input" id="wwz-city" name="city" value="<?php echo esc_attr( $view['values']['city'] ); ?>" maxlength="80" autocomplete="address-level2">
						<?php echo $view['errors_html']['city']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
					</div>
					<div class="wwz-field">
						<label class="wwz-label" for="wwz-postcode"><?php esc_html_e( 'Postcode', 'wpbun-ai-builder' ); ?></label>
						<input type="text" class="wea-input" id="wwz-postcode" name="postcode" value="<?php echo esc_attr( $view['values']['postcode'] ); ?>" maxlength="20" autocomplete="postal-code">
						<?php echo $view['errors_html']['postcode']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
					</div>
					<div class="wwz-field">
						<label class="wwz-label" for="wwz-country"><?php esc_html_e( 'Country', 'wpbun-ai-builder' ); ?></label>
						<select class="wea-select wwz-select" id="wwz-country" name="country" data-countries>
							<option value=""><?php esc_html_e( 'No country', 'wpbun-ai-builder' ); ?></option>
							<?php foreach ( $view['countries'] as $code ) : ?>
								<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $view['values']['country'], $code ); ?>><?php echo esc_html( $code ); ?></option>
							<?php endforeach; ?>
						</select>
						<?php echo $view['errors_html']['country']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
					</div>
				</div>
				<div class="wwz-row">
					<div class="wwz-field">
						<label class="wwz-label" for="wwz-hours"><?php esc_html_e( 'Opening hours', 'wpbun-ai-builder' ); ?></label>
						<input type="text" class="wea-input" id="wwz-hours" name="hours" value="<?php echo esc_attr( $view['values']['hours'] ); ?>" maxlength="120" placeholder="<?php esc_attr_e( 'Mon to Fri 8 to 6, Sat 9 to 1', 'wpbun-ai-builder' ); ?>">
						<?php echo $view['errors_html']['hours']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
					</div>
					<div class="wwz-field">
						<label class="wwz-label" for="wwz-area"><?php esc_html_e( 'Area served', 'wpbun-ai-builder' ); ?></label>
						<input type="text" class="wea-input" id="wwz-area" name="area" value="<?php echo esc_attr( $view['values']['area'] ); ?>" maxlength="160" placeholder="<?php esc_attr_e( 'Cedar Falls, Waterloo, Hudson', 'wpbun-ai-builder' ); ?>" aria-describedby="wwz-area-help">
						<p class="wwz-help" id="wwz-area-help"><?php esc_html_e( 'Towns or areas, separated by commas.', 'wpbun-ai-builder' ); ?></p>
						<?php echo $view['errors_html']['area']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
					</div>
				</div>
			</div>
