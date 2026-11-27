<?php
/**
 * Round 11, the site clone: block markup as WordPress writes it, so that a page parses and serialises back to the
 * same bytes and the editor finds every block valid. Comments carry attributes the way core's
 * serialize_block_attributes() does; the words of a block are built from the snapshot's runs, never copied as HTML.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The writer of block comments and of the words between them.
 */
final class WPBun_AI_Builder_Clone_Markup {

	/**
	 * The attributes of a block comment.
	 *
	 * @param array $attrs The attributes.
	 */
	public static function attrs( array $attrs ): string {
		$json = (string) json_encode( $attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

		return str_replace( array( '--', '<', '>', '&', '\\"' ), array( '\\u002d\\u002d', '\\u003c', '\\u003e', '\\u0026', '\\u0022' ), $json );
	}

	/**
	 * The opening comment of a block, or the whole of a block that has no content.
	 *
	 * @param string $name  The block, without `core/`.
	 * @param array  $attrs Its attributes.
	 * @param bool   $void  Whether the block has no content.
	 */
	public static function open( string $name, array $attrs = array(), bool $void = false ): string {
		return '<!-- wp:' . $name . ( array() === $attrs ? '' : ' ' . self::attrs( $attrs ) ) . ( $void ? ' /' : ' ' ) . '-->';
	}

	/**
	 * The closing comment of a block.
	 *
	 * @param string $name The block.
	 */
	public static function close( string $name ): string {
		return '<!-- /wp:' . $name . ' -->';
	}

	/**
	 * A whole block with its own HTML between the comments.
	 *
	 * @param string $name  The block.
	 * @param array  $attrs Its attributes.
	 * @param string $html  Its HTML.
	 */
	public static function block( string $name, array $attrs, string $html ): string {
		return self::open( $name, $attrs ) . "\n" . $html . "\n" . self::close( $name );
	}

	/**
	 * Text for an attribute or between tags.
	 *
	 * @param string $text The text.
	 */
	public static function esc( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * The content of a `class` attribute: the names that are not empty.
	 *
	 * @param string ...$names The names.
	 */
	public static function classes( string ...$names ): string {
		return trim( implode( ' ', array_filter( $names, 'strlen' ) ) );
	}

	/**
	 * The words of a block: text, bold, italic, a colour, a size of its own, links, line breaks and small icons.
	 *
	 * @param array[]                           $runs  The pieces.
	 * @param WPBun_AI_Builder_Clone_Media_Book $media The page's pictures.
	 * @param callable                          $link  fn( string $href ): string, an address as written on the clone.
	 * @param string                            $href  A link around everything that has none of its own ('' for none).
	 */
	public static function words( array $runs, WPBun_AI_Builder_Clone_Media_Book $media, callable $link, string $href = '' ): string {
		$html = '';
		foreach ( $runs as $run ) {
			if ( ! empty( $run['br'] ) ) {
				$html .= '<br>';
				continue;
			}
			if ( isset( $run['svg'] ) || isset( $run['img'] ) ) {
				$src   = isset( $run['svg'] ) ? $media->drawing( (string) $run['svg'] ) : $media->picture( (string) $run['img'], (string) ( $run['alt'] ?? '' ) );
				$piece = null === $src ? '' : '<img class="wpc-icon" style="width:' . (int) $run['w'] . 'px" src="' . self::esc( $src ) . '" alt="' . self::esc( (string) ( $run['alt'] ?? '' ) ) . '"/>';
			} else {
				$piece = self::piece( $run );
			}
			$to    = isset( $run['href'] ) ? (string) $link( (string) $run['href'] ) : $href;
			$html .= '' !== $to && '' !== $piece ? '<a href="' . self::esc( $to ) . '">' . $piece . '</a>' : $piece;
		}

		// Neighbouring pieces with the same link become one link.
		do {
			$html = (string) preg_replace( '#<a href="([^"]*)">((?:(?!</a>).)*)</a><a href="\1">#s', '<a href="$1">$2', $html, -1, $count );
		} while ( $count > 0 );

		return $html;
	}

	/**
	 * One piece of words with its formatting.
	 *
	 * @param array $run The piece.
	 */
	private static function piece( array $run ): string {
		$piece = htmlspecialchars( (string) ( $run['t'] ?? '' ), ENT_NOQUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8' );
		if ( isset( $run['c'] ) ) {
			$piece = '<mark style="background-color:rgba(0, 0, 0, 0);color:' . self::esc( (string) $run['c'] ) . '" class="has-inline-color">' . $piece . '</mark>';
		}
		if ( isset( $run['z'] ) ) {
			$piece = '<span style="font-size:' . (float) $run['z'] . 'px">' . $piece . '</span>';
		}
		if ( ! empty( $run['u'] ) ) {
			$piece = '<span style="text-decoration:underline">' . $piece . '</span>';
		}
		if ( ! empty( $run['i'] ) ) {
			$piece = '<em>' . $piece . '</em>';
		}

		return ! empty( $run['b'] ) ? '<strong>' . $piece . '</strong>' : $piece;
	}

	/**
	 * The plain words of runs, for a summary, a label or a title.
	 *
	 * @param array[] $runs The pieces.
	 */
	public static function plain( array $runs ): string {
		$text = '';
		foreach ( $runs as $run ) {
			$text .= ! empty( $run['br'] ) ? ' ' : (string) ( $run['t'] ?? '' );
		}

		return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	}
}
