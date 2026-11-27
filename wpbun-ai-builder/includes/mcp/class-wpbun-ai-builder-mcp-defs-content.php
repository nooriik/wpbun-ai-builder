<?php
/**
 * The tools for the blog, SEO and undo (WPBun_AI_Builder_Mcp_Tools says what a row holds). Carried out by
 * WPBun_AI_Builder_Mcp_Tools_Content.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The post, SEO and history tools.
 */
final class WPBun_AI_Builder_Mcp_Defs_Content {

	/**
	 * The rows.
	 *
	 * @return array[]
	 */
	public static function rows(): array {
		$rows = self::blog() + self::seo() + self::undo();
		foreach ( $rows as $name => $row ) {
			$rows[ $name ] = $row + array( 'run' => array( 'WPBun_AI_Builder_Mcp_Tools_Content', $name ) );
		}

		return $rows;
	}

	/**
	 * The blog.
	 *
	 * @return array[]
	 */
	private static function blog(): array {
		$s = 'WPBun_AI_Builder_Mcp_Schema';

		return array(
			'set_up_blog'   => array(
				'title'  => 'Set up the blog',
				'about'  => 'Make the page that lists the blog posts and add it to the menu. Needs a published home page first, because it changes a setting of the live site.',
				'scope'  => 'edit',
				'kind'   => 'write',
				'again'  => true,
				'fields' => array(
					'title' => $s::text( 'The page\'s title. Default: Blog.', 120, 1 ),
					'path'  => $s::text( 'Its path. Default: blog.', 80, 1 ),
				),
			),
			'create_post'   => array(
				'title'  => 'Write a blog post',
				'about'  => 'Write a blog post, a draft unless status says otherwise. ' . WPBun_AI_Builder_Mcp_Defs_Blog::FIELDS_ABOUT . ' Read the guide part "blog" first. One version: undo_change moves the post to the Trash.',
				'scope'  => 'edit',
				'kind'   => 'write',
				'fields' => WPBun_AI_Builder_Mcp_Defs_Blog::fields(),
				'needs'  => array( 'title' ),
			),
		);
	}

	/**
	 * SEO.
	 *
	 * @return array[]
	 */
	private static function seo(): array {
		$s    = 'WPBun_AI_Builder_Mcp_Schema';
		$page = $s::text( WPBun_AI_Builder_Mcp_Defs_Read::PAGE, 200, 1 );

		return array(
			'set_page_seo'  => array(
				'title'  => 'Set a page\'s SEO',
				'about'  => 'Set what search engines and social sites show for one page: its title (' . WPBun_AI_Builder_Seo_Text::TITLE_CHARS . ' characters at most), its description (' . WPBun_AI_Builder_Seo_Text::DESCRIPTION_CHARS . ' at most, best 120 to ' . WPBun_AI_Builder_Seo_Text::DESCRIPTION_CHARS . '), the phrase it should be found for, whether it may be listed and its links followed, the address search engines should treat as the original, the title, description and picture of a shared link, and the kind of structured data the page carries. Every page needs its own title and description. get_seo with the page shows the structured data it emits and what is wrong with it.',
				'scope'  => 'edit',
				'kind'   => 'write',
				'again'  => true,
				'fields' => array(
					'page'        => $page,
					'title'       => $s::text( 'The title a search engine shows.', WPBun_AI_Builder_Seo_Text::TITLE_CHARS, 1 ),
					'description' => $s::text( 'The sentence under it.', WPBun_AI_Builder_Seo_Text::DESCRIPTION_CHARS, 1 ),
					'focus'       => $s::text( 'The words the page should be found for.', 80 ),
					'noindex'     => $s::flag( 'True to keep the page out of search engines.' ),
					'nofollow'    => $s::flag( 'True to ask search engines not to follow the page\'s links.' ),
					'canonical'   => $s::text( 'The original address of this content, when another page holds the same: a path of this site or an https address. Empty: the page itself.', 500 ),
					'social_title'       => $s::text( 'The title of a shared link (Facebook, LinkedIn, messages). Empty: the SEO title.', 70 ),
					'social_description' => $s::text( 'The sentence of a shared link. Empty: the description.', 200 ),
					'social_image'       => $s::number( 'The picture of a shared link: a picture id of the media library (1200 by 630 is best). 0: the site\'s default.', 0, PHP_INT_MAX ),
					'schema'             => $s::choice( 'The structured data of the page beyond the business and the breadcrumbs: service (a Service the business offers), area (a place it serves), faq (FAQPage from the page\'s questions), about (AboutPage), contact (ContactPage). Empty: plain WebPage.', WPBun_AI_Builder_Seo_Fields::SCHEMAS ),
				),
				'needs'  => array( 'page' ),
			),
			'set_site_seo'  => array(
				'title'  => 'Set site-wide SEO',
				'about'  => 'Change the SEO settings of the whole site; send only what changes. get_seo without a page shows them. Titles: title_pattern, home_pattern (%title% %site% %tagline% %sep%), separator, home_title, home_description, kind_titles {post type: pattern}. Indexing: noindex {search, tags, categories, dates, authors, attachments: true = kept out of search results}, attachments ("redirect" a picture\'s own page, or "keep"). sitemap {on, skip: [post types], exclude: [page ids]}. robots {extra: lines for robots.txt, ai: {GPTBot, OAI-SearchBot, ClaudeBot, Claude-SearchBot, Google-Extended, Applebot-Extended, PerplexityBot, CCBot, Bytespider, meta-externalagent: "allow"|"block"|""}, block_site: true only to confirm shutting the whole site out}. social_image (picture id), social {twitter: @handle, facebook: page address}. verify {google, bing, pinterest, yandex}: the code or the whole meta tag. llms {on: /llms.txt, full: /llms-full.txt (every page\'s words), intro (500 characters), exclude: [page ids], apart from sitemap.exclude}. business, only details the owner confirmed: type (Organization, LocalBusiness or a kind of it: Electrician, Plumber, HVACBusiness, RoofingContractor, GeneralContractor, HousePainter, Locksmith, MovingCompany, HomeAndConstructionBusiness, ProfessionalService, AutoRepair, Dentist, MedicalBusiness, LegalService, AccountingService, RealEstateAgent, Restaurant, CafeOrCoffeeShop, Bakery, HairSalon, BeautySalon, HealthClub, Store, LodgingBusiness, TravelAgency, ChildCare, VeterinaryCare), name, phone, email, street, locality, region, postal_code, country, hours ("Mon-Fri 8am-5pm, Sat 9-1", kept as "Monday to Friday 08:00 to 17:00; Saturday 09:00 to 13:00"), areas [list], price_range, profiles [https list], geo ("lat, long"). rating {value, count, source}: ONLY the owner\'s real review numbers with where they come from, never made up; {} removes it. Whether search engines may list the site at all is set_settings "search_engines".',
				'scope'  => 'settings',
				'kind'   => 'write',
				'again'  => true,
				'fields' => array(
					'settings' => $s::open( 'The settings to change, by the names get_seo gives: title_pattern, home_pattern, separator, social_image, verify, llms, business.' ),
				),
				'needs'  => array( 'settings' ),
			),
			'set_redirect'  => array(
				'title'  => 'Set a redirect',
				'about'  => 'Send an old address on to a new one, or mark it gone. code 301 (moved for good, the usual), 302 (for a while), 410 (gone: no "to"), 0 (remove the redirect). "to" is a path of this site or a full https address. A redirect to itself, a chain (to an address that is itself redirected) or a loop is refused. regex (off by default) makes "from" a pattern; use it only when many old addresses follow one rule. Pages that move get their old address sent on by themselves. get_seo without a page lists the redirects with their use counts, and the addresses visitors asked for that were not found. One version: undo_change takes it back.',
				'scope'  => 'settings',
				'kind'   => 'write',
				'again'  => true,
				'fields' => array(
					'from'  => $s::text( 'The old address or its path, like /old-services/ (a pattern when regex).', 200, 1 ),
					'to'    => $s::text( 'The new address: a path like /services/ or https://...', 500 ),
					'code'  => $s::number( '301 (the default), 302, 410, or 0 to remove.', 0, 410 ),
					'regex' => $s::flag( 'from is a regular expression (off by default).' ),
				),
				'needs'  => array( 'from' ),
			),
		);
	}

	/**
	 * Undo.
	 *
	 * @return array[]
	 */
	private static function undo(): array {
		$s = 'WPBun_AI_Builder_Mcp_Schema';

		return array(
			'undo_change'   => array(
				'title'  => 'Undo a change',
				'about'  => 'Take one change back: everything it changed gets the state it had before. "version" is the id a writing tool answered, or one from list_history. A page that the change made goes to the Trash, where the owner can get it back. Later changes to the same page or part go with it, so take the newest back first when you undo several. The answer\'s "history" says how many changes can still be taken back. The undo is itself a version.',
				'scope'  => 'edit',
				'kind'   => 'write',
				'fields' => array(
					'version' => $s::text( 'The version\'s id.', 40, 4 ),
				),
				'needs'  => array( 'version' ),
			),
			'batch'         => array(
				'title'  => 'Make several changes as one',
				'about'  => 'Run up to ' . WPBun_AI_Builder_Mcp_Batch::MOST . ' calls of the tools that change the site, in order, as one step: undo_change with any of its versions takes the whole batch back. When one call is refused, the calls before it are taken back and nothing is changed; the answer names the call. Each call is {"tool": name, "arguments": {...}} as the tool takes them on its own. Not for ' . implode( ', ', WPBun_AI_Builder_Mcp_Batch::NOT ) . ' or the tools that only read. Each call counts toward the changes allowed per hour. A long batch stops between two calls when the time of one request is used up: the rest comes back under "left"; send it as another batch with "done" from the answer, which counts the progress. dry_run checks every call without changing anything (a call that needs an earlier one, such as a section on a page the batch makes, is checked only for real).',
				'scope'  => 'edit',
				'kind'   => 'destructive',
				'fields' => array(
					'calls' => $s::rows(
						'The calls, in order.',
						$s::fields(
							array(
								'tool'      => $s::text( 'The tool\'s name.', 40, 3 ),
								'arguments' => $s::open( 'Its arguments, as the tool takes them.' ),
							),
							array( 'tool' )
						),
						1,
						WPBun_AI_Builder_Mcp_Batch::MOST
					),
					'done'  => $s::number( 'For the rest of a long job: how many calls ran in the batches before ("done" of the last answer).', 0, 10000 ),
				),
				'needs'  => array( 'calls' ),
				'run'    => array( 'WPBun_AI_Builder_Mcp_Batch', 'run' ),
			),
		);
	}
}
