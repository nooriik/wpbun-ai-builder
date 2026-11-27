<?php
/**
 * What starts every part of the plugin, and what the top of the folders hands down.
 *
 * The order of the folders (docs/wordpress-builder/refactor-plan.md, section 2) puts core/ below every other folder,
 * so WPBun_AI_Builder_Plugin::boot() names none of the parts it starts: it asks WPBun_AI_Builder_Core_Above for this
 * class, which is at the top and may name them all. The hooks and their order are the ones boot() always added; since Phase 7 each part adds
 * a hook only where WordPress can run it (wp-admin, outside it, admin-ajax.php).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The plugin's start.
 */
final class WPBun_AI_Builder_Bootstrap {

	/**
	 * Hand down what the folders below ask for and do not name. Called when the plugin is loaded (not at
	 * `plugins_loaded`, which has already run in the request that activates the plugin); nothing is hooked and
	 * nothing is read here.
	 */
	public static function hand(): void {
		WPBun_AI_Builder_Core_Above::hand( 'bootstrap', __CLASS__ );
		WPBun_AI_Builder_Core_Above::hand( 'handler', 'WPBun_AI_Builder_Handler' );
		// The screen in wp-admin and the REST routes: their names, their capability and who may call.
		WPBun_AI_Builder_Edit_Above::hand( 'admin', 'WPBun_AI_Builder_Admin' );
		WPBun_AI_Builder_Edit_Above::hand( 'rest', 'WPBun_AI_Builder_Rest' );
		WPBun_AI_Builder_Contact_Form_Above::hand( 'admin', 'WPBun_AI_Builder_Admin' );
		WPBun_AI_Builder_Contact_Form_Above::hand( 'rest', 'WPBun_AI_Builder_Rest' );
		WPBun_AI_Builder_Build_Above::hand( 'rest', 'WPBun_AI_Builder_Rest' );
		WPBun_AI_Builder_Settings_Above::hand( 'admin', 'WPBun_AI_Builder_Admin' );
		WPBun_AI_Builder_Settings_Above::hand( 'wizard', 'WPBun_AI_Builder_Wizard' );
		// The content types and the dynamic parts of a site, for protocol 2 and for what the AI is told about a site.
		WPBun_AI_Builder_Protocol2_Above::hand( 'types', 'WPBun_AI_Builder_Content_Types' );
		WPBun_AI_Builder_Protocol2_Above::hand( 'dynamic', 'WPBun_AI_Builder_Dynamic' );
		WPBun_AI_Builder_Edit_Above::hand( 'dynamic', 'WPBun_AI_Builder_Dynamic' );
		// The settings hand themselves to the version history, a build and "Edit with AI".
		WPBun_AI_Builder_Settings::hand();
	}

	/**
	 * Add the hooks: on `plugins_loaded`, through WPBun_AI_Builder_Plugin::boot().
	 */
	public static function boot(): void {
		// A site that had an older version is brought up to date once; the options every request reads are read in one.
		WPBun_AI_Builder_Upgrade::run();
		// The designs hand the classes the hooks below are passed on to (when the plugin is loaded, and here).
		WPBun_AI_Builder_Designs::hand();
		add_action( 'init', array( 'WPBun_AI_Builder_Plugin', 'register_patterns' ) );
		add_action( 'init', array( 'WPBun_AI_Builder_Plugin', 'register_bindings' ) );
		add_filter( 'render_block_core/site-logo', array( 'WPBun_AI_Builder_Plugin', 'mark_wordmark' ) );
		add_action( 'enqueue_block_assets', array( 'WPBun_AI_Builder_Plugin', 'enqueue_design' ) );
		// Round 9: the look of a site started from a design, as custom properties after the design's stylesheet.
		WPBun_AI_Builder_Look::boot();
		// Round 11: the styles of a site cloned from the owner's website, after the design's.
		WPBun_AI_Builder_Clone_Styles::boot();
		WPBun_AI_Builder_Protocol2_Custom_Styles::boot();
		WPBun_AI_Builder_Clone_Links::boot();
		add_action( 'rest_api_init', array( 'WPBun_AI_Builder_Rest', 'register' ) );
		// "Edit with AI": its own REST routes, screen and preview marks (class-wpbun-ai-builder-editor-ai.php).
		WPBun_AI_Builder_Editor_Ai::boot();
		// Its version history, kept as posts of a private type and WordPress revisions.
		WPBun_AI_Builder_Edit_History::boot();
		// "Edit with WPBun" in the toolbar at the top of every page of the site.
		WPBun_AI_Builder_Admin_Bar::boot();
		// The blog, search and content types: templates of the design, content types the owner defined.
		WPBun_AI_Builder_Dynamic::boot();
		// SEO: fields for pages and posts, the tags in the head, the sitemap, the check (class-wpbun-ai-builder-seo.php).
		WPBun_AI_Builder_Seo::boot();
		// Settings: the plugin's preferences, the connection to WPBun, its screen (class-wpbun-ai-builder-settings.php).
		WPBun_AI_Builder_Settings::boot();
		add_action( 'transition_post_status', array( 'WPBun_AI_Builder_Plugin', 'placeholder_status' ), 10, 3 );
		// Round 8: the menu the build made from the pages follows them when pages are added, renamed or removed.
		WPBun_AI_Builder_Menu::boot();
		// Round 8: the contact form block, its sending and the Messages it keeps (class-wpbun-ai-builder-contact-form.php).
		WPBun_AI_Builder_Contact_Form::boot();
		// Round 12: popups, made in WordPress or through Claude (class-wpbun-ai-builder-popups.php).
		WPBun_AI_Builder_Popups::boot();
		// The Overview's small picture of the home page: that frame has no admin bar and no popups.
		WPBun_AI_Builder_Preview_Frame::boot();
		// A popup saved in the block editor is one version of the history (the REST API is not wp-admin).
		WPBun_AI_Builder_Popups_Editor::boot_history();
		// The parts the plugin does not name start here, once every plugin is loaded (the add-ons register).
		do_action( 'wpbun_ai_builder_boot' );
		// Whole-site export and import: the tab "Import and export" of Settings and its routes (includes/transfer/).
		WPBun_AI_Builder_Transfer::boot();

		if ( is_admin() ) {
			self::boot_screens();
		} else {
			// Round 10: /llms.txt is only ever asked for on the front of the site (WPBun_AI_Builder_Seo_Llms).
			WPBun_AI_Builder_Seo_Llms::boot();
			// Round 12: the sign-in documents Claude looks for at the root of the site. Every other request pays
			// this one comparison (the routes themselves are added on rest_api_init, by WPBun_AI_Builder_Rest).
			if ( isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) && 0 === strpos( $_SERVER['REQUEST_URI'], '/.well-known/o' ) ) {
				WPBun_AI_Builder_Mcp::boot_discovery();
			}
		}
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			WP_CLI::add_command( 'wpbun-ai-builder', 'WPBun_AI_Builder_Cli' );
			do_action( 'wpbun_ai_builder_cli' ); // More commands: connect, disconnect, template.
		}
	}

	/**
	 * The screens of wp-admin: the overview (and the screens other modules add with it), MCP, and the approve screen
	 * of an app.
	 */
	private static function boot_screens(): void {
		WPBun_AI_Builder_Admin::boot();
		// WPBun AI Builder > MCP: its menu entry is on every screen (WPBun_AI_Builder_Mcp_Screen).
		WPBun_AI_Builder_Mcp_Screen::boot();
		// Round 12, the approve screen of an app: only a screen of the plugin loads it.
		if ( isset( $_GET['page'] ) && is_string( $_GET['page'] ) && 0 === strpos( $_GET['page'], 'wpbun-ai-builder-' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read to decide which hooks to add, nothing else.
			WPBun_AI_Builder_Mcp::boot_admin();
		}
	}
}
