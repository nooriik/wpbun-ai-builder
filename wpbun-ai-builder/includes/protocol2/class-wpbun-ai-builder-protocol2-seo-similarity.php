<?php
/**
 * How alike two service-area pages are, for create_seo_page of protocol 2.
 *
 * Two area pages that differ by the place name only help nobody. The words of a new area page are compared, as
 * runs of four with the place names left out, with every other area page: from WARN_ALIKE on the answer warns,
 * from MAX_ALIKE on the page is refused (both of WPBun_AI_Builder_Protocol2_Seo).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Compares area pages.
 */
final class WPBun_AI_Builder_Protocol2_Seo_Similarity {

	/**
	 * The words of a page without its place names, as runs of words, for "do two area pages say the same".
	 *
	 * @param string   $text   The page's words.
	 * @param string[] $places Place names to leave out.
	 */
	private static function area_shingles( string $text, array $places ): array {
		$seo_text = WPBun_AI_Builder_Protocol2_Above::seo_text();
		$text     = WPBun_AI_Builder_Text::lower( $text );
		foreach ( $places as $place ) {
			$place = WPBun_AI_Builder_Text::lower( trim( $place ) );
			if ( '' !== $place ) {
				$text = str_replace( $place, ' ', $text );
			}
		}

		return $seo_text::shingles( $text );
	}

	/**
	 * The other area pages this text is most like: [ { page, title, percent } ], most alike first.
	 *
	 * @param string $text  The new page's words.
	 * @param string $place Its place.
	 * @param int    $self  The page itself (0 when it is new).
	 */
	private static function alike_areas( string $text, string $place, int $self ): array {
		$out   = array();
		$found = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => 100,
				'meta_key'       => WPBun_AI_Builder_Options::META_SEO_SCHEMA, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => 'area', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'no_found_rows'  => true,
			)
		);
		foreach ( $found as $other ) {
			if ( (int) $other->ID === $self ) {
				continue;
			}
			// Each page's own place: its title words, which name it, are left out with the new page's place.
			$names = array( $place, (string) $other->post_title );
			foreach ( preg_split( '/\s+(?:in|for|near|around)\s+/i', (string) $other->post_title ) as $bit ) {
				$names[] = $bit;
			}
			// How much of what is sent is already on the other page (the design's own words around it do not count).
			$mine  = self::area_shingles( $text, $names );
			$there = self::area_shingles( WPBun_AI_Builder_Text::plain( (string) $other->post_content ), $names );
			$share = array() === $mine ? 0.0 : count( array_intersect_key( $mine, $there ) ) / count( $mine );
			if ( $share >= WPBun_AI_Builder_Protocol2_Seo::WARN_ALIKE ) {
				$out[] = array(
					'page'    => (int) $other->ID,
					'title'   => wp_specialchars_decode( wp_strip_all_tags( (string) $other->post_title ), ENT_QUOTES ),
					'percent' => (int) round( $share * 100 ),
				);
			}
		}
		usort(
			$out,
			static function ( array $a, array $b ): int {
				return $b['percent'] <=> $a['percent'];
			}
		);

		return $out;
	}

	/**
	 * Hold a new area page against the others: refused when it says the same as one of them, warned about the ones
	 * it is close to.
	 *
	 * @param mixed  $words The words of the new page: what was sent as intro, paragraphs and answers.
	 * @param string $place Its place.
	 * @param int    $self  The page itself (0 when it is new).
	 * @return string[]|WP_Error The warnings, one for each page it is close to.
	 */
	public static function warnings( $words, string $place, int $self ) {
		$alike = self::alike_areas( is_string( $words ) ? $words : '', $place, $self );
		if ( array() !== $alike && $alike[0]['percent'] >= (int) round( WPBun_AI_Builder_Protocol2_Seo::MAX_ALIKE * 100 ) ) {
			/* translators: 1: page title, 2: percentage, 3: place. */
			return new WP_Error( 'wpbun_seo_duplicate', sprintf( __( 'This text is %2$d%% the same as the page "%1$s" once the place names are left out. Write what is true for %3$s: the jobs done there, how you get there, what is different. Do not invent facts; ask the owner when you have none.', 'wpbun-ai-builder' ), $alike[0]['title'], $alike[0]['percent'], $place ) );
		}
		$warnings = array();
		foreach ( $alike as $one ) {
			/* translators: 1: page title, 2: percentage. */
			$warnings[] = sprintf( __( 'The words are %2$d%% the same as "%1$s" once the place names are left out. Add what is true for this place only.', 'wpbun-ai-builder' ), $one['title'], $one['percent'] );
		}

		return $warnings;
	}
}
