<?php
/**
 * Protocol 2 of the instruction protocol: what "Edit with AI" needs on top of protocol 1.
 *
 * Protocol 1 can build a page and change one text. Protocol 2 reads a page as an outline and changes it section by
 * section, in pages, posts, the header and the footer, without ever rebuilding what the customer edited by hand:
 *
 *   read_site, read_page                                  read only
 *   update_block_text, set_image, remove_block            one block
 *   add_section, remove_section, move_section, replace_section   one section
 *   create_post, setup_blog                               the blog
 *   set_brand, set_site, set_menu, create_page, publish_site     protocol 1's own, carried out by its handler
 *   undo_turn                                             takes a whole earlier request back
 *
 * A request is ONE turn: everything it changes is one entry of the undo list (WPBun_AI_Builder_Edit_Turns), and when
 * one instruction fails, what the earlier ones did is put back, so a turn is never half applied.
 *
 * A request of protocol 1 is not touched by any of this: it still goes to WPBun_AI_Builder_Handler.
 *
 * The shapes are in docs/wordpress-builder/round-4-edit-with-ai.md.
 *
 * This class is the door to the protocol: its constants and the few methods other parts of the plugin call. The
 * work is in the classes of this folder: WPBun_AI_Builder_Protocol2_Request (check, run, answer),
 * WPBun_AI_Builder_Protocol2_Workspace (the working copies of the request), and one class per kind of instruction.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Protocol 2: its constants and its public methods.
 */
final class WPBun_AI_Builder_Protocol2 {

	const PROTOCOL = 2;

	const MAX_INSTRUCTIONS = 60;

	const MAX_TEXT = 5000;

	/**
	 * The fields each instruction may carry. `page`, `post` and `part` name the target (exactly one).
	 */
	const FIELDS = array(
		'read_site'         => array(),
		'read_page'         => array( 'page', 'post', 'part' ),
		'update_block_text' => array( 'page', 'post', 'part', 'key', 'text', 'href', 'expect' ),
		'set_image'         => array( 'page', 'post', 'part', 'key', 'image', 'alt', 'expect' ),
		'remove_block'      => array( 'page', 'post', 'part', 'key', 'expect' ),
		'add_section'       => array( 'page', 'post', 'pattern', 'content', 'key', 'anchor', 'after', 'before', 'expect' ),
		'remove_section'    => array( 'page', 'post', 'part', 'key', 'expect' ),
		'move_section'      => array( 'page', 'post', 'part', 'key', 'after', 'before', 'expect' ),
		'replace_section'   => array( 'page', 'post', 'key', 'pattern', 'content', 'expect' ),
		'create_post'       => array( 'title', 'blocks', 'excerpt', 'status', 'categories' ),
		'setup_blog'        => array( 'title', 'slug', 'menu', 'intro', 'per_page' ),
		'undo_turn'         => array( 'turn' ),
		'set_part'          => array( 'part', 'markup', 'css', 'expect' ),
	) + WPBun_AI_Builder_Protocol2_Dynamic::FIELDS + WPBun_AI_Builder_Protocol2_Seo::FIELDS + WPBun_AI_Builder_Popup_Ops::FIELDS + WPBun_AI_Builder_Protocol2_Site_Icon::FIELDS;

	/**
	 * Instructions of protocol 1 a request of protocol 2 may also carry. Its handler checks and runs them.
	 */
	const PROTOCOL_1 = array( 'set_brand', 'set_site', 'set_menu', 'create_page', 'publish_site' );

	/**
	 * The classes of the folders above this one that protocol 2's own instructions work with. Empty: edit/ hands
	 * its three over itself when the plugin is loaded (WPBun_AI_Builder_Editor_Ai::hand()), as history/ and seo/
	 * do, and the classes of this folder ask WPBun_AI_Builder_Protocol2_Above for them.
	 */
	const ABOVE = array();

	/**
	 * Check and run a request.
	 *
	 * @param mixed $request The decoded JSON body.
	 * @return array The answer.
	 */
	public static function handle( $request ): array {
		return WPBun_AI_Builder_Protocol2_Request::handle( $request );
	}

	/**
	 * Run one instruction of this protocol (or of protocol 1) inside the request that is running.
	 *
	 * @internal Only inside handle().
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function step( array $in, string $id, bool $dry ) {
		return WPBun_AI_Builder_Protocol2_Request::step( $in, $id, $dry );
	}

	/**
	 * Change the content of a page, post or template part through its working copy, so the change is stored,
	 * undone and recorded like every other one of the request.
	 *
	 * @internal Only inside handle().
	 * @param array    $in     What to change: one of page, post or part (and `expect`).
	 * @param callable $change fn( string $content ): string|WP_Error, the new content.
	 * @return bool|WP_Error True when the content changed.
	 */
	public static function rewrite( array $in, callable $change ) {
		return WPBun_AI_Builder_Protocol2_Workspace::rewrite( $in, $change );
	}

	/**
	 * The sentence for a text that changed: the old and the new words, cut around the place where they differ.
	 *
	 * @param string $kind   The kind of text ("heading 2", "button").
	 * @param string $before The old words.
	 * @param string $after  The new words.
	 */
	public static function text_change( string $kind, string $before, string $after ): string {
		return WPBun_AI_Builder_Protocol2_Text_Ops::text_change( $kind, $before, $after );
	}
}
