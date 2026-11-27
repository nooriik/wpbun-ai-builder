<?php
/**
 * Block markup as text: write the comment of a block, check that markup is well formed, and change the words of one
 * block found by its key.
 *
 * Pure PHP on purpose. The checks run in WPBun's own tests without WordPress, and inside WordPress they run before
 * anything is saved, so a page is never written with markup the editor cannot open.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Block markup helpers.
 */
final class WPBun_AI_Builder_Blocks {

	/**
	 * One block comment: `<!-- wp:name {json} -->`, its closing form, or the self-closing form.
	 */
	const COMMENT = '/<!--\s+(\/)?wp:([a-z][a-z0-9_-]*\/)?([a-z][a-z0-9_-]*)\s+(\{.*?\}\s+)?(\/)?-->/s';

	/**
	 * Blocks whose words update_block_text may change, with the number of wrapping tags around the words.
	 */
	const TEXT_BLOCKS = array(
		'heading'   => 1,
		'paragraph' => 1,
		'list-item' => 1,
		'button'    => 2,
	);

	/**
	 * Elements that never have a closing tag.
	 */
	const VOID_TAGS = array( 'img', 'br', 'hr', 'input', 'source', 'wbr', 'col', 'embed', 'area', 'track', 'meta', 'link' );

	/**
	 * The attributes of a block as WordPress writes them inside a comment: JSON with the characters that could end
	 * the comment or confuse HTML written as unicode escapes (the same list as core's serialize_block_attributes).
	 *
	 * @param array $attrs Block attributes.
	 */
	public static function attrs( array $attrs ): string {
		$json = json_encode( $attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		if ( false === $json ) {
			return '{}';
		}
		$json = preg_replace( '/--/', '\\u002d\\u002d', $json );
		$json = preg_replace( '/</', '\\u003c', $json );
		$json = preg_replace( '/>/', '\\u003e', $json );
		$json = preg_replace( '/&/', '\\u0026', $json );
		// A quote inside a string is already written as \"; core turns it into ".
		$json = preg_replace( '/\\\\"/', '\\u0022', $json );

		return (string) $json;
	}

	/**
	 * The opening comment of a block.
	 *
	 * @param string $name  Block name without `core/`, for example `group`.
	 * @param array  $attrs Block attributes.
	 * @param bool   $void  True for a block with no content (`<!-- wp:site-title /-->`).
	 */
	public static function open( string $name, array $attrs = array(), bool $void = false ): string {
		return '<!-- wp:' . $name . ( array() === $attrs ? '' : ' ' . self::attrs( $attrs ) ) . ( $void ? ' /' : ' ' ) . '-->';
	}

	/**
	 * The closing comment of a block.
	 *
	 * @param string $name Block name.
	 */
	public static function close( string $name ): string {
		return '<!-- /wp:' . $name . ' -->';
	}

	/**
	 * Check a piece of block markup.
	 *
	 * Looks for: an opening comment without its closing one (and the other way round), attributes that are not a
	 * JSON object, HTML tags that do not pair up, and blocks this plugin never writes (`html`, `shortcode`, `freeform`).
	 *
	 * @param string $markup Block markup.
	 * @return array `errors`: list of sentences (empty when the markup is fine). `blocks`: name, attrs, depth of each block. `keys`: every text key found.
	 */
	public static function check( string $markup ): array {
		$errors = array();
		$blocks = array();
		$keys   = array();
		$stack  = array();

		if ( false === preg_match_all( self::COMMENT, $markup, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
			return array(
				'errors' => array( 'The markup could not be read.' ),
				'blocks' => array(),
				'keys'   => array(),
			);
		}

		foreach ( $found as $m ) {
			$closing = '/' === ( $m[1][0] ?? '' );
			$name    = ( $m[2][0] ?? '' ) . $m[3][0];
			$json    = isset( $m[4] ) ? trim( (string) $m[4][0] ) : '';
			$void    = isset( $m[5] ) && '/' === $m[5][0];

			if ( $closing ) {
				$open = array_pop( $stack );
				if ( null === $open ) {
					$errors[] = 'A closing ' . $name . ' has no opening comment.';
				} elseif ( $open !== $name ) {
					$errors[] = 'A ' . $open . ' block is closed as ' . $name . '.';
				}
				continue;
			}

			$attrs = self::comment_attrs( $name, $json, $errors );
			if ( isset( $attrs['metadata']['wpbun'] ) && is_string( $attrs['metadata']['wpbun'] ) ) {
				$keys[] = $attrs['metadata']['wpbun'];
			}

			$blocks[] = array(
				'name'  => $name,
				'attrs' => $attrs,
				'depth' => count( $stack ),
			);
			if ( ! $void ) {
				$stack[] = $name;
			}
		}

		foreach ( array_reverse( $stack ) as $open ) {
			$errors[] = 'A ' . $open . ' block is never closed.';
		}

		// A comment that looks like a block but did not match the pattern above is a typo.
		if ( preg_match_all( '/<!--\s*\/?wp:/', $markup ) !== count( $found ) ) {
			$errors[] = 'A block comment is not written correctly.';
		}

		return array(
			'errors' => array_merge( $errors, self::html_errors( (string) preg_replace( '/<!--.*?-->/s', '', $markup ) ) ),
			'blocks' => $blocks,
			'keys'   => $keys,
		);
	}

	/**
	 * The attributes of one opening block comment, with what is wrong with the block added to the errors: attributes
	 * that are not a JSON object, a block this plugin never writes.
	 *
	 * @param string   $name   The block's name.
	 * @param string   $json   The JSON of the comment, or ''.
	 * @param string[] $errors By reference: the sentences so far.
	 * @return array The attributes; empty when there are none or they could not be read.
	 */
	private static function comment_attrs( string $name, string $json, array &$errors ): array {
		$attrs = array();
		if ( '' !== $json ) {
			$attrs = json_decode( $json, true );
			if ( ! is_array( $attrs ) || ( array() !== $attrs && array_keys( $attrs ) === range( 0, count( $attrs ) - 1 ) ) ) {
				$errors[] = 'The attributes of a ' . $name . ' block are not a JSON object.';
				$attrs    = array();
			}
		}
		if ( in_array( $name, array( 'html', 'shortcode', 'freeform', 'core/html', 'core/shortcode', 'core/freeform' ), true ) ) {
			$errors[] = 'A ' . $name . ' block is not allowed in a design.';
		}

		return $attrs;
	}

	/**
	 * Tags that do not pair up in a piece of HTML.
	 *
	 * @param string $html HTML without comments.
	 * @return string[]
	 */
	private static function html_errors( string $html ): array {
		$errors = array();
		$stack  = array();
		if ( ! preg_match_all( '/<(\/)?([a-zA-Z][a-zA-Z0-9]*)\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>/', $html, $tags, PREG_SET_ORDER ) ) {
			return $errors;
		}
		foreach ( $tags as $tag ) {
			$name = strtolower( $tag[2] );
			if ( in_array( $name, self::VOID_TAGS, true ) || '/' === substr( rtrim( $tag[3] ), -1 ) ) {
				continue;
			}
			if ( '/' !== $tag[1] ) {
				$stack[] = $name;
				continue;
			}
			$open = array_pop( $stack );
			if ( $open !== $name ) {
				$errors[] = null === $open ? 'A closing </' . $name . '> has no opening tag.' : 'A <' . $open . '> is closed as </' . $name . '>.';
			}
		}
		foreach ( $stack as $open ) {
			$errors[] = 'A <' . $open . '> tag is never closed.';
		}

		return $errors;
	}

	/**
	 * Change the words of the block that carries a key (`metadata.wpbun` in its attributes).
	 *
	 * Only headings, paragraphs, list items and buttons carry a key. The tags around the words stay as they are; a
	 * heading whose words are one link keeps the link.
	 *
	 * @param string $markup The page's block markup.
	 * @param string $key    The key, for example `home.hero.title`.
	 * @param string $html   The new words, already escaped for HTML.
	 * @return array `markup`: the new markup. `count`: how many blocks were changed.
	 */
	public static function replace_text( string $markup, string $key, string $html ): array {
		$count  = 0;
		$out    = '';
		$offset = 0;

		preg_match_all( self::COMMENT, $markup, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
		$total = count( $found );
		for ( $i = 0; $i < $total; $i++ ) {
			$m    = $found[ $i ];
			$name = ( $m[2][0] ?? '' ) . $m[3][0];
			$name = 0 === strpos( $name, 'core/' ) ? substr( $name, 5 ) : $name;
			if ( '/' === ( $m[1][0] ?? '' ) || ! isset( self::TEXT_BLOCKS[ $name ] ) || ( isset( $m[5] ) && '/' === $m[5][0] ) ) {
				continue;
			}
			$attrs = isset( $m[4] ) ? json_decode( trim( (string) $m[4][0] ), true ) : null;
			if ( ! is_array( $attrs ) || ( $attrs['metadata']['wpbun'] ?? null ) !== $key ) {
				continue;
			}
			// These blocks hold no other block, so the next comment is their own closing one.
			$next = $found[ $i + 1 ] ?? null;
			if ( null === $next || '/' !== ( $next[1][0] ?? '' ) ) {
				continue;
			}
			$start = $m[0][1] + strlen( $m[0][0] );
			$inner = substr( $markup, $start, $next[0][1] - $start );
			$tags  = self::TEXT_BLOCKS[ $name ];
			if ( 1 !== preg_match( '/^(\s*(?:<[a-zA-Z][^>]*>\s*){' . $tags . '})(.*?)((?:\s*<\/[a-zA-Z][a-zA-Z0-9]*>){' . $tags . '}\s*)$/s', $inner, $parts ) ) {
				continue;
			}
			// Words that are one link: keep the link, change what it says.
			$words = $html;
			if ( 1 === preg_match( '/^(<a\b[^>]*>)(?:(?!<\/a>).)*(<\/a>)$/s', trim( $parts[2] ), $link ) ) {
				$words = $link[1] . $html . $link[2];
			}
			$out   .= substr( $markup, $offset, $start - $offset ) . $parts[1] . $words . $parts[3];
			$offset = $next[0][1];
			++$count;
		}

		return array(
			'markup' => $out . substr( $markup, $offset ),
			'count'  => $count,
		);
	}
}
