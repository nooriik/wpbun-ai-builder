<?php
/**
 * The steps of the setup wizard and its two dialogs, each as HTML: what a view of views/ is given, read here once.
 * The business step is WPBun_AI_Builder_Wizard_Business.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Setup wizard, one step at a time.
 */
final class WPBun_AI_Builder_Wizard_Steps {

	/**
	 * Welcome: what happens, and the ways to start.
	 */
	public static function welcome(): string {
		return WPBun_AI_Builder_Wizard_Parts::view(
			'welcome',
			array(
				'ai'           => WPBun_AI_Builder_Wizard::ai_ready(),
				'icons_html'   => WPBun_AI_Builder_Wizard_Icons::all(),
				// Settings > AI: the Claude key (no WPBun account), or the account's Connect button.
				'settings_url' => WPBun_AI_Builder_Settings_Page::url( 'ai' ),
				// The same connect flow as Settings (WPBun's approve page) for those who may connect the site.
				'connect_url'  => WPBun_AI_Builder_Settings::connect_url(),
				'admin_url'    => admin_url(),
				// "Get Free WPBun Pro", unless Pro is active.
				'pro'          => WPBun_AI_Builder_Pro_Offer::shown() ? array(
					'title'  => WPBun_AI_Builder_Pro_Offer::title(),
					'points' => WPBun_AI_Builder_Pro_Offer::points(),
					'price'  => WPBun_AI_Builder_Pro_Offer::price(),
					'button' => WPBun_AI_Builder_Pro_Offer::button(),
					'url'    => WPBun_AI_Builder_Pro_Offer::URL,
				) : null,
			)
		);
	}

	/**
	 * The template gallery.
	 *
	 * @param string $design The template picked before, or ''.
	 */
	public static function template( string $design ): string {
		return WPBun_AI_Builder_Wizard_Parts::view(
			'template',
			array(
				'design'      => null !== WPBun_AI_Builder_Designs::get( $design ) ? $design : '',
				'head_html'   => WPBun_AI_Builder_Wizard_Parts::head( 'template', __( 'Choose a template', 'wpbun-ai-builder' ) ),
				'foot_html'   => WPBun_AI_Builder_Wizard_Parts::foot( __( 'Back', 'wpbun-ai-builder' ), __( 'Continue', 'wpbun-ai-builder' ) ),
				'errors_html' => WPBun_AI_Builder_Wizard_Parts::errors( array( 'design' ) ),
				'icons_html'  => WPBun_AI_Builder_Wizard_Icons::all(),
			)
		);
	}

	/**
	 * The colours, with the home page of the picked template drawn in them.
	 *
	 * @param array $fields The wizard's kept fields.
	 * @param array $brief  The stored brief.
	 */
	public static function brand( array $fields, array $brief ): string {
		$values = WPBun_AI_Builder_Wizard_Parts::values( $fields, $brief );

		return WPBun_AI_Builder_Wizard_Parts::view(
			'brand',
			array(
				'mode'        => 'own' === $values['colour_mode'] ? 'own' : 'design',
				// Round 9, Start from a design: the screenshot takes the place of the colours and the fonts.
				'start'       => in_array( $fields['start'] ?? '', array( 'design', 'website' ), true ) ? $fields['start'] : '',
				'values'      => $values,
				// Round 8: the font pairing of a site started from scratch (set_brand `fonts`).
				'fonts'       => in_array( $values['fonts'], array( 'clean', 'classic', 'friendly' ), true ) ? $values['fonts'] : 'clean',
				'pairings'    => array(
					'clean'    => __( 'Clean', 'wpbun-ai-builder' ),
					'classic'  => __( 'Classic', 'wpbun-ai-builder' ),
					'friendly' => __( 'Friendly', 'wpbun-ai-builder' ),
				),
				'head_html'   => WPBun_AI_Builder_Wizard_Parts::head( 'brand', __( 'Pick your colours', 'wpbun-ai-builder' ) ),
				'foot_html'   => WPBun_AI_Builder_Wizard_Parts::foot( __( 'Back', 'wpbun-ai-builder' ), __( 'Continue', 'wpbun-ai-builder' ) ),
				'errors_html' => WPBun_AI_Builder_Wizard_Parts::errors( array( 'reference', 'primary', 'accent' ) ),
			)
		);
	}

	/**
	 * The template's pages, with a switch each. Drawn by the script from the picked template's page list.
	 */
	public static function pages(): string {
		return WPBun_AI_Builder_Wizard_Parts::view(
			'pages',
			array(
				'provider_note' => WPBun_AI_Builder_Admin_Plan::provider()->note( WPBun_AI_Builder_Admin_Brief::stored() ),
				'theme_ready'   => WPBun_AI_Builder_Plugin::theme_ready(),
				'head_html'     => WPBun_AI_Builder_Wizard_Parts::head( 'pages', __( 'Choose your pages', 'wpbun-ai-builder' ) ),
				'foot_html'     => WPBun_AI_Builder_Wizard_Parts::foot( __( 'Back', 'wpbun-ai-builder' ), __( 'Build my website', 'wpbun-ai-builder' ), '', 'data-build' ),
			)
		);
	}

	/**
	 * The build: the steps the server planned, one request each.
	 */
	public static function build(): string {
		return WPBun_AI_Builder_Wizard_Parts::view( 'build', array( 'bunny_html' => WPBun_AI_Builder_Wizard_Icons::bunny( 72, true ) ) );
	}

	/**
	 * Done: a look at the home page and the ways on.
	 */
	public static function done(): string {
		return WPBun_AI_Builder_Wizard_Parts::view(
			'done',
			array(
				'home_url'   => home_url( '/' ),
				'icons_html' => WPBun_AI_Builder_Wizard_Icons::all(),
			)
		);
	}

	/**
	 * The large preview of a template.
	 */
	public static function preview_dialog(): string {
		return WPBun_AI_Builder_Wizard_Parts::view( 'dialog-preview', array( 'icons_html' => WPBun_AI_Builder_Wizard_Icons::all() ) );
	}

	/**
	 * The question before a build on a site that is already in use, and before building over a page edited by hand.
	 */
	public static function confirm_dialog(): string {
		return WPBun_AI_Builder_Wizard_Parts::view( 'dialog-confirm', array() );
	}
}
