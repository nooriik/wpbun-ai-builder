<?php
/**
 * The SEO check of a page, and the summary of the whole site. Plain PHP on what is stored: no outside call, no AI.
 *
 * Every item has a status (good, improve, problem), one sentence that says what is wrong and what to do, a weight,
 * and where possible a `fix` (SEO fields the screen or the AI can save as they are) or an `ask` (a message for the
 * AI, when the fix needs writing). The score of a page is the share of the weights it earns: a good item earns
 * all of its weight, one to improve half, a problem none.
 *
 * evaluate() and validate_graph() are pure: they get arrays and give arrays, and are checked without a WordPress
 * (wordpress/tests/seo.php). page(), index() and site() read WordPress and hand them what they need.
 *
 * It is a checklist of things search engines are known to read. It promises no ranking.
 *
 * This class is the door: the names the rest of the plugin calls, and the check of one page. The work is in
 * WPBun_AI_Builder_Seo_Check_Items (the table of items and the list a check fills), _Rules_Meta, _Rules_Content,
 * _Rules_Media, _Rules_Links and _Rules_Engines (the rules, by group), _Graph (structured data), _Score, _Index
 * (the site as the check reads it), _Page_Data (one page as the rules get it) and _Site (the summary).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * SEO check.
 */
final class WPBun_AI_Builder_Seo_Check {

	const MAX_PAGES = WPBun_AI_Builder_Seo_Check_Items::MAX_PAGES;

	const NEAR = WPBun_AI_Builder_Seo_Check_Items::NEAR;

	const THIN = WPBun_AI_Builder_Seo_Check_Items::THIN;

	const SHORT = WPBun_AI_Builder_Seo_Check_Items::SHORT;

	const HEAVY = WPBun_AI_Builder_Seo_Check_Items::HEAVY;

	const VERY_HEAVY = WPBun_AI_Builder_Seo_Check_Items::VERY_HEAVY;

	/**
	 * Item => group, weight.
	 */
	const ITEMS = WPBun_AI_Builder_Seo_Check_Items::ITEMS;

	/**
	 * Forget what was read (tests, and after a save).
	 */
	public static function reset(): void {
		WPBun_AI_Builder_Seo_Memory::now()->index = null;
	}

	/**
	 * The names of the groups, in the order a screen shows them.
	 *
	 * @return array
	 */
	public static function groups(): array {
		return WPBun_AI_Builder_Seo_Check_Items::groups();
	}

	/**
	 * What is missing from a JSON-LD graph: for every node, the properties its type cannot do without.
	 *
	 * @param array $graph The nodes.
	 * @param array $owner The rating the owner gave, or none.
	 * @return string[] One sentence a problem; empty when the graph is complete.
	 */
	public static function validate_graph( array $graph, array $owner = array() ): array {
		return WPBun_AI_Builder_Seo_Check_Graph::validate( $graph, $owner );
	}

	/**
	 * The check of one page.
	 *
	 * @param array   $page   What page_data() gives.
	 * @param array[] $others The other pages of the site: `id`, `name`, `title` (folded), `description` (folded),
	 *                        `shingles`, `schema`, `live`.
	 * @return array[] The items, in the order of ITEMS.
	 */
	public static function evaluate( array $page, array $others ): array {
		$items = new WPBun_AI_Builder_Seo_Check_Items();
		// A page is compared with the pages that are live: a draft nobody sees is no copy of it.
		$others = array_values(
			array_filter(
				$others,
				static function ( array $other ): bool {
					return ! empty( $other['live'] );
				}
			)
		);
		WPBun_AI_Builder_Seo_Check_Rules_Meta::check( $items, $page, $others );
		WPBun_AI_Builder_Seo_Check_Rules_Content::check( $items, $page, $others );
		WPBun_AI_Builder_Seo_Check_Rules_Media::check( $items, $page );
		WPBun_AI_Builder_Seo_Check_Rules_Links::check( $items, $page );
		WPBun_AI_Builder_Seo_Check_Rules_Engines::check( $items, $page );

		return $items->all();
	}

	/**
	 * The score and the counts of a list of items.
	 *
	 * @param array[] $items The items.
	 * @return array `score` (0 to 100), `counts` (good, improve, problem), `lost` (the weight not earned).
	 */
	public static function score( array $items ): array {
		return WPBun_AI_Builder_Seo_Check_Score::score( $items );
	}

	/**
	 * How many main headings the template of a post adds around its content (the post's title as h1).
	 *
	 * @param WP_Post $post The post.
	 */
	public static function template_h1( WP_Post $post ): int {
		return WPBun_AI_Builder_Seo_Check_Page_Data::template_h1( $post );
	}

	/**
	 * Every page, post and entry of the site with what the check compares: read once a request.
	 *
	 * @return array `pages` (id => data), `paths` (path => id of a live page), `drafts` (path => id), `site_links`
	 *               (paths the header, footer and menu link to), `inbound` (path => how many pages link to it).
	 */
	public static function index(): array {
		return WPBun_AI_Builder_Seo_Check_Index::index();
	}

	/**
	 * The path of a link when it leads to a page of this site, or null (another site, a phone number, a file, an
	 * anchor on the same page).
	 *
	 * @param string $href The link.
	 * @param string $host This site's host.
	 * @return string|null
	 */
	public static function internal( string $href, string $host ) {
		return WPBun_AI_Builder_Seo_Check_Index::internal( $href, $host );
	}

	/**
	 * What evaluate() needs to know about one page.
	 *
	 * @param WP_Post    $post  The post.
	 * @param array|null $draft Fields to check instead of the stored ones.
	 * @return array
	 */
	public static function page_data( WP_Post $post, $draft = null ): array {
		return WPBun_AI_Builder_Seo_Check_Page_Data::page_data( $post, $draft );
	}

	/**
	 * The check of one post, for the screen and the AI.
	 *
	 * @param WP_Post    $post  The post.
	 * @param array|null $draft Fields to check instead of the stored ones.
	 * @return array `post`, `score`, `counts`, `groups` [{id, name, items}], `items`.
	 */
	public static function page( WP_Post $post, $draft = null ): array {
		$items = self::evaluate( self::page_data( $post, $draft ), WPBun_AI_Builder_Seo_Check_Index::others( (int) $post->ID ) );
		$score = self::score( $items );

		return array(
			'post'   => (int) $post->ID,
			'score'  => $score['score'],
			'counts' => $score['counts'],
			'lost'   => $score['lost'],
			'groups' => WPBun_AI_Builder_Seo_Check_Score::grouped( $items ),
			'items'  => $items,
		);
	}

	/**
	 * The whole site: every page with its score, sorted so the one where a fix gains most comes first, and what
	 * is wrong between pages (the same title, the same description, nearly the same words, no link in).
	 *
	 * @return array
	 */
	public static function site(): array {
		return WPBun_AI_Builder_Seo_Check_Site::site();
	}
}
