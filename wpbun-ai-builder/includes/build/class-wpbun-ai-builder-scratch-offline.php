<?php
/**
 * Round 8, "Start from scratch": the plan without a connection. The design's `scratch.offline` pages with the
 * owner's own words in them (the name, the kind of business, the description, the services and the town). No claim
 * the owner did not make.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The plain plan of a site started from scratch.
 */
final class WPBun_AI_Builder_Scratch_Offline {

	/**
	 * The plan without a connection: the design's `scratch.offline` pages with the owner's own words in them (the
	 * name, the kind of business, the description, the services and the town). No claim the owner did not make.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 * @return array {tagline, pages: [{page, service?, title?, sections: [{kind, values}]}]}
	 */
	public static function offline( WPBun_AI_Builder_Design $design, array $brief ): array {
		$offline  = is_array( WPBun_AI_Builder_Scratch::block( $design )['offline'] ?? null ) ? WPBun_AI_Builder_Scratch::block( $design )['offline'] : array();
		$services = WPBun_AI_Builder_Scratch::services( $brief );
		$pages    = array();
		foreach ( array( 'home', 'about', 'services', 'service', 'areas', 'contact' ) as $id ) {
			if ( in_array( $id, array( 'services', 'service' ), true ) && array() === $services ) {
				continue;
			}
			if ( 'areas' === $id && ! WPBun_AI_Builder_Scratch::has_areas( $design, $brief ) ) {
				continue;
			}
			foreach ( 'service' === $id ? $services : array( null ) as $service ) {
				$sections = array();
				foreach ( (array) ( $offline[ $id ] ?? array() ) as $section ) {
					$kind = is_array( $section ) ? (string) ( $section['kind'] ?? '' ) : '';
					if ( ( 'service-list' === $kind && array() === $services ) || ( 'visit' === $kind && ! WPBun_AI_Builder_Scratch::has_place( $brief ) ) ) {
						continue;
					}
					$values = self::fill_words( (array) ( $section['values'] ?? array() ), $brief, $services, null === $service ? '' : $service['title'] );
					// A list with nothing to list (the other services of a business with one service) is no section.
					if ( array_key_exists( 'items', $values ) && array() === $values['items'] ) {
						continue;
					}
					$sections[] = array(
						'kind'   => $kind,
						'values' => $values,
					);
				}
				$page = array(
					'page'     => $id,
					'sections' => $sections,
				);
				if ( null !== $service ) {
					$page['service'] = $service['title'];
				}
				$pages[] = $page;
			}
		}

		return array(
			'tagline' => self::fill_words( array( 't' => '%Kind%%area_in%' ), $brief, $services, '' )['t'],
			'pages'   => $pages,
		);
	}

	/**
	 * The owner's words in a section's offline values (WPBun_AI_Builder_Scratch_Words): %name%, %Kind%, %kind%,
	 * %Trade% (the people of the trade or the first service, for "%Trade% in <place>"), %area_in%, %areas% (the
	 * towns served as "a, b and c"), %said% (the first sentence of the description), %description% (its sentences
	 * as paragraphs), %services% (the service rows), %other_services% (the rows without the page's own service),
	 * %services_line% (the first services as "a, b and c"), %facts% (questions the facts answer), %service%,
	 * %service_lower% (the service's name for the middle of a sentence: WPBun_AI_Builder_Content::mid_sentence(),
	 * so "EV charger installation" keeps its capitals).
	 *
	 * @param array  $values   The values with placeholders.
	 * @param array  $brief    The checked brief.
	 * @param array  $services The services (title, slug).
	 * @param string $service  The service of a service page, or ''.
	 */
	public static function fill_words( array $values, array $brief, array $services, string $service ): array {
		$swap = WPBun_AI_Builder_Scratch_Words::swap( $brief, $services, $service );
		$rows = static function ( array $items ): array {
			return array_map(
				static function ( array $item ): array {
					return array(
						'title' => $item['title'],
						'text'  => '',
					);
				},
				array_values( $items )
			);
		};
		$out  = array();
		foreach ( $values as $slot => $value ) {
			if ( '%services%' === $value ) {
				$out[ $slot ] = $rows( $services );
			} elseif ( '%other_services%' === $value ) {
				$out[ $slot ] = $rows(
					array_filter(
						$services,
						static function ( array $item ) use ( $service ): bool {
							return $item['title'] !== $service;
						}
					)
				);
			} elseif ( '%facts%' === $value ) {
				$out[ $slot ] = WPBun_AI_Builder_Scratch_Words::facts( $brief, $services, $service );
			} elseif ( '%description%' === $value ) {
				$out[ $slot ] = WPBun_AI_Builder_Scratch_Words::paragraphs( $brief );
			} elseif ( is_string( $value ) ) {
				// A sentence that lost its fact ("... offers .") is no sentence: the slot stays empty.
				$text         = trim( strtr( $value, $swap ) );
				$out[ $slot ] = 1 === preg_match( '/\s[.,]/u', $text ) ? '' : $text;
			} else {
				$out[ $slot ] = $value;
			}
		}

		return $out;
	}
}
