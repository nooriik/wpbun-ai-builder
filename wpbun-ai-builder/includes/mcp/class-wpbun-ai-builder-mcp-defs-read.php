<?php
/**
 * The tools that only read (WPBun_AI_Builder_Mcp_Tools says what a row holds). Carried out by
 * WPBun_AI_Builder_Mcp_Tools_Read.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The read tools.
 */
final class WPBun_AI_Builder_Mcp_Defs_Read {

	const PAGE = 'A page: its id from get_site as text ("42") or its path ("about", "services/roofing", "home").';

	/**
	 * The rows.
	 *
	 * @return array[]
	 */
	public static function rows(): array {
		$rows = self::first() + self::lists();
		foreach ( $rows as $name => $row ) {
			$rows[ $name ] = $row + array(
				'scope' => 'read',
				'kind'  => 'read',
				'run'   => array( 'WPBun_AI_Builder_Mcp_Tools_Read', $name ),
			);
		}

		return $rows;
	}

	/**
	 * The site, the guide, the designs and one page.
	 *
	 * @return array[]
	 */
	private static function first(): array {
		$s = 'WPBun_AI_Builder_Mcp_Schema';

		return array(
			'get_site'         => array(
				'title'  => 'Read the site',
				'about'  => 'What this website has: name, tagline, language, the design in use, the business facts, colours, every page (id, path, title, status, whether it is the home page), the menu, the blog, and what this connection may do. "empty" is true when no page was built yet. Call this first.',
				'fields' => array(),
			),
			'get_design_guide' => array(
				'title'  => 'Read the design guide',
				'about'  => 'How pages are built on this site, once it has a design (get_site "started": true; before that call start_site). Pages are made only from the sections of the design in use. Part "overview" lists every section in a line; "pages" gives the page kinds with their recommended sections; "sections" gives, for up to 12 names or one category, the content shape, the length limits and a valid example of each; "writing" gives the rules for the words; "matching" says which section rebuilds which kind of layout you see in a screenshot or on another website, and how what you see becomes the fields of set_look. Read "sections" for a section before you use it, and "writing" before you write. "popups", "seo" and "blog" explain those tools with examples.',
				'fields' => array(
					'part'     => $s::choice( 'Which part. Default: overview.', array( 'overview', 'sections', 'pages', 'writing', 'matching', 'custom', 'popups', 'seo', 'blog' ) ),
					'names'    => $s::rows( 'For part "sections": the section names.', $s::text( 'A section name from the overview.', 60, 1 ), 1, 12 ),
					'category' => $s::text( 'For part "sections" without names: one category of the overview.', 40 ),
				),
			),
			'list_designs'     => array(
				'title'  => 'List designs',
				'about'  => 'The designs start_site can use: those on this site (slug, name, version, which one is in use), and any the site can add ("to_download").',
				'fields' => array(),
			),
			'get_page'         => array(
				'title'  => 'Read a page',
				'about'  => 'One page: title, path, status and its sections in order, each with its key. With detail "content" every text and picture of each section comes with the block id that set_text, set_image and remove_block take. With detail "markup" and "key": that one section as it is stored, its block markup and CSS, to change and send back with replace_section section "custom". Its "version" goes back as "expect" with the section tools and update_page, so a change made since (by the owner or another app) is refused, not written over.',
				'fields' => array(
					'page'   => $s::text( self::PAGE, 200, 1 ),
					'detail' => $s::choice( 'outline (default): the sections. content: also their texts and pictures. markup: the stored markup and CSS of the section named by key.', array( 'outline', 'content', 'markup' ) ),
					'key'    => $s::text( 'With detail "markup": the key of the section.', 120 ),
				),
				'needs'  => array( 'page' ),
			),
		);
	}

	/**
	 * The lists and SEO.
	 *
	 * @return array[]
	 */
	private static function lists(): array {
		$s = 'WPBun_AI_Builder_Mcp_Schema';

		return array(
			'list_entries'     => array(
				'title'  => 'List posts and entries',
				'about'  => 'The blog posts, or the entries of one of the site\'s content types: id, title, status, date, address. 30 per page.',
				'fields' => array(
					'type' => $s::text( 'post (default), or the slug of a content type from get_site.', 40 ),
					'page' => $s::number( 'Which page of the list, from 1.', 1, 1000 ),
				),
			),
			'get_seo'          => array(
				'title'  => 'Read SEO',
				'about'  => 'The SEO of one page or post (its fields, what a search engine gets, and what the check found); of a category or tag (taxonomy and term); or without either the site-wide SEO: settings, the files served, the pages that need work, and the categories and tags with their SEO.',
				'fields' => array(
					'page'     => $s::text( self::PAGE . ' A post by its number. Leave out for the site-wide settings.', 200, 1 ),
					'taxonomy' => $s::choice( 'With term: category or post_tag.', array( 'category', 'post_tag' ) ),
					'term'     => $s::text( 'A category or tag: its id, slug or name.', 200, 1 ),
				),
			),
			'list_media'       => array(
				'title'  => 'List pictures',
				'about'  => 'The pictures of the media library: id, file name, title, alt, width, height. 40 per page, newest first.',
				'fields' => array(
					'search'      => $s::text( 'Words to look for in title and file name.', 80 ),
					'page'        => $s::number( 'Which page of the list, from 1.', 1, 1000 ),
					'missing_alt' => $s::flag( 'True for only the pictures without an alt text (set_alt_texts fills them).' ),
				),
			),
			'list_menus'       => array(
				'title'  => 'List menus',
				'about'  => 'The menus of the site, newest first: id, name, where each shows (header, footer or none), whether it follows the pages by itself, and its links as a tree (label, url, children). set_menu changes them.',
				'fields' => array(),
				'run'    => array( 'WPBun_AI_Builder_Mcp_Tools_Menus', 'list_menus' ),
			),
			'list_history'     => array(
				'title'  => 'List versions',
				'about'  => 'The version history, newest first: each change with its id (for undo_change), when, by whom, and what it changed. "can_undo" says how many changes can be taken back right now and "oldest_version" is the furthest back; "keeps" says what the site keeps.',
				'fields' => array(
					'page'  => $s::text( self::PAGE . ' Leave out for the whole site.', 200, 1 ),
					'limit' => $s::number( 'How many, default 20.', 1, 100 ),
				),
			),
		);
	}
}
