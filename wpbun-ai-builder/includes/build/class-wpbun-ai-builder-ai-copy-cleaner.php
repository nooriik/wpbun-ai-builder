<?php
/**
 * WPBun's answer to the copy step, checked before it is kept (WPBun_AI_Builder_Ai_Copy): only pages with a plain
 * address and the design's own patterns, short plain titles, links that lead somewhere on this site, and for a site
 * started from scratch the plan with the pages assembled from it. The instruction handler checks each page again
 * when it is built.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The check of WPBun's copy.
 */
final class WPBun_AI_Builder_Ai_Copy_Cleaner {

	/**
	 * WPBun's answer, checked: only pages with a plain address and the design's own patterns, short plain titles,
	 * links that lead somewhere on this site. Anything else is dropped; no page at all is an error.
	 *
	 * @param array                   $answer WPBun's answer.
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 * @return array|WP_Error
	 */
	public static function clean( array $answer, WPBun_AI_Builder_Design $design, array $brief ) {
		if ( ( $answer['design'] ?? $design->slug() ) !== $design->slug() || ! is_array( $answer['pages'] ?? null ) ) {
			return new WP_Error( 'wpbun_failed', 'WPBun answered for another design.' );
		}
		$pages = self::pages( $answer['pages'], $design, $brief );
		if ( array() === $pages ) {
			return new WP_Error( 'wpbun_failed', 'WPBun answered without a page.' );
		}

		return array(
			'design'  => $design->slug(),
			'pages'   => $pages,
			'menu'    => self::menu( $answer ),
			'tagline' => is_string( $answer['site']['tagline'] ?? null ) ? WPBun_AI_Builder_Text::cut( sanitize_text_field( $answer['site']['tagline'] ), 160 ) : '',
			'labels'  => self::labels( $answer ),
			'seo'     => self::seo( $answer, array_column( $pages, 'slug' ) ),
			'usage'   => self::usage( $answer ),
		);
	}

	/**
	 * The pages of the answer: a plain address each once, at least one section of the design's own patterns.
	 *
	 * @param array                   $listed The answer's pages.
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 * @return array[] Each `slug`, `title`, `front_page`, `sections`.
	 */
	private static function pages( array $listed, WPBun_AI_Builder_Design $design, array $brief ): array {
		$patterns = $design->patterns();
		$same     = WPBun_AI_Builder_Own_Content_Facts::same_trade( $design, $brief );
		$pages    = array();
		$seen     = array();
		foreach ( array_slice( $listed, 0, 60 ) as $page ) {
			$slug = is_array( $page ) && is_string( $page['slug'] ?? null ) ? strtolower( trim( $page['slug'], '/' ) ) : '';
			if ( 1 !== preg_match( '/^[a-z0-9][a-z0-9\/-]{0,190}$/', $slug ) || isset( $seen[ $slug ] ) || ! is_array( $page['sections'] ?? null ) ) {
				continue;
			}
			$sections = self::sections( $page['sections'], $patterns, $same, $design );
			if ( array() === $sections ) {
				continue;
			}
			$seen[ $slug ] = true;
			$pages[]       = array(
				'slug'       => $slug,
				'title'      => WPBun_AI_Builder_Text::cut( sanitize_text_field( (string) ( $page['title'] ?? $slug ) ), 120 ),
				'front_page' => ! empty( $page['front_page'] ),
				'sections'   => $sections,
			);
		}

		return $pages;
	}

	/**
	 * The sections of one page of the answer: a pattern of the design, a plain key, content; for another trade the
	 * design's plainer photos.
	 *
	 * @param array                   $listed   The page's sections.
	 * @param string[]                $patterns The design's patterns.
	 * @param bool                    $same     Whether the owner is in the trade of the design's sample.
	 * @param WPBun_AI_Builder_Design $design   The design.
	 * @return array[] Each `pattern`, `key`, `content`, and `anchor` when it has one.
	 */
	private static function sections( array $listed, array $patterns, bool $same, WPBun_AI_Builder_Design $design ): array {
		$sections = array();
		foreach ( $listed as $section ) {
			if ( ! is_array( $section ) || ! in_array( (string) ( $section['pattern'] ?? '' ), $patterns, true ) || 1 !== preg_match( '/^[a-z0-9_.-]{1,80}$/i', (string) ( $section['key'] ?? '' ) ) || ! is_array( $section['content'] ?? null ) ) {
				continue;
			}
			$entry = array(
				'pattern' => (string) $section['pattern'],
				'key'     => (string) $section['key'],
				'content' => $same ? $section['content'] : WPBun_AI_Builder_Own_Content_Photos::photos( $section['content'], $design ),
			);
			if ( is_string( $section['anchor'] ?? null ) && 1 === preg_match( '/^[a-z0-9-]{1,60}$/', $section['anchor'] ) ) {
				$entry['anchor'] = $section['anchor'];
			}
			$sections[] = $entry;
		}

		return $sections;
	}

	/**
	 * The menu of the answer: links with a label that lead somewhere on this site.
	 *
	 * @param array $answer WPBun's answer.
	 * @return array[] Each `label`, `url`.
	 */
	private static function menu( array $answer ): array {
		$menu = array();
		foreach ( is_array( $answer['menu'] ?? null ) ? array_slice( $answer['menu'], 0, 20 ) : array() as $item ) {
			$label = is_array( $item ) && is_string( $item['label'] ?? null ) ? WPBun_AI_Builder_Text::cut( sanitize_text_field( $item['label'] ), 60 ) : '';
			$url   = is_array( $item ) ? WPBun_AI_Builder_Content::safe_href( $item['url'] ?? '' ) : '#';
			if ( '' !== $label && '#' !== $url ) {
				$menu[] = array(
					'label' => $label,
					'url'   => $url,
				);
			}
		}

		return $menu;
	}

	/**
	 * The search descriptions of the answer, for the pages that are kept.
	 *
	 * @param array    $answer WPBun's answer.
	 * @param string[] $slugs  The addresses of the kept pages.
	 * @return array address => `description`.
	 */
	private static function seo( array $answer, array $slugs ): array {
		$seo = array();
		foreach ( is_array( $answer['seo'] ?? null ) ? $answer['seo'] : array() as $slug => $fields ) {
			$text = is_array( $fields ) && is_string( $fields['description'] ?? null ) ? WPBun_AI_Builder_Text::cut( sanitize_text_field( $fields['description'] ), 200 ) : '';
			if ( is_string( $slug ) && in_array( $slug, $slugs, true ) && '' !== $text ) {
				$seo[ $slug ] = array( 'description' => $text );
			}
		}

		return $seo;
	}

	/**
	 * What the answer cost, as WPBun reported it: plain values only.
	 *
	 * @param array $answer WPBun's answer.
	 */
	private static function usage( array $answer ): array {
		$usage = array();
		foreach ( array( 'model', 'calls', 'input', 'output', 'cache_read', 'cache_write', 'cost_usd', 'seconds' ) as $field ) {
			$value = $answer['usage'][ $field ] ?? null;
			if ( is_scalar( $value ) ) {
				$usage[ $field ] = is_string( $value ) ? sanitize_text_field( $value ) : $value;
			}
		}

		return $usage;
	}

	/**
	 * The site's own words WPBun wrote besides the tagline (WPBun's WordPressDesign::SITE_TEXTS): the few words
	 * beside the phone number and the header's button. Only these two are taken from the answer's facts; every
	 * other fact stays the owner's own.
	 *
	 * @param array $answer WPBun's answer.
	 * @return array `phoneLabel` and `headerCta`, each only when WPBun wrote it.
	 */
	public static function labels( array $answer ): array {
		$facts  = is_array( $answer['site']['facts'] ?? null ) ? $answer['site']['facts'] : array();
		$labels = array();
		$phone  = is_string( $facts['phoneLabel'] ?? null ) ? WPBun_AI_Builder_Text::cut( sanitize_text_field( $facts['phoneLabel'] ), 60 ) : '';
		if ( '' !== $phone ) {
			$labels['phoneLabel'] = $phone;
		}
		$cta = is_string( $facts['headerCta']['label'] ?? null ) ? WPBun_AI_Builder_Text::cut( sanitize_text_field( $facts['headerCta']['label'] ), 60 ) : '';
		if ( '' !== $cta ) {
			$labels['headerCta'] = $cta;
		}

		return $labels;
	}

	/**
	 * Round 8: WPBun's plan for a site started from scratch, checked (WPBun_AI_Builder_Scratch::clean_plan) and kept
	 * with the pages assembled from it, so the SEO step finds its descriptions as for any kept copy.
	 *
	 * @param array                   $answer WPBun's answer.
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 * @return array|WP_Error
	 */
	public static function clean_plan( array $answer, WPBun_AI_Builder_Design $design, array $brief ) {
		$plan = WPBun_AI_Builder_Scratch_Plan::clean_plan( $answer, $design );
		if ( is_wp_error( $plan ) ) {
			return $plan;
		}
		$built = WPBun_AI_Builder_Scratch_Assembler::assemble( $design, $brief, $plan );
		$kept  = array(
			'design'  => $design->slug(),
			'plan'    => $plan,
			'pages'   => $built['pages'],
			'menu'    => $built['menu'],
			'tagline' => $built['tagline'],
			'seo'     => $built['seo'],
			'usage'   => self::usage( $answer ),
		);
		// Round 9: the look WPBun read from the owner's screenshot, kept only when every value of it passes the
		// plugin's own check (WPBun_AI_Builder_Look::check). The build applies it with set_look.
		if ( is_array( $answer['look'] ?? null ) && class_exists( 'WPBun_AI_Builder_Look' ) && array() === WPBun_AI_Builder_Look::check( $answer['look'], WPBun_AI_Builder_Look::env( $design ) ) ) {
			$kept['look'] = $answer['look'];
		}

		return $kept;
	}
}
