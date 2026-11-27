<?php
/**
 * The owner's words for the plain wording of a site built without the model (WPBun_AI_Builder_Scratch_Offline):
 * what each placeholder of the design's `scratch.offline` stands for, and the questions a page can answer from
 * the facts alone (where the business works, how to reach it, when it is open, what it offers). Nothing here is
 * made up: a fact the owner did not give is a question left out.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The placeholders of the plain wording.
 */
final class WPBun_AI_Builder_Scratch_Words {

	/**
	 * The placeholders that stand for a text.
	 *
	 * @param array  $brief    The checked brief.
	 * @param array  $services The services (title, slug).
	 * @param string $service  The service of a service page, or ''.
	 * @return array placeholder => text.
	 */
	public static function swap( array $brief, array $services, string $service ): array {
		$kind  = WPBun_AI_Builder_Own_Content_Facts::kind_words( $brief );
		$areas = WPBun_AI_Builder_Own_Content_Facts::areas( $brief );
		$name  = (string) ( $brief['name'] ?? '' );
		$names = array_column( $services, 'title' );
		$trade = WPBun_AI_Builder_Scratch_Trade::heading( $kind, $names, $name );
		// A kind nobody could place ("local business") is never a heading: the first service stands there.
		if ( WPBun_AI_Builder_Scratch_Trade::unknown( $kind ) && array() !== $names ) {
			$kind = WPBun_AI_Builder_Content::mid_sentence( (string) $names[0] );
		}
		$description = trim( (string) preg_replace( '/\s+/u', ' ', (string) ( $brief['description'] ?? '' ) ) );
		$sentences   = array_values( array_filter( array_map( 'trim', (array) preg_split( '/(?<=[.!?])\s+/u', $description ) ), 'strlen' ) );

		return array(
			'%name%'          => $name,
			'%Kind%'          => WPBun_AI_Builder_Text::upper_first( $kind, 10000 ),
			'%kind%'          => $kind,
			'%Trade%'         => '' !== $trade ? $trade : WPBun_AI_Builder_Text::upper_first( $kind, 10000 ),
			'%area_in%'       => array() === $areas ? '' : ' in ' . $areas[0],
			'%areas%'         => self::series( $areas ),
			'%said%'          => WPBun_AI_Builder_Text::cut_words( $sentences[0] ?? '', 220 ),
			'%service%'       => $service,
			'%service_lower%' => WPBun_AI_Builder_Content::mid_sentence( $service ),
			'%services_line%' => self::series( array_map( array( 'WPBun_AI_Builder_Content', 'mid_sentence' ), array_slice( $names, 0, 4 ) ) ),
		);
	}

	/**
	 * The description as paragraphs of two sentences, three at most.
	 *
	 * @param array $brief The checked brief.
	 * @return string[]
	 */
	public static function paragraphs( array $brief ): array {
		$description = trim( (string) preg_replace( '/\s+/u', ' ', (string) ( $brief['description'] ?? '' ) ) );
		$sentences   = array_values( array_filter( array_map( 'trim', (array) preg_split( '/(?<=[.!?])\s+/u', $description ) ), 'strlen' ) );
		$paragraphs  = array();
		foreach ( array_chunk( $sentences, 2 ) as $chunk ) {
			$paragraphs[] = WPBun_AI_Builder_Text::cut_words( implode( ' ', $chunk ), 420 );
		}

		return array_slice( $paragraphs, 0, 3 );
	}

	/**
	 * The questions a page answers from the facts: each one only when the owner gave the fact.
	 *
	 * @param array  $brief    The checked brief.
	 * @param array  $services The services (title, slug).
	 * @param string $service  The service of a service page, or ''.
	 * @return array[] Each `question`, `answer`.
	 */
	public static function facts( array $brief, array $services, string $service ): array {
		$contact = is_array( $brief['contact'] ?? null ) ? $brief['contact'] : array();
		$name    = (string) ( $brief['name'] ?? '' );
		$areas   = self::series( WPBun_AI_Builder_Own_Content_Facts::areas( $brief ) );
		$lower   = WPBun_AI_Builder_Content::mid_sentence( $service );
		$phone   = trim( (string) ( $contact['phone'] ?? '' ) );
		$email   = trim( (string) ( $contact['email'] ?? '' ) );
		$hours   = rtrim( trim( (string) ( $contact['hours'] ?? '' ) ), '.' );
		$items   = array();
		if ( '' !== $areas ) {
			$items[] = '' !== $service
				? array( 'Where do you offer ' . $lower . '?', $name . ' offers ' . $lower . ' in ' . $areas . '. Not sure if that covers you? Ask us and we tell you.' )
				: array( 'Where does ' . $name . ' work?', $name . ' works in ' . $areas . '. Not sure if that covers you? Ask us and we tell you.' );
		}
		$reach   = '' !== $phone && '' !== $email ? 'Call ' . $phone . ' or write to ' . $email . '.' : ( '' !== $phone ? 'Call ' . $phone . '.' : ( '' !== $email ? 'Write to ' . $email . '.' : '' ) );
		$items[] = array(
			'' !== $service ? 'How do I ask about ' . $lower . '?' : 'How do I get in touch?',
			trim( $reach . ' You can also use the form on the contact page. We reply as soon as we can.' ),
		);
		if ( '' !== $hours ) {
			$items[] = array( 'When are you open?', 'Our hours: ' . $hours . '. Outside those hours, use the form on the contact page and we reply when we are back.' );
		}
		if ( '' === $service && array() !== $services ) {
			$items[] = array( 'What does ' . $name . ' offer?', WPBun_AI_Builder_Text::upper_first( self::series( array_map( array( 'WPBun_AI_Builder_Content', 'mid_sentence' ), array_column( $services, 'title' ) ) ) ) . '. Each service has its own page.' );
		}
		$items[] = array(
			'What should I tell you when I write?',
			'' !== $service ? 'Say what you need done and where you are. That is enough for us to answer you about ' . $lower . '.' : 'Say what you need and where you are. That is enough for us to answer you.',
		);

		return array_map(
			static function ( array $item ): array {
				return array(
					'question' => $item[0],
					'answer'   => $item[1],
				);
			},
			array_slice( $items, 0, 5 )
		);
	}

	/**
	 * Names as "a, b and c".
	 *
	 * @param string[] $names The names.
	 */
	public static function series( array $names ): string {
		$names = array_values( $names );

		return count( $names ) < 2 ? (string) ( $names[0] ?? '' ) : implode( ', ', array_slice( $names, 0, -1 ) ) . ' and ' . $names[ count( $names ) - 1 ];
	}
}
