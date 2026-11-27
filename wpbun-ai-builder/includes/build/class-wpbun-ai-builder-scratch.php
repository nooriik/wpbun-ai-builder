<?php
/**
 * Round 8, "Start from scratch" (docs/wordpress-builder/round-8-from-scratch.md): the pages of a site that did not
 * start from a template. A design with a `scratch` block (base) lists section kinds, each with its pattern and slot
 * map; a plan names, for each page, the kinds in order and the words of their slots. This class turns a plan into
 * the pages, the menu and the footer links the build instructions take, in the same shape as WPBun's kept copy
 * (WPBun_AI_Builder_Ai_Copy), so every later step (create_page, set_menu, SEO, Edit with WPBun) works unchanged.
 *
 * One assembler for both paths: the plan WPBun's AI wrote (the copy route's `mode: plan`) and the plain plan this
 * class makes without a connection (offline()). Links are code's work, never the model's: buttons lead to the
 * contact or services page, the services rows to their own pages, the menu and the footer to the pages built.
 *
 * This class is the door: WPBun_AI_Builder_Scratch_Offline makes the plain plan, _Scratch_Plan checks a plan,
 * _Scratch_Assembler turns one into pages (with _Scratch_Sections for the sections of a page) and _Scratch_Pictures
 * picks the photos. What they all ask about a design and a brief stays here.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plans of a site started from scratch.
 */
final class WPBun_AI_Builder_Scratch {

	/**
	 * The pages a plan may have, in menu order. `service` is one page per service.
	 */
	const PAGES = array( 'home', 'services', 'service', 'menu', 'areas', 'features', 'about', 'team', 'pricing', 'faq', 'contact' );

	/**
	 * The fewest towns in the owner's "Area served" for an "Areas we cover" page: one town is a line of the footer,
	 * not a page.
	 */
	const AREAS_MIN = 2;

	/**
	 * Whether a design is built from scratch (it has a `scratch` block with section kinds).
	 *
	 * @param WPBun_AI_Builder_Design|null $design The design.
	 */
	public static function is_scratch( $design ): bool {
		return $design instanceof WPBun_AI_Builder_Design && is_array( $design->manifest()['scratch']['kinds'] ?? null );
	}

	/**
	 * The design's scratch block.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 */
	public static function block( WPBun_AI_Builder_Design $design ): array {
		$block = $design->manifest()['scratch'] ?? array();

		return is_array( $block ) ? $block : array();
	}

	/**
	 * The owner's services as pages: at most six, each with its title and address.
	 *
	 * @param array $brief The checked brief.
	 * @return array[] Each `title`, `slug` (services/<slug>).
	 */
	public static function services( array $brief ): array {
		$items = array();
		// Round 10: a site read from a website keeps every service the brief may hold (eight), any other site six.
		foreach ( array_slice( WPBun_AI_Builder_Own_Content_Facts::services( $brief ), 0, is_array( $brief['website'] ?? null ) ? 8 : 6 ) as $name ) {
			$items[] = array( 'title' => $name );
		}
		$out = array();
		foreach ( WPBun_AI_Builder_Content::with_slugs( $items ) as $item ) {
			$out[] = array(
				'title' => (string) $item['title'],
				'slug'  => 'services/' . $item['slug'],
			);
		}

		return $out;
	}

	/**
	 * The family of the business (food, health, studio, trade, software, other) by the words of its kind and name,
	 * and only then of its description: it decides which optional pages are offered and which photos fit. A word is
	 * matched whole (has_word()), so "pub" is not found in "publish". The same rule as the app's BusinessFamily.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 */
	public static function family( WPBun_AI_Builder_Design $design, array $brief ): array {
		$said     = (string) ( $brief['description'] ?? '' );
		$texts    = array(
			(string) ( $brief['business']['label'] ?? '' ) . ' ' . (string) ( $brief['name'] ?? '' ),
			function_exists( 'mb_substr' ) ? mb_substr( $said, 0, 400, 'UTF-8' ) : substr( $said, 0, 400 ),
		);
		$families = is_array( self::block( $design )['families'] ?? null ) ? array_values( self::block( $design )['families'] ) : array();
		foreach ( $texts as $text ) {
			foreach ( $families as $family ) {
				foreach ( (array) ( $family['words'] ?? array() ) as $word ) {
					if ( is_string( $word ) && self::has_word( $text, $word ) ) {
						return $family;
					}
				}
			}
		}

		return array() === $families ? array() : $families[ count( $families ) - 1 ];
	}

	/**
	 * Whether a text has a word of a family. The word is matched whole, with or without a plural s ("bar" is in
	 * "wine bars", not in "barber"); a word ending in * is the start of a word ("plumb*" is in "plumbing").
	 *
	 * @param string $text The text.
	 * @param string $word The family's word.
	 */
	public static function has_word( string $text, string $word ): bool {
		$stem = '*' === substr( $word, -1 );
		$word = WPBun_AI_Builder_Text::lower( rtrim( $word, '*' ) );
		if ( '' === $word ) {
			return false;
		}
		$end = $stem ? '' : '(?:e?s)?(?![\p{L}\p{N}])';

		return 1 === preg_match( '/(?<![\p{L}\p{N}])' . preg_quote( $word, '/' ) . $end . '/u', WPBun_AI_Builder_Text::lower( $text ) );
	}

	/**
	 * Whether the owner gave an address or opening hours (the `visit` section needs one of them).
	 *
	 * @param array $brief The checked brief.
	 */
	public static function has_place( array $brief ): bool {
		return '' !== trim( (string) ( $brief['contact']['street'] ?? '' ) ) || '' !== trim( (string) ( $brief['contact']['hours'] ?? '' ) );
	}

	/**
	 * Whether the site gets an "Areas we cover" page: the owner named two or more towns, and the design has the
	 * page (`scratch.pages.areas`). The same rule as the app's SitePlanner::offer().
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 */
	public static function has_areas( WPBun_AI_Builder_Design $design, array $brief ): bool {
		return isset( self::block( $design )['pages']['areas'] ) && ( count( WPBun_AI_Builder_Own_Content_Facts::areas( $brief ) ) >= WPBun_AI_Builder_Scratch::AREAS_MIN || WPBun_AI_Builder_Scratch_Areas::has( $brief ) );
	}

	/**
	 * The address of a page of the plan: the design's, and for the areas page of a site whose areas are regions the
	 * hub of the region and town pages (round 10).
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 * @param string                  $id     The page's id.
	 */
	public static function page_slug( WPBun_AI_Builder_Design $design, array $brief, string $id ): string {
		if ( 'areas' === $id && WPBun_AI_Builder_Scratch_Areas::has( $brief ) ) {
			return WPBun_AI_Builder_Scratch_Areas::HUB;
		}

		return (string) ( self::block( $design )['pages'][ $id ]['slug'] ?? $id );
	}

	/**
	 * The plan without a connection: the design's `scratch.offline` pages with the owner's own words in them (the
	 * name, the kind of business, the description, the services and the town). No claim the owner did not make.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 * @return array {tagline, pages: [{page, service?, title?, sections: [{kind, values}]}]}
	 */
	public static function offline( WPBun_AI_Builder_Design $design, array $brief ): array {
		return WPBun_AI_Builder_Scratch_Offline::offline( $design, $brief );
	}

	/**
	 * WPBun's plan answer, checked here as any answer is: known pages and kinds only, every text plain and cut to
	 * its slot's limit, no markup and no address anywhere. The app checked the facts already.
	 *
	 * @param array                   $answer WPBun's answer (`plan`, `usage`).
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return array|WP_Error The plan.
	 */
	public static function clean_plan( array $answer, WPBun_AI_Builder_Design $design ) {
		return WPBun_AI_Builder_Scratch_Plan::clean_plan( $answer, $design );
	}

	/**
	 * A plan as the pages, the menu and the footer links of the build, in the shape of WPBun's kept copy.
	 * The pages every site has (home, about, contact, and with services the services page and one page per
	 * service) come from the plan, or from the plain plan when the plan left one out.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 * @param array                   $plan   A plan (clean_plan() or offline()).
	 * @return array `design`, `pages`, `menu`, `links`, `tagline`, `seo`, `plan`.
	 */
	public static function assemble( WPBun_AI_Builder_Design $design, array $brief, array $plan ): array {
		return WPBun_AI_Builder_Scratch_Assembler::assemble( $design, $brief, $plan );
	}

	/**
	 * The pictures of this build: the design's photos for the family of the business (`scratch.photos.families`),
	 * each {src, alt}. Nothing is ever fetched: they are files of the design, put in the media library when a page
	 * that shows one is built. A family without photos has none, and its slots draw the panel in the site's colours.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 * @return array[] Each `src`, `alt`.
	 */
	public static function pictures( WPBun_AI_Builder_Design $design, array $brief ): array {
		return WPBun_AI_Builder_Scratch_Pictures::pictures( $design, $brief );
	}
}
