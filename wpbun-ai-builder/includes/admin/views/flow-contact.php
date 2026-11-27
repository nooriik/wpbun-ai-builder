<?php
/**
 * The step "How can people get in touch?" of the one-page form. A step of views/flow.php, which hands its own `$view` on. It reads:
 *
 *   contact                the contact details kept: email, phone, street, city, postcode, country
 *   countries              the country codes
 *   social_rows_html       a row for each social link kept (HTML)
 *   social_template_html   an empty row, which the script copies (HTML)
 *   errors_html   the place of each field's problem, by field (HTML)
 *
 * A card with the app's fields in a two-column grid (one column on a phone), the address and the social links
 * under sub-headings. Hooks: data-contact-title, data-countries, data-social*, data-back, data-skip, data-next.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

$wpbun_ui    = 'WPBun_AI_Builder_Ui';
$wpbun_field = static function ( string $name, string $label, string $type, string $attrs_html, string $error_html, string $wide = '' ) use ( $wpbun_ui ): string {
	return '<div class="' . esc_attr( $wpbun_ui::FIELD . $wide ) . '"><label class="' . esc_attr( $wpbun_ui::LABEL ) . '" for="wpbun-ai-' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label>'
		. '<input type="' . esc_attr( $type ) . '" class="' . esc_attr( $wpbun_ui::INPUT ) . '" id="wpbun-ai-' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '"' . $attrs_html . '>' . $error_html . '</div>';
};
$wpbun_value = static function ( string $key ) use ( $view ): string {
	return ' value="' . esc_attr( (string) ( $view['contact'][ $key ] ?? '' ) ) . '"';
};
$wpbun_top_html     = $wpbun_field( 'email', __( 'Email', 'wpbun-ai-builder' ), 'email', $wpbun_value( 'email' ) . ' maxlength="120" placeholder="' . esc_attr__( 'hello@yourbusiness.com', 'wpbun-ai-builder' ) . '" autocomplete="email" autocapitalize="none" spellcheck="false"', $view['errors_html']['email'] )
	. $wpbun_field( 'phone', __( 'Phone number', 'wpbun-ai-builder' ), 'tel', $wpbun_value( 'phone' ) . ' maxlength="30" placeholder="' . esc_attr__( 'As you want it shown', 'wpbun-ai-builder' ) . '" autocomplete="tel"', $view['errors_html']['phone'] );
$wpbun_address_html = $wpbun_field( 'street', __( 'Street', 'wpbun-ai-builder' ), 'text', $wpbun_value( 'street' ) . ' maxlength="120" autocomplete="street-address"', $view['errors_html']['street'], ' sm:col-span-2' )
	. $wpbun_field( 'city', __( 'Town or city', 'wpbun-ai-builder' ), 'text', $wpbun_value( 'city' ) . ' maxlength="80" autocomplete="address-level2"', $view['errors_html']['city'] )
	. $wpbun_field( 'postcode', __( 'Postcode', 'wpbun-ai-builder' ), 'text', $wpbun_value( 'postcode' ) . ' maxlength="20" autocomplete="postal-code"', $view['errors_html']['postcode'] );
?>
				<?php // ---------------------------------------------------------------- Contact ?>
				<section class="<?php echo esc_attr( $wpbun_ui::CARD ); ?>" data-step="contact" aria-labelledby="wpbun-ai-h-contact" hidden>
					<div class="<?php echo esc_attr( $wpbun_ui::CARD_HEAD ); ?>" data-wbs-card-head>
						<div class="min-w-0">
							<h2 class="<?php echo esc_attr( $wpbun_ui::CARD_TITLE ); ?> focus:outline-none" id="wpbun-ai-h-contact" tabindex="-1" data-contact-title><?php esc_html_e( 'How can people get in touch?', 'wpbun-ai-builder' ); ?></h2>
							<p class="<?php echo esc_attr( $wpbun_ui::CARD_SUBTITLE ); ?>"><?php esc_html_e( 'These go on your contact page and in the footer. All of it is optional, and you can change it later.', 'wpbun-ai-builder' ); ?></p>
						</div>
					</div>

					<div class="max-w-2xl space-y-6">
						<div class="grid grid-cols-1 gap-5 sm:grid-cols-2"><?php echo $wpbun_top_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure above. ?></div>

						<div class="space-y-3 border-t border-[#e5e7eb] pt-5">
							<div>
								<h3 class="<?php echo esc_attr( $wpbun_ui::ROW_LABEL ); ?>"><?php esc_html_e( 'Address', 'wpbun-ai-builder' ); ?></h3>
								<p class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?>"><?php esc_html_e( 'Where customers can visit you. Leave it empty if they cannot.', 'wpbun-ai-builder' ); ?></p>
							</div>
							<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
								<?php echo $wpbun_address_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure above. ?>
								<div class="<?php echo esc_attr( $wpbun_ui::FIELD ); ?>">
									<label class="<?php echo esc_attr( $wpbun_ui::LABEL ); ?>" for="wpbun-ai-country"><?php esc_html_e( 'Country', 'wpbun-ai-builder' ); ?></label>
									<select class="<?php echo esc_attr( $wpbun_ui::SELECT ); ?> block w-full" id="wpbun-ai-country" name="country" data-countries>
										<option value=""><?php esc_html_e( 'No country', 'wpbun-ai-builder' ); ?></option>
										<?php foreach ( $view['countries'] as $code ) : ?>
											<option value="<?php echo esc_attr( $code ); ?>" <?php selected( (string) ( $view['contact']['country'] ?? '' ), $code ); ?>><?php echo esc_html( $code ); ?></option>
										<?php endforeach; ?>
									</select>
									<?php echo $view['errors_html']['country']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
								</div>
							</div>
						</div>

						<div class="space-y-3 border-t border-[#e5e7eb] pt-5">
							<div>
								<h3 class="<?php echo esc_attr( $wpbun_ui::ROW_LABEL ); ?>" id="wpbun-ai-social-title"><?php esc_html_e( 'Social media links', 'wpbun-ai-builder' ); ?></h3>
								<p class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?>"><?php esc_html_e( 'Paste the address of a profile, or pick the network and type your name there.', 'wpbun-ai-builder' ); ?></p>
							</div>
							<ul class="space-y-3 empty:hidden" data-social aria-labelledby="wpbun-ai-social-title">
								<?php foreach ( $view['social_rows_html'] as $row_html ) : ?>
									<?php echo $row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
								<?php endforeach; ?>
							</ul>
							<template data-social-template><?php echo $view['social_template_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?></template>
							<?php echo $view['errors_html']['social_count']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
							<div class="flex flex-wrap items-center gap-3">
								<button type="button" class="<?php echo esc_attr( $wpbun_ui::button_class( 'secondary' ) ); ?>" data-social-add><?php esc_html_e( 'Add a link', 'wpbun-ai-builder' ); ?></button>
								<span class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?>" data-social-full hidden></span>
							</div>
						</div>
					</div>

					<div class="<?php echo esc_attr( $wpbun_ui::CARD_FOOT ); ?>">
						<button type="button" class="<?php echo esc_attr( $wpbun_ui::button_class( 'secondary' ) ); ?> mr-auto" data-back><?php esc_html_e( 'Back', 'wpbun-ai-builder' ); ?></button>
						<button type="button" class="<?php echo esc_attr( $wpbun_ui::button_class( 'secondary' ) ); ?>" data-skip><?php esc_html_e( 'Skip for now', 'wpbun-ai-builder' ); ?></button>
						<button type="button" class="<?php echo esc_attr( $wpbun_ui::button_class( 'primary' ) ); ?>" data-next><?php esc_html_e( 'Continue', 'wpbun-ai-builder' ); ?></button>
					</div>
				</section>
