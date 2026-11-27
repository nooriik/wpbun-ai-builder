<?php
/**
 * One notice about WPBun AI Builder Pro, on the Plugins screen only, for the person who just activated the plugin.
 * It shows until that person closes it (the X, or "Dismiss" without JavaScript), then never again: user meta
 * WPBun_AI_Builder_Options::USER_PRO_NOTICE goes from `show` to `dismissed`. Closing is a GET with a nonce; nothing
 * is sent anywhere else and nothing is tracked. No notice while Pro is active (WPBun_AI_Builder_Pro_Offer::shown()).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The Plugins screen's Pro notice.
 */
final class WPBun_AI_Builder_Pro_Notice {

	const META = WPBun_AI_Builder_Options::USER_PRO_NOTICE;

	/** The nonce action of Dismiss. */
	const NONCE = 'wpbun_ai_builder_pro_notice';

	/** The query argument of Dismiss. */
	const ARG = 'wpbun-ai-builder-pro-notice';

	/** Who sees it: who may manage plugins and the plugin's screens. */
	const CAPABILITY = 'manage_options';

	/**
	 * The plugin was activated: the person who did it sees the notice on the Plugins screen, unless they closed it
	 * before. Not for a network activation or WP-CLI.
	 *
	 * @param mixed $network_wide True when activated for a whole network.
	 */
	public static function activated( $network_wide = false ): void {
		$user = (int) get_current_user_id();
		if ( ! empty( $network_wide ) || ( defined( 'WP_CLI' ) && WP_CLI ) || $user < 1 || ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		if ( 'dismissed' !== get_user_meta( $user, self::META, true ) ) {
			update_user_meta( $user, self::META, 'show' );
		}
	}

	/**
	 * Add the hooks.
	 */
	public static function boot(): void {
		add_action( 'load-plugins.php', array( __CLASS__, 'dismiss' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'script' ) );
	}

	/**
	 * Whether the notice shows now: the Plugins screen, this person activated the plugin and did not close it, and
	 * Pro is not active.
	 */
	public static function due(): bool {
		return 'plugins.php' === ( $GLOBALS['pagenow'] ?? '' )
			&& current_user_can( self::CAPABILITY )
			&& 'show' === get_user_meta( (int) get_current_user_id(), self::META, true )
			&& WPBun_AI_Builder_Pro_Offer::shown();
	}

	/**
	 * The address that closes the notice for good.
	 */
	public static function dismiss_url(): string {
		return wp_nonce_url( add_query_arg( self::ARG, 'dismiss', admin_url( 'plugins.php' ) ), self::NONCE );
	}

	/**
	 * Dismiss, on the Plugins screen: checked, kept, then back to the Plugins screen (or an empty answer for the X).
	 */
	public static function dismiss(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked right below.
		if ( ! isset( $_GET[ self::ARG ] ) || 'dismiss' !== sanitize_key( wp_unslash( $_GET[ self::ARG ] ) ) ) {
			return;
		}
		check_admin_referer( self::NONCE );
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		update_user_meta( (int) get_current_user_id(), self::META, 'dismissed' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The nonce was checked above.
		if ( isset( $_GET['js'] ) ) {
			status_header( 204 );
			exit;
		}
		wp_safe_redirect( admin_url( 'plugins.php' ) );
		exit;
	}

	/**
	 * The notice.
	 */
	public static function render(): void {
		if ( ! self::due() ) {
			return;
		}
		echo self::html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in html().
	}

	/**
	 * The notice's markup.
	 */
	public static function html(): string {
		return '<div class="notice notice-info is-dismissible" data-wpbun-pro-notice data-dismiss="' . esc_url( add_query_arg( 'js', '1', self::dismiss_url() ) ) . '">'
			. '<p><strong>' . esc_html( WPBun_AI_Builder_Pro_Offer::title() ) . '</strong></p>'
			. '<p>' . esc_html__( 'Pro adds all templates, add-ons and your Claude key kept on WPBun.', 'wpbun-ai-builder' ) . ' ' . esc_html( WPBun_AI_Builder_Pro_Offer::price() ) . '</p>'
			. '<p><a class="button button-primary" href="' . esc_url( WPBun_AI_Builder_Get_Pro_Screen::url() ) . '">' . esc_html__( 'See what Pro adds', 'wpbun-ai-builder' ) . '</a> '
			. '<a class="button-link" href="' . esc_url( self::dismiss_url() ) . '">' . esc_html__( 'Dismiss', 'wpbun-ai-builder' ) . '</a></p>'
			. '</div>';
	}

	/**
	 * The X of the notice also closes it for good: one small script on the Plugins screen, while the notice shows.
	 */
	public static function script(): void {
		if ( ! self::due() ) {
			return;
		}
		wp_add_inline_script(
			'common',
			'document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest("[data-wpbun-pro-notice] .notice-dismiss");if(b&&window.fetch){fetch(b.closest("[data-wpbun-pro-notice]").getAttribute("data-dismiss"),{credentials:"same-origin"});}});'
		);
	}
}
