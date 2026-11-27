<?php
/**
 * WPBun AI Builder > MCP in wp-admin: the screen where the owner lets Claude, ChatGPT or Grok build and edit
 * the site. The menu entry, the screen's shell, its stylesheet and script, and the way from the old place (the card
 * "Connect Claude" at the end of Settings). What the screen shows is WPBun_AI_Builder_Mcp_Card; its routes are
 * WPBun_AI_Builder_Mcp_Card_Rest.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The MCP screen.
 */
final class WPBun_AI_Builder_Mcp_Screen {

	/**
	 * The screen's name in the menu and its title. Change it here only: every text that names the screen reads it.
	 */
	const LABEL = 'MCP';

	/**
	 * Where the screen is, for the English answers an app reads (MCP errors are not translated).
	 */
	const PLACE = 'WPBun AI Builder > ' . self::LABEL;

	/**
	 * The screen's slug. Not the approve screen's (WPBun_AI_Builder_Mcp::APPROVE_PAGE).
	 */
	const PAGE = 'wpbun-ai-builder-mcp';

	/**
	 * The screen's slugs before it was named MCP: an address with one of them goes to PAGE.
	 */
	const OLD_PAGES = array( 'wpbun-ai-builder-connect-ai', 'wpbun-ai-builder-connect-claude' );

	/**
	 * The card's anchor on the Settings screen, before it had a screen of its own.
	 */
	const OLD_ANCHOR = 'wbs-connect-claude';

	/**
	 * The hook suffix WordPress gives the screen.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Add the hooks. Called on every wp-admin request, so the menu entry is there on every screen.
	 */
	public static function boot(): void {
		// After Add-ons (25), before Settings (30).
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 28 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		// After Settings enqueued its script (10): the old anchor is only seen in the browser.
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'old_anchor' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'old_tab' ) );
		// Inside admin_menu: WordPress refuses an unknown page right after the menu is made, before admin_init.
		add_action( 'admin_menu', array( __CLASS__, 'old_page' ), 999 );
	}

	/**
	 * The screen's name, translated.
	 */
	public static function label(): string {
		// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- One constant holds the name (LABEL).
		return translate( self::LABEL, 'wpbun-ai-builder' );
	}

	/**
	 * Where the screen is, translated, for a sentence such as "Disconnect it in WPBun AI Builder > MCP".
	 */
	public static function place(): string {
		/* translators: 1: the plugin's menu name, 2: this screen's name. */
		return sprintf( __( '%1$s > %2$s', 'wpbun-ai-builder' ), 'WPBun AI Builder', self::label() );
	}

	/**
	 * The address of the screen.
	 */
	public static function url(): string {
		return admin_url( 'admin.php?page=' . self::PAGE );
	}

	/**
	 * The menu entry.
	 */
	public static function menu(): void {
		self::$hook = (string) add_submenu_page(
			WPBun_AI_Builder_Settings_Above::page(),
			self::label(),
			self::label(),
			WPBun_AI_Builder_Settings_Above::capability(),
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * The screen's old address (OLD_PAGES) goes to the new one.
	 */
	public static function old_page(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks where to go.
		$page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( ! in_array( $page, self::OLD_PAGES, true ) ) {
			return;
		}
		wp_safe_redirect( self::url() );
		exit;
	}

	/**
	 * Settings opened on a tab of this screen (`?tab=connect`, from a link of before) goes here.
	 */
	public static function old_tab(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks where to go.
		$page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks where to go.
		$tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		if ( WPBun_AI_Builder_Settings_Page::PAGE !== $page || ! in_array( $tab, array( 'connect', 'connect-claude', 'connect-ai', 'mcp', 'claude' ), true ) ) {
			return;
		}
		wp_safe_redirect( self::url() );
		exit;
	}

	/**
	 * Settings opened at the card's old anchor goes here. An anchor never reaches the site, so the browser does it.
	 */
	public static function old_anchor(): void {
		if ( ! wp_script_is( 'wpbun-ai-builder-settings', 'enqueued' ) ) {
			return;
		}
		wp_add_inline_script(
			'wpbun-ai-builder-settings',
			'if ( window.location.hash === ' . wp_json_encode( '#' . self::OLD_ANCHOR ) . ' ) { window.location.replace( ' . wp_json_encode( self::url() ) . ' ); }',
			'before'
		);
	}

	/**
	 * The screen's stylesheet and script, on this screen only. Its look is the app's Tailwind (admin-tw.css).
	 *
	 * @param string $hook The current admin screen.
	 */
	public static function assets( $hook ): void {
		if ( '' === self::$hook || $hook !== self::$hook || ! current_user_can( WPBun_AI_Builder_Settings_Above::capability() ) ) {
			return;
		}
		$base = WPBun_AI_Builder_Assets::base();
		wp_enqueue_style( 'wpbun-ai-builder-admin-tw', $base . '/admin-tw.css', array(), WPBun_AI_Builder_Assets::version( 'admin-tw.css' ) );
		wp_enqueue_script( 'wpbun-ai-builder-mcp', $base . '/mcp.js', array(), WPBun_AI_Builder_Assets::version( 'mcp.js' ), true );
		wp_add_inline_script(
			'wpbun-ai-builder-mcp',
			'window.wpbunAiBuilderMcp = ' . wp_json_encode(
				array(
					'rest'   => esc_url_raw( rest_url( WPBun_AI_Builder_Mcp_Memory::now()->space . '/connect' ) ),
					'nonce'  => wp_create_nonce( 'wp_rest' ),
					'probe'  => esc_url_raw( WPBun_AI_Builder_Mcp_Self_Test::probe() ),
					'mcp'    => WPBun_AI_Builder_Mcp::url(),
					'failed' => __( 'The site did not answer. Check your connection and try again.', 'wpbun-ai-builder' ),
					'copied' => __( 'Copied', 'wpbun-ai-builder' ),
					'said'   => __( 'Copied to the clipboard.', 'wpbun-ai-builder' ),
					'nocopy' => __( 'Your browser did not allow copying. Select the text and copy it yourself.', 'wpbun-ai-builder' ),
				),
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
			) . ';',
			'before'
		);
	}

	/**
	 * The screen: its head, what the card shows, and the question asked before a big change.
	 */
	public static function render(): void {
		if ( ! current_user_can( WPBun_AI_Builder_Settings_Above::capability() ) ) {
			wp_die( esc_html__( 'Only an administrator of this site can connect an AI app.', 'wpbun-ai-builder' ) );
		}
		$ui        = 'WPBun_AI_Builder_Ui';
		$head_html = WPBun_AI_Builder_Ui::page_head( self::label(), __( 'Connect Claude, ChatGPT and other AI apps to this website through MCP, then build and edit it from there. The app uses your own account. Nothing goes through WPBun.', 'wpbun-ai-builder' ) );
		?>
		<div class="wrap wpbun-ai wbs" id="wpbun-mcp">
			<?php echo $head_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
			<hr class="wp-header-end">
			<p class="sr-only" role="status" aria-live="polite" data-mcp-live></p>
			<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The views escape everything they print. ?>
			<div data-wpbun-mcp><?php echo WPBun_AI_Builder_Mcp_Card::html(); ?></div>
			<dialog class="<?php echo esc_attr( $ui::DIALOG ); ?> max-w-md" aria-labelledby="wbm-ask-title" aria-describedby="wbm-ask-text" data-mcp-ask>
				<div class="<?php echo esc_attr( $ui::DIALOG_HEAD ); ?>"><h2 class="<?php echo esc_attr( $ui::DIALOG_TITLE ); ?>" id="wbm-ask-title" tabindex="-1"></h2></div>
				<div class="<?php echo esc_attr( $ui::DIALOG_BODY ); ?>"><p id="wbm-ask-text"></p></div>
				<div class="<?php echo esc_attr( $ui::DIALOG_FOOT ); ?>">
					<button type="button" class="<?php echo esc_attr( $ui::button_class( 'secondary' ) ); ?>" data-mcp-ask-no><?php esc_html_e( 'Cancel', 'wpbun-ai-builder' ); ?></button>
					<button type="button" class="<?php echo esc_attr( $ui::button_class( 'danger' ) ); ?>" data-mcp-ask-yes></button>
				</div>
			</dialog>
		</div>
		<?php
	}
}
