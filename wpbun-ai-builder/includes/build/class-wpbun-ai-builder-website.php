<?php
/**
 * Round 10, "Start from a website" (docs/wordpress-builder/round-10-from-website.md): the owner pastes the link of
 * a website they have, WPBun reads it and answers with what it found: the name, the kind of business, a few plain
 * sentences, the contact details, the services, and the regions and towns it serves.
 *
 * What is taken is facts and structure. The wizard puts them in its Business step, where the owner corrects them
 * like anything typed there. The regions and towns, which have no field of their own, are kept here with the
 * fingerprints of the source's word runs: the plan request sends both, so WPBun plans the area pages and refuses a
 * sentence copied from the source. No sentence, photo or logo of the source is ever stored or put on the site.
 *
 * The link goes out in the signed request to WPBun and nowhere else. This site never fetches it itself.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * What WPBun read from the owner's website.
 */
final class WPBun_AI_Builder_Website {

	const OPTION = WPBun_AI_Builder_Website_Store::OPTION;

	/**
	 * The most regions and towns kept, and the most characters of the fingerprints.
	 */
	const REGIONS_MAX = 24;
	const TOWNS_MAX   = 300;
	const SOURCE_MAX  = 36000;

	/**
	 * Ask WPBun to read a link, keep the regions and the fingerprints, and answer with what the wizard shows.
	 *
	 * @param string $url The link the owner pasted.
	 * @return array|WP_Error What state() returns, with `found`.
	 */
	public static function read( string $url, bool $connected = true ) {
		$url = trim( $url );
		if ( '' === $url || strlen( $url ) > 2000 ) {
			return new WP_Error( 'wpbun_bad_address', __( 'Paste the address of your website, for example https://example.com.', 'wpbun-ai-builder' ) );
		}
		// Round 11: this site reads the website itself (its pages, for the copy). WPBun is asked as well only on a
		// connected site, for what its AI finds on the page: the kind of business, the services, the areas, the look.
		$local  = WPBun_AI_Builder_Clone_Site::read( $url );
		$answer = $connected ? self::ask( $url ) : $local;
		if ( is_wp_error( $answer ) && $connected && ! is_wp_error( $local ) ) {
			$answer = $local;
		}
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}
		$answer['clone'] = is_wp_error( $local ) ? array(
			'ready' => false,
			// WPBun read the website, this site could not: no copy, a similar site instead.
			'note'  => $connected ? __( 'This site could not read your website itself, so it cannot copy its pages. A similar site is built instead.', 'wpbun-ai-builder' ) : $local->get_error_message(),
		) : $local['plan'];
		$found = self::clean( is_array( $answer['found'] ?? null ) ? $answer['found'] : array() );
		$words = is_string( $answer['source']['words'] ?? null ) && 1 === preg_match( '/^[0-9a-f]*$/', $answer['source']['words'] ) ? substr( $answer['source']['words'], 0, self::SOURCE_MAX ) : '';
		// The design: the values read from the page's code, and the picture of the home page when WPBun took one.
		WPBun_AI_Builder_Website_Design::drop_shot( self::stored() );
		$shot = WPBun_AI_Builder_Website_Design::keep_shot( $answer['shot'] ?? null );
		update_option(
			self::OPTION,
			array(
				'url'     => $found['url'],
				'regions' => $found['regions'],
				'source'  => $words,
				'design'  => WPBun_AI_Builder_Website_Design::clean( $answer['design'] ?? null ),
				'shot'    => $shot['hash'],
				'thumb'   => $shot['thumb'],
				'plain'   => false,
				// Round 11: whether the site can be copied closely, and which pages it has (read by this site itself).
				'clone'   => WPBun_AI_Builder_Clone_State::plan( $answer['clone'] ?? null ),
				'clone_mode'   => 'home',
				'clone_chosen' => array( '' ),
				'at'      => time(),
			),
			false
		);

		return self::state() + array( 'found' => $found );
	}

	/**
	 * Ask WPBun to read the website (a connected site only).
	 *
	 * @param string $url The address.
	 * @return array|WP_Error
	 */
	private static function ask( string $url ) {
		$client = WPBun_AI_Builder_Build_Above::client();
		$answer = $client::copy(
			array(
				'v'    => 1,
				'mode' => 'website',
				'url'  => $url,
			)
		);
		if ( is_wp_error( $answer ) ) {
			$data = $answer->get_error_data();
			$said = is_array( $data ) && is_string( $data['message'] ?? null ) ? sanitize_text_field( $data['message'] ) : '';

			return new WP_Error( $answer->get_error_code(), '' !== $said ? $said : __( 'WPBun could not read that website just now. Check the link and try again, or go back and choose Start from scratch.', 'wpbun-ai-builder' ) );
		}

		return $answer;
	}

	/**
	 * What WPBun found, checked: plain short texts, lists of names, nothing else.
	 *
	 * @param array $found WPBun's `found`.
	 */
	public static function clean( array $found ): array {
		$out = array();
		foreach ( array( 'name' => 80, 'kind' => 60, 'description' => 1200, 'phone' => 30, 'email' => 120, 'street' => 120, 'city' => 80, 'region' => 80, 'postcode' => 20, 'country' => 2, 'hours' => 200 ) as $field => $max ) {
			$out[ $field ] = self::line( $found[ $field ] ?? '', $max );
		}
		$out['email']    = is_email( $out['email'] ) ? $out['email'] : '';
		$out['url']      = esc_url_raw( is_string( $found['url'] ?? null ) ? $found['url'] : '', array( 'http', 'https' ) );
		$out['services'] = array();
		foreach ( array_slice( is_array( $found['services'] ?? null ) ? array_values( $found['services'] ) : array(), 0, 8 ) as $service ) {
			$name = self::line( is_array( $service ) ? ( $service['name'] ?? '' ) : '', 60 );
			if ( '' !== $name ) {
				$out['services'][] = array(
					'name'    => $name,
					'summary' => self::line( $service['summary'] ?? '', 160 ),
				);
			}
		}
		$out['regions'] = self::regions_of( $found['regions'] ?? null );
		$out['towns']   = self::names( $found['towns'] ?? null, self::TOWNS_MAX );
		$out['pages']   = array();
		foreach ( array_slice( is_array( $found['pages'] ?? null ) ? array_values( $found['pages'] ) : array(), 0, 20 ) as $page ) {
			$title = self::line( is_array( $page ) ? ( $page['title'] ?? '' ) : '', 60 );
			if ( '' !== $title ) {
				$out['pages'][] = $title;
			}
		}

		return $out;
	}

	/**
	 * Regions with their towns, each a plain name.
	 *
	 * @param mixed $regions The list as it came.
	 * @return array[] Each `name`, `towns`.
	 */
	public static function regions_of( $regions ): array {
		$out   = array();
		$count = 0;
		foreach ( array_slice( is_array( $regions ) ? array_values( $regions ) : array(), 0, self::REGIONS_MAX ) as $region ) {
			$name = self::line( is_array( $region ) ? ( $region['name'] ?? '' ) : '', 60 );
			if ( '' === $name ) {
				continue;
			}
			$towns  = self::names( $region['towns'] ?? null, self::TOWNS_MAX - $count );
			$count += count( $towns );
			$out[]  = array(
				'name'  => $name,
				'towns' => $towns,
			);
		}

		return $out;
	}

	/**
	 * A list of plain names, each once.
	 *
	 * @param mixed $list The list as it came.
	 * @param int   $most The most names kept.
	 * @return string[]
	 */
	private static function names( $list, int $most ): array {
		$out = array();
		foreach ( is_array( $list ) ? array_values( $list ) : array() as $name ) {
			$name = self::line( $name, 60 );
			if ( '' !== $name && count( $out ) < $most && ! in_array( $name, $out, true ) ) {
				$out[] = $name;
			}
		}

		return $out;
	}

	/**
	 * One plain line, cut to a length. A name with a link or markup in it is dropped.
	 *
	 * @param mixed $value The value.
	 * @param int   $max   The most characters.
	 */
	private static function line( $value, int $max ): string {
		$text = is_string( $value ) ? trim( (string) preg_replace( '/\s+/u', ' ', sanitize_text_field( $value ) ) ) : '';
		if ( $max <= 80 && 1 === preg_match( '#https?://|www\.|[<>{}]#i', $text ) ) {
			return '';
		}

		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max, 'UTF-8' ) : substr( $text, 0, $max );
	}

	/**
	 * What is kept, or an empty array.
	 */
	public static function stored(): array {
		return WPBun_AI_Builder_Website_Store::stored();
	}

	/**
	 * What the wizard is told: whether a website was read, its address, and how many regions and towns it has.
	 */
	public static function state(): array {
		$kept    = self::stored();
		$regions = self::regions_of( $kept['regions'] ?? null );
		$towns   = 0;
		foreach ( $regions as $region ) {
			$towns += count( $region['towns'] );
		}

		return array(
			'has'     => array() !== $kept,
			'url'     => (string) ( $kept['url'] ?? '' ),
			'regions' => count( $regions ),
			'towns'   => $towns,
			'built'   => min( $towns, WPBun_AI_Builder_Scratch_Areas::TOWNS_MAX ),
		) + WPBun_AI_Builder_Website_Design::state( $kept ) + WPBun_AI_Builder_Clone_State::for_wizard( $kept );
	}

	/**
	 * The owner's choice between the look of their website and the plain look of the design.
	 *
	 * @param bool $plain True for the plain look.
	 * @return array state().
	 */
	public static function set_plain( bool $plain ): array {
		$kept = self::stored();
		if ( array() !== $kept ) {
			$kept['plain'] = $plain;
			update_option( self::OPTION, $kept, false );
		}

		return self::state();
	}

	/**
	 * Forget what was read (the owner chose another way to start).
	 */
	public static function forget(): void {
		WPBun_AI_Builder_Website_Design::drop_shot( self::stored() );
		delete_option( self::OPTION );
	}

	/**
	 * What a brief carries of the website: its address and its regions, when the owner started from a website.
	 *
	 * @param array $raw The posted answers (`start`).
	 * @return array|null `url`, `regions`, and `plain` when the owner chose the plain look; null for any other start.
	 */
	public static function for_brief( array $raw ) {
		$kept = 'website' === ( $raw['start'] ?? '' ) ? self::stored() : array();
		if ( array() === $kept ) {
			return null;
		}

		$website = array(
			'url'     => (string) $kept['url'],
			'regions' => self::regions_of( $kept['regions'] ?? null ),
		);
		// Only when chosen, so the brief of a site that follows its website stays as it was.
		// Round 11: a close copy, unless the owner switched it off or the website cannot be read without scripts.
		$plan = WPBun_AI_Builder_Clone_State::plan( $kept['clone'] ?? null );
		if ( $plan['ready'] && '0' !== ( $raw['clone'] ?? '' ) ) {
			$website['clone'] = true;
		}
		if ( ! empty( $kept['plain'] ) || null === WPBun_AI_Builder_Website_Design::clean( $kept['design'] ?? null ) ) {
			$website['plain'] = true;
		}

		return $website;
	}

	/**
	 * What the plan request carries: the regions of the brief, and the fingerprints kept for the same website.
	 *
	 * @param array $brief The checked brief.
	 * @return array|null `url`, `regions`, `source`, and `design` when the site follows its website's look; null for
	 *                    a brief that did not start from a website.
	 */
	public static function payload( array $brief ) {
		if ( ! is_array( $brief['website'] ?? null ) ) {
			return null;
		}
		$kept    = self::stored();
		$same    = ( $kept['url'] ?? '' ) === ( $brief['website']['url'] ?? null );
		$payload = array(
			'url'     => (string) ( $brief['website']['url'] ?? '' ),
			'regions' => self::regions_of( $brief['website']['regions'] ?? null ),
			'source'  => $same ? (string) ( $kept['source'] ?? '' ) : '',
		);
		$design  = $same && WPBun_AI_Builder_Website_Design::follows( $brief ) ? WPBun_AI_Builder_Website_Design::clean( $kept['design'] ?? null ) : null;
		if ( null !== $design ) {
			$payload['design'] = $design;
		}

		return $payload;
	}
}
