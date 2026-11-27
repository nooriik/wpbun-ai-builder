<?php
/**
 * The guide's part "seo": how Claude does the SEO of a small business site with the builder's own tools, in order,
 * and what it never does (ratings made up, the whole site shut out, tags printed twice next to an SEO plugin).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Guide part "seo".
 */
final class WPBun_AI_Builder_Mcp_Guide_Seo {

	/**
	 * The part.
	 */
	public static function part(): array {
		return array(
			'order'   => array(
				'1. get_seo without a page. Read "alarms" first: a site hidden from search engines, or another SEO plugin doing the tags (then WPBun\'s SEO settings are not used, Claude changes that plugin\'s settings nowhere, and asks the owner to deactivate it to use these settings).',
				'2. Business details (set_site_seo business): only what the owner confirmed. type is the closest kind (HousePainter, Plumber...), or Organization for a business without a place customers visit. geo "lat, long" only when the owner gave it or it is on their map listing.',
				'3. Titles: title_pattern for all pages, kind_titles for one kind (a "service" type: "%title% in Leeds %sep% %site%"), home_title and home_description for the home page. A title is at most 60 characters, a description 120 to 155; get_seo on a page warns beyond that. A title or description the build filled in gives way to these; one set with set_page_seo wins over them, and get_seo (overridden) and set_site_seo (warnings) name the pages where a setting does not show.',
				'4. Each important page: get_seo with page, then set_seo title and description written for that page.',
				'5. Indexing: the defaults keep search results, dates, authors and attachment pages out; tags and categories are in. Change noindex only with a reason.',
				'6. Sitemap at /wp-sitemap.xml, named in robots.txt, with each page\'s pictures. sitemap.exclude for pages that should not be found (thank-you pages); never the home page (set_site_seo warns).',
				'6b. For AI assistants: /llms.txt lists the pages, /llms-full.txt holds their words. llms {on, full, intro, exclude}: intro is a few plain sentences of the owner\'s about the business; exclude is its own list, so a page left out of the sitemap is still in llms.txt unless it is in llms.exclude too.',
				'7. AI crawlers: ask the owner. "block" for training crawlers (GPTBot, ClaudeBot, Google-Extended, CCBot...) keeps the content out of training; search crawlers (OAI-SearchBot, Claude-SearchBot, PerplexityBot) bring visitors from AI answers. Blocking Google-Extended does not affect Google Search.',
				'8. Social: social_image (a 1200 by 630 picture), social.twitter, social.facebook.',
				'9. Verification: the owner pastes the code or meta tag from Google Search Console, Bing Webmaster Tools, Pinterest or Yandex; verify takes either.',
				'10. Redirects: get_seo lists not_found; set_redirect the ones with real use to the page that replaced them. 410 for something gone for good. A page or post given a new address sends its old one on by itself.',
				'11. Many pages: set_seo_bulk with dry_run first, show the owner the diff, then the same call without dry_run. Posts are named by their number.',
				'12. Categories and tags: get_seo lists them (terms); set_term_seo gives a used one its own title and description, or keep_out for a thin one.',
				'13. Pictures: list_media missing_alt, then set_alt_texts with what each picture really shows; it also fills the empty alt of the image blocks that show it.',
				'14. Links: suggest_links without a page gives the orphans, with a page the pages its words name; add a few links with set_text where they read well.',
			),
			'never'   => array(
				'Never a rating that the owner did not give with its source: rating {value, count, source} is copied from their real reviews (for example their Google profile), never estimated. Review stars from made-up numbers break Google\'s rules.',
				'Never shut the whole site out in robots.txt: to hide a site while it is built use set_settings "search_engines": "hidden", and tell the owner to switch it back.',
				'Never print SEO tags with another tool next to an active SEO plugin.',
			),
			'schema'  => 'The structured data is made by the plugin: LocalBusiness (or the type) with address, hours, areas, price range, geo, profiles (sameAs) and logo on the home, about and contact pages; FAQPage from a page\'s questions (details blocks); Service on service and area pages (set_seo schema); BreadcrumbList on every page; BlogPosting on posts. A shop\'s product pages carry WooCommerce\'s own Product data; the plugin adds none beside it. Other languages: the filter wpbun_ai_builder_seo_alternates prints hreflang links. get_seo with a page shows it and its problems.',
			'example' => array(
				'tool'      => 'set_site_seo',
				'arguments' => array(
					'settings' => array(
						'kind_titles' => array( 'page' => '%title% %sep% %site%' ),
						'home_title'  => 'House Painters in Leeds | Oakline Painting Co.',
						'business'    => array(
							'type'  => 'HousePainter',
							'areas' => array( 'Leeds', 'Wakefield' ),
						),
						'robots'      => array( 'ai' => array( 'GPTBot' => 'block', 'OAI-SearchBot' => 'allow' ) ),
						'sitemap'     => array( 'exclude' => array( 41 ) ),
					),
				),
			),
		);
	}
}
