<?php
/**
 * The home page shown small on the Overview (a sandboxed <iframe> of `?wpbun_preview=1`): in that frame the page is
 * drawn as a visitor sees it, without the admin bar, the plugin's popups or any script. Nothing is stored.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The page drawn for the Overview's preview frame.
 */
final class WPBun_AI_Builder_Preview_Frame {

	const PARAM = 'wpbun_preview';

	/**
	 * Add the hooks (the front end only).
	 */
	public static function boot(): void {
		if ( is_admin() || ! self::on() ) {
			return;
		}
		add_filter( 'show_admin_bar', '__return_false' );
		// The frame runs no script (sandbox without allow-scripts): the page is sent without its <script> tags, so
		// the browser has nothing to refuse and the Overview's console stays clean.
		add_action( 'template_redirect', array( __CLASS__, 'start' ), PHP_INT_MAX );
	}

	/**
	 * Start keeping the page, to send it without scripts.
	 */
	public static function start(): void {
		ob_start( array( __CLASS__, 'without_scripts' ) );
	}

	/**
	 * The page without its <script> elements and its module preloads.
	 *
	 * @param string $html The page.
	 */
	public static function without_scripts( string $html ): string {
		$out = preg_replace( array( '#<script\b[^>]*>.*?</script>#is', '#<link\b[^>]*\brel=["\']?modulepreload\b[^>]*>#i' ), '', $html );

		return is_string( $out ) ? $out : $html;
	}

	/**
	 * Whether this request is the Overview's preview frame.
	 */
	public static function on(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only: it leaves the admin bar and the popups out of the page.
		return isset( $_GET[ self::PARAM ] ) && '1' === $_GET[ self::PARAM ];
	}

	/**
	 * The address of the frame: the home page with the parameter.
	 *
	 * @param string $url The page's address.
	 */
	public static function url( string $url ): string {
		return add_query_arg( array( self::PARAM => '1' ), $url );
	}
}
