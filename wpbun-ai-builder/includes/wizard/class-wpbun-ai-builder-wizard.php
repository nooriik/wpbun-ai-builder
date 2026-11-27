<?php
/**
 * The setup wizard: a full-window flow that opens once after the plugin is activated, where the owner picks a
 * template of the WPBun template repository and builds the website.
 *
 *   Welcome -> Template -> Business -> Colours -> Pages -> Build -> Done
 *
 * This class is the door: it adds the hooks, the menu entry "Set up your website", the admin notice while no
 * website is built and the screen's scripts and styles, and hands on to WPBun_AI_Builder_Wizard_Activation (the
 * flag and the one redirect), WPBun_AI_Builder_Wizard_State (the kept answers) and
 * WPBun_AI_Builder_Wizard_Script_Data. The markup is WPBun_AI_Builder_Wizard_Screen, the requests of its own
 * WPBun_AI_Builder_Wizard_Ajax. The build itself is the
 * existing one: the wizard posts the same fields to wpbun_ai_builder_start and runs wpbun_ai_builder_step for each
 * step (WPBun_AI_Builder_Admin_Ajax), so there is one build path. See docs/wordpress-builder/round-5-wizard.md.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The setup wizard's hooks and data.
 */
final class WPBun_AI_Builder_Wizard {

	const PAGE = 'wpbun-ai-builder-setup';

	/**
	 * Building changes the site's name, theme, styles and pages: the same capability as the builder screen.
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * Transient: the user who just activated the plugin. Read once on the next admin page, then deleted.
	 */
	const REDIRECT = WPBun_AI_Builder_Options::SETUP_REDIRECT;

	/**
	 * Option: when the wizard was opened by the activation redirect. It opens that way once per site.
	 */
	const OPTION = WPBun_AI_Builder_Options::SETUP;

	/**
	 * User meta: where this person is in the wizard and what they typed (see save_state()).
	 */
	const STATE_META = WPBun_AI_Builder_Options::USER_WIZARD;

	/**
	 * User meta: this person hid the admin notice.
	 */
	const NOTICE_META = WPBun_AI_Builder_Options::USER_NOTICE;

	/**
	 * The steps, in order, for a start from a template. Welcome and Done are not counted in the step list.
	 */
	const STEPS = array( 'welcome', 'template', 'business', 'brand', 'pages', 'build', 'done' );

	/**
	 * The fields kept between visits, with the most characters each may have.
	 */
	const FIELDS = array(
		'name'           => 200,
		'business_pick'  => 40,
		'business_type'  => 120,
		'business_other' => 120,
		'language'       => 20,
		'description'    => 4000,
		'services'       => 600,
		'notes'          => 500,
		'email'          => 200,
		'phone'          => 60,
		'street'         => 200,
		'city'           => 160,
		'postcode'       => 40,
		'country'        => 4,
		'hours'          => 240,
		'area'           => 320,
		'logo_mode'      => 20,
		'logo_id'        => 20,
		'mark_shape'     => 10,
		'logo_style'     => 10,
		'colour_mode'    => 10,
		'primary'        => 10,
		'accent'         => 10,
		'design'         => 80,
		'fonts'          => 20,
		// Round 9: `design` when the owner starts from a screenshot (Start from a design). Round 10: `website`.
		'start'          => 10,
	);


	/**
	 * Add the hooks (wp-admin only).
	 */
	public static function boot(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 11 );
		add_action( 'admin_init', array( __CLASS__, 'maybe_redirect' ), 1 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'notice_style' ) );
		add_action( 'admin_post_wpbun_ai_builder_setup_hide', array( __CLASS__, 'hide_notice' ) );
		if ( wp_doing_ajax() ) {
			WPBun_AI_Builder_Wizard_Ajax::boot();
		}
	}

	/**
	 * The address of the wizard.
	 */
	public static function url(): string {
		return admin_url( 'admin.php?page=' . self::PAGE );
	}

	/**
	 * The plugin was activated. Only one plugin, on one site, by a person in wp-admin who may build: then the next
	 * admin page opens the wizard. Not for a network activation, a bulk activation or WP-CLI, and not on a site that
	 * already has a build or saw the wizard open this way before.
	 *
	 * @param mixed $network_wide True when activated for a whole network.
	 */
	public static function activated( $network_wide = false ): void {
		WPBun_AI_Builder_Wizard_Activation::activated( $network_wide );
	}

	/**
	 * Whether the activation redirect happened on this site before.
	 */
	public static function opened_once(): bool {
		return WPBun_AI_Builder_Wizard_Activation::opened_once();
	}

	/**
	 * Whether this site has a website built with the plugin.
	 */
	public static function built(): bool {
		return WPBun_AI_Builder_Wizard_Activation::built();
	}

	/**
	 * The first admin page after the activation, for the person who activated: open the wizard, once.
	 */
	public static function maybe_redirect(): void {
		WPBun_AI_Builder_Wizard_Activation::maybe_redirect();
	}

	/**
	 * "Set up your website" under the plugin's menu, right after the overview, while no website is built. Once one
	 * is, the item leaves the menu but the page stays registered: its address still opens the setup (Build again on
	 * the Overview, the welcome banner, old bookmarks).
	 */
	public static function menu(): void {
		// Once built, a page without a parent: WordPress keeps it registered (its address opens) and lists it nowhere.
		WPBun_AI_Builder_Wizard_Memory::now()->hook = (string) add_submenu_page(
			self::in_menu() ? WPBun_AI_Builder_Admin::PAGE : '',
			__( 'Set up your website', 'wpbun-ai-builder' ),
			__( 'Set up your website', 'wpbun-ai-builder' ),
			self::CAPABILITY,
			self::PAGE,
			array( 'WPBun_AI_Builder_Wizard_Screen', 'render' ),
			1
		);
		if ( ! self::in_menu() && self::showing() ) {
			// WordPress reads a page's title from its menu item, which this page no longer has.
			$GLOBALS['title'] = __( 'Set up your website', 'wpbun-ai-builder' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The title of a page without a menu item.
		}
	}

	/**
	 * Whether "Set up your website" is in the menu: only while no website is built.
	 */
	public static function in_menu(): bool {
		return ! WPBun_AI_Builder_Admin_Plan::has_build();
	}

	/**
	 * Whether this request shows the wizard.
	 */
	public static function showing(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only tells which screen this is.
		return isset( $_GET['page'] ) && self::PAGE === $_GET['page'];
	}

	/**
	 * The notice on other admin screens, while no website is built: a way back into the wizard.
	 */
	public static function notice(): void {
		if ( ! self::notice_wanted() ) {
			return;
		}
		echo WPBun_AI_Builder_Wizard_Parts::view( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the view.
			'notice',
			array(
				'started' => array() !== self::state(),
				'url'     => self::url(),
				'hide'    => wp_nonce_url( admin_url( 'admin-post.php?action=wpbun_ai_builder_setup_hide' ), 'wpbun_ai_builder_setup_hide' ),
			)
		);
	}

	/**
	 * Whether this screen shows the notice: to someone who may set the site up, while no website is built, unless
	 * they hid it; never on the plugin's own screens.
	 */
	private static function notice_wanted(): bool {
		if ( ! current_user_can( self::CAPABILITY ) || self::showing() || self::built() || '' !== (string) get_user_meta( get_current_user_id(), self::NOTICE_META, true ) ) {
			return false;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		// Submissions is the plugin's screen too, though WordPress names it after the post type.
		return ! ( $screen && ( false !== strpos( (string) $screen->id, 'wpbun-ai-builder' ) || WPBun_AI_Builder_Options::POSTS_MESSAGE === (string) $screen->post_type ) );
	}

	/**
	 * The notice is the app's Alert: its look (admin-tw.css) on the screens that show it.
	 */
	public static function notice_style(): void {
		if ( self::notice_wanted() ) {
			WPBun_AI_Builder_Ui_Notice::style();
		}
	}

	/**
	 * "Hide this" on the notice: kept for this person. The wizard stays in the menu.
	 */
	public static function hide_notice(): void {
		check_admin_referer( 'wpbun_ai_builder_setup_hide' );
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Your WordPress account is not allowed to do this. Ask an administrator of this site.', 'wpbun-ai-builder' ), '', array( 'response' => 403 ) );
		}
		update_user_meta( get_current_user_id(), self::NOTICE_META, (string) time() );
		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url() );
		exit;
	}

	/**
	 * The theme of the wizard: always dark, as Edit with AI. A "light" stored with the old sun and moon button is
	 * ignored.
	 */
	public static function theme(): string {
		return 'dark';
	}

	/**
	 * The wizard takes the whole window. The theme is on the body too, so nothing is painted in wp-admin's grey first.
	 *
	 * @param mixed $classes The body classes.
	 * @return mixed
	 */
	public static function body_class( $classes ) {
		if ( ! self::showing() || ! is_string( $classes ) ) {
			return $classes;
		}

		return $classes . ' wpbun-wizard-open wpbun-wizard-' . self::theme() . ' ';
	}

	/**
	 * The screen's styles and script, on this screen only.
	 *
	 * @param string $hook The current admin page.
	 */
	public static function assets( $hook ): void {
		if ( '' === WPBun_AI_Builder_Wizard_Memory::now()->hook || $hook !== WPBun_AI_Builder_Wizard_Memory::now()->hook || ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		$base = WPBun_AI_Builder_Assets::base();
		if ( current_user_can( 'upload_files' ) ) {
			wp_enqueue_media();
		}
		wp_enqueue_style( 'wpbun-ai-builder-tokens', $base . '/tokens.css', array(), WPBun_AI_Builder_Assets::plain() );
		// wizard.css starts with the components it shares with Edit with AI (assets/src/ui/: buttons, fields, switch,
		// banner, dropdown, dialog), so both screens are one product and the wizard does not load the editor's stylesheet.
		wp_enqueue_style( 'wpbun-ai-builder-wizard', $base . '/wizard.css', array( 'wpbun-ai-builder-tokens' ), WPBun_AI_Builder_Assets::version( 'wizard.css' ) );
		wp_enqueue_script( 'wpbun-ai-builder-wizard', $base . '/wizard.js', array(), WPBun_AI_Builder_Assets::version( 'wizard.js' ), true );
		wp_add_inline_script(
			'wpbun-ai-builder-wizard',
			'window.wpbunAiBuilderWizard = ' . wp_json_encode( WPBun_AI_Builder_Wizard_Script_Data::data(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';',
			'before'
		);
	}

	/**
	 * Whether "Describe your business and let the AI write it" can be offered: the site has a usable connection to
	 * WPBun (WPBun_AI_Builder_Wpbun_Client::connection(): https, or plain http on this computer only). The build then
	 * asks WPBun for the words in its first step (WPBun_AI_Builder_Ai_Copy, round-6-ai-build.md). Whether the account
	 * has credits is only known when WPBun answers; the build screen says so then and offers the sample text.
	 */
	public static function ai_ready(): bool {
		return WPBun_AI_Builder_Ai_Copy::available();
	}

	/**
	 * Where this person is and what they typed, as kept. Empty when they never started.
	 */
	public static function state(): array {
		return WPBun_AI_Builder_Wizard_State::state();
	}

	/**
	 * Keep where this person is and what they typed. Every value is cut to its length and stripped of tags; unknown
	 * fields are dropped. Nothing here is trusted later: the build checks every answer again (Admin_Brief::clean).
	 *
	 * @param array $raw step, path, fields (name => value), pages_off (list of page addresses).
	 * @return array What was kept.
	 */
	public static function save_state( array $raw ): array {
		return WPBun_AI_Builder_Wizard_State::save_state( $raw );
	}

	/**
	 * The step the wizard opens on: the kept one; Done once built from the wizard; a build that was cut off goes
	 * back to the Pages step, from where it starts again.
	 */
	public static function start_step(): string {
		return WPBun_AI_Builder_Wizard_State::start_step();
	}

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
		return WPBun_AI_Builder_Wizard_Script_Data::design_extras( $design );
	}
}
