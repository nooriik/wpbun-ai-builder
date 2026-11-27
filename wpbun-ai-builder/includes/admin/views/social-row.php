<?php
/**
 * One row of the social links of the one-page form: the network and the address. Drawn by
 * WPBun_AI_Builder_Admin_Flow, which gives it `$view`:
 *
 *   networks   the networks: key, label, base
 *   network    the row's network, or ''
 *   url        the row's address
 *   other      the key that stands for any other website
 *
 * The app's Select and TextInput side by side (stacked on a phone) and a red link-style Remove. Hooks:
 * data-social-row, data-social-network, data-social-url, data-social-remove, data-social-error.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

$wpbun_ui = 'WPBun_AI_Builder_Ui';
?>
		<li class="grid grid-cols-1 gap-2 sm:grid-cols-[180px_minmax(0,1fr)_auto] sm:items-center" data-social-row>
			<select class="<?php echo esc_attr( $wpbun_ui::SELECT ); ?> block w-full" name="social_network[]" data-social-network>
				<option value=""><?php esc_html_e( 'Network', 'wpbun-ai-builder' ); ?></option>
				<?php foreach ( $view['networks'] as $row ) : ?>
					<?php if ( null !== ( $row['base'] ?? null ) || $view['network'] === (string) $row['key'] ) : ?>
						<option value="<?php echo esc_attr( (string) $row['key'] ); ?>" <?php selected( $view['network'], (string) $row['key'] ); ?>><?php echo esc_html( (string) $row['label'] ); ?></option>
					<?php endif; ?>
				<?php endforeach; ?>
				<option value="<?php echo esc_attr( $view['other'] ); ?>" <?php selected( $view['network'], $view['other'] ); ?>><?php esc_html_e( 'Website', 'wpbun-ai-builder' ); ?></option>
			</select>
			<input type="url" class="<?php echo esc_attr( $wpbun_ui::INPUT ); ?>" name="social_url[]" value="<?php echo esc_attr( $view['url'] ); ?>" maxlength="200" placeholder="https://" autocomplete="off" autocapitalize="none" spellcheck="false" data-social-url>
			<button type="button" class="<?php echo esc_attr( $wpbun_ui::BUTTON_BASE ); ?> h-9 justify-start px-1 text-[#B91C1C] hover:underline focus-visible:ring-[#B91C1C]" data-social-remove><?php esc_html_e( 'Remove', 'wpbun-ai-builder' ); ?></button>
			<p class="<?php echo esc_attr( $wpbun_ui::FIELD_ERROR ); ?> !mt-0 sm:col-span-3" data-social-error role="alert" hidden></p>
		</li>
		<?php
// The white space before this tag ends the markup, as it always did.
