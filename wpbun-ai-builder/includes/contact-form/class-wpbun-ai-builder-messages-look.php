<?php
/**
 * What Submissions (the list and one submission, drawn by WPBun_AI_Builder_Messages_Inbox and
 * WPBun_AI_Builder_Messages_One) load: admin-tw.css, the plugin's Tailwind build scoped to .wbs, and on the list
 * messages-screen.js (tick all, the checks before a bulk action, the confirm before Delete permanently).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The stylesheet, the script and the body class of Submissions.
 */
final class WPBun_AI_Builder_Messages_Look {

	/**
	 * Which Submissions screen is in view: 'list', 'one', or '' for any other screen.
	 */
	public static function screen(): string {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( null === $screen || WPBun_AI_Builder_Options::POSTS_MESSAGE !== $screen->post_type ) {
			return '';
		}

		return 'edit' === $screen->base ? 'list' : ( 'post' === $screen->base ? 'one' : '' );
	}

	/**
	 * The stylesheet on both screens, the script on the list.
	 */
	public static function assets(): void {
		$screen = self::screen();
		if ( '' === $screen ) {
			return;
		}
		$base = WPBun_AI_Builder_Assets::base();
		wp_enqueue_style( 'wpbun-ai-builder-admin-tw', $base . '/admin-tw.css', array(), WPBun_AI_Builder_Assets::version( 'admin-tw.css' ) );
		if ( 'list' === $screen ) {
			wp_enqueue_script( 'wpbun-ai-builder-messages-screen', $base . '/messages-screen.js', array(), WPBun_AI_Builder_Assets::version( 'messages-screen.js' ), true );
		}
	}

	/**
	 * A body class for the two screens.
	 *
	 * @param string $classes The classes.
	 */
	public static function body_class( $classes ): string {
		$screen = self::screen();

		return '' === $screen ? (string) $classes : $classes . ' wbm-screen wbm-screen--' . $screen;
	}
}
