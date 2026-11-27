<?php
/**
 * Messages in the plugin's menu in wp-admin, with the number of unread ones beside it.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The menu entry of the messages.
 */
final class WPBun_AI_Builder_Messages_Menu {

	/**
	 * The plugin's own page in the menu: the parent of Messages.
	 */
	private static function page(): string {
		$admin = WPBun_AI_Builder_Contact_Form_Above::admin();

		return $admin::PAGE;
	}

	/**
	 * Whether the screen in view is one of the messages.
	 */
	private static function on_messages(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return null !== $screen && WPBun_AI_Builder_Options::POSTS_MESSAGE === $screen->post_type;
	}

	/**
	 * Messages in the plugin's menu (the post type has no menu of its own, so the plugin's entries keep their order).
	 */
	public static function menu(): void {
		add_submenu_page(
			self::page(),
			__( 'Submissions', 'wpbun-ai-builder' ),
			__( 'Submissions', 'wpbun-ai-builder' ),
			WPBun_AI_Builder_Contact_Messages::CAPABILITY,
			WPBun_AI_Builder_Messages_Store::list_file()
		);
	}

	/**
	 * On the Messages screens, the plugin's menu is the open one.
	 *
	 * @param string $file The parent file.
	 */
	public static function parent_file( $file ) {
		return self::on_messages() ? self::page() : $file;
	}

	/**
	 * And Messages is the current entry in it.
	 *
	 * @param string|null $file The submenu file.
	 */
	public static function submenu_file( $file ) {
		return self::on_messages() ? WPBun_AI_Builder_Messages_Store::list_file() : $file;
	}

	/**
	 * The number of unread messages beside Messages in the menu.
	 */
	public static function unread_bubble(): void {
		global $submenu;
		$page = self::page();
		if ( ! current_user_can( WPBun_AI_Builder_Contact_Messages::CAPABILITY ) || ! isset( $submenu[ $page ] ) ) {
			return;
		}
		$count = WPBun_AI_Builder_Messages_Store::unread();
		if ( $count < 1 ) {
			return;
		}
		foreach ( $submenu[ $page ] as $i => $item ) {
			if ( WPBun_AI_Builder_Messages_Store::list_file() === ( $item[2] ?? '' ) ) {
				/* translators: %d: number of unread messages. */
				$submenu[ $page ][ $i ][0] .= ' <span class="awaiting-mod count-' . $count . '"><span class="pending-count" aria-hidden="true">' . ( $count >= 100 ? '99+' : $count ) . '</span><span class="screen-reader-text">' . esc_html( sprintf( _n( '%d unread message', '%d unread messages', $count, 'wpbun-ai-builder' ), $count ) ) . '</span></span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The plugin's own entry.
			}
		}
	}
}
