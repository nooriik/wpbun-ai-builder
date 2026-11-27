<?php
/**
 * Round 10 (docs/wordpress-builder/round-10-from-website.md): the words a heading uses for a business by its
 * trade. "Painters in Aberdeen" and "Interior painting in Aberdeen" read as a painter's page; "Local business in
 * Aberdeen" reads as nobody's. people() turns the kind of business into the people who do the work ("painting
 * company" and "house painter" both give painters); heading() gives what stands before "in <place>": the people,
 * else the first service, else the business's own name. Never the words "local business".
 *
 * The app's App\Services\WordPressBuilder\Copy\TradeWords is the same rule, list for list: the plain plan made
 * here and the plans the app answers write the same headings.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The trade of a business as the words of a heading.
 */
final class WPBun_AI_Builder_Scratch_Trade {

	/**
	 * The work a company is named for => the people who do it.
	 */
	const WORK = array(
		'painting'      => 'painters',
		'plumbing'      => 'plumbers',
		'roofing'       => 'roofers',
		'cleaning'      => 'cleaners',
		'landscaping'   => 'landscapers',
		'gardening'     => 'gardeners',
		'decorating'    => 'decorators',
		'building'      => 'builders',
		'tiling'        => 'tilers',
		'plastering'    => 'plasterers',
		'glazing'       => 'glaziers',
		'catering'      => 'caterers',
		'moving'        => 'movers',
		'removal'       => 'movers',
		'welding'       => 'welders',
		'printing'      => 'printers',
		'carpentry'     => 'carpenters',
		'joinery'       => 'joiners',
		'electrical'    => 'electricians',
		'dental'        => 'dentists',
		'accounting'    => 'accountants',
		'photography'   => 'photographers',
		'physiotherapy' => 'physiotherapists',
	);

	/**
	 * What a company calls itself after its work ("painting company", "roofing contractors").
	 */
	const FIRMS = array( 'company', 'contractor', 'contractors', 'service', 'services', 'business', 'firm', 'specialist', 'specialists', 'clinic', 'practice', 'studio' );

	/**
	 * A kind that ends with one of these names a person; its plural names the people.
	 */
	const PEOPLE = array(
		'painter', 'plumber', 'roofer', 'cleaner', 'landscaper', 'gardener', 'decorator', 'builder', 'tiler', 'plasterer', 'glazier', 'caterer', 'mover', 'carpenter',
		'joiner', 'electrician', 'dentist', 'accountant', 'photographer', 'physiotherapist', 'locksmith', 'handyman', 'mechanic', 'vet', 'doctor', 'barber', 'hairdresser',
		'florist', 'baker', 'butcher', 'lawyer', 'solicitor', 'attorney', 'architect', 'optician', 'chiropractor', 'osteopath', 'tutor', 'coach', 'contractor', 'fitter',
		'installer', 'surveyor', 'notary', 'therapist', 'trainer', 'planner', 'designer', 'developer', 'consultant', 'agent', 'stylist', 'beautician', 'engineer',
	);

	/**
	 * The people of a kind of business with a capital ("House painters"), or '' when the kind does not name any.
	 *
	 * @param string $kind The kind of business.
	 */
	public static function people( string $kind ): string {
		$kind   = trim( (string) preg_replace( '/\s+/u', ' ', WPBun_AI_Builder_Text::lower( $kind ) ) );
		$words  = '' === $kind ? array() : explode( ' ', $kind );
		$count  = count( $words );
		$last   = $count > 0 ? $words[ $count - 1 ] : '';
		$before = $count > 1 ? $words[ $count - 2 ] : '';
		if ( $count >= 2 && in_array( $last, self::FIRMS, true ) && isset( self::WORK[ $before ] ) ) {
			return WPBun_AI_Builder_Text::upper_first( self::WORK[ $before ] );
		}
		if ( in_array( $last, self::PEOPLE, true ) ) {
			$words[ $count - 1 ] = 'handyman' === $last ? 'handymen' : ( 'notary' === $last ? 'notaries' : $last . 's' );

			return WPBun_AI_Builder_Text::upper_first( implode( ' ', $words ) );
		}

		return '';
	}

	/**
	 * What a heading puts before "in <place>": the people of the trade, else the first service, else the name.
	 *
	 * @param string   $kind     The kind of business.
	 * @param string[] $services The names of the services.
	 * @param string   $name     The name of the business.
	 */
	public static function heading( string $kind, array $services, string $name ): string {
		$people = self::people( $kind );
		if ( '' !== $people ) {
			return $people;
		}
		$service = trim( (string) ( array_values( $services )[0] ?? '' ) );

		return '' !== $service ? WPBun_AI_Builder_Text::upper_first( $service ) : trim( $name );
	}

	/**
	 * Whether a kind is no kind at all: empty, or the words for a business nobody could place.
	 *
	 * @param string $kind The kind of business.
	 */
	public static function unknown( string $kind ): bool {
		return 1 === preg_match( '/^(|(a |an )?((small|local|family|family-owned|independent) )*(business|company|firm|shop|service|services))$/i', trim( $kind ) );
	}
}
