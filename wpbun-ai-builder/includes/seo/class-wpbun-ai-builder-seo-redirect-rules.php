<?php
/**
 * The owner's own redirects and the log of addresses not found.
 *
 *   rules (option SEO_RULES)  from path => { to, code (301, 302, 410), regex }: kept whole, so undo_change takes a
 *                             change back. The automatic memory of moved pages (WPBun_AI_Builder_Seo_Redirects) stays.
 *   hits  (option SEO_HITS)   from path => { n, last }: how often a rule was used, apart, so a visit is no change.
 *   404   (option SEO_404)    path => { n, last, from }: the referring site's host only. No address of a visitor.
 *
 * A rule never points at itself, never at the start of another rule (no chain) and never makes a loop. A regex rule
 * is off unless asked for, and is checked before it is kept.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Redirects and 404s.
 */
final class WPBun_AI_Builder_Seo_Redirect_Rules {

	const MAX = 300;

	const LOG_MAX = 200;

	/**
	 * The rules kept.
	 *
	 * @return array from => rule.
	 */
	public static function rules(): array {
		$stored = get_option( WPBun_AI_Builder_Options::SEO_RULES, array() );

		return is_array( $stored ) ? $stored : array();
	}

	/**
	 * A path as the rules key it: the path only, lower case, no slashes at the ends.
	 *
	 * @param string $url An address or a path.
	 */
	public static function key( string $url ): string {
		return WPBun_AI_Builder_Seo_Redirects::path_key( $url );
	}

	/**
	 * The rules with one added, changed or removed, checked.
	 *
	 * @param string $from  The old path (or a pattern when regex).
	 * @param string $to    The new address, '' with 410 or to remove.
	 * @param int    $code  301, 302, 410, or 0 to remove.
	 * @param bool   $regex Whether `from` is a pattern.
	 * @return array|WP_Error The new rules.
	 */
	public static function with( string $from, string $to, int $code, bool $regex ) {
		$rules = self::rules();
		$key   = $regex ? trim( $from ) : self::key( $from );
		if ( '' === $key ) {
			return self::bad( 'from is the old address or its path, like /old-services/. The home page cannot be redirected.' );
		}
		if ( 0 === $code ) {
			if ( ! isset( $rules[ $key ] ) ) {
				return self::bad( 'There is no redirect from ' . $key . '. list_redirects shows them.' );
			}
			unset( $rules[ $key ] );
			return $rules;
		}
		if ( ! in_array( $code, array( 301, 302, 410 ), true ) ) {
			return self::bad( 'code is 301 (moved for good), 302 (for a while) or 410 (gone, no new address).' );
		}
		if ( $regex && ( strlen( $key ) > 200 || false === self::test( $key, '' ) ) ) {
			return self::bad( 'from is not a pattern that works. Keep regex off and give a plain path unless a pattern is really needed.' );
		}
		$target = 410 === $code ? '' : self::target( $to );
		if ( is_wp_error( $target ) ) {
			return $target;
		}
		$problem = 410 === $code ? '' : self::loop( $key, $target, $rules, $regex );
		if ( '' !== $problem ) {
			return self::bad( $problem );
		}
		if ( ! isset( $rules[ $key ] ) && count( $rules ) >= self::MAX ) {
			return self::bad( 'There are ' . self::MAX . ' redirects already. Remove old ones first.' );
		}
		$rules[ $key ] = array(
			'to'    => $target,
			'code'  => $code,
			'regex' => $regex,
		);

		return $rules;
	}

	/**
	 * A refusal.
	 *
	 * @param string $message What to do.
	 */
	private static function bad( string $message ): WP_Error {
		return new WP_Error( 'wpbun_bad_redirect', $message . ' Nothing was changed.', array( 'status' => 400 ) );
	}

	/**
	 * The new address: a path of this site, or a full https address.
	 *
	 * @param string $to What was sent.
	 * @return string|WP_Error
	 */
	private static function target( string $to ) {
		$to = trim( $to );
		if ( 1 === preg_match( '#^/[^\s]*$#', $to ) ) {
			return $to;
		}
		$url = esc_url_raw( $to, array( 'https', 'http' ) );
		if ( '' === $url || 1 !== preg_match( '#^https?://[^\s/]+#i', $url ) ) {
			return self::bad( 'to is a path of this site (like /services/) or a full address starting with https://.' );
		}

		return $url;
	}

	/**
	 * What is wrong with a rule: it points at itself, at another rule's start (a chain) or back (a loop).
	 *
	 * @param string $key    The rule's start.
	 * @param string $target Its address.
	 * @param array  $rules  The other rules.
	 * @param bool   $regex  Whether the start is a pattern.
	 */
	private static function loop( string $key, string $target, array $rules, bool $regex ): string {
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		$host = (string) wp_parse_url( $target, PHP_URL_HOST );
		if ( '' !== $host && strtolower( $host ) !== strtolower( $home ) ) {
			return '';
		}
		$to = self::key( $target );
		if ( ! $regex && $to === $key ) {
			return 'The redirect points at its own address.';
		}
		if ( $regex && '' !== $to && 1 === self::test( $key, $to ) ) {
			return 'The new address matches the pattern itself, so visitors would go round in a loop.';
		}
		if ( isset( $rules[ $to ] ) && 410 !== (int) $rules[ $to ]['code'] ) {
			return 'The new address /' . $to . ' is itself redirected to ' . $rules[ $to ]['to'] . '. Point straight at the last address instead, so there is no chain.';
		}
		foreach ( $rules as $from => $rule ) {
			if ( empty( $rule['regex'] ) && '' !== (string) $rule['to'] && self::key( (string) $rule['to'] ) === $key && $from === $to ) {
				return 'That would make a loop with the redirect from /' . $from . '.';
			}
		}

		return '';
	}

	/**
	 * An owner's pattern on a path: 1, 0, or false when the pattern does not work (no warning is shown).
	 *
	 * @param string $pattern The pattern, without delimiters.
	 * @param string $path    The path.
	 * @return int|false
	 */
	private static function test( string $pattern, string $path ) {
		set_error_handler( static fn() => true ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- A broken pattern only says no.
		$found = preg_match( '#' . str_replace( '#', '\\#', $pattern ) . '#i', $path );
		restore_error_handler();

		return $found;
	}

	/**
	 * The rule for a path, or null.
	 *
	 * @param string $path The path asked for.
	 * @return array|null The rule with its `from`.
	 */
	public static function rule_for( string $path ) {
		$key   = self::key( $path );
		$rules = self::rules();
		if ( '' !== $key && isset( $rules[ $key ] ) && empty( $rules[ $key ]['regex'] ) ) {
			return array( 'from' => $key ) + $rules[ $key ];
		}
		foreach ( $rules as $from => $rule ) {
			if ( ! empty( $rule['regex'] ) && '' !== $key && 1 === self::test( (string) $from, $key ) ) {
				return array( 'from' => (string) $from ) + $rule;
			}
		}

		return null;
	}

	/**
	 * On an address not found: follow the owner's rule, else log the address.
	 *
	 * @param string $uri The address asked for.
	 */
	public static function handle( string $uri ): void {
		$rule = self::rule_for( $uri );
		if ( null === $rule ) {
			self::log( $uri );
			return;
		}
		self::count( WPBun_AI_Builder_Options::SEO_HITS, (string) $rule['from'], array(), self::MAX );
		if ( 410 === (int) $rule['code'] ) {
			status_header( 410 );
			nocache_headers();
			return;
		}
		$to = 0 === strpos( (string) $rule['to'], '/' ) ? home_url( (string) $rule['to'] ) : (string) $rule['to'];
		wp_redirect( $to, (int) $rule['code'], 'WPBun AI Builder' ); // phpcs:ignore WordPress.Security.SafeRedirect -- The owner's own redirect, which may lead to another site.
		exit;
	}

	/**
	 * Count an address not found, with the host of the site the visitor came from.
	 *
	 * @param string $uri The address.
	 */
	private static function log( string $uri ): void {
		$key = self::key( $uri );
		if ( '' === $key || 1 === preg_match( '#(^|/)(wp-|xmlrpc|\.env|\.git)|\.(php|asp|sql|bak)$#i', $key ) ) {
			return;
		}
		$ref  = isset( $_SERVER['HTTP_REFERER'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ), PHP_URL_HOST ) : '';
		$self = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		self::count( WPBun_AI_Builder_Options::SEO_404, substr( $key, 0, 200 ), array( 'from' => strtolower( $ref ) === strtolower( $self ) ? 'this site' : substr( $ref, 0, 100 ) ), self::LOG_MAX );
	}

	/**
	 * Add one to a count kept in an option.
	 *
	 * @param string $option The option.
	 * @param string $key    What is counted.
	 * @param array  $more   What else to keep with it.
	 * @param int    $most   How many to keep.
	 */
	private static function count( string $option, string $key, array $more, int $most ): void {
		$all = get_option( $option, array() );
		$all = is_array( $all ) ? $all : array();
		$now = (array) ( $all[ $key ] ?? array( 'n' => 0 ) );
		unset( $all[ $key ] );
		$all[ $key ] = array_merge( $now, array_filter( $more ), array( 'n' => (int) ( $now['n'] ?? 0 ) + 1, 'last' => gmdate( 'Y-m-d H:i' ) ) );
		if ( count( $all ) > $most ) {
			$all = array_slice( $all, -$most, null, true );
		}
		update_option( $option, $all, false );
	}

	/**
	 * A picture's own page (an attachment page) goes to the page it is on, or to the file, unless the owner keeps them.
	 */
	public static function attachment(): void {
		if ( ! is_attachment() || ! WPBun_AI_Builder_Seo::active() || 'keep' === ( WPBun_AI_Builder_Seo_Settings::settings()['attachments'] ?? 'redirect' ) ) {
			return;
		}
		$post   = get_queried_object();
		$parent = $post instanceof WP_Post && $post->post_parent > 0 ? get_post( $post->post_parent ) : null;
		$to     = $parent instanceof WP_Post && 'publish' === $parent->post_status ? (string) get_permalink( $parent ) : (string) wp_get_attachment_url( $post instanceof WP_Post ? $post->ID : 0 );
		if ( '' !== $to ) {
			wp_safe_redirect( $to, 301, 'WPBun AI Builder' );
			exit;
		}
	}

	/**
	 * The redirects and the log, for list_redirects and get_seo.
	 */
	public static function view(): array {
		$hits = (array) get_option( WPBun_AI_Builder_Options::SEO_HITS, array() );
		$out  = array();
		foreach ( self::rules() as $from => $rule ) {
			$out[] = array(
				'from'  => $rule['regex'] ? (string) $from : '/' . $from,
				'to'    => (string) $rule['to'],
				'code'  => (int) $rule['code'],
				'regex' => (bool) $rule['regex'],
				'hits'  => (int) ( $hits[ $from ]['n'] ?? 0 ),
				'last'  => (string) ( $hits[ $from ]['last'] ?? '' ),
			);
		}
		$log = (array) get_option( WPBun_AI_Builder_Options::SEO_404, array() );
		uasort( $log, static fn( $a, $b ) => (int) ( $b['n'] ?? 0 ) <=> (int) ( $a['n'] ?? 0 ) );
		$missing = array();
		foreach ( array_slice( $log, 0, 50, true ) as $path => $row ) {
			$missing[] = array( 'address' => '/' . $path, 'count' => (int) ( $row['n'] ?? 0 ), 'last_seen' => (string) ( $row['last'] ?? '' ), 'from' => (string) ( $row['from'] ?? '' ) );
		}
		$moved = array();
		foreach ( WPBun_AI_Builder_Seo_Redirects::redirects() as $path => $id ) {
			$moved[] = array( 'from' => '/' . $path, 'page' => $id );
		}

		return array( 'redirects' => $out, 'not_found' => $missing, 'moved_pages' => array_slice( $moved, -50 ) );
	}
}
