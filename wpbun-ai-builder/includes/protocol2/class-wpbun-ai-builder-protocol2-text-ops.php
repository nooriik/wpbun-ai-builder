<?php
/**
 * The instructions of protocol 2 that change one block: its words, its picture, or the block itself taken out.
 *
 *   update_block_text   the words of a heading, text, button, list item or question; for a button also its link
 *   set_image           another picture of the media library, or only its description
 *   remove_block        one block out of a section
 *
 * Each works on the working copy of the page (WPBun_AI_Builder_Protocol2_Workspace) and says what it did in one
 * line for the list of changes.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * One block.
 */
final class WPBun_AI_Builder_Protocol2_Text_Ops {

	/**
	 * A text cut short for the list of changes.
	 *
	 * @param string $text The text.
	 * @param int    $from Where to start, in characters (the words before it are left out).
	 */
	public static function short( string $text, int $from = 0 ): string {
		$text = self::one_line( $text );
		$mb   = function_exists( 'mb_strlen' );
		$len  = $mb ? mb_strlen( $text ) : strlen( $text );
		if ( $len <= 60 ) {
			return $text;
		}
		$from = max( 0, min( $from, $len - 56 ) );
		$cut  = $mb ? mb_substr( $text, $from, 56 ) : substr( $text, $from, 56 );

		return ( $from > 0 ? '…' : '' ) . trim( $cut ) . ( $from + 56 < $len ? '…' : '' );
	}

	/**
	 * The words of a piece of markup on one line: tags out, white space folded.
	 *
	 * @param string $text The markup.
	 */
	private static function one_line( string $text ): string {
		return trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) preg_replace( '/<[^>]+>/', ' ', $text ) ) ) );
	}

	/**
	 * The sentence for a text that changed: the old and the new words, cut around the place where they differ.
	 *
	 * @param string $kind   The kind of text ("heading 2", "button").
	 * @param string $before The old words.
	 * @param string $after  The new words.
	 */
	public static function text_change( string $kind, string $before, string $after ): string {
		$kind  = ucfirst( (string) preg_replace( '/ \d$/', '', $kind ) );
		$old   = self::short( $before, 0 );
		$plain = array( self::short( $before, 0 ), self::short( $after, 0 ) );
		// Long texts: start a few words before the first difference, so the change is in view.
		$a    = self::one_line( $before );
		$b    = self::one_line( $after );
		$same = 0;
		$max  = min( strlen( $a ), strlen( $b ) );
		while ( $same < $max && $a[ $same ] === $b[ $same ] ) {
			++$same;
		}
		if ( $a === $b ) {
			/* translators: 1: kind of text, 2: its words. */
			return sprintf( __( '%1$s "%2$s": its link was changed', 'wpbun-ai-builder' ), $kind, $old );
		}
		// Count in characters, not bytes, and back up to the start of a word.
		$from  = function_exists( 'mb_strlen' ) ? mb_strlen( (string) mb_strcut( $a, 0, $same ) ) : $same;
		$from  = max( 0, $from - 24 );
		$space = $from > 0 ? strrpos( substr( $a, 0, $from ), ' ' ) : false;
		$from  = false === $space ? 0 : ( function_exists( 'mb_strlen' ) ? mb_strlen( substr( $a, 0, $space + 1 ) ) : $space + 1 );
		if ( $plain[0] !== $plain[1] ) {
			$from = 0;
		}

		/* translators: 1: kind of text ("Heading", "Button"), 2: old words, 3: new words. */
		return sprintf( __( '%1$s: "%2$s" is now "%3$s"', 'wpbun-ai-builder' ), $kind, self::short( $before, $from ), self::short( $after, $from ) );
	}

	/**
	 * Change the words of one heading, text, button, list item or question; for a button also where it leads.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function update_block_text( array $in, string $id, bool $dry ) {
		if ( ! is_string( $in['text'] ?? null ) || strlen( $in['text'] ) > WPBun_AI_Builder_Protocol2::MAX_TEXT || ( isset( $in['href'] ) && ! is_string( $in['href'] ) ) ) {
			return new WP_Error( 'wpbun_bad_text', 'text is a string of at most 5,000 bytes; href a string.' );
		}
		$slot = WPBun_AI_Builder_Protocol2_Workspace::open( $in );
		if ( is_wp_error( $slot ) ) {
			return $slot;
		}
		$found = WPBun_AI_Builder_Protocol2_Locator::locate( $slot, $in['key'] ?? null );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		$outline = WPBun_AI_Builder_Protocol2_Above::outline();
		$block   = $outline::at( $found['blocks'], $found['where']['path'] );
		$before  = $outline::describe( $block );
		$changed = '' === trim( $in['text'] ) ? null : $outline::with_text( $block, $in['text'], $in['href'] ?? null );
		if ( null === $changed || null === $before || ! isset( $before['text'] ) ) {
			return new WP_Error( 'wpbun_not_text', __( 'That part of the page has no words to change, or the new text was empty. To take something away, remove it instead.', 'wpbun-ai-builder' ) );
		}
		$kept = WPBun_AI_Builder_Protocol2_Workspace::keep( $slot, serialize_blocks( $outline::put( $found['blocks'], $found['where']['path'], $changed ) ) );
		if ( is_wp_error( $kept ) ) {
			return $kept;
		}
		$after = $outline::describe( $changed );
		$same  = $after === $before;

		return array(
			'changed' => ! $same && ! $dry,
			'key'     => $in['key'],
			'change'  => self::text_change( (string) $before['kind'], (string) $before['text'], (string) $after['text'] ),
		);
	}

	/**
	 * Show another picture of the media library in an image, or change only its description.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function set_image( array $in, string $id, bool $dry ) {
		$image = isset( $in['image'] ) && is_array( $in['image'] ) && is_int( $in['image']['attachment_id'] ?? null ) ? $in['image']['attachment_id'] : 0;
		$alt   = isset( $in['alt'] ) && is_string( $in['alt'] ) ? sanitize_text_field( $in['alt'] ) : null;
		if ( ( isset( $in['image'] ) && $image < 1 ) || ( 0 === $image && null === $alt ) ) {
			return new WP_Error( 'wpbun_bad_image', 'image is { "attachment_id": <number> }; without it, alt changes only the description.' );
		}
		if ( $image > 0 && ! wp_attachment_is_image( $image ) ) {
			return new WP_Error( 'wpbun_bad_image', __( 'That picture is not in the media library of this site.', 'wpbun-ai-builder' ) );
		}
		$slot = WPBun_AI_Builder_Protocol2_Workspace::open( $in );
		if ( is_wp_error( $slot ) ) {
			return $slot;
		}
		$found = WPBun_AI_Builder_Protocol2_Locator::locate( $slot, $in['key'] ?? null );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		$outline = WPBun_AI_Builder_Protocol2_Above::outline();
		$block   = $outline::at( $found['blocks'], $found['where']['path'] );
		if ( $image > 0 && null === $alt ) {
			// A new picture brings its own description from the media library.
			$alt = (string) get_post_meta( $image, '_wp_attachment_image_alt', true );
		}
		$changed = $outline::with_image( $block, $image, $image > 0 ? (string) wp_get_attachment_url( $image ) : '', $alt );
		if ( null === $changed ) {
			return new WP_Error( 'wpbun_not_image', __( 'That part of the page is not a picture.', 'wpbun-ai-builder' ) );
		}
		$before = WPBun_AI_Builder_Protocol2_Workspace::content( $slot );
		$kept   = WPBun_AI_Builder_Protocol2_Workspace::keep( $slot, serialize_blocks( $outline::put( $found['blocks'], $found['where']['path'], $changed ) ) );
		if ( is_wp_error( $kept ) ) {
			return $kept;
		}

		return array(
			'changed' => WPBun_AI_Builder_Protocol2_Workspace::content( $slot ) !== $before && ! $dry,
			'key'     => $in['key'],
			'change'  => $image > 0
				/* translators: %s: file name of the picture. */
				? sprintf( __( 'Picture changed to %s', 'wpbun-ai-builder' ), basename( (string) get_attached_file( $image ) ) )
				: __( 'Picture description changed', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * Take one block out of a section: a text, a button, a picture, a card.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function remove_block( array $in, string $id, bool $dry ) {
		$slot = WPBun_AI_Builder_Protocol2_Workspace::open( $in );
		if ( is_wp_error( $slot ) ) {
			return $slot;
		}
		$found = WPBun_AI_Builder_Protocol2_Locator::locate( $slot, $in['key'] ?? null );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		if ( $found['where']['top'] ) {
			return WPBun_AI_Builder_Protocol2_Section_Ops::remove( $in, $id, $dry );
		}
		$outline = WPBun_AI_Builder_Protocol2_Above::outline();
		$path    = $found['where']['path'];
		$last    = array_pop( $path );
		$parent  = $outline::at( $found['blocks'], $path );
		$gone    = $parent['innerBlocks'][ $last ];
		$kept    = WPBun_AI_Builder_Protocol2_Workspace::keep( $slot, serialize_blocks( $outline::put( $found['blocks'], $path, self::without( $parent, $last ) ) ) );
		if ( is_wp_error( $kept ) ) {
			return $kept;
		}
		$about = $outline::describe( $gone );

		return array(
			'changed' => ! $dry,
			'key'     => $in['key'],
			'change'  => null !== $about && isset( $about['text'] )
				/* translators: 1: kind of text, 2: its words. */
				? sprintf( __( '%1$s removed: "%2$s"', 'wpbun-ai-builder' ), ucfirst( (string) preg_replace( '/ \d$/', '', $about['kind'] ) ), self::short( $about['text'] ) )
				: __( 'One part of a section removed', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * A parsed block without one of its inner blocks. The parent's own HTML has one empty place per inner block:
	 * this block and its place are taken out, and the HTML around them is joined.
	 *
	 * @param array $parent The parent block.
	 * @param int   $last   Which inner block goes.
	 * @return array The parent.
	 */
	private static function without( array $parent, int $last ): array {
		$nth    = 0;
		$pieces = array();
		foreach ( $parent['innerContent'] as $piece ) {
			if ( null === $piece ) {
				if ( $nth++ === $last ) {
					continue;
				}
				$pieces[] = null;
			} elseif ( array() !== $pieces && is_string( end( $pieces ) ) ) {
				$pieces[ count( $pieces ) - 1 ] = (string) preg_replace( '/\n{3,}/', "\n\n", end( $pieces ) . $piece );
			} else {
				$pieces[] = $piece;
			}
		}
		unset( $parent['innerBlocks'][ $last ] );
		$parent['innerBlocks']  = array_values( $parent['innerBlocks'] );
		$parent['innerContent'] = $pieces;
		$parent['innerHTML']    = implode( '', array_filter( $pieces, 'is_string' ) );

		return $parent;
	}
}
