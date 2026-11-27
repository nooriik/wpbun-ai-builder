<?php
/**
 * Texts edited by hand in the preview of "Edit with AI": which blocks can be typed into, how what was typed is made
 * safe, and the save (POST /edit/inline).
 *
 * A text can be edited in place when it is the own content of exactly one stored block: a heading, a paragraph, a
 * button's label, a list item, the question of a details block. The preview hands the browser the stored words of
 * each (not the drawn ones: WordPress curls quotes and runs shortcodes when it draws), and the browser sends back
 * what was typed, per block.
 *
 * What may come back: text, line breaks where the block takes them, and formatting from a short list per kind of
 * block (FORMATS): bold, italic and links in a paragraph, a heading and a list item; bold and italic in the question
 * of a details block; nothing in a button's label. `b` and `i` become `strong` and `em`. A link keeps `href`,
 * `target` and `rel` only, and only an address that starts with http, https, mailto or tel, or is a path or an
 * anchor of this site; with any other address the link goes and its words stay. Next to that list, a tag the stored
 * text ALREADY has (same name, same attributes: a styled span of the design, say) is written back exactly as it is
 * stored, so typing in a text never strips what the design put there. Every other tag is dropped and its words
 * kept. The block's own tag is never touched: the block stays valid for the editor.
 *
 * A button leads somewhere through its own link, not through a link in its label: an edit of a button may carry
 * `href`, checked the same way, and it is written to the block's own `<a class="wp-block-button__link">`.
 *
 * This class is the door: it keeps the lists and every method, and hands on to WPBun_AI_Builder_Inline_Texts (what
 * a text is), WPBun_AI_Builder_Inline_Sanitizer (what was typed, made safe), WPBun_AI_Builder_Inline_Links (where a
 * link may lead) and WPBun_AI_Builder_Inline_Save with WPBun_AI_Builder_Inline_Store (the save).
 *
 * The words are put into the block by WPBun_AI_Builder_Page_Outline::with_html(), which update_block_text of
 * protocol 2 uses too, and stored by WPBun_AI_Builder_Edit_Target::save(). One save is one version of the history.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Inline text edits.
 */
final class WPBun_AI_Builder_Edit_Inline {

	const MAX_EDITS = 100;

	const MAX_HTML = 20000;

	const SLOTS = array( 'page', 'header', 'footer' );

	/**
	 * Blocks that take a line break inside their text.
	 */
	const BREAKS = array( 'core/paragraph', 'core/list-item' );

	/**
	 * Blocks that draw what is inside them once per post, comment or menu entry: a text in there is not one text.
	 */
	const REPEATERS = array( 'core/query', 'core/post-template', 'core/comments', 'core/comment-template', 'core/navigation', 'core/navigation-submenu', 'core/latest-posts' );

	/**
	 * The formatting that can be added to a text, per kind of block. A quote's text is paragraphs.
	 */
	const FORMATS = array(
		'core/paragraph' => array( 'strong', 'em', 'a' ),
		'core/heading'   => array( 'strong', 'em', 'a' ),
		'core/list-item' => array( 'strong', 'em', 'a' ),
		'core/details'   => array( 'strong', 'em' ),
		'core/button'    => array(),
	);

	/**
	 * How a browser may spell the tags of FORMATS.
	 */
	const SAME_AS = array(
		'b' => 'strong',
		'i' => 'em',
	);

	/**
	 * What a link may carry, in the order the block editor writes it.
	 */
	const LINK_ATTRS = array( 'href', 'target', 'rel' );

	/**
	 * The words `rel` may hold.
	 */
	const REL = array( 'noopener', 'noreferrer', 'nofollow', 'sponsored', 'ugc' );

	/**
	 * Where a link may lead, next to paths and anchors of this site.
	 */
	const PROTOCOLS = array( 'http', 'https', 'mailto', 'tel' );

	const MAX_HREF = 2000;

	/**
	 * Tags that have no closing tag.
	 */
	const VOID = array( 'br', 'img', 'wbr', 'hr', 'input' );

	/**
	 * The classes of a folder above this one that the inline edits work with. None is named here any more: the
	 * plugin's contact form, whose words are kept in the block's settings, hands itself to
	 * WPBun_AI_Builder_Edit_Above when the plugin is loaded (WPBun_AI_Builder_Contact_Form::hand()).
	 */
	const ABOVE = array();

	/**
	 * What the preview needs to know about one block: how it is edited in place, or why it is not.
	 *
	 * @param array    $block     A parsed block.
	 * @param string[] $ancestors The names of the blocks around it, outermost first.
	 * @return array `edit` (`self`: the block's own tag, `link`: the link of a button, `summary`: the summary of a
	 *               details block), `html` (the stored words), `was`, `breaks`; or `noedit` (a sentence); or empty
	 *               for a block that shows no words of its own.
	 */
	public static function about( array $block, array $ancestors = array() ): array {
		return WPBun_AI_Builder_Inline_Texts::about( $block, $ancestors );
	}

	/**
	 * The fingerprint of a block's stored words: an edit names the words it was typed over with it.
	 *
	 * @param string $text The stored words.
	 */
	public static function was( string $text ): string {
		return WPBun_AI_Builder_Inline_Texts::was( $text );
	}

	/**
	 * An address a link or a button may lead to, or null. Allowed: http, https, mailto, tel, a path of this site
	 * (`/contact`, `?p=2`) and an anchor (`#prices`). Anything else is refused: `javascript:`, `data:`, `vbscript:`,
	 * an address without a protocol, one with spaces, quotes or angle brackets in it.
	 *
	 * @param mixed $href The address, as typed (entities already read back).
	 * @return string|null
	 */
	public static function address( $href ) {
		return WPBun_AI_Builder_Inline_Links::address( $href );
	}

	/**
	 * The allow-list of one kind of block, in the shape wp_kses takes.
	 *
	 * @param string $block A block name.
	 * @param bool   $breaks Whether the block takes line breaks.
	 * @return array
	 */
	public static function allowed( string $block, bool $breaks = false ): array {
		return WPBun_AI_Builder_Inline_Sanitizer::allowed( $block, $breaks );
	}

	/**
	 * What was typed, made safe to store in place of the old words.
	 *
	 * @param string $old    The stored words of the block.
	 * @param string $html   What the browser sent.
	 * @param bool   $breaks Whether the block takes line breaks.
	 * @param string $block  The block's name: which formatting may be added (FORMATS).
	 * @return string
	 */
	public static function clean( string $old, string $html, bool $breaks = false, string $block = 'core/paragraph' ): string {
		return WPBun_AI_Builder_Inline_Sanitizer::clean( $old, $html, $breaks, $block );
	}

	/**
	 * The names of the blocks around a block.
	 *
	 * @param array $blocks Parsed blocks.
	 * @param int[] $path   Where the block is.
	 * @return string[]
	 */
	public static function ancestors( array $blocks, array $path ): array {
		return WPBun_AI_Builder_Inline_Texts::ancestors( $blocks, $path );
	}

	/**
	 * Store texts typed in the preview. All of them or none; one version of the history.
	 *
	 * @param int   $post_id The page the preview shows.
	 * @param mixed $edits   Each: `slot` (`page`, `header`, `footer`), `ref`, `html`, `was`, and for a button optionally
	 *                       `href` (where it leads).
	 * @return array|WP_Error `version`, `saved`, `changes`, `texts` (the stored words of each saved text, for the
	 *                        preview; a button's also carries `href`).
	 */
	public static function save( int $post_id, $edits ) {
		return WPBun_AI_Builder_Inline_Save::save( $post_id, $edits );
	}
}
