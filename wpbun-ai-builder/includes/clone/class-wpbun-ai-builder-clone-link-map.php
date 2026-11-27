<?php
/**
 * Round 11, the site clone: where a link of the source points on the clone. A page of the source that the plan
 * knows keeps its own address, whether it is cloned yet or not: a link to a page that is not here yet is led to
 * the nearest page above it that is, when the page is shown (WPBun_AI_Builder_Clone_Links), and to the page itself
 * from the moment it is cloned. A page the plan does not know points to the nearest known page above it, and
 * failing that to the home page: never to the source. Other websites, mail and phone links stay as they are.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The links of a clone.
 */
final class WPBun_AI_Builder_Clone_Link_Map {

	/**
	 * The source's host, without `www.`.
	 *
	 * @var string
	 */
	private $host;

	/**
	 * The source's path (no slash at the end) => the clone's path.
	 *
	 * @var array<string, string>
	 */
	private $pages = array();

	/**
	 * @param string   $source The source's root address.
	 * @param string[] $paths  The source paths the clone knows, '/' for the home page.
	 */
	public function __construct( string $source, array $paths ) {
		$this->host = self::host( $source );
		foreach ( $paths as $path ) {
			$key                 = self::key( (string) $path );
			$this->pages[ $key ] = '' === $key ? '/' : $key . '/';
		}
	}

	/**
	 * A link of the source as it is written on the clone.
	 *
	 * @param string $href The link.
	 */
	public function to( string $href ): string {
		if ( '' === $href || 1 === preg_match( '/^(mailto:|tel:|#)/i', $href ) ) {
			return $href;
		}
		$parts = parse_url( $href ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- A checked address; no WordPress here.
		if ( ! is_array( $parts ) || self::host( $href ) !== $this->host ) {
			return $href;
		}
		$fragment = isset( $parts['fragment'] ) && 1 === preg_match( '/^[A-Za-z][\w-]{0,60}$/', $parts['fragment'] ) ? '#' . $parts['fragment'] : '';
		$key      = self::key( (string) ( $parts['path'] ?? '/' ) );
		while ( '' !== $key && ! isset( $this->pages[ $key ] ) ) {
			$key      = (string) substr( $key, 0, (int) strrpos( $key, '/' ) );
			$fragment = '';
		}

		return ( $this->pages[ $key ] ?? '/' ) . $fragment;
	}

	/**
	 * Whether an address is a page of the source itself.
	 *
	 * @param string $href The address.
	 */
	public function inside( string $href ): bool {
		return 1 === preg_match( '#^https?://#i', $href ) && self::host( $href ) === $this->host;
	}

	/**
	 * A path as the map keys it: lower case, one slash in front, none at the end, no `index.html`.
	 *
	 * @param string $path The path.
	 */
	public static function key( string $path ): string {
		$path = '/' . trim( strtolower( (string) preg_replace( '#/+#', '/', $path ) ), '/' );
		$path = (string) preg_replace( '#/index\.(html?|php)$#', '', $path );

		return rtrim( (string) preg_replace( '#\.(html?|php)$#', '', $path ), '/' );
	}

	/**
	 * The host of an address, without `www.`.
	 *
	 * @param string $url The address.
	 */
	public static function host( string $url ): string {
		return (string) preg_replace( '/^www\./', '', strtolower( (string) parse_url( $url, PHP_URL_HOST ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url
	}
}
