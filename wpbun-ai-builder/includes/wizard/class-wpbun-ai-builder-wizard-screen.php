<?php
/**
 * The frame of the setup wizard. Every step is drawn, hidden but the current one; assets/wizard.js moves between
 * them, checks each step, keeps the answers and runs the build.
 *
 * The steps are WPBun_AI_Builder_Wizard_Steps and WPBun_AI_Builder_Wizard_Business, the icons
 * WPBun_AI_Builder_Wizard_Icons, the sentences of the script WPBun_AI_Builder_Wizard_Strings, and the markup is in
 * views/. The components are those of Edit with AI (assets/src/ui/, in both stylesheets: .wea-btn, .wea-input, .wea-switch,
 * .wea-banner, .wea-modal), which copy WPBun's own app (resources/js/Components/UI/Detail). The layout is
 * assets/wizard.css.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Setup wizard markup.
 */
final class WPBun_AI_Builder_Wizard_Screen {

	/**
	 * The steps the step list counts, with their short names.
	 */
	public static function step_names(): array {
		return array(
			'template' => __( 'Template', 'wpbun-ai-builder' ),
			'business' => __( 'Business', 'wpbun-ai-builder' ),
			'brand'    => __( 'Colours', 'wpbun-ai-builder' ),
			'pages'    => __( 'Pages', 'wpbun-ai-builder' ),
			'build'    => __( 'Build', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * A small drawn icon (24 pixel grid, 1.75 stroke, the current colour), as Edit with AI draws its own.
	 *
	 * @param string $name The icon.
	 */
	public static function icon( string $name ): void {
		echo WPBun_AI_Builder_Wizard_Icons::html( $name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Written in this plugin, with no value in it.
	}

	/**
	 * The bunny of the WPBun app (BunnyAvatar.jsx), drawn the same way Edit with AI draws it. Decorative.
	 *
	 * @param int  $size    Pixels.
	 * @param bool $working A ring turns around it while something runs.
	 */
	public static function bunny( int $size, bool $working = false ): void {
		echo WPBun_AI_Builder_Wizard_Icons::bunny( $size, $working ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in its view.
	}

	/**
	 * The screen.
	 */
	public static function render(): void {
		if ( ! current_user_can( WPBun_AI_Builder_Wizard::CAPABILITY ) ) {
			wp_die( esc_html__( 'Your WordPress account is not allowed to build this site. Ask an administrator.', 'wpbun-ai-builder' ) );
		}
		$theme  = WPBun_AI_Builder_Wizard::theme();
		$state  = WPBun_AI_Builder_Wizard::state();
		$fields = is_array( $state['fields'] ?? null ) ? $state['fields'] : array();
		$brief  = WPBun_AI_Builder_Admin_Brief::stored();
		$steps  = array();
		foreach ( self::step_names() as $key => $label ) {
			$steps[] = array(
				'key'    => $key,
				'label'  => $label,
				'number' => count( $steps ) + 1,
			);
		}
		$view = array(
			'theme'      => $theme,
			'blockers'   => WPBun_AI_Builder_Admin::blockers(),
			'step'       => WPBun_AI_Builder_Wizard::start_step(),
			'icon_url'   => WPBun_AI_Builder_Assets::url( 'wpbun-icon-white.svg' ),
			'steps'      => $steps,
			'admin_url'  => admin_url(),
			'icons_html' => WPBun_AI_Builder_Wizard_Icons::all(),
		);
		// In the order of the page: each bunny takes the next id.
		$view['form_html']           = WPBun_AI_Builder_Wizard_Steps::welcome()
			. WPBun_AI_Builder_Wizard_Steps::template( WPBun_AI_Builder_Wizard_Parts::value( $fields, $brief, 'design' ) )
			. WPBun_AI_Builder_Wizard_Business::html( $fields, $brief )
			. WPBun_AI_Builder_Wizard_Steps::brand( $fields, $brief )
			. WPBun_AI_Builder_Wizard_Steps::pages();
		$view['after_html']          = WPBun_AI_Builder_Wizard_Steps::build() . WPBun_AI_Builder_Wizard_Steps::done();
		$view['preview_dialog_html'] = WPBun_AI_Builder_Wizard_Steps::preview_dialog();
		$view['confirm_dialog_html'] = WPBun_AI_Builder_Wizard_Steps::confirm_dialog();

		echo WPBun_AI_Builder_Wizard_Parts::view( 'screen', $view ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the views.
	}

	/**
	 * Every sentence the script shows, written once so it can be translated.
	 */
	public static function strings(): array {
		return WPBun_AI_Builder_Wizard_Strings::all();
	}
}
