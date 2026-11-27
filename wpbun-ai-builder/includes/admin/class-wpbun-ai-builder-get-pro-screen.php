<?php
/**
 * WPBun AI Builder > Get Free WPBun Pro (?page=wpbun-ai-builder-get-pro): the last entry of the plugin's menu, in an
 * accent colour, and a small screen with what Pro adds and the link to WPBun (WPBun_AI_Builder_Pro_Offer). Neither
 * shows while WPBun AI Builder Pro is active (the filter WPBun_AI_Builder_Pro_Offer::FILTER). The look: the screens'
 * shell and the app's class strings (WPBun_AI_Builder_Ui) in admin-tw.css. No script, no request.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The Get Free WPBun Pro screen.
 */
final class WPBun_AI_Builder_Get_Pro_Screen {

	/** The screen's slug. */
	const PAGE = 'wpbun-ai-builder-get-pro';

	/** Who sees it: who may install a plugin. */
	const CAPABILITY = 'manage_options';

	/** The menu entry's colour: WordPress's own amber, readable on every admin colour scheme. */
	const ACCENT = '#f0b849';

	/**
	 * The screen's hook, once the menu is made.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Add the hooks.
	 */
	public static function boot(): void {
		// After every other entry (Settings at 30, the sign-in page of MCP apps at 40): the last one.
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 90 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * The address of the screen.
	 */
	public static function url(): string {
		return add_query_arg( 'page', self::PAGE, admin_url( 'admin.php' ) );
	}

	/**
	 * The menu entry, unless Pro is active.
	 */
	public static function menu(): void {
		if ( ! WPBun_AI_Builder_Pro_Offer::shown() ) {
			return;
		}
		self::$hook = (string) add_submenu_page(
			WPBun_AI_Builder_Admin::PAGE,
			WPBun_AI_Builder_Pro_Offer::title(),
			'<span style="color:' . esc_attr( self::ACCENT ) . ';font-weight:600">' . esc_html( WPBun_AI_Builder_Pro_Offer::title() ) . '</span>',
			self::CAPABILITY,
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * The stylesheet, on this screen only.
	 *
	 * @param string $hook The current admin screen.
	 */
	public static function assets( $hook ): void {
		if ( '' === self::$hook || $hook !== self::$hook ) {
			return;
		}
		wp_enqueue_style( 'wpbun-ai-builder-admin-tw', WPBun_AI_Builder_Assets::base() . '/admin-tw.css', array(), WPBun_AI_Builder_Assets::version( 'admin-tw.css' ) );
	}

	/**
	 * The screen.
	 */
	public static function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Only an administrator of this site can see this page.', 'wpbun-ai-builder' ) );
		}
		echo self::html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in html().
	}

	/**
	 * The screen's markup.
	 */
	public static function html(): string {
		$items = '';
		foreach ( WPBun_AI_Builder_Pro_Offer::points() as $point ) {
			$items .= '<li class="flex items-center gap-2 text-sm text-[#141B38]">' . WPBun_AI_Builder_Ui::icon( 'check', 'h-4 w-4 shrink-0 text-[#15803D]' ) . esc_html( $point ) . '</li>';
		}
		$button = WPBun_AI_Builder_Ui::button(
			WPBun_AI_Builder_Pro_Offer::button(),
			'primary',
			array(
				'href'           => WPBun_AI_Builder_Pro_Offer::URL,
				'target'         => '_blank',
				'rel'            => 'noopener',
				'data-wpbun-pro' => 'signup',
			)
		);

		return '<div class="wrap wpbun-ai wbs" id="wpbun-get-pro">'
			. WPBun_AI_Builder_Ui::page_head( WPBun_AI_Builder_Pro_Offer::title() )
			. '<hr class="wp-header-end">'
			. '<section class="' . esc_attr( WPBun_AI_Builder_Ui::CARD ) . ' max-w-2xl" aria-labelledby="wpbun-get-pro-title">'
			// The card's head without the fold button: this screen has no script.
			. '<div class="' . esc_attr( WPBun_AI_Builder_Ui::CARD_HEAD ) . '" data-wbs-card-head><h2 class="' . esc_attr( WPBun_AI_Builder_Ui::CARD_TITLE ) . '" id="wpbun-get-pro-title">' . esc_html__( 'What WPBun AI Builder Pro adds', 'wpbun-ai-builder' ) . '</h2></div>'
			. '<ul class="space-y-2" data-wpbun-pro="points">' . $items . '</ul>'
			. '<p class="mt-5 text-sm font-semibold text-[#141B38]" data-wpbun-pro="price">' . esc_html( WPBun_AI_Builder_Pro_Offer::price() ) . '</p>'
			. '<div class="mt-4">' . $button . '</div>'
			. '</section></div>';
	}
}
