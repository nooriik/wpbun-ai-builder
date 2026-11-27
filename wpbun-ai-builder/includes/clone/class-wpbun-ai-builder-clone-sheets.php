<?php
/**
 * Round 11, the site clone: the stylesheets of a page that is drawn in the owner's browser to be measured. A
 * stylesheet the page links is fetched here (guarded) and put into the page as text, so the browser asks for none
 * and the capture can read its rules. In that text every address is made whole; an `@import` is fetched and put in
 * its place, or dropped; a font file is asked through this site's own guarded file door, because a browser does not
 * load a font from another website without that website's leave; and nothing is left that could end the style
 * element or run code.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The stylesheets of one prepared page.
 */
final class WPBun_AI_Builder_Clone_Sheets {

	const SHEETS      = 40;
	const SHEET_BYTES = 2000000;
	const ALL_BYTES   = 8000000;
	const FONTS       = 60;

	/**
	 * Where a font file is asked for: this site's file door, ending in `&k=` (the key follows).
	 *
	 * @var string
	 */
	private $door;

	/**
	 * When the fetching has to be over.
	 *
	 * @var float
	 */
	private $until;

	/**
	 * Font files by key: the address at the source.
	 *
	 * @var array<string, string>
	 */
	public $fonts = array();

	/**
	 * Every other address the styles name (pictures).
	 *
	 * @var array<string, bool>
	 */
	public $addresses = array();

	/**
	 * How many stylesheets were fetched, how many could not be, and their bytes.
	 *
	 * @var array<string, int>
	 */
	public $stats = array(
		'sheets' => 0,
		'failed' => 0,
		'bytes'  => 0,
	);

	/**
	 * @param string $door    The address of the file door, ending in `&k=`.
	 * @param int    $seconds The most seconds spent fetching.
	 */
	public function __construct( string $door, int $seconds ) {
		$this->door  = $door;
		$this->until = microtime( true ) + $seconds;
	}

	/**
	 * A linked stylesheet as text, or '' when it could not be read.
	 *
	 * @param string $url   Its address.
	 * @param int    $depth How deep in `@import`s this is.
	 */
	public function linked( string $url, int $depth = 0 ): string {
		$left = (int) floor( $this->until - microtime( true ) );
		if ( $this->stats['sheets'] + $this->stats['failed'] >= self::SHEETS || $this->stats['bytes'] >= self::ALL_BYTES || $left < 1 ) {
			++$this->stats['failed'];

			return '';
		}
		$got = WPBun_AI_Builder_Clone_Fetch::get( $url, self::SHEET_BYTES, min( 10, $left ) );
		if ( is_wp_error( $got ) || ( '' !== $got['type'] && 'text/css' !== $got['type'] ) ) {
			++$this->stats['failed'];

			return '';
		}
		++$this->stats['sheets'];
		$this->stats['bytes'] += strlen( $got['body'] );

		return $this->text( $got['body'], $got['url'], $depth );
	}

	/**
	 * The text of a stylesheet as it is put into the page.
	 *
	 * @param string $css   The text.
	 * @param string $base  The address it came from (the page's, for a style element).
	 * @param int    $depth How deep in `@import`s this is.
	 */
	public function text( string $css, string $base, int $depth = 0 ): string {
		$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
		$css = (string) preg_replace( '/@charset[^;]*;/i', '', $css );
		$css = (string) preg_replace_callback(
			'/@import\s+(?:url\(\s*)?["\']?([^"\')\s;]+)["\']?\s*\)?([^;]*);/i',
			function ( array $m ) use ( $base, $depth ): string {
				$url   = WPBun_AI_Builder_Clone_Fetch::join( $base, $m[1] );
				$inner = '' !== $url && $depth < 2 ? $this->linked( $url, $depth + 1 ) : '';
				$media = trim( $m[2] );

				return '' === $inner ? '' : ( '' !== $media && 1 === preg_match( '/^[a-z0-9 ():,.-]+$/i', $media ) ? '@media ' . $media . '{' . $inner . '}' : $inner );
			},
			$css
		);
		// The font files first: they go through this site's door.
		$css = (string) preg_replace_callback(
			'/@font-face\s*\{[^}]*\}/i',
			function ( array $m ) use ( $base ): string {
				return $this->addresses( $m[0], $base, true );
			},
			$css
		);
		$css = $this->addresses( $css, $base, false );

		// Nothing that ends the style element, and none of the old ways to run code from a stylesheet.
		return (string) preg_replace( '/expression\s*\(|-moz-binding|behavior\s*:|javascript:/i', 'x', str_replace( '<', '\\3c ', $css ) );
	}

	/**
	 * Every `url()` of a piece of CSS as a whole address; in a font face, as an address of this site's file door.
	 *
	 * @param string $css   The piece.
	 * @param string $base  The address it is relative to.
	 * @param bool   $fonts Whether the piece is a font face.
	 */
	private function addresses( string $css, string $base, bool $fonts ): string {
		return (string) preg_replace_callback(
			'/url\(\s*(["\']?)([^"\')]*)\1\s*\)/i',
			function ( array $m ) use ( $base, $fonts ): string {
				$raw = trim( $m[2] );
				if ( 0 === stripos( $raw, 'data:' ) ) {
					return 1 === preg_match( '#^data:(image/(png|jpeg|gif|webp|avif|svg\+xml)|font/woff2?|application/(font-woff2?|x-font-woff))[;,]#i', $raw ) && false === strpos( $raw, '"' ) ? 'url("' . $raw . '")' : 'url("")';
				}
				if ( 0 === strpos( $raw, $this->door ) || 0 === strpos( $raw, '#' ) ) {
					return $m[0];
				}
				$url = WPBun_AI_Builder_Clone_Fetch::join( $base, $raw );
				if ( '' === $url || 1 === preg_match( '/["\'()\\\\<>\s]/', $url ) ) {
					return 'url("")';
				}
				if ( ! $fonts ) {
					$this->addresses[ $url ] = true;

					return 'url("' . $url . '")';
				}
				$key = sha1( $url );
				if ( ! isset( $this->fonts[ $key ] ) && count( $this->fonts ) >= self::FONTS ) {
					return 'url("")';
				}
				$this->fonts[ $key ] = $url;

				return 'url("' . $this->door . $key . '")';
			},
			$css
		);
	}
}
