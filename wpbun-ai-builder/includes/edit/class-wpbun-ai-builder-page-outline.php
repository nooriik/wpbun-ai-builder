<?php
/**
 * A page, a post, the header or the footer as a short outline: its sections, and in each section the texts, buttons
 * and pictures a person (or the AI) can name. This is what "Edit with AI" sends to WPBun instead of the markup, and
 * how an instruction of protocol 2 finds the block it changes.
 *
 * How a block is named (its `ref`):
 *  - a section is a block at the top of the content. Its ref is the key the builder gave it
 *    (`metadata.wpbun`, for example `home.hero`); a section without a key, or with a key another section also
 *    carries, is `@3` (the third block from the top).
 *  - a block inside a section is named by its own key (`home.hero.title`) when it has one that nothing else on the
 *    page carries, and otherwise by the way down from its section: `home.reviews/1.0.2` is the third block of the
 *    first block of the second block of the reviews section.
 *
 * Keys survive edits made by hand. A way down does not: it is only good for the content it was read from, which is
 * why every changing instruction can carry the fingerprint of the content it expects (WPBun_AI_Builder_Protocol2).
 *
 * Uses parse_blocks and serialize_blocks, so the content comes back byte for byte when nothing was changed.
 *
 * This class is the door: it keeps the lists of blocks and every method, and hands on to
 * WPBun_AI_Builder_Outline_Index (where the blocks are), WPBun_AI_Builder_Outline_Describe (what the outline says)
 * and WPBun_AI_Builder_Outline_Edits (the changes to one block).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Outline of block content, and the changes protocol 2 makes to it.
 */
final class WPBun_AI_Builder_Page_Outline {

	/**
	 * Blocks whose words can be read and changed, and what the outline calls them.
	 */
	const TEXT_BLOCKS = array(
		'core/heading'   => 'heading',
		'core/paragraph' => 'text',
		'core/button'    => 'button',
		'core/list-item' => 'list item',
		'core/details'   => 'question',
	);

	/**
	 * Blocks WordPress fills in itself. They are listed so the AI knows they are there; their words are changed
	 * through the site's settings (name, logo, menu), not as text.
	 */
	const SITE_BLOCKS = array(
		'core/site-title'   => 'site name',
		'core/site-tagline' => 'tagline',
		'core/site-logo'    => 'logo',
		'core/navigation'   => 'menu',
	);

	/**
	 * The formatting a text may carry. Everything else is removed from a text the AI sends.
	 */
	const INLINE = array(
		'em'     => array(),
		'strong' => array(),
		'br'     => array(),
		'a'      => array( 'href' => true ),
		// A design styles parts of a text with spans ("Call day or night" over the number). The outline shows a
		// bare <span>; with_text() gives each one the classes of the span it replaces.
		'span'   => array(),
	);

	/**
	 * The fingerprint of some content: what `expect` is compared with.
	 *
	 * @param string $markup Block markup.
	 */
	public static function fingerprint( string $markup ): string {
		return substr( md5( $markup ), 0, 16 );
	}

	/**
	 * The positions, in a list of parsed blocks, of the real blocks (parse_blocks also returns the white space
	 * between blocks, as blocks without a name).
	 *
	 * @param array $blocks Parsed blocks.
	 * @return int[]
	 */
	public static function real( array $blocks ): array {
		return WPBun_AI_Builder_Outline_Index::real( $blocks );
	}

	/**
	 * The builder's key of a block, or ''.
	 *
	 * @param array $block A parsed block.
	 */
	public static function key_of( array $block ): string {
		return WPBun_AI_Builder_Outline_Index::key_of( $block );
	}

	/**
	 * Every block that can be named, in page order: ref => where it is.
	 *
	 * @param array $blocks Parsed blocks (the whole content).
	 * @return array[] ref => array( 'path' => int[] positions in the parsed tree, 'section' => ref, 'top' => bool )
	 */
	public static function index( array $blocks ): array {
		return WPBun_AI_Builder_Outline_Index::index( $blocks );
	}

	/**
	 * The block at a place of the tree.
	 *
	 * @param array $blocks Parsed blocks.
	 * @param int[] $path   Positions.
	 * @return array|null
	 */
	public static function at( array $blocks, array $path ) {
		return WPBun_AI_Builder_Outline_Index::at( $blocks, $path );
	}

	/**
	 * Put a changed block back at its place.
	 *
	 * @param array $blocks Parsed blocks.
	 * @param int[] $path   Positions.
	 * @param array $block  The block.
	 * @return array The blocks.
	 */
	public static function put( array $blocks, array $path, array $block ): array {
		return WPBun_AI_Builder_Outline_Index::put( $blocks, $path, $block );
	}

	/**
	 * The outline of some content.
	 *
	 * @param string $markup Block markup.
	 * @return array `fingerprint`, `sections` (each: ref, key, name, texts, images, site), `unkeyed`.
	 */
	public static function of( string $markup ): array {
		return WPBun_AI_Builder_Outline_Describe::of( $markup );
	}

	/**
	 * What the outline says about one block, or null when it has nothing to name.
	 *
	 * @param array $block A parsed block.
	 * @return array|null
	 */
	public static function describe( array $block ) {
		return WPBun_AI_Builder_Outline_Describe::describe( $block );
	}

	/**
	 * A text the AI sent, made safe to store: only the formatting of INLINE stays, links only to safe addresses.
	 *
	 * @param string $text The text.
	 */
	public static function clean_text( string $text ): string {
		return WPBun_AI_Builder_Outline_Edits::clean_text( $text );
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
		return WPBun_AI_Builder_Outline_Edits::with_text( $block, $text, $href );
	}

	/**
	 * The stored words of a text block, as they are in its HTML, or null when the block has none.
	 *
	 * @param array $block A parsed block.
	 * @return string|null
	 */
	public static function words( array $block ) {
		return WPBun_AI_Builder_Outline_Describe::words( $block );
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
		return WPBun_AI_Builder_Outline_Edits::with_html( $block, $html, $href );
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
		return WPBun_AI_Builder_Outline_Edits::with_image( $block, $id, $url, $alt );
	}

	/**
	 * The same content with every nameable block marked with its ref, for the preview of "Edit with AI": the
	 * marks become `data-wpbun-*` attributes on the page (WPBun_AI_Builder_Edit_Preview). Never stored.
	 *
	 * @param string $markup Block markup.
	 * @param string $target Which content this is: `page`, `header` or `footer`.
	 */
	public static function marked( string $markup, string $target ): string {
		return WPBun_AI_Builder_Outline_Describe::marked( $markup, $target );
	}
}
