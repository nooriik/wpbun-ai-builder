<?php
/**
 * The tools that start a site and change the sections of a page (WPBun_AI_Builder_Mcp_Tools says what a row
 * holds). Carried out by WPBun_AI_Builder_Mcp_Tools_Build and WPBun_AI_Builder_Mcp_Tools_Sections.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The build and section tools.
 */
final class WPBun_AI_Builder_Mcp_Defs_Write {

	const CONTENT = 'The section\'s content, in the shape get_design_guide (part "sections") gives for it. Every text within its limit. For the section "custom": {"markup": block markup, "css": CSS for it, "name": a short name}; rules in get_design_guide part "custom".';

	/**
	 * The rows.
	 *
	 * @return array[]
	 */
	public static function rows(): array {
		$rows   = self::whole() + self::parts();
		$expect = WPBun_AI_Builder_Mcp_Schema::text( 'The version get_page gave: the change is refused when the page changed since (by the owner or another app).', 16, 16 );
		foreach ( $rows as $name => $row ) {
			$row['fields']['expect'] = $expect;
			$rows[ $name ]           = $row + array(
				'scope' => 'edit',
				'run'   => array( 'WPBun_AI_Builder_Mcp_Tools_Sections', $name ),
			);
		}

		return self::start() + self::page() + self::site() + $rows;
	}

	/**
	 * A link of a section or the header: words and where it leads.
	 */
	private static function link(): array {
		$s = 'WPBun_AI_Builder_Mcp_Schema';

		return $s::fields(
			array(
				'label' => $s::text( 'The words.', 30, 1 ),
				'href'  => $s::text( 'Where it leads: "/contact/", "tel:...", "mailto:...".', 300, 1 ),
			),
			array( 'label', 'href' ),
			'The button in the header, for example {"label": "Get in touch", "href": "/contact/"}. Leave out for none.'
		);
	}

	/**
	 * One section of a page, as create_page takes it.
	 */
	private static function section(): array {
		$s = 'WPBun_AI_Builder_Mcp_Schema';

		return $s::fields(
			array(
				'section' => $s::text( 'The name of a section of the design, for example hero-statement. Or "custom": content is {"markup": block markup with one group block around everything, "css": scoped CSS, "name"} (get_design_guide part "custom").', 60, 1 ),
				'content' => $s::open( self::CONTENT ),
				'anchor'  => $s::text( 'A name for links to this place on the page ("prices" for "#prices"). Lower-case letters, digits, hyphens.', 60 ),
			),
			array( 'section', 'content' )
		);
	}

	/**
	 * One link of a menu's dropdown; at the second level it may have a dropdown of its own.
	 *
	 * @param bool $deeper Whether it may have `children`.
	 */
	private static function menu_child( bool $deeper = true ): array {
		$s      = 'WPBun_AI_Builder_Mcp_Schema';
		$fields = array(
			'label' => $s::text( 'The words of the link.', 80, 1 ),
			'page'  => $s::text( 'The path of a page of this site.', 200, 1 ),
			'url'   => $s::text( 'Or an address. Give page or url, not both.', 300, 1 ),
		);
		if ( $deeper ) {
			$fields['children'] = $s::rows( 'A dropdown of its own (the third and last level).', self::menu_child( false ), 1, 30 );
		}

		return $s::fields( $fields, array( 'label' ) );
	}

	/**
	 * The business facts, as start_site takes them.
	 */
	private static function facts(): array {
		$s = 'WPBun_AI_Builder_Mcp_Schema';

		return $s::fields(
			array(
				'phone'   => $s::text( 'The phone number as customers dial it.', 40 ),
				'email'   => $s::text( 'The email address customers write to.', 120 ),
				'address' => $s::text( 'The street address on one line. Leave out for a business without premises.', 200 ),
				'hours'   => $s::text( 'Opening hours in one line, as the owner said them: "Tuesday to Sunday 7 to 3".', 200 ),
				'areas'   => $s::rows( 'The towns or areas served.', $s::text( 'A town or area.', 80, 1 ), 0, 30 ),
				'social'  => $s::rows( 'Addresses of the business on social networks.', $s::text( 'An https address.', 200, 1 ), 0, 8 ),
				'button'  => self::link(),
			),
			array(),
			'The business facts the header, the footer and the contact sections show. Only what the owner told you: never invent one. What is left out is not shown.'
		);
	}

	/**
	 * start_site.
	 *
	 * @return array[]
	 */
	private static function start(): array {
		$s   = 'WPBun_AI_Builder_Mcp_Schema';
		$run = 'WPBun_AI_Builder_Mcp_Tools_Build';

		return array(
			'start_site'   => array(
				'title'  => 'Start the site',
				'about'  => 'Set up the website before its pages are made: choose the design (downloaded from WPBun\'s public template list when it is not on the site yet), switch to the Hello WPBun theme, write the header and footer, and store the name, tagline, business facts, colours, fonts and logo. On a site that already has pages it changes the header, footer and colours of every page. Sent again with other values it changes only those.',
				'scope'  => 'build',
				'kind'   => 'destructive',
				'open'   => true,
				'fields' => array(
					'design'  => $s::text( 'The slug of a design from list_designs. Leave out to keep the design in use.', 60, 2 ),
					'name'    => $s::text( 'The name of the business.', 120, 1 ),
					'tagline' => $s::text( 'One short line under the name.', 200 ),
					'facts'   => self::facts(),
					'colours' => $s::fields(
						array(
							'primary' => $s::text( 'The main colour, as #rrggbb.', 7, 4 ),
							'accent'  => $s::text( 'A second colour, as #rrggbb.', 7, 4 ),
						),
						array( 'primary' ),
						'The brand colours. Leave out to keep the design\'s own.'
					),
					'fonts'   => $s::text( 'The name of one of the design\'s font pairings (list_designs gives them). Leave out to keep the design\'s own.', 30, 1 ),
					'logo'    => $s::number( 'The logo for the header: the id of a picture of the media library (from import_image or list_media); {"id": 14} is taken too. 0 takes the logo off, and the header shows the name again.', 0, PHP_INT_MAX ),
					'logo_width' => $s::number( 'How wide the logo is drawn in the header and footer, in px. The design draws it small, as a mark beside the name (36); a logo that is a line of words needs 160 to 260. Changed as a version of its own.', 24, 320 ),
				),
				'run'    => array( $run, 'start_site' ),
			),
		);
	}

	/**
	 * create_page.
	 *
	 * @return array[]
	 */
	private static function page(): array {
		$s   = 'WPBun_AI_Builder_Mcp_Schema';
		$run = 'WPBun_AI_Builder_Mcp_Tools_Build';

		return array(
			'create_page'  => array(
				'title'  => 'Create a page',
				'about'  => 'Make a page from sections of the design, as a draft. Each section is checked against the design\'s limits first; a problem comes back as a sentence that names the section and the field, and nothing is made. With "replace" an existing page at that path is written again from these sections (its earlier content stays in the history). A new page is a draft. A published page stays published when it is replaced, so visitors see the new version at once: that needs the permission to publish, and without it the call is refused.',
				'scope'  => 'build',
				'kind'   => 'destructive',
				'fields' => array(
					'path'     => $s::text( 'Where the page goes: "home" for the page visitors see first, "about", "services/roofing" (the page above it must exist).', 200, 1 ),
					'title'    => $s::text( 'The page\'s title, as the menu and the browser tab show it.', 200, 1 ),
					'sections' => $s::rows( 'The sections, top to bottom.', self::section(), 1, 20 ),
					'replace'  => $s::flag( 'True to write an existing page at this path again. Default false: an existing page is refused.' ),
				),
				'needs'  => array( 'path', 'title', 'sections' ),
				'run'    => array( $run, 'create_page' ),
			),
		);
	}

	/**
	 * The menu and publishing.
	 *
	 * @return array[]
	 */
	private static function site(): array {
		$s   = 'WPBun_AI_Builder_Mcp_Schema';
		$run = 'WPBun_AI_Builder_Mcp_Tools_Build';

		return array(
			'set_menu'     => array(
				'title'  => 'Set the menu',
				'about'  => 'Set the links of a menu, in order. A link may carry "children": the links of its dropdown, and those children may have their own (three levels in all). menu: its name, "Main menu" unless given; another name makes another menu. place: header (the default) shows it in the header; footer makes the footer\'s links come from it; none keeps it without showing it. list_menus shows the menus and where each is. The footer\'s page links follow the header\'s menu while no menu is placed in the footer. When every item is a page and none has children, the menu then follows the pages by itself as they are published, renamed or removed. A header written with set_component shows this menu, dropdowns included, through its navigation block (<!-- wp:navigation /-->).',
				'scope'  => 'build',
				'kind'   => 'write',
				'again'  => true,
				'fields' => array(
					'menu'  => $s::text( 'The menu\'s name. Default: "Main menu".', 80, 1 ),
					'place' => $s::choice( 'Where it shows: header (default), footer or none.', WPBun_AI_Builder_Menu_Places::PLACES ),
					'items' => $s::rows(
						'The links, in order.',
						$s::fields(
							array(
								'label'    => $s::text( 'The words of the link.', 80, 1 ),
								'page'     => $s::text( 'The path of a page of this site: "about".', 200, 1 ),
								'url'      => $s::text( 'Or an address: "/#prices", "https://...". Give page or url, not both.', 300, 1 ),
								'children' => $s::rows( 'The links of its dropdown, in order; each a label with a page or a url, and children of its own.', self::menu_child(), 1, 30 ),
							),
							array( 'label' )
						),
						1,
						30
					),
				),
				'needs'  => array( 'items' ),
				'run'    => array( 'WPBun_AI_Builder_Mcp_Tools_Menus', 'set_menu' ),
			),
			'publish_site' => array(
				'title'  => 'Publish pages',
				'about'  => 'Put draft pages live for visitors, and set the home page. Works only when the owner allowed this connection to publish; otherwise the answer says how the owner can allow it. Ask the owner before you call this.',
				'scope'  => 'build',
				'kind'   => 'write',
				'again'  => true,
				'ask'    => true,
				'fields' => array(
					'pages' => $s::rows( 'The paths of the pages to publish. Leave out for every draft the builder made.', $s::text( 'A page path.', 200, 1 ), 1, 100 ),
					'home'  => $s::text( 'The path of the page that becomes the home page. Default: "home".', 200, 1 ),
				),
				'run'    => array( $run, 'publish_site' ),
			),
		);
	}

	/**
	 * The tools for whole sections.
	 *
	 * @return array[]
	 */
	private static function whole(): array {
		$s    = 'WPBun_AI_Builder_Mcp_Schema';
		$page = $s::text( WPBun_AI_Builder_Mcp_Defs_Read::PAGE, 200, 1 );
		$key  = $s::text( 'The section\'s key, from get_page.', 120, 1 );

		return array(
			'add_section'     => array(
				'title'  => 'Add a section',
				'about'  => 'Add one section of the design to a page: at the end, at the top ("position": "first"), before or after another section (its key from get_page). The rest of the page is not touched.',
				'kind'   => 'write',
				'fields' => array(
					'page'    => $page,
					'section' => $s::text( 'The name of a section of the design. Or "custom" for block markup and CSS of your own, when no section of the design can show what is asked.', 60, 1 ),
					'content' => $s::open( self::CONTENT ),
					'after'    => $s::text( 'The key of the section it goes after. Leave out for the end of the page.', 120, 1 ),
					'before'   => $s::text( 'Or the key of the section it goes before.', 120, 1 ),
					'position' => $s::choice( 'Or "first": the top of the page; "last": the end (the default).', array( 'first', 'last' ) ),
					'anchor'   => $s::text( 'A name for links to this place on the page.', 60 ),
				),
				'needs'  => array( 'page', 'section', 'content' ),
			),
			'replace_section' => array(
				'title'  => 'Rewrite a section',
				'about'  => 'Build one section of a page again in place, from the same or another section of the design, with new content. What the section held before is replaced.',
				'kind'   => 'destructive',
				'fields' => array(
					'page'    => $page,
					'key'     => $key,
					'section' => $s::text( 'The name of the section of the design to build it from. Or "custom": send the section\'s markup (get_page detail "markup") back with your changes, to change any block, class or style of it.', 60, 1 ),
					'content' => $s::open( self::CONTENT ),
				),
				'needs'  => array( 'page', 'key', 'section', 'content' ),
			),
			'move_section'    => array(
				'title'  => 'Move a section',
				'about'  => 'Move one section up or down its page. Its content is not touched.',
				'kind'   => 'write',
				'again'  => true,
				'fields' => array(
					'page'  => $page,
					'key'   => $key,
					'after' => $s::text( 'The key of the section it goes after, or "" for the top of the page.', 120 ),
				),
				'needs'  => array( 'page', 'key', 'after' ),
			),
			'remove_section'  => array(
				'title'  => 'Remove a section',
				'about'  => 'Take one section off a page. The last section of a page is kept.',
				'kind'   => 'destructive',
				'fields' => array(
					'page' => $page,
					'key'  => $key,
				),
				'needs'  => array( 'page', 'key' ),
			),
		);
	}

	/**
	 * The tools for one text or picture.
	 *
	 * @return array[]
	 */
	private static function parts(): array {
		$s     = 'WPBun_AI_Builder_Mcp_Schema';
		$page  = $s::text( WPBun_AI_Builder_Mcp_Defs_Read::PAGE, 200, 1 );
		$block = $s::text( 'The block id of the text or picture, from get_page with detail "content".', 160, 1 );

		return array(
			'set_text'        => array(
				'title'  => 'Change a text',
				'about'  => 'Change the words of one heading, paragraph, list item or button of a page. Nothing else of the section changes.',
				'kind'   => 'write',
				'again'  => true,
				'fields' => array(
					'page'  => $page,
					'block' => $block,
					'text'  => $s::text( 'The new words. Only em, strong, br and a tags are kept.', 2000, 1 ),
					'href'  => $s::text( 'For a button: where it leads.', 300, 1 ),
				),
				'needs'  => array( 'page', 'block', 'text' ),
			),
			'set_image'       => array(
				'title'  => 'Change a picture',
				'about'  => 'Put another picture of the media library in the place of one picture of a page, or change only its description.',
				'kind'   => 'write',
				'again'  => true,
				'fields' => array(
					'page'  => $page,
					'block' => $block,
					'media' => $s::number( 'The id of a picture from list_media. Leave out to change only the description.', 1, PHP_INT_MAX ),
					'alt'   => $s::text( 'What is in the picture, for people who cannot see it.', 300 ),
				),
				'needs'  => array( 'page', 'block' ),
			),
			'remove_block'    => array(
				'title'  => 'Remove a part',
				'about'  => 'Take one text, button or picture out of a section of a page.',
				'kind'   => 'destructive',
				'fields' => array(
					'page'  => $page,
					'block' => $block,
				),
				'needs'  => array( 'page', 'block' ),
			),
		);
	}
}
