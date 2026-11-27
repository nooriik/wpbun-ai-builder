<?php
/**
 * The site-wide SEO settings, in ONE option: the title pattern and separator, the default social image, the
 * business details for structured data, the verification codes.
 *
 * The business details are overrides only: an empty one is read from what the builder already knows
 * (WPBun_AI_Builder_Seo_Business). Whether search engines may list the site at all is WordPress's own setting
 * (`blog_public`) and is read from there, never copied.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Site-wide SEO settings.
 */
final class WPBun_AI_Builder_Seo_Settings {

	const OPTION = WPBun_AI_Builder_Options::SEO;

	const SEPARATORS = array( '|', '-', '–', '·', ':' );

	/**
	 * The kinds of business structured data may name. All are schema.org types under LocalBusiness, or Organization.
	 */
	const BUSINESS_TYPES = array(
		'Organization',
		'LocalBusiness',
		'Electrician',
		'Plumber',
		'HVACBusiness',
		'RoofingContractor',
		'GeneralContractor',
		'HousePainter',
		'Locksmith',
		'MovingCompany',
		'HomeAndConstructionBusiness',
		'ProfessionalService',
		'AutoRepair',
		'Dentist',
		'MedicalBusiness',
		'LegalService',
		'AccountingService',
		'RealEstateAgent',
		'Restaurant',
		'CafeOrCoffeeShop',
		'Bakery',
		'HairSalon',
		'BeautySalon',
		'HealthClub',
		'Store',
		'LodgingBusiness',
		'TravelAgency',
		'ChildCare',
		'VeterinaryCare',
	);

	/**
	 * The settings of a site that has stored none.
	 *
	 * @return array
	 */
	public static function defaults(): array {
		return WPBun_AI_Builder_Seo_Settings_More::defaults() + array(
			'title_pattern' => '%title% %sep% %site%',
			'home_pattern'  => '%site% %sep% %tagline%',
			'separator'     => '|',
			'social_image'  => 0,
			'business'      => array(
				'type'        => '',
				'name'        => '',
				'phone'       => '',
				'email'       => '',
				'street'      => '',
				'locality'    => '',
				'region'      => '',
				'postal_code' => '',
				'country'     => '',
				'hours'       => '',
				'areas'       => array(),
				'price_range' => '',
				'profiles'    => array(),
				'geo'         => '',
			),
			'verify'        => array(
				'google'    => '',
				'bing'      => '',
				'pinterest' => '',
				'yandex'    => '',
			),
		);
	}

	/**
	 * The settings as stored, with every key present.
	 *
	 * @return array
	 */
	public static function settings(): array {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$clean  = self::clean_settings( $stored );

		return is_wp_error( $clean ) ? self::clean_settings( array() ) : $clean;
	}

	/**
	 * The separator between the parts of a title.
	 */
	public static function separator(): string {
		return self::settings()['separator'];
	}

	/**
	 * Settings checked and completed.
	 *
	 * @param mixed      $in   What was sent (any subset).
	 * @param array|null $base The settings to change, or null for the defaults.
	 * @return array|WP_Error
	 */
	public static function clean_settings( $in, $base = null ) {
		$out = null === $base ? self::defaults() : $base;
		if ( ! is_array( $in ) ) {
			return self::bad( __( 'The settings must be a JSON object.', 'wpbun-ai-builder' ) );
		}
		foreach ( $in as $key => $value ) {
			if ( 'title_pattern' === $key || 'home_pattern' === $key ) {
				$clean = self::clean_pattern( $key, $value );
			} elseif ( 'separator' === $key ) {
				$clean = in_array( $value, self::SEPARATORS, true ) ? $value : self::bad( __( 'Pick one of these separators: | - – · :', 'wpbun-ai-builder' ) );
			} elseif ( 'social_image' === $key ) {
				$clean = self::clean_image( $value );
			} elseif ( 'verify' === $key ) {
				$clean = self::clean_verify( $value, $out['verify'] ?? array() );
			} elseif ( 'business' === $key ) {
				$clean = self::clean_business( $value, $out['business'] ?? array() );
			} elseif ( is_string( $key ) && null !== WPBun_AI_Builder_Seo_Settings_More::clean( $key, $value, $out ) ) {
				$clean = WPBun_AI_Builder_Seo_Settings_More::clean( $key, $value, $out );
			} else {
				/* translators: %s: name of a setting. */
				return self::bad( sprintf( __( 'There is no SEO setting called %s.', 'wpbun-ai-builder' ), is_string( $key ) ? $key : '?' ) );
			}
			if ( is_wp_error( $clean ) ) {
				return $clean;
			}
			$out[ $key ] = $clean;
		}

		return $out;
	}

	/**
	 * A refusal, with the sentence that says what to do.
	 *
	 * @param string $message The sentence.
	 */
	private static function bad( string $message ): WP_Error {
		return new WP_Error( 'wpbun_bad_seo', $message, array( 'status' => 400 ) );
	}

	/**
	 * A title pattern, checked.
	 *
	 * @param string $key   title_pattern or home_pattern.
	 * @param mixed  $value What was sent.
	 * @return string|WP_Error
	 */
	private static function clean_pattern( string $key, $value ) {
		$pattern = is_string( $value ) ? trim( (string) preg_replace( '/\s+/', ' ', sanitize_text_field( $value ) ) ) : '';
		if ( '' === $pattern || strlen( $pattern ) > 120 || ( 'title_pattern' === $key && false === strpos( $pattern, '%title%' ) ) ) {
			return self::bad( __( 'A title pattern is made of %title%, %site%, %tagline% and %sep%, and the pattern for pages must hold %title%. Example: %title% %sep% %site%.', 'wpbun-ai-builder' ) );
		}
		if ( false !== strpos( str_replace( array( '%title%', '%site%', '%tagline%', '%sep%' ), '', $pattern ), '%' ) ) {
			return self::bad( __( 'The title pattern holds a word between % signs that is not known. Use only %title%, %site%, %tagline% and %sep%.', 'wpbun-ai-builder' ) );
		}

		return $pattern;
	}

	/**
	 * The default social image, checked.
	 *
	 * @param mixed $value What was sent.
	 * @return int|WP_Error
	 */
	private static function clean_image( $value ) {
		if ( ! is_int( $value ) || $value < 0 || ( $value > 0 && ! wp_attachment_is_image( $value ) ) ) {
			return self::bad( __( 'The default social image must be a picture from the media library of this site.', 'wpbun-ai-builder' ) );
		}

		return $value;
	}

	/**
	 * The verification codes, checked and laid over the ones kept.
	 *
	 * @param mixed $value What was sent: engine => code.
	 * @param array $now   The codes kept.
	 * @return array|WP_Error
	 */
	private static function clean_verify( $value, array $now ) {
		if ( ! is_array( $value ) ) {
			return self::bad( __( 'The verification codes are google, bing, pinterest and yandex.', 'wpbun-ai-builder' ) );
		}
		foreach ( $value as $engine => $code ) {
			if ( ! in_array( $engine, array( 'google', 'bing', 'pinterest', 'yandex' ), true ) ) {
				return self::bad( __( 'The verification codes are google, bing, pinterest and yandex.', 'wpbun-ai-builder' ) );
			}
			$token = WPBun_AI_Builder_Seo_Text::token( $code );
			if ( '' === $token && is_scalar( $code ) && '' !== trim( (string) $code ) ) {
				return self::bad( __( 'That is not a verification code. Paste only the code (letters, digits, - and _), or the whole meta tag the search engine gave you.', 'wpbun-ai-builder' ) );
			}
			$now[ $engine ] = $token;
		}

		return $now;
	}

	/**
	 * The business details, checked and laid over the ones kept.
	 *
	 * @param mixed $value What was sent: detail => value.
	 * @param array $now   The details kept.
	 * @return array|WP_Error
	 */
	private static function clean_business( $value, array $now ) {
		if ( ! is_array( $value ) ) {
			return self::bad( __( 'The business details must be a JSON object.', 'wpbun-ai-builder' ) );
		}
		foreach ( $value as $name => $detail ) {
			if ( ! is_string( $name ) || ! array_key_exists( $name, $now ) ) {
				/* translators: %s: name of a setting. */
				return self::bad( sprintf( __( 'There is no business detail called %s.', 'wpbun-ai-builder' ), is_string( $name ) ? $name : '?' ) );
			}
			if ( 'type' === $name ) {
				$clean = '' !== $detail && ! in_array( $detail, self::BUSINESS_TYPES, true ) ? self::bad( __( 'Pick the kind of business from the list.', 'wpbun-ai-builder' ) ) : (string) $detail;
			} elseif ( 'areas' === $name || 'profiles' === $name ) {
				$clean = self::clean_list( $name, $detail );
			} else {
				$clean = self::clean_detail( $name, $detail );
			}
			if ( is_wp_error( $clean ) ) {
				return $clean;
			}
			$now[ $name ] = $clean;
		}

		return $now;
	}

	/**
	 * The areas served or the profiles on other sites: at most 30, each at most 200 characters, none twice.
	 *
	 * @param string $name   areas or profiles.
	 * @param mixed  $detail What was sent.
	 * @return string[]|WP_Error
	 */
	private static function clean_list( string $name, $detail ) {
		$list = array();
		foreach ( array_slice( is_array( $detail ) ? $detail : array(), 0, 30 ) as $item ) {
			$item = is_string( $item ) ? trim( sanitize_text_field( $item ) ) : '';
			if ( 'profiles' === $name && '' !== $item ) {
				$item = esc_url_raw( $item, array( 'https', 'http' ) );
				if ( 1 !== preg_match( '#^https?://[^\s/]+#i', $item ) ) {
					return self::bad( __( 'A profile is the full address of your page on another site, starting with https://.', 'wpbun-ai-builder' ) );
				}
			}
			if ( '' !== $item && strlen( $item ) <= 200 ) {
				$list[] = $item;
			}
		}

		return array_values( array_unique( $list ) );
	}

	/**
	 * One business detail that is a line of text.
	 *
	 * @param string $name   The detail.
	 * @param mixed  $detail What was sent.
	 * @return string|WP_Error
	 */
	private static function clean_detail( string $name, $detail ) {
		$text = is_scalar( $detail ) ? trim( sanitize_text_field( (string) $detail ) ) : '';
		if ( 'email' === $name && '' !== $text && ! is_email( $text ) ) {
			return self::bad( __( 'That email address is not complete.', 'wpbun-ai-builder' ) );
		}
		if ( 'country' === $name && '' !== $text && 1 !== preg_match( '/^[A-Za-z]{2}$/', $text ) ) {
			return self::bad( __( 'The country is its two-letter code, such as US, GB or DE.', 'wpbun-ai-builder' ) );
		}
		if ( 'price_range' === $name && '' !== $text && 1 !== preg_match( '/^[\p{Sc}$]{1,4}$|^.{1,40}$/u', $text ) ) {
			return self::bad( __( 'The price range is short, such as $$ or "From $80".', 'wpbun-ai-builder' ) );
		}
		if ( 'geo' === $name && '' !== $text && 1 !== preg_match( '/^-?([0-8]?\d(\.\d+)?|90(\.0+)?)\s*,\s*-?((1[0-7]|\d)?\d(\.\d+)?|180(\.0+)?)$/', $text ) ) {
			return self::bad( __( 'geo is the latitude and longitude of the business, like 53.7997, -1.5492.', 'wpbun-ai-builder' ) );
		}
		if ( 'hours' === $name && '' !== $text && array() === WPBun_AI_Builder_Seo_Text::hours( $text ) ) {
			// "Mon-Fri 8am-5pm, Sat 9-1" is taken and kept in the plugin's own form.
			$text = WPBun_AI_Builder_Seo_Hours::normal( $text );
			if ( '' === $text ) {
				return self::bad( __( 'Write the hours like this: Monday to Friday 08:00 to 17:00; Saturday 09:00 to 13:00 (Mon-Fri 8am-5pm, Sat 9-1 is understood too). Or: Open 24 hours.', 'wpbun-ai-builder' ) );
			}
		}

		return 'country' === $name ? strtoupper( $text ) : substr( $text, 0, 200 );
	}

	/**
	 * The settings for a screen: what is stored, what the business details come to, and WordPress's own switch.
	 *
	 * @return array
	 */
	public static function settings_view(): array {
		$settings = self::settings();
		$image    = $settings['social_image'] > 0 ? WPBun_AI_Builder_Seo_Resolver::image_data( $settings['social_image'] ) : null;

		return array(
			'settings'       => $settings,
			'business'       => WPBun_AI_Builder_Seo_Business::business(),
			'social_image'   => $image,
			// WordPress's own "Discourage search engines" (Settings, Reading). Shown, changed there, never copied.
			'discouraged'    => '0' === (string) get_option( 'blog_public', '1' ),
			'reading_url'    => admin_url( 'options-reading.php' ),
			'other_plugin'   => WPBun_AI_Builder_Seo::other_plugin(),
			'separators'     => self::SEPARATORS,
			'business_types' => self::BUSINESS_TYPES,
			'sitemap'        => WPBun_AI_Builder_Seo::active() && function_exists( 'get_sitemap_url' ) ? (string) get_sitemap_url( 'index' ) : '',
			'llms_url'       => home_url( '/llms.txt' ),
			'llms_full_url'  => home_url( '/llms-full.txt' ),
			// What is served now, '' for a file that is not: the sitemap, llms.txt and llms-full.txt.
			'files'          => array(
				'sitemap'   => WPBun_AI_Builder_Seo::active() && function_exists( 'get_sitemap_url' ) && ! empty( $settings['sitemap']['on'] ) ? (string) get_sitemap_url( 'index' ) : '',
				'llms'      => WPBun_AI_Builder_Seo_Llms::enabled() ? home_url( '/llms.txt' ) : '',
				'llms_full' => WPBun_AI_Builder_Seo_Llms::enabled( 'llms-full.txt' ) ? home_url( '/llms-full.txt' ) : '',
			),
			'may_save'       => current_user_can( 'manage_options' ),
		);
	}
}
