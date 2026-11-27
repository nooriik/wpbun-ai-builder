<?php
/**
 * The messages the contact form received (round 8, docs/wordpress-builder/round-8-contact-form.md): kept as private
 * posts of the type `wpbun_message`, so nothing is lost when email fails, and listed under WPBun AI Builder >
 * Messages for an administrator (manage_options), with read and unread.
 *
 * A message is the visitor's name (title), their message (content, plain text) and post meta: email, phone, topic,
 * postcode or town, the page it was sent from, whether it was read, whether it was emailed. The visitor's network
 * address is not kept.
 *
 * Privacy: WordPress's "Export Personal Data" and "Erase Personal Data" tools find the messages by the visitor's
 * email address. Deleting the plugin removes them only when Settings > "Remove all plugin data" is on (uninstall.php).
 *
 * This class is the door: it adds the hooks and keeps every method, and hands on to the class that does the work.
 * WPBun_AI_Builder_Messages_Store (the post type, storing, counting), WPBun_AI_Builder_Messages_Menu (the menu entry
 * and its bubble), WPBun_AI_Builder_Messages_Inbox with _Rows and _Bulk (the list), WPBun_AI_Builder_Messages_One
 * (one submission), WPBun_AI_Builder_Messages_Screen (read and unread, the address, the notices) and
 * WPBun_AI_Builder_Messages_Privacy (export and erase).
 *
 * The hooks: the post type and the two privacy tools on every request (WordPress asks for the tools from wp-admin,
 * from WP-CLI and from scheduled tasks); the menu, the list, the screen and the notices only in wp-admin.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Contact form messages.
 */
final class WPBun_AI_Builder_Contact_Messages {

	const TYPE = WPBun_AI_Builder_Options::POSTS_MESSAGE;

	const META = array(
		'email' => '_wpbun_message_email',
		'phone' => '_wpbun_message_phone',
		'topic' => '_wpbun_message_topic',
		'place' => '_wpbun_message_place',
		'page'  => '_wpbun_message_page',
		'read'  => '_wpbun_message_read',
		'mail'  => '_wpbun_message_mail',
		'form'  => '_wpbun_message_form',
		'from'  => '_wpbun_message_from',
		// "yes" when the visitor ticked the consent box; '' for a form without one.
		'consent' => '_wpbun_message_consent',
	);

	const CAPABILITY = 'manage_options';

	/**
	 * The class of a folder above this one that the messages work with: the plugin's screen in wp-admin, whose menu
	 * lists them. The classes of this folder ask WPBun_AI_Builder_Contact_Form_Above for it and do not name it. The
	 * table is empty: the class is handed over when the plugin is loaded.
	 */
	const ABOVE = array();

	/**
	 * Add the hooks.
	 */
	public static function boot(): void {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'erasers' ) );
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 25 );
		add_action( 'admin_menu', array( __CLASS__, 'unread_bubble' ), 99 );
		add_filter( 'parent_file', array( __CLASS__, 'parent_file' ) );
		add_filter( 'submenu_file', array( __CLASS__, 'submenu_file' ) );
		// The list and one submission are drawn by the plugin in the app's look; WordPress's list table and editor are
		// not drawn on them (WPBun_AI_Builder_Messages_Inbox, WPBun_AI_Builder_Messages_One).
		add_action( 'load-edit.php', array( 'WPBun_AI_Builder_Messages_Inbox', 'take_over' ), 20 );
		add_action( 'load-post.php', array( __CLASS__, 'opened' ) );
		add_action( 'load-post.php', array( 'WPBun_AI_Builder_Messages_One', 'take_over' ), 20 );
		add_action( 'admin_post_' . WPBun_AI_Builder_Messages_Bulk::ACTION, array( 'WPBun_AI_Builder_Messages_Bulk', 'handle' ) );
		add_filter( 'wp_untrash_post_status', array( 'WPBun_AI_Builder_Messages_Bulk', 'untrash_status' ), 10, 3 );
		// The submissions as a CSV file (WPBun_AI_Builder_Messages_Export).
		add_action( 'admin_post_' . WPBun_AI_Builder_Messages_Export::ACTION, array( 'WPBun_AI_Builder_Messages_Export', 'send' ) );
		add_action( 'admin_post_wpbun_message_read', array( __CLASS__, 'toggle_read' ) );
		add_action( 'admin_post_wpbun_message_to', array( __CLASS__, 'save_recipient' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_action( 'admin_enqueue_scripts', array( 'WPBun_AI_Builder_Messages_Look', 'assets' ) );
		add_filter( 'admin_body_class', array( 'WPBun_AI_Builder_Messages_Look', 'body_class' ) );
	}

	/**
	 * The post type. Private, never on the site, not in the REST API, listed under the plugin's menu.
	 */
	public static function register(): void {
		WPBun_AI_Builder_Messages_Store::register();
	}

	/**
	 * Store one message.
	 *
	 * @param array $values  The clean values.
	 * @param int   $post_id The page it was sent from.
	 * @return int The message's id, or 0.
	 */
	public static function store( array $values, int $post_id, string $form = '', string $from = '' ): int {
		return WPBun_AI_Builder_Messages_Store::store( $values, $post_id, $form, $from );
	}

	/**
	 * Note whether a stored message was emailed.
	 *
	 * @param int  $id     The message.
	 * @param bool $mailed Whether wp_mail accepted it.
	 */
	public static function mailed( int $id, bool $mailed ): void {
		WPBun_AI_Builder_Messages_Store::mailed( $id, $mailed );
	}

	/**
	 * How many messages are unread.
	 */
	public static function unread(): int {
		return WPBun_AI_Builder_Messages_Store::unread();
	}

	/**
	 * Messages in the plugin's menu.
	 */
	public static function menu(): void {
		WPBun_AI_Builder_Messages_Menu::menu();
	}

	/**
	 * On the Messages screens, the plugin's menu is the open one.
	 *
	 * @param string $file The parent file.
	 */
	public static function parent_file( $file ) {
		return WPBun_AI_Builder_Messages_Menu::parent_file( $file );
	}

	/**
	 * And Messages is the current entry in it.
	 *
	 * @param string|null $file The submenu file.
	 */
	public static function submenu_file( $file ) {
		return WPBun_AI_Builder_Messages_Menu::submenu_file( $file );
	}

	/**
	 * The number of unread messages beside Messages in the menu.
	 */
	public static function unread_bubble(): void {
		WPBun_AI_Builder_Messages_Menu::unread_bubble();
	}

	/**
	 * Mark one message read or unread, then back to the list.
	 */
	public static function toggle_read(): void {
		WPBun_AI_Builder_Messages_Screen::toggle_read();
	}

	/**
	 * Opening a message marks it read.
	 */
	public static function opened(): void {
		WPBun_AI_Builder_Messages_Screen::opened();
	}

	/**
	 * Notices: where messages go, and when an email could not be sent.
	 */
	public static function notices(): void {
		WPBun_AI_Builder_Messages_Screen::notices();
	}

	/**
	 * Save the address messages go to.
	 */
	public static function save_recipient(): void {
		WPBun_AI_Builder_Messages_Screen::save_recipient();
	}

	/**
	 * WordPress's personal data exporter for the messages.
	 *
	 * @param array $exporters The exporters.
	 */
	public static function exporters( $exporters ): array {
		return WPBun_AI_Builder_Messages_Privacy::exporters( $exporters );
	}

	/**
	 * WordPress's personal data eraser for the messages.
	 *
	 * @param array $erasers The erasers.
	 */
	public static function erasers( $erasers ): array {
		return WPBun_AI_Builder_Messages_Privacy::erasers( $erasers );
	}

	/**
	 * Export one person's messages.
	 *
	 * @param string $email The email address.
	 * @param int    $page  The page, from 1.
	 */
	public static function export( $email, $page = 1 ): array {
		return WPBun_AI_Builder_Messages_Privacy::export( $email, $page );
	}

	/**
	 * Erase one person's messages: deleted, not moved to the Trash.
	 *
	 * @param string $email The email address.
	 * @param int    $page  The page, from 1 (always the first: the ones before are gone).
	 */
	public static function erase( $email, $page = 1 ): array {
		return WPBun_AI_Builder_Messages_Privacy::erase( $email, $page );
	}
}
