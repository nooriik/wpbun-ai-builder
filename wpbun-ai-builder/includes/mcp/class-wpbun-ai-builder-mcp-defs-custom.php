<?php
/**
 * The tools for free-form work: the header and the footer as markup. (A custom section is the section name
 * "custom" of add_section and replace_section; get_page with detail "markup" reads one.)
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The definitions of list_components, get_component, set_component and set_header_footer.
 */
final class WPBun_AI_Builder_Mcp_Defs_Custom {

	/**
	 * The tools.
	 *
	 * @return array[]
	 */
	public static function rows(): array {
		$s    = 'WPBun_AI_Builder_Mcp_Schema';
		$part = $s::choice( 'header or footer.', array( 'header', 'footer' ) );
		$rows = array(
			'list_components' => array(
				'title'  => 'List the global components',
				'about'  => 'The parts every page shares (global components): the header, with its top bar if it has one, and the footer. Each with what it holds and whether it was rewritten by hand. The parts of one page (in-page components) are its sections: get_page.',
				'scope'  => 'read',
				'kind'   => 'read',
				'fields' => array(),
			),
			'get_component' => array(
				'title'  => 'Read a global component',
				'about'  => 'A global component (the header or the footer) as it is stored: its block markup and, when it was written through set_component, its CSS. Read it before set_component and keep the blocks you do not mean to change (the navigation block is the menu, site-logo the logo).',
				'scope'  => 'read',
				'kind'   => 'read',
				'fields' => array( 'component' => $part ),
				'needs'  => array( 'component' ),
			),
			'set_component' => array(
				'title'  => 'Rewrite a global component',
				'about'  => 'Replace a global component (the whole header or footer) with block markup and CSS you write, for a layout the design does not have (a button with two lines, columns of your own). A top bar, a sticky header, the logo\'s width and the footer logo are set_header_footer, without markup; after set_component those options no longer reach that part. It shows on every page at once, also on a published site. Same rules as a custom section: get_design_guide part "custom". The markup is one group block around everything; every CSS selector starts with .section. Nothing is kept when a rule is broken: the answer names the line and the reason. undo_change takes it back.',
				'scope'  => 'build',
				'kind'   => 'destructive',
				'fields' => array(
					'component' => $part,
					'markup' => $s::text( 'Block markup, one group block around everything.', WPBun_AI_Builder_Protocol2_Custom::BYTES, 20 ),
					'css'    => $s::text( 'CSS for it. Every selector starts with .section.', WPBun_AI_Builder_Protocol2_Custom_Css::BYTES ),
				),
				'needs'  => array( 'component', 'markup' ),
			),
		);
		$rows['set_header_footer'] = self::options();
		$rows += self::checks();
		foreach ( $rows as $name => $row ) {
			$rows[ $name ] = $row + array( 'run' => array( 'WPBun_AI_Builder_Mcp_Tools_Custom', $name ) );
		}

		return $rows + self::settings() + self::icon();
	}

	/**
	 * check_page and check_site.
	 *
	 * @return array[]
	 */
	private static function checks(): array {
		$s   = 'WPBun_AI_Builder_Mcp_Schema';
		$run = 'WPBun_AI_Builder_Mcp_Tools_Check';

		return array(
			'check_page' => array(
				'title'  => 'Check a page',
				'about'  => 'Read one page as the server draws it and list what a visitor or a search engine would trip over: the heading outline (one h1, no skipped level), sections without words, CSS of a custom section that makes the page scroll sideways on a phone (a fixed width over 390 px, 100vw) or text that cannot be read on its background (contrast under 4.5 to 1), a class of yours that the design also styles, pictures without alt text, without a size, heavy (a large file without smaller sizes) or from another server, example text left over, the SEO check\'s problems and the structured data\'s. Use it after building or changing a page, then fix what it lists. It cannot see the page in a browser: say so to the owner and ask them to look at a phone and a wide screen. mode "layout" gives the sizes instead: per section the width it is laid out in, its columns and whether they stack on a phone, its pictures and the size they are drawn at, its least height and its buttons, with notes on what may not fit a phone.',
				'scope'  => 'read',
				'kind'   => 'read',
				'fields' => array(
					'page' => $s::text( WPBun_AI_Builder_Mcp_Defs_Read::PAGE, 200, 1 ),
					'mode' => $s::choice( 'problems (the default): what to fix. layout: the sizes of each section, worked out from its blocks.', array( 'problems', 'layout' ) ),
				),
				'needs'  => array( 'page' ),
				'run'    => array( $run, 'check_page' ),
			),
			'check_site' => array(
				'title'  => 'Check every page',
				'about'  => 'check_page over every page of the site (40 at most), in short: each page with how many problems it has and the first one, the page with most first.',
				'scope'  => 'read',
				'kind'   => 'read',
				'fields' => array(),
				'run'    => array( $run, 'check_site' ),
			),
		);
	}

	/**
	 * set_header_footer: the header and footer options (WPBun_AI_Builder_Part_Options).
	 *
	 * @return array
	 */
	private static function options(): array {
		$s = 'WPBun_AI_Builder_Mcp_Schema';

		return array(
			'title'  => 'Set the header and footer options',
			'about'  => 'Options of the design\'s header and footer that need no markup: how wide the logo is drawn, whether the footer shows the logo, a header that stays at the top of the window while the visitor scrolls, and a top bar above the header with one line of text, a phone link and a link. Send only what changes; "clear" puts options back to the design\'s own. The options are kept with the site, so the footer still follows new pages, and undo_change takes them back. They do not reach a header or footer rewritten with set_component or in the Site Editor: the answer says so. The header\'s button, phone, email and address are business facts: start_site "facts".',
			'scope'  => 'build',
			'kind'   => 'write',
			'again'  => true,
			'fields' => array(
				'logo_width'    => $s::number( 'How wide the logo is drawn in the header and footer, in px: about 36 for a square mark, 160 to 260 for a logo that is a line of words.', 24, 400 ),
				'footer_logo'   => $s::flag( 'false: the footer shows the name without the logo. true: with it (the design\'s own).' ),
				'sticky_header' => $s::flag( 'true: the header stays at the top of the window while the visitor scrolls.' ),
				'top_bar'       => $s::fields(
					array(
						'text'      => $s::text( 'One short line: "Free estimates, licensed and insured".', 120, 1 ),
						'phone'     => $s::text( 'A phone number, shown as a link that calls it.', 40 ),
						'link_text' => $s::text( 'The words of the link.', 40 ),
						'link'      => $s::text( 'Where the link goes: "/contact/", an https address or "#place".', 300 ),
					),
					array( 'text' ),
					'A thin bar above the header on every page.'
				),
				'clear'         => $s::rows( 'Options to put back to the design\'s own.', $s::choice( 'An option.', WPBun_AI_Builder_Part_Options::FIELDS ), 1, 4 ),
			),
		);
	}

	/**
	 * set_site_icon.
	 *
	 * @return array[]
	 */
	private static function icon(): array {
		$s = 'WPBun_AI_Builder_Mcp_Schema';

		return array(
			'set_site_icon' => array(
				'title'  => 'Set the site icon',
				'about'  => 'The site icon (favicon): the picture in the browser tab, on a phone\'s home screen and beside the site in search results. WordPress prints it on every page. It is square and at least 512 by 512 pixels. From a picture of the media library (bring one in with import_image first): a square one is used as it is. For a logo, "crop" takes a part: {"mode": "auto"} finds the left-most thing (the mark beside the name), {"mode": "trim"} the logo without its plain edges, or x, y, w, h in per cent of the picture. A part that is not square goes on a square: "pad" {"colour": "transparent" (keeps see-through) or "#ffffff", "margin": per cent, default 10}. Always try with "dry_run": true first: the answer has "preview", the address of the icon made, and "part", the pixels used; nothing is kept. Without dry_run the icon is saved as a new picture at 512 by 512 and set. "remove": true takes the icon away. get_site shows the icon; undo_change puts the one before back.',
				'scope'  => 'build',
				'kind'   => 'write',
				'again'  => true,
				'fields' => array(
					'image'   => $s::number( 'The picture\'s id in the media library.', 1, PHP_INT_MAX ),
					'crop'    => $s::fields(
						array(
							'mode' => $s::choice( 'auto: the left-most thing (a logo\'s mark); trim: without plain edges.', array( 'auto', 'trim' ) ),
							'x'    => $s::number( 'Where the part starts, from the left, in per cent.', 0, 100 ),
							'y'    => $s::number( 'From the top, in per cent.', 0, 100 ),
							'w'    => $s::number( 'Its width in per cent of the picture\'s width.', 1, 100 ),
							'h'    => $s::number( 'Its height in per cent of the picture\'s height.', 1, 100 ),
							'size' => $s::number( 'Instead of w and h: a square, its side in per cent of the shorter side.', 1, 100 ),
						),
						array(),
						'The part of the picture to use.'
					),
					'pad'     => $s::fields(
						array(
							'colour' => $s::text( '"transparent", or a colour like #ffffff.', 11, 7 ),
							'margin' => $s::number( 'Room around the part, in per cent of the side (default 10).', 0, 30 ),
						),
						array(),
						'Put the part on a square.'
					),
					'remove'  => $s::flag( 'true: the site has no icon.' ),
					'dry_run' => $s::flag( 'true: make a preview only, change nothing.' ),
				),
				'run'    => array( 'WPBun_AI_Builder_Mcp_Tools_Icon', 'set_site_icon' ),
			),
		);
	}

	/**
	 * The tools for WordPress's general settings.
	 *
	 * @return array[]
	 */
	private static function settings(): array {
		$s   = 'WPBun_AI_Builder_Mcp_Schema';
		$set = 'WPBun_AI_Builder_Mcp_Tools_Settings';

		return array(
			'get_settings' => array(
				'title'  => 'Read the site settings',
				'about'  => 'WordPress\'s general settings: site title and tagline, time zone, date format, posts per page, comments on new posts, whether search engines may list the site, what the feed carries, the home page and the posts page, the address structure (permalinks). Read them before set_settings.',
				'scope'  => 'read',
				'kind'   => 'read',
				'fields' => array(),
				'run'    => array( $set, 'get_settings' ),
			),
			'set_settings' => array(
				'title'  => 'Change the site settings',
				'about'  => 'Change the general and reading settings of the site; send only the ones to change. Takes effect at once, also on a published site. One version: undo_change takes it back (all but permalinks), and the answer gives each value as it was under "previous". Changing "permalinks" changes the address of every post and needs the permission to publish. Users, passwords, plugins, themes and the site language are not changed through this server: the owner does that in WordPress.',
				'scope'  => 'settings',
				'kind'   => 'write',
				'again'  => true,
				'fields' => array(
					'title'          => $s::text( 'The site\'s name.', 120, 1 ),
					'tagline'        => $s::text( 'One line under the name.', 200 ),
					'time_zone'      => $s::text( 'A time zone name: "America/New_York".', 60, 3 ),
					'date_format'    => $s::choice( 'How dates are written (PHP date letters).', $set::DATES ),
					'posts_per_page' => $s::number( 'Posts on one page of the blog.', 1, 50 ),
					'comments'       => $s::choice( 'Whether new posts take comments.', array( 'open', 'closed' ) ),
					'search_engines' => $s::choice( 'visible: search engines may list the site. hidden: they are asked not to.', array( 'visible', 'hidden' ) ),
					'feed'           => $s::choice( 'What the site\'s feed carries of each post: full (the whole post) or summary.', array( 'full', 'summary' ) ),
					'home_page'      => $s::text( 'The path of the published page that is the home page. Empty: the latest posts.', 200 ),
					'posts_page'     => $s::text( 'The path of the published page that lists the posts. Empty: none.', 200 ),
					'permalinks'     => $s::choice( 'The address structure of posts. Needs the permission to publish.', array_keys( $set::PERMALINKS ) ),
				),
				'run'    => array( $set, 'set_settings' ),
			),
		);
	}
}
