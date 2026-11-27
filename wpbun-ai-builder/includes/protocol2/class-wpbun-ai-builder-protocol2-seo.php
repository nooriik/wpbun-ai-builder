<?php
/**
 * The SEO instructions of protocol 2, so the AI can read and write what the SEO tab does by hand:
 *
 *   read_seo      { page | post }   the fields of a page, what they come to, and its check
 *                 { site: true }    the summary of the whole site (also when nothing is named)
 *   set_seo       { page | post, fields: { title?, description?, canonical?, noindex?, nofollow?, social_title?,
 *                   social_description?, social_image?, focus?, schema? } }
 *   set_site_seo  { settings: { title_pattern?, home_pattern?, separator?, social_image?, business?, verify? } }
 *   create_seo_page { kind: service | area | faq, slug, title, parent?, intro?, paragraphs?, included?, questions?,
 *                   place?, places?, trust?, button?, status?, menu?, seo? }   a page made to be found: built from
 *                   create_page (so checking, history and undo are the tested ones), with its SEO fields and kind
 *
 * They run inside a request of WPBun_AI_Builder_Protocol2 like every other instruction: checked first, part of
 * the one turn, put back when a later instruction fails, recorded as one version, undone with it.
 *
 * What the AI writes is held to the rules a person is only advised of: a title of at most 60 characters, a
 * description of at most 155, no word repeated to stuff a title, and no title another page already has.
 *
 * This class is the door to them: the fields, the limits, the table of what carries each instruction out, and the
 * methods the rest of the plugin calls. The work is in the WPBun_AI_Builder_Protocol2_Seo_* classes.
 *
 * The SEO classes themselves are in a folder above this one, so nothing here names them: seo/ hands them to
 * WPBun_AI_Builder_Protocol2_Above when the plugin starts (WPBun_AI_Builder_Seo::hand()).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * SEO instructions.
 */
final class WPBun_AI_Builder_Protocol2_Seo {

	const FIELDS = array(
		'read_seo'     => array( 'page', 'post', 'site' ),
		'set_seo'      => array( 'page', 'post', 'fields' ),
		'set_site_seo' => array( 'settings' ),
		'set_redirect' => array( 'from', 'to', 'code', 'regex' ),
		'create_seo_page' => array( 'kind', 'slug', 'parent', 'title', 'eyebrow', 'intro', 'paragraphs', 'included', 'questions', 'place', 'places', 'trust', 'button', 'status', 'menu', 'seo' ),
	);

	/**
	 * Instructions that may change the menu or other pages: the request reads what those hold first, for History.
	 */
	const SITE_WIDE = array( 'create_seo_page' );

	/**
	 * The sections a page made by create_seo_page is built from: role => the pattern used when the design names none
	 * (`dynamic.seo.<role>` of design.json overrides it).
	 */
	const PATTERNS = array(
		'header'    => 'page-header',
		'text'      => 'long-text',
		'service'   => 'service-info',
		'questions' => 'faq-list',
		'area'      => 'service-area',
		'trust'     => 'badge-row',
		'close'     => 'cta',
	);

	/**
	 * When this share of a new area page's words (runs of four, place names left out) is already on another area
	 * page, it is refused; from WARN_ALIKE on the answer warns.
	 */
	const MAX_ALIKE = 0.8;

	const WARN_ALIKE = 0.5;

	/**
	 * Each instruction with what carries it out: fn( array $in, string $id, bool $dry ).
	 */
	const INSTRUCTIONS = array(
		'read_seo'        => array( 'WPBun_AI_Builder_Protocol2_Seo_Reads', 'read' ),
		'set_seo'         => array( 'WPBun_AI_Builder_Protocol2_Seo_Writes', 'set' ),
		'set_site_seo'    => array( 'WPBun_AI_Builder_Protocol2_Seo_Writes', 'set_site' ),
		'set_redirect'    => array( 'WPBun_AI_Builder_Protocol2_Seo_Writes', 'redirect' ),
		'create_seo_page' => array( 'WPBun_AI_Builder_Protocol2_Seo_Create_Page', 'create' ),
	);

	/**
	 * Run one instruction.
	 *
	 * @param array  $in  The instruction.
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
	 * What is wrong with a title or description the AI wrote, or ''.
	 *
	 * @param WP_Post $post   The page.
	 * @param array   $fields Clean fields.
	 */
	public static function rule_broken( WP_Post $post, array $fields ): string {
		return WPBun_AI_Builder_Protocol2_Seo_Writes::rule_broken( $post, $fields );
	}

	/**
	 * What GET /status says about SEO: the instructions, the fields, who prints the tags.
	 *
	 * @return array
	 */
	public static function status(): array {
		return WPBun_AI_Builder_Protocol2_Seo_Status::status();
	}
}
