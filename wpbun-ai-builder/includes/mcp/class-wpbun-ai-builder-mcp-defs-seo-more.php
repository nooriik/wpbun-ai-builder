<?php
/**
 * The SEO tools beyond one page (WPBun_AI_Builder_Mcp_Tools says what a row holds): a category's or tag's SEO,
 * many pages' SEO at once with a dry-run diff, alt texts of many pictures, and internal-link suggestions. Carried
 * out by WPBun_AI_Builder_Mcp_Tools_Seo_More.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * set_term_seo, set_seo_bulk, set_alt_texts, suggest_links.
 */
final class WPBun_AI_Builder_Mcp_Defs_Seo_More {

	/**
	 * At most this many pages in one set_seo_bulk.
	 */
	const BULK = 50;

	/**
	 * The rows.
	 *
	 * @return array[]
	 */
	public static function rows(): array {
		$rows = self::seo() + self::media();
		foreach ( $rows as $name => $row ) {
			$rows[ $name ] = $row + array( 'run' => array( 'WPBun_AI_Builder_Mcp_Tools_Seo_More', $name ) );
		}

		return $rows;
	}

	/**
	 * A term's SEO and many pages' SEO.
	 *
	 * @return array[]
	 */
	private static function seo(): array {
		$s = 'WPBun_AI_Builder_Mcp_Schema';

		return array(
			'set_term_seo'  => array(
				'title'  => 'Set a category\'s or tag\'s SEO',
				'about'  => 'Set what search engines show for the list of a category or tag: its title (' . WPBun_AI_Builder_Seo_Text::TITLE_CHARS . ' characters at most, the whole title), its description (' . WPBun_AI_Builder_Seo_Text::DESCRIPTION_CHARS . ' at most), and whether it is listed (noindex: keep_out, list, or default for the site-wide switch of its kind). "" for a text uses what the site makes. get_seo without a page lists the categories and tags with their SEO. One version: undo_change takes it back.',
				'scope'  => 'edit',
				'kind'   => 'write',
				'again'  => true,
				'fields' => array(
					'taxonomy'    => $s::choice( 'category or post_tag.', WPBun_AI_Builder_Seo_Terms::TAXONOMIES ),
					'term'        => $s::text( 'The category or tag: its id, slug or name.', 200, 1 ),
					'title'       => $s::text( 'The title a search engine shows.', WPBun_AI_Builder_Seo_Text::TITLE_CHARS ),
					'description' => $s::text( 'The sentence under it.', WPBun_AI_Builder_Seo_Text::DESCRIPTION_CHARS ),
					'noindex'     => $s::choice( 'keep_out, list, or default (the site-wide switch for tags or categories).', array( 'keep_out', 'list', 'default' ) ),
				),
				'needs'  => array( 'taxonomy', 'term' ),
			),
			'set_seo_bulk'  => array(
				'title'  => 'Set the SEO of many pages',
				'about'  => 'Set the title, description, focus phrase or noindex of up to ' . self::BULK . ' pages and posts at once, held to the same rules as set_page_seo (lengths, no repeated words, no title or description another page has). Run it with dry_run first: the answer\'s "diff" lists each field with what it is now and what it would be, for the owner to approve. Every page or none: one refusal changes nothing. One version: undo_change takes all of it back.',
				'scope'  => 'edit',
				'kind'   => 'write',
				'again'  => true,
				'fields' => array(
					'pages' => $s::rows(
						'The pages, each with only what changes.',
						$s::fields(
							array(
								'page'        => $s::text( WPBun_AI_Builder_Mcp_Defs_Read::PAGE . ' A post by its number.', 200, 1 ),
								'title'       => $s::text( 'The title a search engine shows.', WPBun_AI_Builder_Seo_Text::TITLE_CHARS ),
								'description' => $s::text( 'The sentence under it.', WPBun_AI_Builder_Seo_Text::DESCRIPTION_CHARS ),
								'focus'       => $s::text( 'The words the page should be found for.', 80 ),
								'noindex'     => $s::flag( 'True to keep the page out of search engines.' ),
							),
							array( 'page' )
						),
						1,
						self::BULK
					),
				),
				'needs'  => array( 'pages' ),
			),
		);
	}

	/**
	 * Alt texts and links.
	 *
	 * @return array[]
	 */
	private static function media(): array {
		$s = 'WPBun_AI_Builder_Mcp_Schema';

		return array(
			'set_alt_texts' => array(
				'title'  => 'Set alt texts',
				'about'  => 'Give up to ' . WPBun_AI_Builder_Seo_Alt::MOST . ' pictures their alt text: what the picture shows, for people who cannot see it and for search engines ("" for a picture that is only decoration). The text goes to the media library and into the image blocks on pages and posts that show the picture; a block\'s own alt is kept unless replace is true. list_media with missing_alt gives the pictures without one. Describe only what is really in the picture. One version: undo_change takes it back.',
				'scope'  => 'edit',
				'kind'   => 'write',
				'again'  => true,
				'fields' => array(
					'images'  => $s::rows(
						'The pictures.',
						$s::fields(
							array(
								'id'  => $s::number( 'The picture\'s id (list_media).', 1, PHP_INT_MAX ),
								'alt' => $s::text( 'What the picture shows.', WPBun_AI_Builder_Seo_Alt::CHARS ),
							),
							array( 'id', 'alt' )
						),
						1,
						WPBun_AI_Builder_Seo_Alt::MOST
					),
					'replace' => $s::flag( 'True to write over an alt a block already has (off by default: only empty ones are filled).' ),
				),
				'needs'  => array( 'images' ),
			),
			'suggest_links' => array(
				'title'  => 'Suggest internal links',
				'about'  => 'For one page: the live pages and posts its words name (their title or focus phrase) that it does not link to yet, and which pages link to it. Without a page: the live pages no other page\'s words link to (orphans). Read only; write a link with set_text where it reads well, at most a few per page.',
				'scope'  => 'read',
				'kind'   => 'read',
				'fields' => array(
					'page' => $s::text( WPBun_AI_Builder_Mcp_Defs_Read::PAGE . ' Leave out for the pages nothing links to.', 200, 1 ),
				),
			),
		);
	}
}
