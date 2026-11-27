<?php
/**
 * The content tree of a build without AI and the plan of pages over it: the design's sample in shape, the neutral
 * texts filled with the owner's words, the facts of the site, the owner's services, and what is left out
 * (WPBun_AI_Builder_Own_Content, in the order written there).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The owner's content tree and its plan of pages.
 */
final class WPBun_AI_Builder_Own_Content_Plan {

	/**
	 * The content tree of a build without AI.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 * @param array                   $swaps  Sample name and contact swaps (find => replace or null).
	 * @return array `content` (the tree) and `omit` (section keys to leave out).
	 */
	public static function build( WPBun_AI_Builder_Design $design, array $brief, array $swaps ): array {
		// The sample's name, phone and email first, so a neutral text that names the owner is not swapped again.
		$content = WPBun_AI_Builder_Own_Content_Claims::swap_tree( $design->generated( 'content' ), $swaps );
		$neutral = WPBun_AI_Builder_Own_Content_Facts::neutral( $design );
		$same    = WPBun_AI_Builder_Own_Content_Facts::same_trade( $design, $brief );
		$set     = self::neutral_texts( $content, $neutral, $brief );
		self::site_facts( $content, $set, $brief );
		$left = self::own_services( $content, $design, $brief, $same );

		// Sections that are nothing but a fact, and labels beside a rating.
		$omit = array_merge( $left['omit'], (array) ( $neutral['omit'] ?? array() ), WPBun_AI_Builder_Own_Content_Omit::fact_sections( $design ) );
		WPBun_AI_Builder_Own_Content_Claims::blank_ratings( $content );

		if ( ! $same ) {
			$content = WPBun_AI_Builder_Own_Content_Photos::photos( $content, $design );
		}
		$content = WPBun_AI_Builder_Own_Content_Claims::scrub_tree( $content, WPBun_AI_Builder_Own_Content_Facts::said( $brief ), $same ? array() : (array) ( $neutral['sample_trade']['terms'] ?? array() ), $set );

		return array(
			'content'    => $content,
			'omit'       => array_values( array_unique( $omit ) ),
			'omit_pages' => $left['omit_pages'],
		);
	}

	/**
	 * The design's neutral texts, filled with the owner's words, written over the sample's.
	 *
	 * @param array $content The tree, changed in place.
	 * @param array $neutral The design's neutral.json.
	 * @param array $brief   The checked brief.
	 * @return array path => true, for every path written.
	 */
	private static function neutral_texts( array &$content, array $neutral, array $brief ): array {
		$set = array();
		foreach ( (array) ( $neutral['texts'] ?? array() ) as $path => $value ) {
			$text = self::neutral_text( $value, $brief );
			if ( null === $text || null === WPBun_AI_Builder_Content::get( $content, (string) $path ) && 0 !== strpos( (string) $path, 'site.' ) ) {
				continue;
			}
			WPBun_AI_Builder_Own_Content_Paths::set( $content, (string) $path, $text );
			$set[ (string) $path ] = true;
		}

		return $set;
	}

	/**
	 * The facts of the site: the owner's, never the sample's.
	 *
	 * @param array $content The tree, changed in place.
	 * @param array $set     path => true for the paths written so far; added to.
	 * @param array $brief   The checked brief.
	 */
	private static function site_facts( array &$content, array &$set, array $brief ): void {
		$content['site']['name']        = (string) ( $brief['name'] ?? '' );
		$content['site']['serviceArea'] = WPBun_AI_Builder_Own_Content_Facts::areas( $brief );
		$content['site']['credentials'] = array();
		$content['site']['hours']       = array();
		$year                           = WPBun_AI_Builder_Own_Content_Facts::year( (string) ( $brief['description'] ?? '' ) );
		if ( '' !== $year ) {
			$content['site']['founded'] = (int) substr( $year, -4 );
		} else {
			unset( $content['site']['founded'] );
		}
		// The header's button: the sample's names the sample business's action ("Schedule Now"); a plain ask from the
		// brief instead, unless the design's neutral.json gives one. The words beside the phone number the same way.
		if ( is_array( $content['site']['headerCta'] ?? null ) && ! isset( $set['site.headerCta.label'] ) ) {
			$content['site']['headerCta']['label'] = WPBun_AI_Builder_Own_Content_Facts::cta_label( $brief );
			$set['site.headerCta.label']           = true;
		}
		if ( is_string( $content['site']['phoneLabel'] ?? null ) && ! isset( $set['site.phoneLabel'] ) ) {
			$content['site']['phoneLabel'] = __( 'Call us', 'wpbun-ai-builder' );
			$set['site.phoneLabel']        = true;
		}
	}

	/**
	 * The services: the owner's in the list the design makes item pages for, or, for another trade without a list,
	 * the sections and pages that show the list left out.
	 *
	 * @param array                   $content The tree, changed in place.
	 * @param WPBun_AI_Builder_Design $design  The design.
	 * @param array                   $brief   The checked brief.
	 * @param bool                    $same    Whether the owner is in the trade of the design's sample.
	 * @return array `omit` (section keys) and `omit_pages` (page addresses).
	 */
	private static function own_services( array &$content, WPBun_AI_Builder_Design $design, array $brief, bool $same ): array {
		$omit       = array();
		$omit_pages = array();
		// The Services field always wins. Services read from the description replace the template's only when the
		// owner is in another trade: an electrician on the electrician template who mentions three of his services
		// in passing keeps the template's full set (each of them his trade's), as the coordinator's rule asks.
		$services = $same && array() === array_filter( (array) ( $brief['services'] ?? array() ), 'is_string' ) ? array() : WPBun_AI_Builder_Own_Content_Facts::services( $brief );
		$each     = WPBun_AI_Builder_Own_Content_Paths::each_path( $design );
		if ( '' !== $each && ( array() !== $services || ! $same ) ) {
			$sample = WPBun_AI_Builder_Content::get( $content, $each );
			$sample = is_array( $sample ) ? array_values( array_filter( $sample, 'is_array' ) ) : array();
			$list   = array();
			foreach ( $services as $i => $name ) {
				$item = array( 'title' => $name );
				if ( array() !== $sample && isset( $sample[ $i % count( $sample ) ]['photo'] ) ) {
					$item['photo'] = $sample[ $i % count( $sample ) ]['photo'];
				}
				$list[] = $item;
			}
			WPBun_AI_Builder_Own_Content_Paths::set( $content, $each, $list );
			// The sample's per-service texts are about its own services: the design's default texts take over.
			if ( is_array( $content['details']['services'] ?? null ) ) {
				$content['details']['services'] = array();
			}
			if ( array() === $list ) {
				$omit       = WPBun_AI_Builder_Own_Content_Omit::sections_over( $design, $each );
				$omit_pages = WPBun_AI_Builder_Own_Content_Omit::pages_over( $design, $omit );
			}
		}

		return array(
			'omit'       => $omit,
			'omit_pages' => $omit_pages,
		);
	}

	/**
	 * The plan of pages over the owner's content: sections left out, and a page with no section left goes too.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $built  What build() returned.
	 * @return array[]
	 */
	public static function plan( WPBun_AI_Builder_Design $design, array $built ): array {
		$pages = array();
		foreach ( $design->plan_for( $built['content'] ) as $page ) {
			if ( in_array( (string) $page['slug'], (array) ( $built['omit_pages'] ?? array() ), true ) ) {
				continue;
			}
			$page['sections'] = array_values(
				array_filter(
					$page['sections'],
					static function ( array $section ) use ( $built ): bool {
						return ! in_array( (string) $section['key'], $built['omit'], true );
					}
				)
			);
			if ( array() !== $page['sections'] ) {
				$pages[] = $page;
			}
		}

		return $pages;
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
		$areas = WPBun_AI_Builder_Own_Content_Facts::areas( $brief );
		$year  = WPBun_AI_Builder_Own_Content_Facts::year( (string) ( $brief['description'] ?? '' ) );
		if ( is_array( $value ) ) {
			if ( isset( $value['area'] ) ) {
				$value = array() !== $areas ? $value['area'] : ( $value['none'] ?? null );
			} elseif ( isset( $value['year'] ) ) {
				$value = '' !== $year ? $value['year'] : ( $value['none'] ?? null );
			}
		}
		if ( ! is_string( $value ) ) {
			return null;
		}
		if ( '@description' === $value ) {
			return self::whole_sentences( (string) ( $brief['description'] ?? '' ), 320 );
		}
		$kind = WPBun_AI_Builder_Own_Content_Facts::kind_words( $brief );
		// A word in front of the kind that the kind starts with is said once: "Your local %kind%" with the kind
		// "local business" reads "Your local business", never "Your local local business".
		$first = strtolower( (string) strtok( $kind, ' ' ) );
		$value = (string) preg_replace_callback(
			'/\b(\p{L}+)\s+(%(?:kind|Kind)%)/u',
			static function ( array $m ) use ( $first ): string {
				return strtolower( $m[1] ) === $first ? $m[2] : $m[0];
			},
			$value
		);

		return strtr(
			$value,
			array(
				'%name%'    => (string) ( $brief['name'] ?? '' ),
				'%Kind%'    => WPBun_AI_Builder_Text::upper_first( $kind ),
				'%kind%'    => $kind,
				'%a_kind%'  => ( preg_match( '/^[aeiou]/i', $kind ) ? 'an ' : 'a ' ) . $kind,
				'%area%'    => (string) ( $areas[0] ?? '' ),
				'%area_in%' => array() !== $areas ? ' in ' . $areas[0] : '',
				'%areas%'   => self::listing( $areas ),
				'%year%'    => $year,
				'%cta%'     => WPBun_AI_Builder_Own_Content_Facts::cta_label( $brief ),
			)
		);
	}

	/**
	 * The whole sentences of a text that fit in a length.
	 *
	 * @param string $text The text.
	 * @param int    $max  The most characters.
	 */
	private static function whole_sentences( string $text, int $max ): string {
		$text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
		if ( WPBun_AI_Builder_Text::length( $text ) <= $max ) {
			return $text;
		}
		$kept = '';
		foreach ( (array) preg_split( '/(?<=[.!?])\s+/u', $text ) as $sentence ) {
			$next = '' === $kept ? (string) $sentence : $kept . ' ' . $sentence;
			if ( WPBun_AI_Builder_Text::length( $next ) > $max ) {
				break;
			}
			$kept = $next;
		}

		return $kept;
	}

	/**
	 * "a, b and c".
	 *
	 * @param string[] $items Items.
	 */
	private static function listing( array $items ): string {
		if ( count( $items ) < 2 ) {
			return (string) ( $items[0] ?? '' );
		}
		$last = array_pop( $items );

		return implode( ', ', $items ) . ' and ' . $last;
	}
}
