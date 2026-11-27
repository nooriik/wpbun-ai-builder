<?php
/**
 * Round 9, complete inner pages: where the buttons of a planned site lead. A plan names a target for each button
 * (a page, or a section of the home page); this class turns the name into an address of a page that is really
 * built, so a button never opens a page that is not there, the page it is on, or the same place as the button
 * beside it. A button without a target that holds takes the page its words name, then the usual page for its place.
 *
 * Addresses are made here, never by a model: a plan only says a word of TARGETS or a page's id.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The buttons of a planned site.
 */
final class WPBun_AI_Builder_Scratch_Targets {

	/**
	 * The sections of the home page a button may open: section kind => the section's anchor.
	 */
	const ANCHORS = array(
		'service-list'  => 'services',
		'service-cards' => 'services',
		'faq'           => 'questions',
		'faq-open'      => 'questions',
		'visit'         => 'visit',
		'steps'         => 'how-it-works',
		'steps-round'   => 'how-it-works',
		'plan-cards'    => 'plans',
	);

	/**
	 * A target word => the places it may mean, the first that is built wins. A page is its id; a section of the
	 * home page is `#` and its anchor.
	 */
	const MEANS = array(
		'faq'          => array( 'faq', '#questions' ),
		'questions'    => array( 'faq', '#questions' ),
		'pricing'      => array( 'pricing', '#plans' ),
		'plans'        => array( 'pricing', '#plans' ),
		'services'     => array( 'services', '#services' ),
		'how-it-works' => array( '#how-it-works' ),
		'visit'        => array( '#visit', 'contact' ),
	);

	/**
	 * Where a button goes when its own target does not hold, by the usual target of its place in the section
	 * (design.json `scratch.kinds.*.buttons`): the first of these that is built.
	 */
	const ELSE_TO = array(
		'contact'  => array( 'contact', 'pricing', 'services', 'about', 'home' ),
		'services' => array( 'services', 'features', 'pricing', 'menu', '#services', 'about', 'home' ),
	);

	/**
	 * The assembled pages with an address on every button: `{label, to, usual}` becomes `{label, href}`, and a
	 * button with no place to go is left out.
	 *
	 * @param array[] $pages The assembled pages (`slug`, `title`, `front_page`, `sections`).
	 * @param array   $ids   Page id => the page's address, for the pages that are built ('home' => '/').
	 */
	public static function resolve( array $pages, array $ids ): array {
		$places = $ids;
		$titles = array();
		foreach ( $pages as $page ) {
			$url = empty( $page['front_page'] ) ? '/' . $page['slug'] . '/' : '/';
			foreach ( '/' === $url ? (array) $page['sections'] : array() as $section ) {
				if ( '' !== (string) ( $section['anchor'] ?? '' ) ) {
					$places[ '#' . $section['anchor'] ] = '/#' . $section['anchor'];
				}
			}
			if ( '/' !== $url && in_array( $url, $ids, true ) ) {
				$titles[ $url ] = WPBun_AI_Builder_Text::lower( (string) $page['title'] );
			}
		}
		foreach ( $pages as $p => $page ) {
			$here = empty( $page['front_page'] ) ? '/' . $page['slug'] . '/' : '/';
			foreach ( (array) $page['sections'] as $s => $section ) {
				$pages[ $p ]['sections'][ $s ]['content'] = self::content( (array) ( $section['content'] ?? array() ), $here, $places, $titles );
			}
		}

		return $pages;
	}

	/**
	 * One section's content with its buttons resolved: the buttons of the section, and the button of each item of
	 * a list (the plans of plan-cards). Two buttons of one row never open the same place.
	 *
	 * @param array  $content The section's content.
	 * @param string $here    The address of the page the section is on.
	 * @param array  $places  Page id or `#anchor` => address.
	 * @param array  $titles  Address => the page's title in lower case.
	 */
	private static function content( array $content, string $here, array $places, array $titles ): array {
		$used = array();
		foreach ( $content as $slot => $value ) {
			if ( self::is_button( $value ) ) {
				$href = self::href( $value, $here, $places, $titles, $used );
				if ( null === $href ) {
					unset( $content[ $slot ] );
					continue;
				}
				$used[]           = $href;
				$content[ $slot ] = array(
					'label' => (string) $value['label'],
					'href'  => $href,
				);
				continue;
			}
			foreach ( is_array( $value ) ? $value : array() as $i => $item ) {
				if ( is_array( $item ) && ! self::is_button( $item ) ) {
					$content[ $slot ][ $i ] = self::content( $item, $here, $places, $titles );
				}
			}
		}

		return $content;
	}

	/**
	 * Whether a value is a button still to be given its address.
	 *
	 * @param mixed $value A value of a section's content.
	 */
	private static function is_button( $value ): bool {
		return is_array( $value ) && isset( $value['label'], $value['usual'] ) && ! isset( $value['href'] );
	}

	/**
	 * The address of one button, or null when it has nowhere to go: its own target, else the page its words name,
	 * else the usual pages of its place. Never the page it is on, never a place a button before it already opens.
	 *
	 * @param array    $button `label`, `to` (the plan's target, or ''), `usual` (contact or services).
	 * @param string   $here   The address of the page the button is on.
	 * @param array    $places Page id or `#anchor` => address.
	 * @param array    $titles Address => the page's title in lower case.
	 * @param string[] $used   The addresses of the buttons before this one.
	 */
	private static function href( array $button, string $here, array $places, array $titles, array $used ) {
		$to    = (string) ( $button['to'] ?? '' );
		$tries = '' === $to ? array() : ( self::MEANS[ $to ] ?? array( $to ) );
		$label = WPBun_AI_Builder_Text::lower( trim( (string) $button['label'] ) );
		foreach ( $titles as $url => $title ) {
			// The button's first or last words name a page ("See the plans" on a site with a Plans page, "Contact
			// us"). The middle does not count: "Ask about Pro" does not ask for the About page.
			$word = preg_quote( $title, '/' );
			if ( strlen( $title ) > 3 && 1 === preg_match( '/^' . $word . '(?![\p{L}\p{N}])|(?<![\p{L}\p{N}])' . $word . '(?: us| page)?$/u', $label ) ) {
				$tries[] = (string) array_search( $url, $places, true );
			}
		}
		$usual = self::ELSE_TO[ (string) $button['usual'] ] ?? self::ELSE_TO['contact'];
		// A second button whose own place is the page it is on says nothing new: it is left out.
		if ( array() !== $used && ( $places[ $tries[0] ?? $usual[0] ] ?? null ) === $here ) {
			return null;
		}
		$tries = array_merge( $tries, $usual );
		foreach ( $tries as $place ) {
			$href = $places[ $place ] ?? null;
			if ( null !== $href && $href !== $here && ! in_array( $href, $used, true ) ) {
				return $href;
			}
		}

		return null;
	}
}
