<?php
/**
 * The business as structured data and the SEO screen see it: every detail from the SEO settings, or, where that is
 * empty, from what the builder stored (`set_site`: the phone, email, address, hours and service area), the site
 * name and the logo. Never from a design's sample.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The business details of the site.
 */
final class WPBun_AI_Builder_Seo_Business {

	/**
	 * The business details, each with where it comes from.
	 *
	 * @return array `type`, `name`, `phone`, `email`, `address` (street, locality, region, postal_code, country),
	 *               `hours` (rows), `hours_text`, `areas`, `price_range`, `profiles`, `logo` (attachment id),
	 *               `from` (detail => `settings` or `builder`).
	 */
	public static function business(): array {
		$set   = WPBun_AI_Builder_Seo_Settings::settings()['business'];
		$facts = get_option( WPBun_AI_Builder_Options::SITE, array() );
		$facts = is_array( $facts ) ? $facts : array();
		$from  = array();
		$pick  = static function ( string $name, $builder ) use ( $set, &$from ) {
			if ( '' !== $set[ $name ] && array() !== $set[ $name ] ) {
				$from[ $name ] = 'settings';

				return $set[ $name ];
			}
			if ( '' !== $builder && array() !== $builder ) {
				$from[ $name ] = 'builder';
			}

			return $builder;
		};
		$areas = self::areas( $facts );
		list( $address, $address_from ) = self::address( $set, $facts );
		if ( '' !== $address_from ) {
			$from['address'] = $address_from;
		}
		$hours_text = (string) $pick( 'hours', self::text( $facts['hours'] ?? '' ) );
		$phone      = (string) $pick( 'phone', self::text( $facts['phone'] ?? '' ) );
		$type       = $set['type'];
		if ( '' === $type ) {
			$type = '' !== $phone || '' !== implode( '', $address ) ? 'LocalBusiness' : 'Organization';
		}

		return array(
			'type'        => $type,
			'name'        => (string) $pick( 'name', wp_specialchars_decode( (string) get_option( 'blogname', '' ), ENT_QUOTES ) ),
			'phone'       => $phone,
			'email'       => (string) $pick( 'email', self::text( $facts['email'] ?? '' ) ),
			'address'     => $address,
			'hours'       => WPBun_AI_Builder_Seo_Text::hours( $hours_text ),
			'hours_text'  => $hours_text,
			'areas'       => (array) $pick( 'areas', $areas ),
			'price_range' => $set['price_range'],
			'profiles'    => $set['profiles'],
			'logo'        => (int) get_option( 'site_logo', 0 ),
			'from'        => $from,
		);
	}

	/**
	 * A stored value as a trimmed line of text.
	 *
	 * @param mixed $value The value.
	 */
	private static function text( $value ): string {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	/**
	 * The places the builder was told the business serves.
	 *
	 * @param array $facts What `set_site` stored.
	 * @return string[]
	 */
	private static function areas( array $facts ): array {
		$areas = array();
		foreach ( is_array( $facts['serviceArea'] ?? null ) ? $facts['serviceArea'] : array() as $area ) {
			if ( is_string( $area ) && '' !== trim( $area ) ) {
				$areas[] = trim( $area );
			}
		}

		return $areas;
	}

	/**
	 * The address: the one of the settings, or else the builder's.
	 *
	 * @param array $set   The business details of the settings.
	 * @param array $facts What `set_site` stored.
	 * @return array The address (street, locality, region, postal_code, country), and where it comes from
	 *               (`settings`, `builder`, or '' when there is none).
	 */
	private static function address( array $set, array $facts ): array {
		$address = array(
			'street'      => $set['street'],
			'locality'    => $set['locality'],
			'region'      => $set['region'],
			'postal_code' => $set['postal_code'],
			'country'     => $set['country'],
		);
		if ( '' !== implode( '', $address ) ) {
			return array( $address, 'settings' );
		}
		// The builder keeps the address as one line. It is given as the street line, whole: splitting it into
		// town and postcode would be a guess.
		$line = is_array( $facts['address'] ?? null ) ? '' : self::text( $facts['address'] ?? '' );
		if ( is_array( $facts['address'] ?? null ) ) {
			foreach ( array( 'street' => 'street', 'locality' => 'locality', 'region' => 'region', 'postalCode' => 'postal_code', 'country' => 'country' ) as $theirs => $ours ) {
				$address[ $ours ] = self::text( $facts['address'][ $theirs ] ?? '' );
			}
		} else {
			$address['street'] = $line;
		}

		return array( $address, '' !== implode( '', $address ) ? 'builder' : '' );
	}
}
