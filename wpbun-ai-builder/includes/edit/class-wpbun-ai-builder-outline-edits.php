<?php
/**
 * The changes protocol 2 and the preview make to one block: other words in a text, another address on a button,
 * another picture in an image block. Each takes a parsed block and returns the changed one; nothing is stored here.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Changes to one block of an outline.
 */
final class WPBun_AI_Builder_Outline_Edits {

	/**
	 * A text the AI sent, made safe to store: only the formatting of INLINE stays, links only to safe addresses.
	 *
	 * @param string $text The text.
	 */
	public static function clean_text( string $text ): string {
		$text = (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text );
		$text = trim( (string) preg_replace( '/\s*\n\s*/', ' ', $text ) );
		$html = wp_kses( $text, WPBun_AI_Builder_Page_Outline::INLINE, array( 'http', 'https', 'mailto', 'tel' ) );

		// A lone < or > that is not one of the tags above is text, never markup.
		return (string) preg_replace_callback(
			'/<(?!\/?(?:em|strong|a|span)\b[^<>]*>|br\s*\/?>)|(?<![a-z"\/\s])>(?![^<]*<\/)/i',
			static function ( array $m ): string {
				return '<' === $m[0] ? '&lt;' : $m[0];
			},
			$html
		);
	}

	/**
	 * Change the words of a text block, and for a button optionally where it leads.
	 *
	 * @param array       $block A parsed block.
	 * @param string      $text  The new words (see clean_text).
	 * @param string|null $href  A new address for a button, or null to keep it.
	 * @return array|null The changed block, or null when this block has no words to change.
	 */
	public static function with_text( array $block, string $text, $href = null ) {
		$parts = WPBun_AI_Builder_Outline_Describe::text_parts( $block );
		if ( null === $parts ) {
			return null;
		}
		$clean = self::clean_text( $text );
		// Spans keep the styling of the spans they replace, in order; a span the old text had no match for goes.
		preg_match_all( '/<span\b[^>]*>/', $parts['text'], $styled );
		$n     = 0;
		$depth = array();
		$clean = (string) preg_replace_callback(
			'/<(\/?)span>/',
			static function ( array $m ) use ( $styled, &$n, &$depth ): string {
				if ( '' === $m[1] ) {
					$keep    = isset( $styled[0][ $n ] );
					$depth[] = $keep;

					return $keep ? $styled[0][ $n++ ] : '';
				}

				return array_pop( $depth ) ? '</span>' : '';
			},
			$clean
		);

		return self::with_html( $block, $clean, $href );
	}

	/**
	 * Put words that are already safe to store into a text block, inside the block's own tag, and for a button
	 * optionally change where it leads. The one place a text of a block is written: with_text() (the AI's words) and
	 * the inline edits of the preview (WPBun_AI_Builder_Edit_Inline) both end here.
	 *
	 * @param array       $block A parsed block.
	 * @param string      $html  The words, already made safe by the caller.
	 * @param string|null $href  A new address for a button, or null to keep it.
	 * @return array|null The changed block, or null when this block has no words to change.
	 */
	public static function with_html( array $block, string $html, $href = null ) {
		$parts = WPBun_AI_Builder_Outline_Describe::text_parts( $block );
		if ( null === $parts ) {
			return null;
		}
		$open = $parts['open'];
		if ( is_string( $href ) && 'core/button' === $block['blockName'] ) {
			$safe = esc_url( WPBun_AI_Builder_Content::safe_href( $href ) );
			$open = (string) preg_replace( '/(<a\b[^>]*\shref=")[^"]*(")/', '${1}' . str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), $safe ) . '${2}', $open, 1 );
		}
		$piece = $open . $html . $parts['close'];
		$block['innerContent'][ $parts['piece'] ] = $piece;
		$block['innerHTML']                        = implode( '', array_filter( $block['innerContent'], 'is_string' ) );

		return $block;
	}

	/**
	 * Show another picture of the media library in an image block.
	 *
	 * @param array       $block A parsed image block.
	 * @param int         $id    The attachment, or 0 to keep the picture.
	 * @param string      $url   Its address (with an id).
	 * @param string|null $alt   The description, or null to keep it.
	 * @return array|null The changed block.
	 */
	public static function with_image( array $block, int $id, string $url, $alt ) {
		if ( 'core/image' !== $block['blockName'] ) {
			return null;
		}
		foreach ( $block['innerContent'] as $i => $piece ) {
			if ( ! is_string( $piece ) || 1 !== preg_match( '/<img\b[^>]*>/', $piece, $m ) ) {
				continue;
			}
			$img = $m[0];
			if ( $id > 0 ) {
				$img = (string) preg_replace( '/\ssrc="[^"]*"/', ' src="' . esc_url( $url ) . '"', $img, 1 );
				$img = (string) preg_replace( '/\sclass="[^"]*"/', '', $img, 1 );
				$img = (string) preg_replace( '/\s*\/?>$/', ' class="wp-image-' . $id . '"/>', $img, 1 );
				$block['attrs']['id'] = $id;
			}
			if ( is_string( $alt ) ) {
				$img = 1 === preg_match( '/\salt="[^"]*"/', $img )
					? (string) preg_replace( '/\salt="[^"]*"/', ' alt="' . esc_attr( $alt ) . '"', $img, 1 )
					: (string) preg_replace( '/^<img\b/', '<img alt="' . esc_attr( $alt ) . '"', $img, 1 );
			}
			$block['innerContent'][ $i ] = str_replace( $m[0], $img, $piece );
			$block['innerHTML']          = implode( '', array_filter( $block['innerContent'], 'is_string' ) );

			return $block;
		}

		return null;
	}
}
