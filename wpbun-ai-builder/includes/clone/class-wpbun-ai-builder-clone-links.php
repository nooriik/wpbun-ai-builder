<?php
/**
 * Round 11, the site clone: links to pages that are not copied yet. A cloned page links to the true address of every
 * page the website has (`/services/roofing/`), whether that page is on this site or not. Until it is, the link
 * leads to the nearest page above it that exists (`/services/`, or the home page); the day the page is copied, the
 * same link leads to it, with nothing to change. This is done when a page is shown, on the blocks of a clone only.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Leads the links of a clone to pages that exist.
 */
final class WPBun_AI_Builder_Clone_Links {

	/**
	 * The paths of the pages of this site, once per request.
	 *
	 * @var array<string, bool>|null
	 */
	private static $pages = null;

	/**
	 * Add the hook.
	 */
	public static function boot(): void {
		add_filter( 'render_block', array( __CLASS__, 'render' ), 20, 2 );
	}

	/**
	 * The HTML of a clone's section or part, its links leading to pages that exist.
	 *
	 * @param mixed $html  The block's HTML.
	 * @param mixed $block The block.
	 * @return mixed
	 */
	public static function render( $html, $block ) {
		if ( ! is_string( $html ) || ! is_array( $block ) || 'core/group' !== ( $block['blockName'] ?? '' ) || false === strpos( (string) ( $block['attrs']['className'] ?? '' ), 'wpbun-clone' ) ) {
			return $html;
		}
		$open = self::open();
		if ( array() === $open ) {
			return $html;
		}

		return (string) preg_replace_callback(
			'#(<a\b[^>]*?\shref=")(/[a-z0-9/_-]*)((?:\#[^"]*)?")#i',
			static function ( array $m ) use ( $open ): string {
				$path = trim( $m[2], '/' );

				return isset( $open[ $path ] ) ? $m[1] . $open[ $path ] . '"' : $m[0];
			},
			$html
		);
	}

	/**
	 * The pages of the website that was read which are not on this site: path => the address to lead to instead.
	 *
	 * @return array<string, string>
	 */
	public static function open(): array {
		if ( null !== self::$pages ) {
			return self::$pages;
		}
		self::$pages = array();
		$state       = WPBun_AI_Builder_Clone_State::get();
		$plan        = empty( $state['built'] ) ? array( 'ready' => false ) : WPBun_AI_Builder_Clone_Queue::plan();
		if ( empty( $plan['ready'] ) || ( $plan['url'] ?? '' ) !== ( $state['url'] ?? null ) ) {
			return self::$pages;
		}
		$have = array( '' => true );
		foreach ( get_pages( array( 'post_status' => is_user_logged_in() ? array( 'publish', 'draft', 'private' ) : array( 'publish' ) ) ) as $page ) {
			$have[ (string) get_page_uri( $page ) ] = true;
		}
		foreach ( $plan['pages'] as $page ) {
			$path = (string) $page['path'];
			if ( isset( $have[ $path ] ) ) {
				continue;
			}
			$above = $path;
			while ( '' !== $above && ! isset( $have[ $above ] ) ) {
				$above = false === strpos( $above, '/' ) ? '' : (string) substr( $above, 0, (int) strrpos( $above, '/' ) );
			}
			self::$pages[ $path ] = '' === $above ? '/' : '/' . $above . '/';
		}

		return self::$pages;
	}
}
