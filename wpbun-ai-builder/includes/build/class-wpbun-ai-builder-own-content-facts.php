<?php
/**
 * What the owner told us, read from the checked brief for a build without AI: the design's neutral texts and the
 * trade of its sample, the owner's services, areas and year, everything he wrote (so a number or a claim may stand
 * on a page only when it is his), the header's button and the kind of business in a few words
 * (WPBun_AI_Builder_Own_Content, steps 1 and 2).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * What the owner told us.
 */
final class WPBun_AI_Builder_Own_Content_Facts {

	/**
	 * The design's neutral texts and trade words (<design folder>/neutral.json), or an empty array.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 */
	public static function neutral( WPBun_AI_Builder_Design $design ): array {
		$file = $design->dir() . '/neutral.json';
		$data = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file of this plugin.

		return is_array( $data ) ? $data : array();
	}

	/**
	 * Whether the owner's business is the trade of the design's sample (for example an electrician).
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 */
	public static function same_trade( WPBun_AI_Builder_Design $design, array $brief ): bool {
		$trade = (array) ( self::neutral( $design )['sample_trade'] ?? array() );
		if ( array() === $trade ) {
			return true;
		}
		if ( in_array( (string) ( $brief['business']['type'] ?? '' ), (array) ( $trade['types'] ?? array() ), true ) ) {
			return true;
		}
		$words = WPBun_AI_Builder_Text::lower( (string) ( $brief['business']['label'] ?? '' ) . ' ' . (string) ( $brief['name'] ?? '' ) );
		foreach ( (array) ( $trade['words'] ?? array() ) as $word ) {
			if ( '' !== $word && false !== strpos( $words, WPBun_AI_Builder_Text::lower( (string) $word ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * The owner's services: the Services field, else the ones the description names. Each once, at most eight.
	 *
	 * @param array $brief The checked brief.
	 * @return string[]
	 */
	public static function services( array $brief ): array {
		$listed = array_values( array_filter( (array) ( $brief['services'] ?? array() ), 'is_string' ) );
		$found  = array() !== $listed ? $listed : self::services_in( (string) ( $brief['description'] ?? '' ) );
		$out    = array();
		foreach ( $found as $name ) {
			$name = trim( preg_replace( '/\s+/u', ' ', (string) $name ), " \t.,;:-" );
			if ( '' === $name || WPBun_AI_Builder_Text::length( $name ) > 60 || preg_match( '#https?://|www\.#i', $name ) ) {
				continue;
			}
			$name = WPBun_AI_Builder_Text::upper_first( $name );
			if ( ! in_array( WPBun_AI_Builder_Text::lower( $name ), array_map( array( 'WPBun_AI_Builder_Text', 'lower' ), $out ), true ) ) {
				$out[] = $name;
			}
			if ( 8 === count( $out ) ) {
				break;
			}
		}

		return $out;
	}

	/**
	 * The services a description names: the list after "we do / offer / provide / specialise in" or
	 * "services:", or a sentence that is only a list ("Leak repairs, boiler servicing and bathroom fitting.").
	 * At least two, or none.
	 *
	 * @param string $description The owner's words.
	 * @return string[]
	 */
	public static function services_in( string $description ): array {
		$sentences = preg_split( '/(?<=[.!?])\s+|\n+/u', $description, -1, PREG_SPLIT_NO_EMPTY );
		foreach ( (array) $sentences as $sentence ) {
			$list = '';
			if ( preg_match( '/\b(?:we (?:also )?(?:do|offer|provide|handle|cover|specialise in|specialize in)|our services(?: are| include)?|services(?: include)?:|offering)\s+(.+)$/iu', (string) $sentence, $m ) ) {
				$list = $m[1];
			} elseif ( preg_match( '/^[^,]{2,40}(?:,[^,]{2,40})+(?:,? and [^,]{2,40})?[.!]?$/u', trim( (string) $sentence ) ) && ! preg_match( '/\b(?:we|our|you|your|i|is|are|was|were|has|have|had|will|can)\b/iu', (string) $sentence ) ) {
				$list = (string) $sentence;
			}
			if ( '' === $list ) {
				continue;
			}
			$items = preg_split( '/\s*(?:,|;|\band\b|\bor\b|&)\s*/iu', rtrim( trim( $list ), '.!' ) );
			$items = array_values(
				array_filter(
					array_map( 'trim', (array) $items ),
					static function ( string $item ): bool {
						$words = count( preg_split( '/\s+/u', $item, -1, PREG_SPLIT_NO_EMPTY ) );

						return '' !== $item && $words <= 5 && ! preg_match( '/\b(?:more|etc|much|anything|everything|visitors?|call|contact)\b/iu', $item );
					}
				)
			);
			if ( count( $items ) >= 2 ) {
				return $items;
			}
		}

		return array();
	}

	/**
	 * A year the owner gave for the business ("since 2012", "founded in 2012"), as "since 2012", or ''.
	 *
	 * @param string $description The owner's words.
	 */
	public static function year( string $description ): string {
		if ( preg_match( '/\b(?:since|founded(?: in)?|established(?: in)?|started(?: in)?|opened(?: in)?|in business since)\s+((?:19|20)\d{2})\b/iu', $description, $m ) ) {
			return 'since ' . $m[1];
		}

		return '';
	}

	/**
	 * The towns or areas served: the Area served field, else the town of the address.
	 *
	 * @param array $brief The checked brief.
	 * @return string[]
	 */
	public static function areas( array $brief ): array {
		$areas = array_values( array_filter( array_map( 'trim', explode( ',', (string) ( $brief['contact']['area'] ?? '' ) ) ), 'strlen' ) );
		if ( array() === $areas && '' !== (string) ( $brief['contact']['city'] ?? '' ) ) {
			$areas = array( (string) $brief['contact']['city'] );
		}

		return array_slice( $areas, 0, 12 );
	}

	/**
	 * Everything the owner wrote, lower case: a number or a claim may stand on a page only when it is in here.
	 *
	 * @param array $brief The checked brief.
	 */
	public static function said( array $brief ): string {
		$contact = is_array( $brief['contact'] ?? null ) ? $brief['contact'] : array();
		$parts   = array( (string) ( $brief['name'] ?? '' ), (string) ( $brief['business']['label'] ?? '' ), (string) ( $brief['description'] ?? '' ) );
		foreach ( array( 'phone', 'email', 'street', 'city', 'postcode', 'hours', 'area' ) as $field ) {
			$parts[] = (string) ( $contact[ $field ] ?? '' );
		}
		$parts[] = implode( ', ', self::services( $brief ) );

		return WPBun_AI_Builder_Text::lower( implode( "\n", $parts ) );
	}

	/**
	 * The header's button of a build without AI: "Ask for a quote" when the owner's description talks of quotes or
	 * estimates, else "Get in touch". WPBun's GenericText::headerCta() makes the same choice.
	 *
	 * @param array $brief The checked brief.
	 */
	public static function cta_label( array $brief ): string {
		return 1 === preg_match( '/\b(quotes?|quotations?|estimates?)\b/i', (string) ( $brief['description'] ?? '' ) )
			? __( 'Ask for a quote', 'wpbun-ai-builder' )
			: __( 'Get in touch', 'wpbun-ai-builder' );
	}

	/**
	 * The kind of business in a few lower-case words for a sentence: "plumber"; a broad pill ("Trade or home
	 * service") reads as "local business".
	 *
	 * @param array $brief The checked brief.
	 */
	public static function kind_words( array $brief ): string {
		$label = trim( (string) ( $brief['business']['label'] ?? '' ) );
		if ( '' === $label || false !== stripos( $label, ' or ' ) || WPBun_AI_Builder_Text::length( $label ) > 30 ) {
			return 'local business';
		}

		return WPBun_AI_Builder_Text::lower( $label );
	}
}
