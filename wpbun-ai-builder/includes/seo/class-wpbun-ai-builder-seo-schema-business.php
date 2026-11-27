<?php
/**
 * The business as a node of the JSON-LD graph: an Organization or a kind of LocalBusiness, with its name, logo,
 * phone and address, and on the pages that are about the business itself its email, hours, price range, the places
 * it serves and its profiles on other sites. Never a rating or a review.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The business node of the structured data.
 */
final class WPBun_AI_Builder_Seo_Schema_Business {

	/**
	 * The business as a node of the graph.
	 *
	 * @param bool $full True for every detail (home, about, contact); false for name, address and phone only.
	 * @return array
	 */
	public static function node( bool $full ): array {
		$business = WPBun_AI_Builder_Seo_Business::business();
		$node     = array(
			'@type' => $business['type'],
			'@id'   => home_url( '/#business' ),
			'name'  => $business['name'],
			'url'   => home_url( '/' ),
		);
		$logo     = $business['logo'] > 0 ? WPBun_AI_Builder_Seo_Resolver::image_data( $business['logo'] ) : null;
		if ( null !== $logo ) {
			$node['logo'] = array(
				'@type'  => 'ImageObject',
				'url'    => $logo['url'],
				'width'  => $logo['width'],
				'height' => $logo['height'],
			);
		}
		// Google shows a local business with a photo (`image`): the site's social image, else the first picture of
		// the home page, and the logo (already in `logo`) only when there is no photo.
		$picture = self::picture( null === $logo ? 0 : $business['logo'] );
		if ( '' !== $picture ) {
			$node['image'] = $picture;
		}
		if ( '' !== $business['phone'] ) {
			$node['telephone'] = $business['phone'];
		}
		$address = array_filter(
			array(
				'streetAddress'   => $business['address']['street'],
				'addressLocality' => $business['address']['locality'],
				'addressRegion'   => $business['address']['region'],
				'postalCode'      => $business['address']['postal_code'],
				'addressCountry'  => $business['address']['country'],
			),
			'strlen'
		);
		if ( array() !== $address ) {
			$node['address'] = array( '@type' => 'PostalAddress' ) + $address;
		}

		return $full ? self::with_details( $node, $business ) : $node;
	}

	/**
	 * The address of the business's photo: the site's social image, the first picture of the home page, the logo.
	 *
	 * @param int $logo The logo's id, 0 for none.
	 */
	public static function picture( int $logo ): string {
		$front = (int) get_option( 'page_on_front', 0 );
		$home  = 'page' === get_option( 'show_on_front' ) && $front > 0 ? get_post( $front ) : null;
		foreach ( array( (int) ( WPBun_AI_Builder_Seo_Settings::settings()['social_image'] ?? 0 ), $home instanceof WP_Post ? WPBun_AI_Builder_Seo_Resolver::first_image( (string) $home->post_content ) : 0, $logo ) as $id ) {
			$data = $id > 0 ? WPBun_AI_Builder_Seo_Resolver::image_data( $id ) : null;
			if ( null !== $data ) {
				return (string) $data['url'];
			}
		}

		return '';
	}

	/**
	 * The node with every detail: email, hours, price range, the places served, the profiles on other sites.
	 *
	 * @param array $node     The node with name, logo, phone and address.
	 * @param array $business The business details.
	 * @return array
	 */
	private static function with_details( array $node, array $business ): array {
		if ( '' !== $business['email'] ) {
			$node['email'] = $business['email'];
		}
		if ( 'Organization' !== $business['type'] ) {
			$hours = array();
			foreach ( $business['hours'] as $row ) {
				$hours[] = array(
					'@type'     => 'OpeningHoursSpecification',
					'dayOfWeek' => $row['days'],
					'opens'     => $row['opens'],
					'closes'    => $row['closes'],
				);
			}
			if ( array() !== $hours ) {
				$node['openingHoursSpecification'] = $hours;
			}
			if ( '' !== $business['price_range'] ) {
				$node['priceRange'] = $business['price_range'];
			}
		}
		if ( array() !== $business['areas'] ) {
			$node['areaServed'] = array_values( $business['areas'] );
		}
		$settings = WPBun_AI_Builder_Seo_Settings::settings();
		$profiles = array_values( array_filter( array_merge( $business['profiles'], array( (string) ( $settings['social']['facebook'] ?? '' ) ) ) ) );
		if ( '' !== (string) ( $settings['social']['twitter'] ?? '' ) ) {
			$profiles[] = 'https://x.com/' . ltrim( $settings['social']['twitter'], '@' );
		}
		if ( array() !== $profiles ) {
			$node['sameAs'] = array_values( array_unique( $profiles ) );
		}
		$geo = explode( ',', (string) ( $settings['business']['geo'] ?? '' ) );
		if ( 'Organization' !== $business['type'] && 2 === count( $geo ) ) {
			$node['geo'] = array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => (float) trim( $geo[0] ),
				'longitude' => (float) trim( $geo[1] ),
			);
		}
		// Only the rating the owner gave, with its source kept in the settings. Never one made from words on a page.
		$rating = (array) ( $settings['rating'] ?? array() );
		if ( isset( $rating['value'], $rating['count'] ) ) {
			$node['aggregateRating'] = array(
				'@type'       => 'AggregateRating',
				'ratingValue' => $rating['value'],
				'reviewCount' => $rating['count'],
				'bestRating'  => 5,
			);
		}

		return $node;
	}
}
