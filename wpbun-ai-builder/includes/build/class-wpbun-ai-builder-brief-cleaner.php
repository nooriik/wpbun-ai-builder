<?php
/**
 * What the customer typed on the "Build with AI" screen and in the setup wizard, checked with the same rules as
 * WPBun's own Create step (resources/js/Components/Builder/briefLogic.js), so the two flows accept and refuse the
 * same things. Nothing posted is trusted.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The check of what was typed.
 */
final class WPBun_AI_Builder_Brief_Cleaner {

	/**
	 * Check the whole form.
	 *
	 * @param array $raw The posted fields, already unslashed. Nothing in it is trusted.
	 * @return array `brief` (clean values) and `errors` (field name => one plain sentence). No errors = usable.
	 */
	public static function clean( array $raw ): array {
		$errors = array();
		$brief  = array(
			'name'        => WPBun_AI_Builder_Brief_Validators::line( $raw['name'] ?? '' ),
			'business'    => WPBun_AI_Builder_Brief_Business::clean( $raw, $errors ),
			'description' => trim( sanitize_textarea_field( is_string( $raw['description'] ?? null ) ? $raw['description'] : '' ) ),
			'language'    => sanitize_text_field( is_string( $raw['language'] ?? null ) ? $raw['language'] : '' ),
			'contact'     => self::clean_contact( $raw, $errors ),
			'design'      => sanitize_key( is_string( $raw['design'] ?? null ) ? $raw['design'] : '' ),
			'brand'       => WPBun_AI_Builder_Brief_Brand::clean_brand( $raw, $errors ),
		);
		// The pages the customer turned off in the setup wizard. Only pages of the picked design; never the home page
		// or the contact page.
		$brief['pages_off'] = self::clean_pages_off( $raw['pages_off'] ?? array(), $brief['design'] );
		// The owner's services (the wizard's Services field): one page each. Empty: the ones the description names.
		$brief['services'] = self::clean_services( $raw['services'] ?? '', $errors );
		// Round 8: "Anything customers should know?" (optional): prices from, brands, guarantees, emergencies. Facts the
		// owner states here may be written on the pages (WPBun's FactCheck reads them as the owner's words). 500 at most.
		$notes          = trim( sanitize_textarea_field( is_string( $raw['notes'] ?? null ) ? $raw['notes'] : '' ) );
		$brief['notes'] = function_exists( 'mb_substr' ) ? mb_substr( $notes, 0, 500, 'UTF-8' ) : substr( $notes, 0, 500 );
		// Who writes the words: WPBun's AI (only on a site connected to WPBun), or the design's text made neutral.
		$brief['copy'] = 'ai' === ( $raw['copy'] ?? '' ) && WPBun_AI_Builder_Ai_Copy::available() ? 'ai' : 'sample';
		// Round 10, Start from a website: the regions and towns WPBun read from the owner's link. Only then, so the
		// brief of any other start stays as it was.
		$website = WPBun_AI_Builder_Website::for_brief( $raw );
		if ( null !== $website ) {
			$brief['website'] = $website;
		}

		if ( '' === $brief['name'] ) {
			$errors['name'] = __( 'Give your website a name. You can change it later.', 'wpbun-ai-builder' );
		} elseif ( WPBun_AI_Builder_Text::length( $brief['name'] ) > WPBun_AI_Builder_Brief_Data::limit( 'name_max' ) ) {
			/* translators: %d: number of characters. */
			$errors['name'] = sprintf( __( 'Keep the name under %d characters.', 'wpbun-ai-builder' ), WPBun_AI_Builder_Brief_Data::limit( 'name_max' ) );
		}

		if ( '' === $brief['description'] ) {
			$errors['description'] = __( 'Describe your business first. A sentence is enough.', 'wpbun-ai-builder' );
		} elseif ( WPBun_AI_Builder_Text::length( $brief['description'] ) > WPBun_AI_Builder_Brief_Data::limit( 'description_max' ) ) {
			/* translators: %s: number of characters. */
			$errors['description'] = sprintf( __( 'Keep the description under %s characters.', 'wpbun-ai-builder' ), number_format_i18n( WPBun_AI_Builder_Brief_Data::limit( 'description_max' ) ) );
		}

		if ( null === WPBun_AI_Builder_Brief_Data::find( 'languages', 'code', $brief['language'] ) ) {
			$brief['language']  = WPBun_AI_Builder_Brief_Data::data()['default_language'];
			$errors['language'] = __( 'Pick the language of your website from the list.', 'wpbun-ai-builder' );
		}

		if ( null === WPBun_AI_Builder_Designs::get( $brief['design'] ) ) {
			$errors['design'] = __( 'Pick a design.', 'wpbun-ai-builder' );
		}

		return array(
			'brief'  => $brief,
			'errors' => $errors,
		);
	}

	/**
	 * The services the owner typed: separated by commas or lines, each once, at most eight of at most 60 characters.
	 *
	 * @param mixed $raw    What was posted.
	 * @param array $errors Errors so far; added to.
	 * @return string[]
	 */
	public static function clean_services( $raw, array &$errors ): array {
		$text = is_string( $raw ) ? sanitize_textarea_field( $raw ) : '';
		$out  = array();
		foreach ( preg_split( '/\s*[,;\n]\s*/u', $text, -1, PREG_SPLIT_NO_EMPTY ) as $name ) {
			$name = trim( (string) $name, " \t.-" );
			if ( '' === $name ) {
				continue;
			}
			if ( WPBun_AI_Builder_Text::length( $name ) > 60 ) {
				$errors['services'] = __( 'Keep each service under 60 characters, and separate them with commas.', 'wpbun-ai-builder' );
				continue;
			}
			if ( ! in_array( WPBun_AI_Builder_Text::lower( $name ), array_map( array( 'WPBun_AI_Builder_Text', 'lower' ), $out ), true ) ) {
				$out[] = $name;
			}
		}
		if ( count( $out ) > 8 ) {
			$errors['services'] = __( 'Name at most 8 services. Each gets its own page.', 'wpbun-ai-builder' );
			$out                = array_slice( $out, 0, 8 );
		}

		return $out;
	}

	/**
	 * The contact details. All optional. An address is a street and a town, or nothing.
	 *
	 * @param array $raw    The posted fields.
	 * @param array $errors Errors so far; added to.
	 * @return array email, phone, street, city, postcode, country, social (list of https addresses), hours, area.
	 */
	private static function clean_contact( array $raw, array &$errors ): array {
		$email    = WPBun_AI_Builder_Brief_Validators::line( $raw['email'] ?? '' );
		$phone    = WPBun_AI_Builder_Brief_Validators::line( $raw['phone'] ?? '' );
		$street   = WPBun_AI_Builder_Brief_Validators::line( $raw['street'] ?? '' );
		$city     = WPBun_AI_Builder_Brief_Validators::line( $raw['city'] ?? '' );
		$postcode = WPBun_AI_Builder_Brief_Validators::line( $raw['postcode'] ?? '' );
		$country  = strtoupper( sanitize_key( is_string( $raw['country'] ?? null ) ? $raw['country'] : '' ) );
		// Asked by the setup wizard only: when the business is open, and the towns or areas it serves.
		$hours = WPBun_AI_Builder_Brief_Validators::line( $raw['hours'] ?? '' );
		$area  = WPBun_AI_Builder_Brief_Validators::line( $raw['area'] ?? '' );

		$problem = WPBun_AI_Builder_Brief_Validators::email_error( $email );
		if ( null !== $problem ) {
			$errors['email'] = $problem;
		}
		$problem = WPBun_AI_Builder_Brief_Validators::phone_error( $phone );
		if ( null !== $problem ) {
			$errors['phone'] = $problem;
		}
		self::address_errors( $street, $city, $postcode, $hours, $area, $errors );
		if ( '' !== $country && ! in_array( $country, WPBun_AI_Builder_Brief_Data::data()['countries'], true ) ) {
			$country           = '';
			$errors['country'] = __( 'Pick the country from the list, or leave it empty.', 'wpbun-ai-builder' );
		}

		return array(
			'email'    => $email,
			'phone'    => $phone,
			'street'   => $street,
			'city'     => $city,
			'postcode' => $postcode,
			'country'  => $country,
			'social'   => WPBun_AI_Builder_Brief_Social::links( $raw, $errors ),
			'hours'    => $hours,
			'area'     => $area,
		);
	}

	/**
	 * What is wrong with an address, the hours or the area: an address is a street and a town, or nothing, and
	 * each line has its length.
	 *
	 * @param string $street   The street.
	 * @param string $city     The town.
	 * @param string $postcode The postcode.
	 * @param string $hours    The opening hours.
	 * @param string $area     The towns or areas served.
	 * @param array  $errors   Errors so far; added to.
	 */
	private static function address_errors( string $street, string $city, string $postcode, string $hours, string $area, array &$errors ): void {
		if ( '' !== $street || '' !== $city || '' !== $postcode ) {
			if ( '' === $street ) {
				$errors['street'] = __( 'Add the street, or clear the address.', 'wpbun-ai-builder' );
			}
			if ( '' === $city ) {
				$errors['city'] = __( 'Add the town or city, or clear the address.', 'wpbun-ai-builder' );
			}
		}
		$limits = array(
			'street'   => array( $street, 120 ),
			'city'     => array( $city, 80 ),
			'postcode' => array( $postcode, 20 ),
			'hours'    => array( $hours, 120 ),
			'area'     => array( $area, 160 ),
		);
		foreach ( $limits as $field => $pair ) {
			if ( WPBun_AI_Builder_Text::length( $pair[0] ) > $pair[1] ) {
				/* translators: %d: number of characters. */
				$errors[ $field ] = sprintf( __( 'Keep this under %d characters.', 'wpbun-ai-builder' ), $pair[1] );
			}
		}
	}

	/**
	 * The pages to leave out of the build: slugs of the design's plan, without the home page and the contact page,
	 * which every website keeps.
	 *
	 * @param mixed  $raw    What was posted (a list of slugs).
	 * @param string $design The picked design.
	 * @return string[]
	 */
	public static function clean_pages_off( $raw, string $design ): array {
		$found = is_array( $raw ) && array() !== $raw ? WPBun_AI_Builder_Designs::get( $design ) : null;
		if ( null === $found ) {
			return array();
		}
		$allowed = array();
		// Round 8: a site started from scratch has the pages of its plan, known only once it is made: any plain
		// address but the home and contact pages may be turned off.
		if ( WPBun_AI_Builder_Scratch::is_scratch( $found ) ) {
			foreach ( array_slice( $raw, 0, 200 ) as $slug ) {
				$slug = is_string( $slug ) ? strtolower( trim( $slug, " \t/" ) ) : '';
				if ( 1 === preg_match( '/^[a-z0-9][a-z0-9\/-]{0,120}$/', $slug ) && 'home' !== $slug && ! self::page_locked( $slug ) ) {
					$allowed[] = $slug;
				}
			}
		}
		foreach ( WPBun_AI_Builder_Catalogue_Local::page_list( $found ) as $page ) {
			if ( ! $page['front'] && ! self::page_locked( $page['slug'] ) ) {
				$allowed[] = $page['slug'];
			}
		}
		$out = array();
		foreach ( array_slice( $raw, 0, 200 ) as $slug ) {
			$slug = is_string( $slug ) ? strtolower( trim( $slug ) ) : '';
			if ( in_array( $slug, $allowed, true ) && ! in_array( $slug, $out, true ) ) {
				$out[] = $slug;
			}
		}

		return $out;
	}

	/**
	 * Whether a page is always built: the contact page (the home page is always built too, as the front page).
	 *
	 * @param string $slug The page's address.
	 */
	public static function page_locked( string $slug ): bool {
		return 'contact' === $slug;
	}
}
