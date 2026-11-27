<?php
/**
 * The setup wizard opens once, right after the plugin is activated: the flag the activation leaves, and the one
 * redirect of the next wp-admin screen. See docs/wordpress-builder/round-5-wizard.md.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Setup wizard, the activation and its one redirect.
 */
final class WPBun_AI_Builder_Wizard_Activation {

	/**
	 * The plugin was activated. Only one plugin, on one site, by a person in wp-admin who may build: then the next
	 * admin page opens the wizard. Not for a network activation, a bulk activation or WP-CLI, and not on a site that
	 * already has a build or saw the wizard open this way before.
	 *
	 * @param mixed $network_wide True when activated for a whole network.
	 */
	public static function activated( $network_wide = false ): void {
		if ( ! empty( $network_wide ) || is_network_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) || ! current_user_can( WPBun_AI_Builder_Wizard::CAPABILITY ) ) {
			return;
		}
		// Bulk activation from the Plugins screen: several plugins ticked, "Activate" from the bulk menu.
		// phpcs:ignore WordPress.Security.NonceVerification -- Only read to tell a bulk activation; WordPress checked its own nonce.
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification
		$action2 = isset( $_REQUEST['action2'] ) ? sanitize_key( wp_unslash( $_REQUEST['action2'] ) ) : '';
		if ( 'activate-selected' === $action || 'activate-selected' === $action2 ) {
			return;
		}
		if ( self::opened_once() || self::built() ) {
			return;
		}
		set_transient( WPBun_AI_Builder_Options::SETUP_REDIRECT, get_current_user_id(), MINUTE_IN_SECONDS );
	}

	/**
	 * Whether the activation redirect happened on this site before.
	 */
	public static function opened_once(): bool {
		$seen = get_option( WPBun_AI_Builder_Options::SETUP, array() );

		return is_array( $seen ) && ! empty( $seen['redirected'] );
	}

	/**
	 * Whether this site has a website built with the plugin.
	 */
	public static function built(): bool {
		return WPBun_AI_Builder_Admin_Plan::has_build();
	}

	/**
	 * WPBun installed and connected the plugin with WP-CLI (`wp wpbun-ai-builder connect --open-setup`), where the
	 * activation above opens nothing: the first wp-admin screen of an administrator opens the wizard instead, once.
	 */
	public static function open_on_login(): void {
		if ( self::opened_once() || self::built() ) {
			return;
		}
		update_option( WPBun_AI_Builder_Options::SETUP, array( 'open_on_login' => time() ), false );
	}

	/**
	 * The first admin page after the activation, for the person who activated: open the wizard, once. After an
	 * install by WPBun (open_on_login), the first admin page of anyone who may build.
	 */
	public static function maybe_redirect(): void {
		if ( self::waiting_for_login() ) {
			return;
		}
		$user = (int) get_transient( WPBun_AI_Builder_Options::SETUP_REDIRECT );
		if ( $user < 1 || wp_doing_ajax() || wp_doing_cron() || is_network_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) || get_current_user_id() !== $user ) {
			return;
		}
		delete_transient( WPBun_AI_Builder_Options::SETUP_REDIRECT );
		// WordPress adds activate-multi after a bulk activation that went through another way.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only read to tell a bulk activation.
		if ( isset( $_GET['activate-multi'] ) || ! current_user_can( WPBun_AI_Builder_Wizard::CAPABILITY ) || self::opened_once() || self::built() ) {
			return;
		}
		update_option( WPBun_AI_Builder_Options::SETUP, array( 'redirected' => time() ), false );
		wp_safe_redirect( WPBun_AI_Builder_Wizard::url() );
		exit;
	}

	/**
	 * The redirect after an install by WPBun. True when it handled this request (redirected or let it be).
	 */
	private static function waiting_for_login(): bool {
		$seen = get_option( WPBun_AI_Builder_Options::SETUP, array() );
		if ( ! is_array( $seen ) || empty( $seen['open_on_login'] ) ) {
			return false;
		}
		$script = (string) ( $GLOBALS['pagenow'] ?? '' );
		if ( wp_doing_ajax() || wp_doing_cron() || is_network_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) || 'admin-post.php' === $script || ! current_user_can( WPBun_AI_Builder_Wizard::CAPABILITY ) ) {
			return true;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only read to tell the wizard's own screen.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		update_option( WPBun_AI_Builder_Options::SETUP, array( 'redirected' => time() ), false );
		if ( WPBun_AI_Builder_Wizard::PAGE === $page || self::built() ) {
			return true;
		}
		wp_safe_redirect( WPBun_AI_Builder_Wizard::url() );
		exit;
	}
}
