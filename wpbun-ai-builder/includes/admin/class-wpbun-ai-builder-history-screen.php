<?php
/**
 * WPBun AI Builder > History (?page=wpbun-ai-builder-history): the site's whole change history as a table (what
 * changed, who made it, on which page, when) with filters (All, Pages, Design, SEO, Popups, By MCP apps), pages of
 * 20, and Undo after a confirm Modal. The rows: WPBun_AI_Builder_History_Rows. The look: the screens' shell and the
 * app's class strings (WPBun_AI_Builder_Ui) in admin-tw.css. The script: assets/src/history-screen/screen.js.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The History screen.
 */
final class WPBun_AI_Builder_History_Screen {

	/** The screen's slug. */
	const PAGE = 'wpbun-ai-builder-history';

	/** Who may open it: who may undo a change to the site. */
	const CAPABILITY = 'manage_options';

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
		// After Submissions and Add-ons (25), before MCP (28).
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 26 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * The address of the screen, with a filter and a page.
	 *
	 * @param string $filter One of WPBun_AI_Builder_History_Rows::FILTERS.
	 * @param int    $paged  The page.
	 */
	public static function url( string $filter = 'all', int $paged = 1 ): string {
		$args = array( 'page' => self::PAGE );
		if ( 'all' !== $filter ) {
			$args['filter'] = $filter;
		}
		if ( $paged > 1 ) {
			$args['paged'] = $paged;
		}

		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * The menu entry.
	 */
	public static function menu(): void {
		self::$hook = (string) add_submenu_page(
			WPBun_AI_Builder_Admin::PAGE,
			__( 'History', 'wpbun-ai-builder' ),
			__( 'History', 'wpbun-ai-builder' ),
			self::CAPABILITY,
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * The stylesheet and script, on this screen only.
	 *
	 * @param string $hook The current admin screen.
	 */
	public static function assets( $hook ): void {
		if ( '' === self::$hook || $hook !== self::$hook ) {
			return;
		}
		$base = WPBun_AI_Builder_Assets::base();
		wp_enqueue_style( 'wpbun-ai-builder-admin-tw', $base . '/admin-tw.css', array(), WPBun_AI_Builder_Assets::version( 'admin-tw.css' ) );
		wp_enqueue_script( 'wpbun-ai-builder-history-screen', $base . '/history-screen.js', array(), WPBun_AI_Builder_Assets::version( 'history-screen.js' ), true );
	}

	/**
	 * The filter and page asked for.
	 *
	 * @return array{filter:string,paged:int}
	 */
	public static function asked(): array {
		$filter = isset( $_GET['filter'] ) ? sanitize_key( wp_unslash( $_GET['filter'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks what to show.
		$paged  = isset( $_GET['paged'] ) ? absint( wp_unslash( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		return array(
			'filter' => in_array( $filter, WPBun_AI_Builder_History_Rows::FILTERS, true ) ? $filter : 'all',
			'paged'  => max( 1, $paged ),
		);
	}

	/**
	 * What the view shows.
	 *
	 * @param string $filter The filter.
	 * @param int    $paged  The page.
	 */
	public static function view( string $filter, int $paged ): array {
		$picked = WPBun_AI_Builder_History_Rows::filtered( WPBun_AI_Builder_History_Rows::all(), $filter );
		$pages  = max( 1, (int) ceil( count( $picked['rows'] ) / WPBun_AI_Builder_History_Rows::PER_PAGE ) );
		$paged  = min( $paged, $pages );
		$format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		$rows   = array();
		foreach ( array_slice( $picked['rows'], ( $paged - 1 ) * WPBun_AI_Builder_History_Rows::PER_PAGE, WPBun_AI_Builder_History_Rows::PER_PAGE ) as $row ) {
			$row['when'] = (string) wp_date( $format, $row['at'] );
			/* translators: %s: how long ago, e.g. "5 minutes". */
			$row['ago'] = sprintf( __( '%s ago', 'wpbun-ai-builder' ), human_time_diff( $row['at'], time() ) );
			$rows[]     = $row;
		}

		return array(
			'filter'  => $filter,
			'paged'   => $paged,
			'pages'   => $pages,
			'total'   => count( $picked['rows'] ),
			'counts'  => $picked['counts'],
			'names'   => WPBun_AI_Builder_History_Rows::filter_names(),
			'rows'    => $rows,
			'keep'    => WPBun_AI_Builder_Edit_History::keep(),
			'rest'    => esc_url_raw( rest_url( 'wpbun-ai-builder/v1/edit/undo' ) ),
			'nonce'   => wp_create_nonce( 'wp_rest' ),
			'ajax'    => admin_url( 'admin-ajax.php' ),
			'ajax_ok' => wp_create_nonce( WPBun_AI_Builder_Admin_Ajax::NONCE ),
		);
	}

	/**
	 * The screen.
	 */
	public static function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Only an administrator of this site can see and undo its changes.', 'wpbun-ai-builder' ) );
		}
		$asked = self::asked();
		$view  = self::view( $asked['filter'], $asked['paged'] );
		require __DIR__ . '/views/history-screen.php';
	}
}
