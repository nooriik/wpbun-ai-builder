<?php
/**
 * The page tools (WPBun_AI_Builder_Mcp_Tools says what a row holds): list the pages, change a page's title,
 * address, place, status and role, copy a page, move it to the Trash and back. Carried out by
 * WPBun_AI_Builder_Mcp_Tools_Pages.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * list_pages, update_page, duplicate_page, trash_page, restore_page.
 */
final class WPBun_AI_Builder_Mcp_Defs_Pages {

	const PAGE = 'The page: its id ("42", list_pages) or its path ("about", "services/roofing", "home").';

	/**
	 * The rows.
	 *
	 * @return array[]
	 */
	public static function rows(): array {
		$s    = 'WPBun_AI_Builder_Mcp_Schema';
		$page = $s::text( self::PAGE, 200, 1 );
		$rows = array(
			'list_pages'     => array(
				'title'  => 'List pages',
				'about'  => 'Every page of the site in its order: id, title, path, status (draft, publish, private, trash), the page above it (parent, 0 for none), its order among the pages beside it, its role (home: the home page, posts: the page that lists the blog posts), its address, and its version (what update_page and the section tools take as "expect"). Filter by status; the Trash only when asked.',
				'scope'  => 'read',
				'kind'   => 'read',
				'fields' => array(
					'status' => $s::choice( 'Which pages. Default: any (all but the Trash).', array( 'any', 'draft', 'publish', 'private', 'trash' ) ),
				),
			),
			'update_page'    => array(
				'title'  => 'Change a page\'s title, address or place',
				'about'  => 'Change what a page is, not what it shows; send only what changes. title (the menu follows a page it shows). slug: its address; a published page\'s old address is sent on to the new one (301). parent: the page it sits under ("services" for /services/roofing/; "0" for the top). order: its place among the pages beside it (lower first). status: draft takes it off the site, publish puts it live (needs the permission to publish), private shows it only to signed-in editors. role: "home" makes it the home page, "posts" the page that lists the blog posts, "" neither; only a published page takes a role, and the home page stays published. One version: undo_change takes all of it back. The words and sections are changed with the section tools.',
				'scope'  => 'edit',
				'kind'   => 'write',
				'again'  => true,
				'fields' => array(
					'page'   => $page,
					'title'  => $s::text( 'The page\'s title.', 200, 1 ),
					'slug'   => $s::text( 'The last part of its address: "our-team".', 200, 1 ),
					'parent' => $s::text( 'The page above it: its id or path; "0" for none.', 200, 1 ),
					'order'  => $s::number( 'Its place among the pages beside it: lower comes first.', -1000, 1000 ),
					'status' => $s::choice( 'draft, publish or private.', WPBun_AI_Builder_Page_Ops::STATUSES ),
					'role'   => $s::choice( 'home, posts, or "" for neither.', array( 'home', 'posts', '' ) ),
					'expect' => $s::text( 'The version list_pages or get_page gave: the change is refused when the page changed since.', 16, 16 ),
				),
				'needs'  => array( 'page' ),
			),
			'duplicate_page' => array(
				'title'  => 'Copy a page',
				'about'  => 'Make a copy of a page as a draft, with all its sections, under the same page above it. Its SEO title and description are not copied (two pages with the same ones compete in search results): set them with set_page_seo. Answers the copy\'s id and path.',
				'scope'  => 'build',
				'kind'   => 'write',
				'fields' => array(
					'page'  => $page,
					'title' => $s::text( 'The copy\'s title. Default: the title with "(copy)".', 200, 1 ),
					'slug'  => $s::text( 'The copy\'s address. Default: from the title.', 200, 1 ),
				),
				'needs'  => array( 'page' ),
			),
		) + self::bin( $page );
		foreach ( $rows as $name => $row ) {
			$rows[ $name ] = $row + array( 'run' => array( 'WPBun_AI_Builder_Mcp_Tools_Pages', $name ) );
		}

		return $rows;
	}

	/**
	 * The Trash and back.
	 *
	 * @param array $page The schema of the page field.
	 * @return array[]
	 */
	private static function bin( array $page ): array {
		return array(
			'trash_page'   => array(
				'title'  => 'Move a page to the Trash',
				'about'  => 'Move a page to the Trash: it leaves the site, the menu and the lists, and WordPress empties the Trash after 30 days. Nothing is deleted for good. The home page and the posts page are refused: give the role to another page first (update_page role). restore_page or undo_change brings it back.',
				'scope'  => 'build',
				'kind'   => 'destructive',
				'again'  => true,
				'fields' => array( 'page' => $page ),
				'needs'  => array( 'page' ),
			),
			'restore_page' => array(
				'title'  => 'Bring a page back from the Trash',
				'about'  => 'Bring a page back from the Trash (name it by its id: list_pages with status "trash"), with the status it had. A page that was live goes live again only when this connection may publish; else it comes back as a draft.',
				'scope'  => 'build',
				'kind'   => 'write',
				'again'  => true,
				'fields' => array( 'page' => $page ),
				'needs'  => array( 'page' ),
			),
		);
	}
}
