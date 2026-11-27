<?php
/**
 * The logo and colour fields of the one-page form. Drawn by
 * WPBun_AI_Builder_Brand_Fields::html(), which gives it `$view`:
 *
 *   mark          the signature of a logo made here, or ''
 *   logo_id       the logo kept, or 0
 *   logo_mode     the way picked
 *   logo_url      the address of the logo kept, or ''
 *   modes         the ways to choose a logo, by key, with their labels
 *   shape         `square` or `circle`
 *   colour_mode   `own` or `design`
 *   primary, accent   the two colours, or ''
 *   errors_html   the place of each field's problem, by field (HTML)
 *
 * Two fieldsets with the app's radios, a panel (InsetPanel) for each way, the logo on a light and a dark tile,
 * the app's fields for the colours, a sample of the buttons and a warning Alert. Hooks: data-brand, data-logo-*,
 * data-mark, data-colour-*, data-accent-clear, data-detect*, data-sample-*, data-contrast.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

$wpbun_ui     = 'WPBun_AI_Builder_Ui';
$wpbun_choice = $wpbun_ui::CHECK_ROW;
$wpbun_radio  = $wpbun_ui::RADIO;
$wpbun_tile   = 'flex h-24 items-center justify-center rounded-lg border border-[#e5e7eb] p-3';
?>
		<div class="max-w-2xl space-y-6" data-brand data-mark-id="<?php echo esc_attr( (string) ( '' === $view['mark'] ? 0 : $view['logo_id'] ) ); ?>" data-mark-signature="<?php echo esc_attr( $view['mark'] ); ?>">
			<fieldset class="space-y-3">
				<legend class="<?php echo esc_attr( $wpbun_ui::ROW_LABEL ); ?>" data-logo-title><?php esc_html_e( 'Do you have a logo?', 'wpbun-ai-builder' ); ?></legend>
				<p class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?> !mt-0.5"><?php esc_html_e( 'It goes in the header of your website. You can change it later.', 'wpbun-ai-builder' ); ?></p>
				<div class="flex flex-wrap gap-x-6 gap-y-2">
					<?php foreach ( $view['modes'] as $mode => $label ) : ?>
						<label class="<?php echo esc_attr( $wpbun_choice ); ?>"><input type="radio" class="<?php echo esc_attr( $wpbun_radio ); ?>" name="logo_mode" value="<?php echo esc_attr( $mode ); ?>" <?php checked( $view['logo_mode'], $mode ); ?>> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?>
				</div>
				<div class="<?php echo esc_attr( $wpbun_ui::INSET ); ?> space-y-3" data-logo-panel="upload" hidden>
					<div class="grid max-w-md grid-cols-2 gap-3" data-logo-preview data-logo-url="<?php echo esc_url( 'upload' === $view['logo_mode'] ? $view['logo_url'] : '' ); ?>" hidden>
						<span class="<?php echo esc_attr( $wpbun_tile ); ?> bg-white"><img class="max-h-16 w-auto" alt="<?php esc_attr_e( 'Your logo on a light background', 'wpbun-ai-builder' ); ?>"></span>
						<span class="<?php echo esc_attr( $wpbun_tile ); ?> border-[#141B38] bg-[#141B38]"><img class="max-h-16 w-auto" alt="<?php esc_attr_e( 'Your logo on a dark background', 'wpbun-ai-builder' ); ?>"></span>
					</div>
					<button type="button" class="<?php echo esc_attr( $wpbun_ui::button_class( 'secondary' ) ); ?>" data-logo-choose><?php esc_html_e( 'Choose a file', 'wpbun-ai-builder' ); ?></button>
					<p class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?>"><?php esc_html_e( 'A PNG, JPG or WebP picture. This opens the media library of your site, where you can upload it.', 'wpbun-ai-builder' ); ?></p>
				</div>
				<div class="<?php echo esc_attr( $wpbun_ui::INSET ); ?> space-y-3" data-logo-panel="generated" hidden>
					<span class="flex h-24 w-24 items-center justify-center rounded-lg border border-[#e5e7eb] bg-white p-2">
						<canvas class="h-20 w-20" width="512" height="512" data-mark role="img" aria-label="<?php esc_attr_e( 'A logo made from the initials of your business name', 'wpbun-ai-builder' ); ?>"></canvas>
					</span>
					<div class="flex flex-wrap gap-x-6 gap-y-2">
						<label class="<?php echo esc_attr( $wpbun_choice ); ?>"><input type="radio" class="<?php echo esc_attr( $wpbun_radio ); ?>" name="mark_shape" value="square" <?php checked( $view['shape'], 'square' ); ?>> <?php esc_html_e( 'Rounded square', 'wpbun-ai-builder' ); ?></label>
						<label class="<?php echo esc_attr( $wpbun_choice ); ?>"><input type="radio" class="<?php echo esc_attr( $wpbun_radio ); ?>" name="mark_shape" value="circle" <?php checked( $view['shape'], 'circle' ); ?>> <?php esc_html_e( 'Circle', 'wpbun-ai-builder' ); ?></label>
					</div>
					<p class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?>"><?php esc_html_e( 'Drawn from the initials of your business name, in your main colour. It is saved to the media library as a PNG when you go on.', 'wpbun-ai-builder' ); ?></p>
				</div>
				<input type="hidden" name="logo_id" value="<?php echo esc_attr( (string) ( 'none' === $view['logo_mode'] ? 0 : $view['logo_id'] ) ); ?>" data-logo-id>
				<?php echo $view['errors_html']['logo']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
			</fieldset>
			<fieldset class="space-y-3 border-t border-[#e5e7eb] pt-5">
				<legend class="<?php echo esc_attr( $wpbun_ui::ROW_LABEL ); ?> float-left w-full"><?php esc_html_e( 'Colours', 'wpbun-ai-builder' ); ?></legend>
				<p class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?> clear-both !mt-0.5"><?php esc_html_e( 'The colour of the buttons, links and highlights on your website.', 'wpbun-ai-builder' ); ?></p>
				<div class="flex flex-wrap gap-x-6 gap-y-2">
					<label class="<?php echo esc_attr( $wpbun_choice ); ?>"><input type="radio" class="<?php echo esc_attr( $wpbun_radio ); ?>" name="colour_mode" value="design" <?php checked( $view['colour_mode'], 'design' ); ?>> <?php esc_html_e( "The design's colours", 'wpbun-ai-builder' ); ?></label>
					<label class="<?php echo esc_attr( $wpbun_choice ); ?>"><input type="radio" class="<?php echo esc_attr( $wpbun_radio ); ?>" name="colour_mode" value="own" <?php checked( $view['colour_mode'], 'own' ); ?>> <?php esc_html_e( 'My colours', 'wpbun-ai-builder' ); ?></label>
				</div>
				<div class="<?php echo esc_attr( $wpbun_ui::INSET ); ?> space-y-3" data-colour-panel hidden>
					<div class="flex flex-wrap items-center gap-2">
						<label class="<?php echo esc_attr( $wpbun_ui::LABEL ); ?> w-32" for="wpbun-ai-primary"><?php esc_html_e( 'Main colour', 'wpbun-ai-builder' ); ?></label>
						<input type="color" class="h-9 w-12 cursor-pointer rounded-md border border-[#d4d4d8] bg-white p-1" data-colour-pick="primary" aria-label="<?php esc_attr_e( 'Pick the main colour', 'wpbun-ai-builder' ); ?>">
						<span class="w-32"><input type="text" class="<?php echo esc_attr( $wpbun_ui::INPUT ); ?> font-mono" size="9" id="wpbun-ai-primary" name="primary" value="<?php echo esc_attr( $view['primary'] ); ?>" maxlength="7" placeholder="#1a6fe0" autocomplete="off" spellcheck="false"></span>
					</div>
					<?php echo $view['errors_html']['primary']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
					<div class="flex flex-wrap items-center gap-2">
						<label class="<?php echo esc_attr( $wpbun_ui::LABEL ); ?> w-32" for="wpbun-ai-accent"><?php esc_html_e( 'Second colour', 'wpbun-ai-builder' ); ?></label>
						<input type="color" class="h-9 w-12 cursor-pointer rounded-md border border-[#d4d4d8] bg-white p-1" data-colour-pick="accent" aria-label="<?php esc_attr_e( 'Pick the second colour', 'wpbun-ai-builder' ); ?>">
						<span class="w-32"><input type="text" class="<?php echo esc_attr( $wpbun_ui::INPUT ); ?> font-mono" size="9" id="wpbun-ai-accent" name="accent" value="<?php echo esc_attr( $view['accent'] ); ?>" maxlength="7" placeholder="#fdd835" autocomplete="off" spellcheck="false" aria-describedby="wpbun-ai-accent-help"></span>
						<button type="button" class="<?php echo esc_attr( $wpbun_ui::button_class( 'link' ) ); ?> px-1" data-accent-clear><?php esc_html_e( 'Clear', 'wpbun-ai-builder' ); ?></button>
					</div>
					<p class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?>" id="wpbun-ai-accent-help"><?php esc_html_e( 'Optional. Left empty, the design keeps its own second colour.', 'wpbun-ai-builder' ); ?></p>
					<?php echo $view['errors_html']['accent']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
					<div class="flex flex-wrap items-center gap-3">
						<button type="button" class="<?php echo esc_attr( $wpbun_ui::button_class( 'secondary' ) ); ?>" data-detect><?php esc_html_e( 'Detect from logo', 'wpbun-ai-builder' ); ?></button>
						<span class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?>" data-detect-note role="status"></span>
					</div>
					<p class="flex flex-wrap gap-2" data-colour-sample aria-hidden="true">
						<span class="inline-flex h-9 items-center rounded-md px-4 text-sm font-medium" data-sample-primary><?php esc_html_e( 'A button', 'wpbun-ai-builder' ); ?></span>
						<span class="inline-flex h-9 items-center rounded-md px-4 text-sm font-medium" data-sample-accent hidden><?php esc_html_e( 'A highlight', 'wpbun-ai-builder' ); ?></span>
					</p>
					<?php $wpbun_contrast_html = WPBun_AI_Builder_Ui::alert( 'warning', '<p></p>', array( 'data-contrast' => '', 'hidden' => true ) ); ?>
					<?php echo $wpbun_contrast_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
					<p class="<?php echo esc_attr( $wpbun_ui::ROW_HINT ); ?>"><?php esc_html_e( 'Each design keeps its own light and dark shades, so a shade can come out lighter or darker than the one you pick.', 'wpbun-ai-builder' ); ?></p>
				</div>
			</fieldset>
		</div>
		<?php
// The white space before this tag ends the markup, as it always did.
