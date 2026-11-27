<?php
/**
 * WPBun AI Builder > Popups in wp-admin: every popup of the site as a card (what kind it is, how it opens, where it
 * shows, its numbers), with an on/off switch, Edit (the block editor), Preview (the site with the popup open),
 * Duplicate and Trash, and Add new with the ready-made designs. The same popups Claude makes with set_popup.
 *
 * Light only, like the rest of wp-admin: the app's class strings (WPBun_AI_Builder_Ui) in admin-tw.css. What the buttons do: WPBun_AI_Builder_Popups_Actions. The markup:
 * views/popups-screen.php.
 *
 * WordPress's own list of the post type is only used for the Trash (Restore); the plain list sends the owner here.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The Popups screen.
 */
final class WPBun_AI_Builder_Popups_Screen {

	const PAGE = 'wpbun-ai-builder-popups';

	/**
	 * The hook suffix WordPress gives the screen.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Add the hooks.
	 */
	public static function boot(): void {
		// After Templates (22), before Add-ons (25).
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 23 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'load-edit.php', array( __CLASS__, 'to_screen' ) );
		add_filter( 'parent_file', array( __CLASS__, 'parent_file' ) );
		add_filter( 'submenu_file', array( __CLASS__, 'submenu_file' ) );
		WPBun_AI_Builder_Popups_Actions::boot();
		WPBun_AI_Builder_Popups_Editor::boot();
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
			WPBun_AI_Builder_Admin::PAGE,
			__( 'Popups', 'wpbun-ai-builder' ),
			__( 'Popups', 'wpbun-ai-builder' ),
			WPBun_AI_Builder_Popups_Actions::CAPABILITY,
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * WordPress's plain list of popups sends the owner to this screen; its Trash stays (Restore is there).
	 */
	public static function to_screen(): void {
		$type   = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks where to go.
		$status = isset( $_GET['post_status'] ) ? sanitize_key( wp_unslash( $_GET['post_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( WPBun_AI_Builder_Options::POSTS_POPUP === $type && 'trash' !== $status && ! isset( $_GET['action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_safe_redirect( self::url() );
			exit;
		}
	}

	/**
	 * Whether the screen in view edits or lists popups.
	 */
	private static function on_popups(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return null !== $screen && WPBun_AI_Builder_Options::POSTS_POPUP === $screen->post_type;
	}

	/**
	 * On a popup's screens the plugin's menu is the open one.
	 *
	 * @param string $file The parent file.
	 */
	public static function parent_file( $file ) {
		return self::on_popups() ? WPBun_AI_Builder_Admin::PAGE : $file;
	}

	/**
	 * And Popups is the current entry in it.
	 *
	 * @param string|null $file The submenu file.
	 */
	public static function submenu_file( $file ) {
		return self::on_popups() ? self::PAGE : $file;
	}

	/**
	 * The stylesheets and script, on this screen only.
	 *
	 * @param string $hook The current admin screen.
	 */
	public static function assets( $hook ): void {
		if ( '' === self::$hook || $hook !== self::$hook ) {
			return;
		}
		$base = WPBun_AI_Builder_Assets::base();
		wp_enqueue_style( 'wpbun-ai-builder-admin-tw', $base . '/admin-tw.css', array(), WPBun_AI_Builder_Assets::version( 'admin-tw.css' ) );
		wp_enqueue_script( 'wpbun-ai-builder-popups-screen', $base . '/popups-screen.js', array(), WPBun_AI_Builder_Assets::version( 'popups-screen.js' ), true );
	}

	/**
	 * The screen.
	 */
	public static function render(): void {
		if ( ! current_user_can( WPBun_AI_Builder_Popups_Actions::CAPABILITY ) ) {
			wp_die( esc_html__( 'Only someone who may change the design of this site can change its popups.', 'wpbun-ai-builder' ) );
		}
		$view = array(
			'cards'   => array_map( array( 'WPBun_AI_Builder_Popups_Cards', 'card' ), WPBun_AI_Builder_Popup_Store::all() ),
			'designs' => WPBun_AI_Builder_Popups_Designs_Offer::all(),
			'notice'  => self::notice(),
			'trash'   => self::in_trash(),
			'max'     => WPBun_AI_Builder_Popups::MAX,
		);
		require __DIR__ . '/views/popups-screen.php';
	}

	/**
	 * What the last action did, for the line above the list: `kind` (success or error) and `text`, or null.
	 *
	 * @return array|null
	 */
	private static function notice(): ?array {
		$done = isset( $_GET['done'] ) ? sanitize_key( wp_unslash( $_GET['done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only words to show.
		$id   = isset( $_GET['popup'] ) ? absint( wp_unslash( $_GET['popup'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$post = $id > 0 ? get_post( $id ) : null;
		$name = $post instanceof WP_Post ? (string) $post->post_title : '';
		$text = array(
			/* translators: %s: popup title. */
			'on'      => __( '%s is on. It shows on your website now.', 'wpbun-ai-builder' ),
			/* translators: %s: popup title. */
			'off'     => __( '%s is off. It is kept, but no visitor sees it.', 'wpbun-ai-builder' ),
			/* translators: %s: popup title. */
			'copied'  => __( '%s was added. It is off until you turn it on.', 'wpbun-ai-builder' ),
			/* translators: %s: popup title. */
			'trashed' => __( '%s is in the Trash. Open the Trash to restore it.', 'wpbun-ai-builder' ),
		);
		if ( 'failed' === $done ) {
			$key    = 'wpbun_popups_failed_' . get_current_user_id();
			$reason = (string) get_transient( $key );
			delete_transient( $key );

			return array(
				'kind' => 'error',
				'text' => '' !== $reason ? $reason : __( 'That did not work. Reload this page and try again.', 'wpbun-ai-builder' ),
			);
		}

		return isset( $text[ $done ] ) && '' !== $name ? array(
			'kind' => 'success',
			'text' => sprintf( $text[ $done ], $name ),
		) : null;
	}

	/**
	 * How many popups are in the Trash.
	 */
	private static function in_trash(): int {
		$counts = wp_count_posts( WPBun_AI_Builder_Options::POSTS_POPUP );

		return is_object( $counts ) && isset( $counts->trash ) ? (int) $counts->trash : 0;
	}
}
