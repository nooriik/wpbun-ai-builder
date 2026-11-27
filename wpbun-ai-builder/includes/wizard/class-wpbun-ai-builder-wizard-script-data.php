<?php
/**
 * What the script of the setup wizard is given when the screen opens (window.wpbunAiBuilderWizard).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Setup wizard, the data of its script.
 */
final class WPBun_AI_Builder_Wizard_Script_Data {

	/**
	 * What the wizard's later steps need of one design: its two colours, and the kind of business its sample text is
	 * about (for example an electrician; for the Pages step's line when the owner's business is another and the
	 * build uses the sample text). In the page's data for the designs on the site, and in the answer of an install,
	 * for a design downloaded from the gallery.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return array{colours: array, sample_trade: ?array}
	 */
	public static function design_extras( WPBun_AI_Builder_Design $design ): array {
		$trade = (array) ( WPBun_AI_Builder_Own_Content::neutral( $design )['sample_trade'] ?? array() );

		return array(
			'colours'      => WPBun_AI_Builder_Admin_Plan::design_colours( $design ),
			'sample_trade' => array() === $trade ? null : array(
				'kind'  => (string) ( $trade['types'][0] ?? '' ),
				'words' => array_values( array_map( 'strval', (array) ( $trade['words'] ?? array() ) ) ),
			),
		);
	}

	/**
	 * What the script needs.
	 */
	public static function data(): array {
		$data      = WPBun_AI_Builder_Admin_Brief::data();
		$state     = WPBun_AI_Builder_Wizard_State::state();
		$languages = self::languages( $data );
		$designs   = self::designs();
		$front     = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;

		return array(
			'sampleTrades' => $designs['trades'],
			'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
			// The build's own requests (start, step, logo_mark) take the builder's nonce; the wizard's own requests take this one.
			'buildNonce' => wp_create_nonce( WPBun_AI_Builder_Admin_Ajax::NONCE ),
			'nonce'      => wp_create_nonce( WPBun_AI_Builder_Wizard_Ajax::NONCE ),
			'canUpload'  => current_user_can( 'upload_files' ),
			'aiReady'    => WPBun_AI_Builder_Wizard::ai_ready(),
			// Round 9: the screenshot of "Start from a design", when one is kept.
			'reference'  => WPBun_AI_Builder_Reference::state(),
			// Round 10: what was read of the owner's website, when one was (Start from a website).
			'website'    => WPBun_AI_Builder_Website::state(),
			// Round 11: the capture of the website's pages in this browser (the nonce, the frame's address, the widths).
			'clone'      => WPBun_AI_Builder_Clone_Ajax::script_data(),
			'built'      => WPBun_AI_Builder_Wizard_Activation::built(),
			'step'       => WPBun_AI_Builder_Wizard_State::start_step(),
			// "Use this template" on WPBun AI Builder > Templates: the wizard opens at the gallery with it picked.
			'pick'       => self::pick(),
			'path'       => 'scratch' === ( $state['path'] ?? '' ) ? 'scratch' : ( 'ai' === ( $state['path'] ?? '' ) && WPBun_AI_Builder_Wizard::ai_ready() ? 'ai' : 'template' ),
			'pagesOff'   => array_values( (array) ( $state['pages_off'] ?? array() ) ),
			'theme'      => WPBun_AI_Builder_Wizard::theme(),
			// The designs on this site; with a source of more designs (WPBun AI Builder Pro) the gallery asks for the
			// rest, a page at a time. Without one it asks nothing.
			'templates'  => WPBun_AI_Builder_Catalogue_Local::local(),
			'perPage'    => WPBun_AI_Builder_Catalogue_Local::PER_PAGE,
			'remote'     => WPBun_AI_Builder_Design_Sources::has_catalogue(),
			'colours'    => $designs['colours'],
			'limits'     => $data['limits'],
			'languages'  => $languages,
			'urls'       => array(
				'exit'     => admin_url(),
				'overview' => WPBun_AI_Builder_Admin::url(),
				'pages'    => admin_url( 'edit.php?post_type=page' ),
				'home'     => home_url( '/' ),
				'newPost'  => admin_url( 'post-new.php' ),
				'editAi'   => $front > 0 ? WPBun_AI_Builder_Edit_Screen::url( $front ) : add_query_arg( 'page', WPBun_AI_Builder_Edit_Screen::PAGE, admin_url( 'admin.php' ) ),
			),
			// What the Done step shows when the wizard is opened again after a build.
			'result'     => array(
				'home'  => WPBun_AI_Builder_Admin_Plan::is_live() ? home_url( '/' ) : '',
				'front' => $front > 0 ? (string) ( 'publish' === get_post_status( $front ) ? get_permalink( $front ) : get_preview_post_link( $front ) ) : '',
				'ai'    => $front > 0 ? WPBun_AI_Builder_Edit_Screen::url( $front ) : '',
			),
			'seo'        => class_exists( 'WPBun_AI_Builder_Seo' ) && is_file( WPBun_AI_Builder_Assets::path( 'edit-seo.js' ) ),
			'strings'    => WPBun_AI_Builder_Wizard_Screen::strings(),
		);
	}

	/**
	 * The languages a site may be written in, by code: the name, the direction and whether the fonts cover it.
	 *
	 * @param array $data The lists of the brief.
	 */
	private static function languages( array $data ): array {
		$languages = array();
		foreach ( $data['languages'] as $language ) {
			$languages[ (string) $language['code'] ] = array(
				'name'  => (string) ( $language['name'] ?? '' ),
				'rtl'   => ! empty( $language['rtl'] ),
				'fonts' => ! empty( $language['fonts'] ),
			);
		}

		return $languages;
	}

	/**
	 * The colours and the trade of the sample of every template installed on this site, by slug.
	 */
	private static function designs(): array {
		$colours = array();
		$trades  = array();
		foreach ( WPBun_AI_Builder_Designs::all() as $design ) {
			$extras                     = self::design_extras( $design );
			$colours[ $design->slug() ] = $extras['colours'];
			if ( null !== $extras['sample_trade'] ) {
				$trades[ $design->slug() ] = $extras['sample_trade'];
			}
		}

		return array(
			'colours' => $colours,
			'trades'  => $trades,
		);
	}

	/**
	 * The template the address names (`&template=<slug>`, from the Templates screen), or ''. Picking it downloads it
	 * when this site does not have it; nothing on the site changes until the build.
	 */
	private static function pick(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks a card; nothing is changed.
		$slug = isset( $_GET['template'] ) && is_string( $_GET['template'] ) ? sanitize_key( wp_unslash( $_GET['template'] ) ) : '';

		return 1 === preg_match( '/^[a-z0-9][a-z0-9-]{1,60}$/', $slug ) ? $slug : '';
	}
}
