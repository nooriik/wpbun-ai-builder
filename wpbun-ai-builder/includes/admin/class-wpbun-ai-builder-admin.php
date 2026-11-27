<?php
/**
 * "WPBun AI Builder" in wp-admin: the menu item, the scripts and styles of its screen, and which of the three
 * screens to show.
 *
 *   no build yet           a short start screen                      (views/start.php)
 *   ?view=build            the flow, five steps on one screen        (WPBun_AI_Builder_Admin_Flow)
 *   a build exists         what the site has, and what can be changed (WPBun_AI_Builder_Admin_Status)
 *
 * Every change goes through admin-ajax (WPBun_AI_Builder_Admin_Ajax) and from there through the same instruction
 * handler WPBun uses. The data of the script is WPBun_AI_Builder_Admin_Script_Data and its sentences are
 * WPBun_AI_Builder_Admin_Strings. This class also loads the "WPBun AI" panel of the block editor (assets/editor-panel.js).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin screen.
 */
final class WPBun_AI_Builder_Admin {

	const PAGE = 'wpbun-ai-builder';

	/**
	 * The capability the screen needs. Building changes the site's name, theme, styles and pages.
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * Add the hooks.
	 */
	public static function boot(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_panel' ) );
		// The requests of the screens are answered in admin-ajax.php only, so their actions are added only there.
		if ( wp_doing_ajax() ) {
			WPBun_AI_Builder_Admin_Ajax::boot();
			// Round 11: the capture of a website's pages in the owner's own browser.
			WPBun_AI_Builder_Clone_Ajax::boot();
		}
		add_action( 'in_admin_header', array( 'WPBun_AI_Builder_Ui_Notice', 'quiet' ), 99 );
		// The setup wizard (round 5): the full-window way to build, opened once after activation.
		WPBun_AI_Builder_Wizard::boot();
		// WPBun AI Builder > SEO: the SEO panel of Edit with AI on a screen of its own.
		WPBun_AI_Builder_Seo_Screen::boot();
		// WPBun AI Builder > Popups: the list, Add new with the designs, and the block editor's Popup panel.
		WPBun_AI_Builder_Popups_Screen::boot();
		// WPBun AI Builder > History: every kept change, with who made it and Undo.
		WPBun_AI_Builder_History_Screen::boot();
		// The welcome banner on Overview and Settings.
		WPBun_AI_Builder_Admin_Welcome::boot();
		// "Get Free WPBun Pro": the menu's last entry and its screen, and one notice on the Plugins screen after
		// activation. Neither while Pro is active (WPBun_AI_Builder_Pro_Offer).
		WPBun_AI_Builder_Get_Pro_Screen::boot();
		WPBun_AI_Builder_Pro_Notice::boot();
		/**
		 * The screens of wp-admin the plugin does not name: Templates (and the notice of a missing design), Add-ons,
		 * the strip above the top bar. Their menu entries have their own places (priorities on admin_menu).
		 */
		do_action( 'wpbun_ai_builder_admin_screens' );
	}

	/**
	 * The menu item.
	 */
	public static function menu(): void {
		WPBun_AI_Builder_Admin_Memory::now()->hook = (string) add_menu_page(
			__( 'WPBun AI Builder', 'wpbun-ai-builder' ),
			__( 'WPBun AI Builder', 'wpbun-ai-builder' ),
			self::CAPABILITY,
			self::PAGE,
			array( __CLASS__, 'render' ),
			self::menu_icon(),
			59
		);
	}

	/**
	 * The WPBun mark for the admin menu, as an SVG data address with one fill colour, so WordPress paints it in the
	 * colours of the menu (normal, hover and current). Read from the plugin's own copy of the mark.
	 */
	public static function menu_icon(): string {
		$file = WPBun_AI_Builder_Assets::path( 'wpbun-icon-white.svg' );
		$svg  = is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file of the plugin.
		if ( '' === $svg ) {
			return 'dashicons-layout';
		}
		$svg = str_replace( array( 'fill="white"', 'width="260" height="260" ' ), array( 'fill="black"', '' ), $svg );

		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- The way WordPress takes an SVG menu icon.
	}

	/**
	 * The address of the screen.
	 *
	 * @param string $view '' for the overview, `build` for the flow.
	 */
	public static function url( string $view = '' ): string {
		$url = admin_url( 'admin.php?page=' . self::PAGE );

		return '' === $view ? $url : add_query_arg( 'view', $view, $url );
	}

	/**
	 * Which screen is asked for: `build` (the flow), `status` or `start`.
	 */
	public static function view(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which screen to show; nothing is changed.
		$asked = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : '';
		if ( 'build' === $asked ) {
			return 'build';
		}

		return WPBun_AI_Builder_Admin_Plan::has_build() ? 'status' : 'start';
	}

	/**
	 * The screen's stylesheet and script, on this screen only.
	 *
	 * @param string $hook The current admin screen.
	 */
	public static function assets( $hook ): void {
		if ( '' === WPBun_AI_Builder_Admin_Memory::now()->hook || $hook !== WPBun_AI_Builder_Admin_Memory::now()->hook || ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		$base = WPBun_AI_Builder_Assets::base();
		if ( current_user_can( 'upload_files' ) ) {
			// The logo is chosen in WordPress's own media library window.
			wp_enqueue_media();
		}
		// The app's Tailwind utilities (assets/src/admin-tw/), with Inter: every view of the screen and its dialog.
		wp_enqueue_style( 'wpbun-ai-builder-admin-tw', $base . '/admin-tw.css', array(), WPBun_AI_Builder_Assets::version( 'admin-tw.css' ) );
		wp_enqueue_script( 'wpbun-ai-builder-admin', $base . '/admin.js', array(), WPBun_AI_Builder_Assets::plain(), true );
		wp_add_inline_script(
			'wpbun-ai-builder-admin',
			'window.wpbunAiBuilderAdmin = ' . wp_json_encode( WPBun_AI_Builder_Admin_Script_Data::data(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';',
			'before'
		);
	}

	/**
	 * The "WPBun AI" panel of the block editor.
	 */
	public static function editor_panel(): void {
		if ( ! current_user_can( 'edit_pages' ) ) {
			return;
		}
		wp_enqueue_script(
			'wpbun-ai-builder-editor-panel',
			WPBun_AI_Builder_Assets::url( 'editor-panel.js' ),
			array( 'wp-plugins', 'wp-editor', 'wp-element', 'wp-data', 'wp-components', 'wp-block-editor', 'wp-i18n', 'wp-hooks', 'wp-compose' ),
			WPBun_AI_Builder_Assets::plain(),
			true
		);
		wp_set_script_translations( 'wpbun-ai-builder-editor-panel', 'wpbun-ai-builder' );
	}

	/**
	 * The screen.
	 */
	public static function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		$view = self::view();
		if ( 'build' === $view ) {
			WPBun_AI_Builder_Admin_Flow::render();
		} elseif ( 'status' === $view ) {
			WPBun_AI_Builder_Admin_Status::render();
		} else {
			$blockers = self::blockers();
			echo WPBun_AI_Builder_Admin_Views::view( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the view.
				'start',
				array(
					'icon_url'   => WPBun_AI_Builder_Assets::url( 'wpbun-icon-white.svg' ),
					'blockers'   => $blockers,
					'wizard_url' => WPBun_AI_Builder_Wizard::url(),
					'form_url'   => self::url( 'build' ),
				)
			);
		}
	}

	/**
	 * What stops a build on this site before it starts, as plain sentences. Empty when nothing does.
	 *
	 * @param bool $needs_design True for the one-page form, which needs a design on the site already.
	 * @return string[]
	 */
	public static function blockers( bool $needs_design = false ): array {
		$blockers = array();
		// The plugin ships no designs: the setup wizard downloads the one picked. Only the one-page form, which
		// offers the designs already on the site, needs one installed first.
		if ( $needs_design && array() === WPBun_AI_Builder_Designs::all() ) {
			$blockers[] = __( 'No design is on this site yet. Open "Set up your website" and pick one: WPBun downloads it for you.', 'wpbun-ai-builder' );
		}
		if ( ! WPBun_AI_Builder_Plugin::theme_ready() && ! wp_get_theme( 'hello-wpbun' )->exists() ) {
			$blockers[] = __( 'The designs need the Hello WPBun theme, and it is not installed on this site. Install it under Appearance, Themes, then come back here.', 'wpbun-ai-builder' );
		}

		return $blockers;
	}

	/**
	 * The dialog every confirmation uses: a title, a sentence, a list and two buttons, filled in by the script.
	 */
	public static function render_dialog(): void {
		echo WPBun_AI_Builder_Admin_Views::dialog(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Written in this plugin, with no value in it.
	}
}
