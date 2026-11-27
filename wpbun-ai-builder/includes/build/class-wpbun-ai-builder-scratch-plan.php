<?php
/**
 * Round 8, "Start from scratch": WPBun's plan answer, checked here as any answer is. Known pages and kinds only,
 * every text plain and cut to its slot's limit, no markup and no address anywhere. The app checked the facts
 * already.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * WPBun's plan, checked.
 */
final class WPBun_AI_Builder_Scratch_Plan {

	/**
	 * WPBun's plan answer, checked here as any answer is: known pages and kinds only, every text plain and cut to
	 * its slot's limit, no markup and no address anywhere. The app checked the facts already.
	 *
	 * @param array                   $answer WPBun's answer (`plan`, `usage`).
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return array|WP_Error The plan.
	 */
	public static function clean_plan( array $answer, WPBun_AI_Builder_Design $design ) {
		$plan  = is_array( $answer['plan'] ?? null ) ? $answer['plan'] : null;
		$kinds = (array) ( WPBun_AI_Builder_Scratch::block( $design )['kinds'] ?? array() );
		if ( ( $answer['design'] ?? $design->slug() ) !== $design->slug() || null === $plan || ! is_array( $plan['pages'] ?? null ) ) {
			return new WP_Error( 'wpbun_failed', 'WPBun answered without a plan.' );
		}
		$pages = array();
		foreach ( array_slice( $plan['pages'], 0, 28 ) as $page ) {
			$id = is_array( $page ) && is_string( $page['page'] ?? null ) ? $page['page'] : '';
			if ( ! in_array( $id, array_merge( WPBun_AI_Builder_Scratch::PAGES, WPBun_AI_Builder_Scratch_Areas::TEMPLATES ), true ) || ! is_array( $page['sections'] ?? null ) ) {
				continue;
			}
			$sections = array();
			foreach ( array_slice( $page['sections'], 0, 10 ) as $section ) {
				$kind = is_array( $section ) && is_string( $section['kind'] ?? null ) ? $section['kind'] : '';
				if ( 'page-header' !== $kind && ! isset( $kinds[ $kind ] ) ) {
					continue;
				}
				$slots      = 'page-header' === $kind ? array( 'eyebrow' => 40, 'title' => 70, 'text' => 200 ) : (array) ( $kinds[ $kind ]['slots'] ?? array() );
				$given      = is_array( $section['values'] ?? null ) ? $section['values'] : array();
				$values     = self::clean_values( $given, $slots );
				// Where the plan sends each button: a word (a page's id or a section of the home page), never an address.
				foreach ( is_array( $given['targets'] ?? null ) ? $given['targets'] : array() as $slot => $to ) {
					if ( isset( $kinds[ $kind ]['buttons'][ $slot ] ) && is_string( $to ) && '' !== sanitize_key( $to ) ) {
						$values['targets'][ $slot ] = sanitize_key( $to );
					}
				}
				$sections[] = array(
					'kind'   => $kind,
					'values' => $values,
				);
			}
			$clean = array(
				'page'     => $id,
				'sections' => $sections,
			);
			foreach ( array( 'service' => 60, 'title' => 24, 'seo' => 160 ) as $field => $max ) {
				if ( is_string( $page[ $field ] ?? null ) && '' !== trim( $page[ $field ] ) ) {
					$clean[ $field ] = WPBun_AI_Builder_Text::cut_words( sanitize_text_field( $page[ $field ] ), $max );
				}
			}
			$pages[] = $clean;
		}
		if ( array() === $pages ) {
			return new WP_Error( 'wpbun_failed', 'WPBun answered without a page.' );
		}

		return array(
			'tagline' => is_string( $plan['tagline'] ?? null ) ? WPBun_AI_Builder_Text::cut_words( sanitize_text_field( $plan['tagline'] ), 160 ) : '',
			'pages'   => $pages,
		);
	}

	/**
	 * Values in the shape of a slot map, every text plain and cut.
	 *
	 * @param array $values The values.
	 * @param array $slots  slot => most characters, or [most] for a list of texts, or [{slot: shape}] for a list.
	 */
	private static function clean_values( array $values, array $slots ): array {
		$out = array();
		foreach ( $slots as $slot => $shape ) {
			$value = $values[ $slot ] ?? null;
			if ( is_int( $shape ) ) {
				$out[ $slot ] = is_string( $value ) ? WPBun_AI_Builder_Text::cut_words( sanitize_text_field( $value ), $shape + 20 ) : '';
				continue;
			}
			$item = is_array( $shape ) ? ( $shape[0] ?? null ) : null;
			$list = array();
			foreach ( is_array( $value ) ? array_slice( array_values( $value ), 0, 14 ) : array() as $entry ) {
				if ( is_int( $item ) ) {
					if ( is_string( $entry ) && '' !== trim( $entry ) ) {
						$list[] = WPBun_AI_Builder_Text::cut_words( sanitize_text_field( $entry ), $item + 20 );
					}
				} elseif ( is_array( $item ) && is_array( $entry ) ) {
					$clean = self::clean_values( $entry, $item );
					// The target of the item's own button (the plans of plan-cards).
					if ( is_string( $entry['to'] ?? null ) && '' !== sanitize_key( $entry['to'] ) ) {
						$clean['to'] = sanitize_key( $entry['to'] );
					}
					$list[] = $clean;
				}
			}
			$out[ $slot ] = $list;
		}

		return $out;
	}
}
