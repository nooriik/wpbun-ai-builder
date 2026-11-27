<?php
/**
 * The instructions of protocol 2 for the parts of a site WordPress fills in (round 5):
 *
 *   add_content_type     a new kind of content beside pages and posts: Projects, Team, Locations
 *   remove_content_type  take one away again (its entries stay in the database)
 *   create_entry         one entry of a content type, or a blog post with a picture
 *   add_listing          a section that lists posts, pages or entries: grid, rows, or one large and more
 *   add_carousel         a section that slides: quotes, logos, photos, or cards WordPress fills in
 *   setup_search         a search field in the header, and one as a section of a page
 *   create_pillar_page   a guide: a page with a table of contents, its parts, and a list of what belongs to it
 *
 * They run inside a request of WPBun_AI_Builder_Protocol2 and are built from its own instructions wherever one
 * fits: a listing is an add_section with the pattern picked and its content worked out, a pillar page is a
 * create_page and more. So they are checked, stored, undone and written into the version history the same way,
 * and a failed one rolls the whole request back.
 *
 * Which pattern draws what is the design's choice (`dynamic` of design.json), so the instructions are the same
 * for every design.
 *
 * This class is the door to them: the fields, the table of what carries each instruction out, and the two methods
 * the rest of the protocol calls. The work is in the WPBun_AI_Builder_Protocol2_Dynamic_* classes.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Round 5 instructions.
 */
final class WPBun_AI_Builder_Protocol2_Dynamic {

	/**
	 * The fields each instruction may carry, besides `do`.
	 */
	const FIELDS = array(
		'add_content_type'    => array( 'slug', 'singular', 'plural', 'path', 'fields', 'categories', 'archive', 'menu' ),
		'remove_content_type' => array( 'slug' ),
		'create_entry'        => array( 'type', 'title', 'excerpt', 'blocks', 'fields', 'categories', 'image', 'status' ),
		'add_listing'         => array( 'page', 'post', 'key', 'anchor', 'after', 'before', 'expect', 'layout', 'type', 'eyebrow', 'title', 'intro', 'count', 'columns', 'order', 'category', 'tag', 'parent', 'filter', 'pagination', 'all', 'empty', 'show' ),
		'add_carousel'        => array( 'page', 'post', 'key', 'anchor', 'after', 'before', 'expect', 'kind', 'eyebrow', 'title', 'intro', 'items', 'type', 'count', 'order', 'category', 'autoplay' ),
		'setup_search'        => array( 'header', 'page', 'post', 'key', 'anchor', 'after', 'before', 'expect', 'eyebrow', 'title', 'text', 'placeholder', 'button' ),
		'create_pillar_page'  => array( 'slug', 'title', 'eyebrow', 'intro', 'status', 'contents', 'parts', 'list', 'children', 'menu' ),
	);

	/**
	 * The instructions that change something of the whole site (a setting, the header, the menu, other pages). The
	 * history reads the site's state before a request that carries one of them.
	 */
	const SITE_WIDE = array( 'add_content_type', 'remove_content_type', 'setup_search', 'create_pillar_page' );

	/**
	 * The most parts and child pages a pillar page is made with in one instruction.
	 */
	const MAX_PARTS = 12;

	/**
	 * Each instruction with what carries it out: fn( array $in, string $id, bool $dry ).
	 */
	const INSTRUCTIONS = array(
		'add_content_type'    => array( 'WPBun_AI_Builder_Protocol2_Dynamic_Types', 'add' ),
		'remove_content_type' => array( 'WPBun_AI_Builder_Protocol2_Dynamic_Types', 'remove' ),
		'create_entry'        => array( 'WPBun_AI_Builder_Protocol2_Dynamic_Entries', 'create' ),
		'add_listing'         => array( 'WPBun_AI_Builder_Protocol2_Dynamic_Listings', 'add' ),
		'add_carousel'        => array( 'WPBun_AI_Builder_Protocol2_Dynamic_Carousels', 'add' ),
		'setup_search'        => array( 'WPBun_AI_Builder_Protocol2_Dynamic_Search', 'setup' ),
		'create_pillar_page'  => array( 'WPBun_AI_Builder_Protocol2_Dynamic_Pillar', 'create' ),
	);

	/**
	 * The classes of the folder above this one that these instructions work with. The classes of this folder ask
	 * WPBun_AI_Builder_Protocol2_Above for them and do not name them.
	 */
	const ABOVE = array();

	/**
	 * Run one of the instructions.
	 *
	 * @param array  $in  The instruction (its fields were checked against FIELDS).
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function run( array $in, string $id, bool $dry ) {
		$do = is_string( $in['do'] ?? null ) ? $in['do'] : '';
		if ( ! isset( self::INSTRUCTIONS[ $do ] ) ) {
			return new WP_Error( 'wpbun_unknown_instruction', 'Protocol 2 has no such instruction.' );
		}

		return call_user_func( self::INSTRUCTIONS[ $do ], $in, $id, $dry );
	}

	/**
	 * The two things setup_blog can also set: the sentence under the blog's heading (`intro`) and how many posts a
	 * page of the blog shows (`per_page`). Called by setup_blog with what it is about to answer.
	 *
	 * @param array $in  The instruction.
	 * @param bool  $dry True to check only.
	 * @param array $out What setup_blog answers so far.
	 * @return array|WP_Error The answer, with these settings in it.
	 */
	public static function blog_settings( array $in, bool $dry, array $out ) {
		return WPBun_AI_Builder_Protocol2_Dynamic_Blog_Settings::apply( $in, $dry, $out );
	}
}
