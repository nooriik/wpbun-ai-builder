<?php
/**
 * The owner's own content tree for a build without AI: the design's sample in shape, with every fact of the sample
 * business taken out and the owner's facts put in (docs/wordpress-builder/round-6-ai-build.md, "Without a
 * connection").
 *
 * A design's sample is about a business that does not exist: an electrician in a made-up town, "started in 2009 with
 * one van", "trusted by 30,000+ customers", with six electrical services and photos of fuse boards. Built for a
 * plumber, none of that may reach his pages. What this class does, in order:
 *
 *   1. Texts that state a sample fact or talk about the sample's trade are swapped for the design's neutral text
 *      (<design folder>/neutral.json), filled with the owner's name, kind of business, areas and the year he gave.
 *   2. The services are the owner's: the Services field, else the services his description names. For the
 *      design's own trade without a list, the sample's services stay. For another trade without one, the service
 *      pages and the services row are left out instead of shipping an electrician's.
 *   3. Sections that are nothing but a fact (client logos, reviews) are left out; a rating's label is emptied.
 *   4. For another trade, photos of the sample's trade are swapped for the design's least trade-specific ones, and
 *      every photo gets a plain description.
 *   5. The sample name, phone and email become the owner's (the sample provider's swap).
 *   6. Every remaining sentence with a number or a claim the owner never wrote, or (for another trade) a word of
 *      the sample's trade, is dropped.
 *   7. The menu and the footer keep only links to pages and sections that are built.
 *
 * The photo pass (step 4) also runs over the pages WPBun's AI wrote, which keep the design's photos.
 *
 * This class is the door: every method hands on to the class that does the work. WPBun_AI_Builder_Own_Content_Facts
 * reads what the owner told us, _Own_Content_Plan makes the tree and its pages, _Own_Content_Photos swaps the
 * photos, _Own_Content_Claims drops the sentences, _Own_Content_Omit leaves sections out and _Own_Content_Paths
 * walks the tree.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The owner's content for a build.
 */
final class WPBun_AI_Builder_Own_Content {

	/**
	 * Claims a sentence may only make when the owner made them: the plugin's copy of WPBun's Copy\FactCheck.
	 */
	const CLAIMS = WPBun_AI_Builder_Own_Content_Claims::CLAIMS;

	/**
	 * Sections whose content is a list that is only true when it is real.
	 */
	const FACT_LISTS = WPBun_AI_Builder_Own_Content_Omit::FACT_LISTS;

	/**
	 * Keys whose values are not text for a reader.
	 */
	const NOT_TEXT = WPBun_AI_Builder_Own_Content_Claims::NOT_TEXT;

	/**
	 * The design's neutral texts and trade words (<design folder>/neutral.json), or an empty array.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 */
	public static function neutral( WPBun_AI_Builder_Design $design ): array {
		return WPBun_AI_Builder_Own_Content_Facts::neutral( $design );
	}

	/**
	 * Whether the owner's business is the trade of the design's sample (for example an electrician).
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 */
	public static function same_trade( WPBun_AI_Builder_Design $design, array $brief ): bool {
		return WPBun_AI_Builder_Own_Content_Facts::same_trade( $design, $brief );
	}

	/**
	 * The owner's services: the Services field, else the ones the description names. Each once, at most eight.
	 *
	 * @param array $brief The checked brief.
	 * @return string[]
	 */
	public static function services( array $brief ): array {
		return WPBun_AI_Builder_Own_Content_Facts::services( $brief );
	}

	/**
	 * The services a description names: the list after "we do / offer / provide / specialise in" or
	 * "services:", or a sentence that is only a list ("Leak repairs, boiler servicing and bathroom fitting.").
	 * At least two, or none.
	 *
	 * @param string $description The owner's words.
	 * @return string[]
	 */
	public static function services_in( string $description ): array {
		return WPBun_AI_Builder_Own_Content_Facts::services_in( $description );
	}

	/**
	 * A year the owner gave for the business ("since 2012", "founded in 2012"), as "since 2012", or ''.
	 *
	 * @param string $description The owner's words.
	 */
	public static function year( string $description ): string {
		return WPBun_AI_Builder_Own_Content_Facts::year( $description );
	}

	/**
	 * The towns or areas served: the Area served field, else the town of the address.
	 *
	 * @param array $brief The checked brief.
	 * @return string[]
	 */
	public static function areas( array $brief ): array {
		return WPBun_AI_Builder_Own_Content_Facts::areas( $brief );
	}

	/**
	 * Everything the owner wrote, lower case: a number or a claim may stand on a page only when it is in here.
	 *
	 * @param array $brief The checked brief.
	 */
	public static function said( array $brief ): string {
		return WPBun_AI_Builder_Own_Content_Facts::said( $brief );
	}

	/**
	 * The header's button of a build without AI: "Ask for a quote" when the owner's description talks of quotes or
	 * estimates, else "Get in touch". WPBun's GenericText::headerCta() makes the same choice.
	 *
	 * @param array $brief The checked brief.
	 */
	public static function cta_label( array $brief ): string {
		return WPBun_AI_Builder_Own_Content_Facts::cta_label( $brief );
	}

	/**
	 * The content tree of a build without AI.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 * @param array                   $swaps  Sample name and contact swaps (find => replace or null).
	 * @return array `content` (the tree) and `omit` (section keys to leave out).
	 */
	public static function build( WPBun_AI_Builder_Design $design, array $brief, array $swaps ): array {
		return WPBun_AI_Builder_Own_Content_Plan::build( $design, $brief, $swaps );
	}

	/**
	 * The plan of pages over the owner's content: sections left out, and a page with no section left goes too.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $built  What build() returned.
	 * @return array[]
	 */
	public static function plan( WPBun_AI_Builder_Design $design, array $built ): array {
		return WPBun_AI_Builder_Own_Content_Plan::plan( $design, $built );
	}

	/**
	 * A neutral text with the owner's words in it, or null when it cannot be written (a year that is not known).
	 * Public for the check that no design's text says a word twice.
	 *
	 * @param mixed $value A string, or {area, none} / {year, none}.
	 * @param array $brief The checked brief.
	 * @return string|null
	 */
	public static function neutral_text( $value, array $brief ) {
		return WPBun_AI_Builder_Own_Content_Plan::neutral_text( $value, $brief );
	}

	/**
	 * The kind of business in a few lower-case words for a sentence: "plumber"; a broad pill ("Trade or home
	 * service") reads as "local business".
	 *
	 * @param array $brief The checked brief.
	 */
	public static function kind_words( array $brief ): string {
		return WPBun_AI_Builder_Own_Content_Facts::kind_words( $brief );
	}

	/**
	 * Photos of the sample's trade swapped for the design's plainer ones, and every photo described plainly.
	 *
	 * @param array                   $tree   A content tree, or the content of one section.
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return array
	 */
	public static function photos( array $tree, WPBun_AI_Builder_Design $design ): array {
		return WPBun_AI_Builder_Own_Content_Photos::photos( $tree, $design );
	}

	/**
	 * Whether a text holds a number or a claim the owner never wrote, or (with terms) a word of the sample's trade.
	 *
	 * @param string   $text  A sentence.
	 * @param string   $said  self::said().
	 * @param string[] $terms Words of the sample's trade.
	 */
	public static function claims( string $text, string $said, array $terms = array() ): bool {
		return WPBun_AI_Builder_Own_Content_Claims::claims( $text, $said, $terms );
	}

	/**
	 * The addresses a link may point at once these pages are built: each page, and the anchors of the front page's
	 * sections; the footer's service area column when the owner gave an area.
	 *
	 * @param array[] $pages The pages of the build (slug, front_page, sections with anchor).
	 * @param bool    $areas Whether the owner gave an area served.
	 * @return array address => true
	 */
	public static function routes( array $pages, bool $areas ): array {
		return WPBun_AI_Builder_Own_Content_Omit::routes( $pages, $areas );
	}

	/**
	 * The links of a list (the menu, the footer's links) that lead to something built. A link to another site, an
	 * email or a phone number stays.
	 *
	 * @param array $links  Each `label` with `href` or `url`.
	 * @param array $routes What routes() returned.
	 * @return array
	 */
	public static function keep_links( array $links, array $routes ): array {
		return WPBun_AI_Builder_Own_Content_Omit::keep_links( $links, $routes );
	}

	/**
	 * The content path of the list the design makes item pages for (for example pages.home.services.services), or ''.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 */
	public static function each_path( WPBun_AI_Builder_Design $design ): string {
		return WPBun_AI_Builder_Own_Content_Paths::each_path( $design );
	}

	/**
	 * The sections a build from the setup wizard leaves out whatever the owner typed: the design's own list
	 * (neutral.json `omit`) and every section that is only a fact the wizard never asks for (client logos, reviews).
	 * The app's copy route leaves out the same (FactSlots). The Pages step lists the sections without them.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return string[] Section keys.
	 */
	public static function always_left_out( WPBun_AI_Builder_Design $design ): array {
		return WPBun_AI_Builder_Own_Content_Omit::always_left_out( $design );
	}

	/**
	 * Lower case, also for letters with an accent.
	 *
	 * @param string $text Text.
	 */
	public static function lower( string $text ): string {
		return WPBun_AI_Builder_Text::lower( $text );
	}
}
