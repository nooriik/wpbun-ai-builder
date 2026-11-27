<?php
/**
 * The plugin's own notices drawn as the WPBun app's Alert (Detail/Alert.jsx, the block alert with a title, its
 * sentence and the actions on the right): a tint with dark text in the same hue, the tone's icon, and the app's
 * Buttons. WordPress still moves it under the page title (the outer `notice` class); a base rule in admin-tw.css
 * takes WordPress's notice frame off `.notice.wbs`, so only the Alert shows. WordPress core's notices are never
 * touched.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * A notice as the app's Alert.
 */
final class WPBun_AI_Builder_Ui_Notice {

	/** The Alert's frame (block, not inline): text and actions side by side from sm up. */
	const FRAME = 'flex flex-col gap-3 rounded-md p-4 text-sm font-medium sm:flex-row sm:items-center';

	/**
	 * Load admin-tw.css on this screen (a screen of WordPress's own, where the plugin shows a notice).
	 */
	public static function style(): void {
		wp_enqueue_style( 'wpbun-ai-builder-admin-tw', WPBun_AI_Builder_Assets::base() . '/admin-tw.css', array(), WPBun_AI_Builder_Assets::version( 'admin-tw.css' ) );
	}

	/**
	 * Whether this screen has the plugin's Tailwind, so a notice may be drawn with it.
	 */
	public static function styled(): bool {
		return wp_style_is( 'wpbun-ai-builder-admin-tw', 'enqueued' ) || wp_style_is( 'wpbun-ai-builder-admin-tw', 'done' );
	}

	/**
	 * The notice.
	 *
	 * @param string               $tone         warning, error, success or info.
	 * @param string               $title        The title, one short line.
	 * @param string               $text_html    The sentence, already escaped (may hold a link).
	 * @param string               $actions_html The app's Buttons, already escaped, or ''.
	 * @param array<string,string> $attrs        More attributes of the outer box (class hooks, data-*).
	 */
	public static function html( string $tone, string $title, string $text_html, string $actions_html = '', array $attrs = array() ): string {
		$tone           = isset( WPBun_AI_Builder_Ui::ALERT_TONE[ $tone ] ) ? $tone : 'info';
		$glyph          = 'success' === $tone ? 'check' : ( 'info' === $tone ? 'info' : 'alert' );
		$attrs['class'] = trim( 'notice wbs ' . ( $attrs['class'] ?? '' ) );
		$box            = '<div class="' . esc_attr( self::FRAME . ' ' . WPBun_AI_Builder_Ui::ALERT_TONE[ $tone ] ) . '" role="' . ( 'error' === $tone ? 'alert' : 'status' ) . '" data-tone="' . esc_attr( $tone ) . '">'
			. '<div class="flex min-w-0 flex-1 items-start gap-2">' . WPBun_AI_Builder_Ui::icon( $glyph, WPBun_AI_Builder_Ui::ICON_ALERT )
			. '<div class="min-w-0 flex-1"><p class="text-sm font-medium leading-5">' . esc_html( $title ) . '</p>'
			. '<p class="mt-0.5 break-words text-sm font-normal leading-5">' . $text_html . '</p></div></div>'
			. ( '' === $actions_html ? '' : '<div class="flex shrink-0 flex-wrap items-center gap-2">' . $actions_html . '</div>' ) . '</div>';

		return '<div' . WPBun_AI_Builder_Ui::attrs( $attrs ) . '>' . $box . '</div>';
	}

	/**
	 * On the plugin's own screens, only the plugin's notices show: WordPress's update nag and other plugins' notices
	 * are left out there (the owner's wish). Every other wp-admin screen keeps them all. Runs on in_admin_header,
	 * before the notices are printed.
	 */
	public static function quiet(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! self::ours( (string) $screen->id, (string) $screen->post_type ) ) {
			return;
		}
		global $wp_filter;
		foreach ( array( 'admin_notices', 'all_admin_notices', 'network_admin_notices', 'user_admin_notices' ) as $hook ) {
			if ( empty( $wp_filter[ $hook ] ) ) {
				continue;
			}
			foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $id => $callback ) {
					$owner = is_array( $callback['function'] ) ? $callback['function'][0] : $callback['function'];
					$owner = is_object( $owner ) ? get_class( $owner ) : (string) ( is_string( $owner ) ? $owner : '' );
					if ( 0 !== strpos( $owner, 'WPBun_AI_Builder_' ) ) {
						remove_action( $hook, $callback['function'], $priority );
					}
				}
			}
		}
	}

	/**
	 * Whether a screen is one of the plugin's own: its menu pages, Submissions and Popups.
	 *
	 * @param string $id        The screen's id.
	 * @param string $post_type The screen's post type, or ''.
	 */
	public static function ours( string $id, string $post_type ): bool {
		return false !== strpos( $id, 'wpbun-ai-builder' ) || in_array( $post_type, array( 'wpbun_message', 'wpbun_popup' ), true );
	}
}
