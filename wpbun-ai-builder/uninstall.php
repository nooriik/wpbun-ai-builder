<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * Deleting the plugin never deletes the owner's data. Every page, post, menu, header and footer, the styles and
 * fonts, the logo and photos, the popups, the SEO fields, the plugin's settings, the version history and the
 * contact form's messages stay, so installing the plugin again picks up where it left off. To move a site, or to
 * keep a copy, use WPBun AI Builder > Settings > Import and export.
 *
 * Removed: only what is short-lived and rebuilds itself: the plugin's transients (the list of
 * WPBun_AI_Builder_Options::names( 'transient' )), and the two secrets of the AI without a WPBun account: the
 * owner's Claude key kept on this site and the site's registration at WPBun. What WPBun AI Builder Pro keeps (the
 * WPBun account's connection and cached view, the state of a "Connect WPBun account" round trip, its update check)
 * is removed by Pro's own uninstall.php.
 *
 * Until 0.2.0 an owner could switch on "Remove all plugin data when the plugin is deleted"; then this file removed
 * the plugin's options, the version history and the form's messages. That switch is gone and is not read any more.
 *
 * @package WPBun_AI_Builder
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// The plugin is not active when WordPress runs this file, so its classes are not loaded yet.
if ( ! class_exists( 'WPBun_AI_Builder_Options', false ) ) {
	require_once __DIR__ . '/includes/core/class-wpbun-ai-builder-autoload.php';
	WPBun_AI_Builder_Autoload::register();
}
foreach ( WPBun_AI_Builder_Options::names( 'transient' ) as $wpbun_ai_builder_transient ) {
	delete_transient( $wpbun_ai_builder_transient );
}
// Without a WPBun account: the owner's Claude key (encrypted) and this site's id and key at WPBun. They are secrets
// of this install, not content, and a new install registers again.
delete_option( WPBun_AI_Builder_Options::OWN_KEY );
delete_option( WPBun_AI_Builder_Options::FREE_SITE );
