<?php
/**
 * Round 11, the site clone: the pictures of a page. Markup and styles never carry an address of the source: a
 * picture is written as a token (`https://wpbun-clone.invalid/<key>.<ext>`), and the token is swapped for the
 * address of this site's own copy once the file is imported (WPBun_AI_Builder_Clone_Media::place).
 *
 * A drawing that stood inline in the page (an icon) is kept only after WPBun_AI_Builder_Svg rebuilt it; one it
 * refuses is left out and counted.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The files one converted page names.
 */
final class WPBun_AI_Builder_Clone_Media_Book {

	const HOST = 'https://wpbun-clone.invalid/';

	/**
	 * The files, by key: key, kind, source, alt, and svg for a drawing.
	 *
	 * @var array<string, array>
	 */
	private $items = array();

	/**
	 * How many drawings the sanitiser refused.
	 *
	 * @var int
	 */
	public $refused = 0;

	/**
	 * The token of a picture of the source, by its address.
	 *
	 * @param string $url  The address.
	 * @param string $alt  Its alt text.
	 * @param string $kind `image` or `background`.
	 */
	public function picture( string $url, string $alt = '', string $kind = 'image' ): string {
		$key  = sha1( $url );
		$path = strtolower( (string) parse_url( $url, PHP_URL_PATH ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- A checked http(s) address; no WordPress here.
		$ext  = 1 === preg_match( '/\.(jpe?g|png|webp|avif|gif|svg)$/', $path, $m ) ? str_replace( 'jpeg', 'jpg', $m[1] ) : 'img';
		if ( ! isset( $this->items[ $key ] ) ) {
			$this->items[ $key ] = array(
				'key'    => $key,
				'kind'   => $kind,
				'source' => $url,
				'alt'    => $alt,
			);
		}
		if ( '' === $this->items[ $key ]['alt'] && '' !== $alt ) {
			$this->items[ $key ]['alt'] = $alt;
		}

		return self::HOST . $key . '.' . $ext;
	}

	/**
	 * The token of an inline drawing, or null when it is refused.
	 *
	 * @param string $svg The drawing.
	 * @return string|null
	 */
	public function drawing( string $svg ) {
		$clean = strlen( $svg ) <= WPBun_AI_Builder_Svg::MAX_IN ? WPBun_AI_Builder_Svg::clean( $svg ) : null;
		if ( ! is_string( $clean ) || '' === $clean ) {
			++$this->refused;

			return null;
		}
		$key = sha1( $clean );
		if ( ! isset( $this->items[ $key ] ) ) {
			$this->items[ $key ] = array(
				'key'    => $key,
				'kind'   => 'svg',
				'source' => '',
				'alt'    => '',
				'svg'    => $clean,
			);
		}

		return self::HOST . $key . '.svg';
	}

	/**
	 * A background value with its pictures as tokens.
	 *
	 * @param string $value The value.
	 */
	public function background( string $value ): string {
		return (string) preg_replace_callback(
			'#url\("(https?://[^"]+)"\)#',
			function ( array $m ): string {
				return 'url("' . $this->picture( $m[1], '', 'background' ) . '")';
			},
			$value
		);
	}

	/**
	 * @return array[] key, kind, source, alt, and svg for a drawing.
	 */
	public function items(): array {
		return array_values( $this->items );
	}
}
