<?php
/**
 * The check of a JSON-LD graph: for every node, the properties its type cannot do without, the order of a
 * breadcrumb, the answer of every question, that no rating is in it but the owner's own (with its source), and that every reference leads to a node of
 * the same graph. Pure: it gets an array and gives sentences, and is checked without a WordPress.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Validation of structured data.
 */
final class WPBun_AI_Builder_Seo_Check_Graph {

	/**
	 * Type => the properties a node of that type must have.
	 */
	const NEED = array(
		'WebSite'        => array( 'name', 'url' ),
		'Organization'   => array( 'name', 'url' ),
		'LocalBusiness'  => array( 'name', 'url', 'address' ),
		'WebPage'        => array( 'name', 'url', 'isPartOf' ),
		'BlogPosting'    => array( 'headline', 'datePublished', 'author', 'publisher' ),
		'Article'        => array( 'headline', 'datePublished', 'author', 'publisher' ),
		'Service'        => array( 'name', 'provider' ),
		'BreadcrumbList' => array( 'itemListElement' ),
		'FAQPage'        => array( 'mainEntity' ),
	);

	/**
	 * What is missing from a JSON-LD graph.
	 *
	 * @param array $graph The nodes.
	 * @param array $owner The rating the owner gave (value, count, source), or none.
	 * @return string[] One sentence a problem; empty when the graph is complete.
	 */
	public static function validate( array $graph, array $owner = array() ): array {
		$out = array();
		$ids = array();
		foreach ( $graph as $node ) {
			if ( is_array( $node ) && is_string( $node['@id'] ?? null ) ) {
				$ids[ $node['@id'] ] = true;
			}
		}
		foreach ( $graph as $node ) {
			if ( ! is_array( $node ) || ! isset( $node['@type'] ) ) {
				$out[] = 'A part of the structured data has no type.';
				continue;
			}
			foreach ( (array) $node['@type'] as $type ) {
				$out = array_merge( $out, self::of_type( $node, (string) $type ) );
			}
			$out = array_merge( $out, self::references( $node, $ids ) );
			$own = isset( $node['aggregateRating'], $owner['value'], $owner['count'] ) && (float) ( $node['aggregateRating']['ratingValue'] ?? 0 ) === (float) $owner['value'] && (int) ( $node['aggregateRating']['reviewCount'] ?? 0 ) === (int) $owner['count'] && ! isset( $node['review'] );
			if ( ! $own && ( isset( $node['aggregateRating'] ) || isset( $node['review'] ) || array_intersect( (array) $node['@type'], array( 'AggregateRating', 'Review' ) ) ) ) {
				$out[] = 'The structured data holds a rating or a review that is not the owner\'s own (set_site_seo rating, with its source).';
			}
		}

		return array_values( array_unique( $out ) );
	}

	/**
	 * What a node lacks as one of its types.
	 *
	 * @param array  $node The node.
	 * @param string $type One of its types.
	 * @return string[]
	 */
	private static function of_type( array $node, string $type ): array {
		$out = array();
		// A kind of business that is not Organization itself is a LocalBusiness: it needs an address.
		$rule = isset( self::NEED[ $type ] ) ? $type : ( in_array( $type, WPBun_AI_Builder_Seo_Settings::BUSINESS_TYPES, true ) ? 'LocalBusiness' : '' );
		foreach ( '' === $rule ? array() : self::NEED[ $rule ] as $property ) {
			$value = $node[ $property ] ?? null;
			if ( null === $value || '' === $value || array() === $value ) {
				$out[] = $type . ' has no ' . $property . '.';
			}
		}
		if ( 'BreadcrumbList' === $type ) {
			foreach ( (array) ( $node['itemListElement'] ?? array() ) as $n => $item ) {
				if ( ! is_array( $item ) || (int) ( $item['position'] ?? 0 ) !== $n + 1 || '' === (string) ( $item['name'] ?? '' ) ) {
					$out[] = 'A breadcrumb step has no name or the wrong position.';
					break;
				}
			}
		}
		if ( 'FAQPage' === $type ) {
			foreach ( (array) ( $node['mainEntity'] ?? array() ) as $question ) {
				if ( ! is_array( $question ) || '' === (string) ( $question['name'] ?? '' ) || '' === (string) ( $question['acceptedAnswer']['text'] ?? '' ) ) {
					$out[] = 'A question in the structured data has no answer.';
					break;
				}
			}
		}

		return $out;
	}

	/**
	 * The references of a node that lead nowhere: a reference must lead to a node of the same graph.
	 *
	 * @param array $node The node.
	 * @param array $ids  The ids of the graph's nodes, as keys.
	 * @return string[]
	 */
	private static function references( array $node, array $ids ): array {
		$out = array();
		foreach ( array( 'isPartOf', 'publisher', 'provider', 'breadcrumb', 'about', 'mainEntityOfPage' ) as $property ) {
			$ref = $node[ $property ] ?? null;
			if ( is_array( $ref ) && array( '@id' ) === array_keys( $ref ) && ! isset( $ids[ (string) $ref['@id'] ] ) ) {
				$out[] = (string) ( is_array( $node['@type'] ) ? $node['@type'][0] : $node['@type'] ) . ' points at ' . $property . ' that is not on the page.';
			}
		}

		return $out;
	}
}
