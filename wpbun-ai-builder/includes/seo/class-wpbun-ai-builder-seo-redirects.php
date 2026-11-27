<?php
/**
 * An address that changed: the old address of a live page is remembered, and a visitor or a search engine that
 * still has it is sent on to where the page went. WordPress does this itself for posts, not for pages.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Redirects from the old address of a page.
 */
final class WPBun_AI_Builder_Seo_Redirects {

	/**
	 * Old address => post id, for a page whose address changed (not autoloaded, capped).
	 */
	const OPTION = WPBun_AI_Builder_Options::SEO_REDIRECTS;

	const MAX = 200;

	/**
	 * The redirects kept: old path (no slashes at the ends, lower case) => post id.
	 *
	 * @return array
	 */
	public static function redirects(): array {
		$stored = get_option( self::OPTION, array() );
		$out    = array();
		foreach ( is_array( $stored ) ? $stored : array() as $path => $id ) {
			if ( is_string( $path ) && '' !== $path && (int) $id > 0 ) {
				$out[ $path ] = (int) $id;
			}
		}

		return $out;
	}

	/**
	 * The path of an address of this site, as the redirects key it.
	 *
	 * @param string $url An address or a path.
	 */
	public static function path_key( string $url ): string {
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		$home = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
		$path = trim( rawurldecode( $path ), '/' );
		if ( '' !== $home && 0 === strpos( $path . '/', $home . '/' ) ) {
			$path = trim( substr( $path, strlen( $home ) ), '/' );
		}

		return WPBun_AI_Builder_Text::lower( $path );
	}

	/**
	 * A live page was given another address (its own, or its parent's): the old one is remembered, so a visitor
	 * and a search engine that still have it are sent on. WordPress does this itself for posts, not for pages.
	 *
	 * @param mixed $post_id The post.
	 * @param mixed $after   The post as it is now.
	 * @param mixed $before  The post as it was.
	 */
	public static function moved( $post_id, $after, $before ): void {
		if ( ! $after instanceof WP_Post || ! $before instanceof WP_Post || 'publish' !== $before->post_status || 'publish' !== $after->post_status ) {
			return;
		}
		if ( ( $after->post_name === $before->post_name && $after->post_parent === $before->post_parent ) || ! in_array( $after->post_type, WPBun_AI_Builder_Seo_Fields::post_types(), true ) ) {
			return;
		}
		// WordPress sends an old address of a post on by itself (wp_old_slug_redirect); pages it does not.
		if ( ! is_post_type_hierarchical( $after->post_type ) ) {
			return;
		}
		$old_path = WPBun_AI_Builder_Text::lower( trim( ( $before->post_parent > 0 ? get_page_uri( $before->post_parent ) . '/' : '' ) . $before->post_name, '/' ) );
		$new_path = self::path_key( (string) get_permalink( $after ) );
		if ( '' === $old_path || $old_path === $new_path ) {
			return;
		}
		$moves = array( $old_path => (int) $post_id );
		// The pages under it moved with it.
		foreach ( get_pages( array( 'child_of' => (int) $post_id, 'post_type' => $after->post_type, 'post_status' => 'publish', 'number' => 50 ) ) as $child ) {
			$path = self::path_key( (string) get_permalink( $child ) );
			if ( 0 === strpos( $path, $new_path . '/' ) ) {
				$moves[ $old_path . substr( $path, strlen( $new_path ) ) ] = (int) $child->ID;
			}
		}
		$map = self::redirects();
		// The address a page has now is never a redirect, whoever had it before: no loop is possible.
		unset( $map[ $new_path ] );
		foreach ( $moves as $path => $id ) {
			unset( $map[ $path ] );
			$map[ $path ] = $id;
		}
		if ( count( $map ) > self::MAX ) {
			$map = array_slice( $map, -self::MAX, null, true );
		}
		update_option( self::OPTION, $map, false );
	}

	/**
	 * Where an old address leads now, or ''.
	 *
	 * @param string $path The path asked for.
	 */
	public static function redirect_target( string $path ): string {
		$key = self::path_key( $path );
		$map = self::redirects();
		if ( '' === $key || ! isset( $map[ $key ] ) ) {
			return '';
		}
		$post = get_post( $map[ $key ] );
		if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status ) {
			return '';
		}
		$target = (string) get_permalink( $post );

		// A page that is back at the old address needs no redirect.
		return '' === $target || self::path_key( $target ) === $key ? '' : $target;
	}

	/**
	 * On an address that is not found: send the visitor to where the page went (301).
	 */
	public static function redirect(): void {
		if ( ! WPBun_AI_Builder_Seo::active() ) {
			return;
		}
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		// The owner's own redirects win, also over a page that still exists at the old address.
		if ( '' !== $uri && array() !== WPBun_AI_Builder_Seo_Redirect_Rules::rules() && null !== WPBun_AI_Builder_Seo_Redirect_Rules::rule_for( $uri ) ) {
			WPBun_AI_Builder_Seo_Redirect_Rules::handle( $uri );
			return;
		}
		if ( ! is_404() ) {
			return;
		}
		$target = '' === $uri ? '' : self::redirect_target( $uri );
		if ( '' !== $target ) {
			wp_safe_redirect( $target, 301, 'WPBun AI Builder' );
			exit;
		}
		WPBun_AI_Builder_Seo_Redirect_Rules::handle( $uri );
	}
}
