<?php
/**
 * Round 8, "Start from scratch": the sections of one page as create_page takes them. The page starts with a hero
 * (home) or a page header (any other page); the contact page has the contact details. A row gets its link here; a
 * button gets its target here and its address once every page is known (WPBun_AI_Builder_Scratch_Targets), never
 * from a model.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The sections of one planned page.
 */
final class WPBun_AI_Builder_Scratch_Sections {

	/**
	 * The sections of one page as create_page takes them: pattern, key, content, anchor. The page starts with a
	 * hero (home) or a page header (any other page); the contact page has the contact details; every button and
	 * row gets its link here.
	 *
	 * @param string                  $id           The page's id.
	 * @param string                  $title        The page's title.
	 * @param array                   $planned      The planned sections.
	 * @param array                   $kinds        The design's kinds.
	 * @param array                   $services     The services (title, slug).
	 * @param bool                    $has_services Whether the site has a services page.
	 * @param WPBun_AI_Builder_Design $design       The design.
	 * @param array                   $brief        The checked brief.
	 */
	public static function sections( string $id, string $title, array $planned, array $kinds, array $services, bool $has_services, WPBun_AI_Builder_Design $design, array $brief ): array {
		$planned = self::with_start( $id, $title, self::allowed( $id, $planned, $kinds, $brief ), $kinds, $brief );
		$planned = self::with_fixed( $id, $title, $planned, $services, $design, $brief );
		$out     = array();
		$seen    = array();
		foreach ( $planned as $section ) {
			$kind = (string) $section['kind'];
			if ( isset( $seen[ $kind ] ) ) {
				continue;
			}
			$seen[ $kind ] = true;
			// The services stand once on a page: as rows or as cards, whichever the plan names first.
			$listed = 'services' === ( $kinds[ $kind ]['links'] ?? '' );
			if ( $listed && isset( $seen['links: services'] ) ) {
				continue;
			}
			$seen[ $listed ? 'links: services' : $kind ] = true;
			$entry = self::section( $id, $title, $section, $kinds, $services, $has_services, $design, $brief );
			if ( null !== $entry ) {
				$out[] = $entry;
			}
		}

		return $out;
	}

	/**
	 * The planned sections this page may have: a known kind, in its place (a hero on the home page only, the contact
	 * details on the contact page only), and `visit` only when the owner gave an address or hours.
	 *
	 * @param string $id      The page's id.
	 * @param array  $planned The planned sections.
	 * @param array  $kinds   The design's kinds.
	 * @param array  $brief   The checked brief.
	 */
	private static function allowed( string $id, array $planned, array $kinds, array $brief ): array {
		return array_values(
			array_filter(
				$planned,
				static function ( $section ) use ( $kinds, $id, $brief ): bool {
					$kind = is_array( $section ) ? (string) ( $section['kind'] ?? '' ) : '';
					if ( 'page-header' === $kind ) {
						return 'home' !== $id;
					}
					if ( ! isset( $kinds[ $kind ] ) || ( 'visit' === $kind && ! WPBun_AI_Builder_Scratch::has_place( $brief ) ) ) {
						return false;
					}
					// Round 10: areas that are regions are listed as links to their pages, never as the plain list.
					if ( ( 'area-list' === $kind ) === WPBun_AI_Builder_Scratch_Areas::has( $brief ) && in_array( $kind, array( 'area-list', 'area-links' ), true ) ) {
						return false;
					}
					$where = (string) ( $kinds[ $kind ]['where'] ?? 'body' );
					// A kind made for some pages only (signs and price factors: service pages).
					if ( isset( $kinds[ $kind ]['only'] ) && ! in_array( $id, (array) $kinds[ $kind ]['only'], true ) ) {
						return false;
					}

					return ( 'home-first' !== $where || 'home' === $id ) && ( 'contact' !== $where || 'contact' === $id );
				}
			)
		);
	}

	/**
	 * The sections with what a page starts with: a hero on the home page, a page header on any other page.
	 *
	 * @param string $id      The page's id.
	 * @param string $title   The page's title.
	 * @param array  $planned The sections allowed() kept.
	 * @param array  $kinds   The design's kinds.
	 * @param array  $brief   The checked brief.
	 */
	private static function with_start( string $id, string $title, array $planned, array $kinds, array $brief ): array {
		$first = (string) ( $planned[0]['kind'] ?? '' );
		if ( 'home' === $id && 'home-first' !== (string) ( $kinds[ $first ]['where'] ?? '' ) ) {
			array_unshift(
				$planned,
				array(
					'kind'   => 'hero-statement',
					'values' => array( 'title' => (string) ( $brief['name'] ?? $title ) ),
				)
			);
		}
		if ( 'home' !== $id && 'page-header' !== $first ) {
			array_unshift(
				$planned,
				array(
					'kind'   => 'page-header',
					'values' => array( 'title' => $title ),
				)
			);
		}

		return $planned;
	}

	/**
	 * The sections with the ones a page always has, second on the page: the owner's towns on the areas page (the
	 * list is the site's own fact, the words around it the plan's) and the contact details on the contact page.
	 *
	 * @param string                  $id       The page's id.
	 * @param string                  $title    The page's title.
	 * @param array                   $planned  The sections with_start() returned.
	 * @param array                   $services The services (title, slug).
	 * @param WPBun_AI_Builder_Design $design   The design.
	 * @param array                   $brief    The checked brief.
	 */
	private static function with_fixed( string $id, string $title, array $planned, array $services, WPBun_AI_Builder_Design $design, array $brief ): array {
		$values = null;
		$links  = WPBun_AI_Builder_Scratch_Areas::has( $brief );
		foreach ( $links && 'areas' === $id ? array_keys( $planned ) : array() as $at ) {
			if ( 'area-links' === $planned[ $at ]['kind'] ) {
				$planned[ $at ]['values']['groups'] = WPBun_AI_Builder_Scratch_Areas::hub_groups( $brief );
			}
		}
		if ( 'areas' === $id && ! in_array( $links ? 'area-links' : 'area-list', array_column( $planned, 'kind' ), true ) ) {
			$plain = array();
			foreach ( (array) ( WPBun_AI_Builder_Scratch::block( $design )['offline']['areas'] ?? array() ) as $section ) {
				if ( 'area-list' === ( $section['kind'] ?? '' ) ) {
					$plain = WPBun_AI_Builder_Scratch_Offline::fill_words( (array) ( $section['values'] ?? array() ), $brief, $services, '' );
				}
			}
			$kind   = $links ? 'area-links' : 'area-list';
			$values = $plain + array( 'title' => $title ) + ( $links ? array( 'groups' => WPBun_AI_Builder_Scratch_Areas::hub_groups( $brief ) ) : array() );
		}
		if ( 'contact' === $id && ! in_array( 'contact-details', array_column( $planned, 'kind' ), true ) ) {
			$kind   = 'contact-details';
			$values = array( 'title' => $title );
		}
		if ( null !== $values ) {
			array_splice(
				$planned,
				1,
				0,
				array(
					array(
						'kind'   => $kind,
						'values' => $values,
					),
				)
			);
		}

		return $planned;
	}

	/**
	 * One planned section as create_page takes it, or null when the design has no pattern for it or it would show
	 * nothing.
	 *
	 * @param string                  $id           The page's id.
	 * @param string                  $title        The page's title.
	 * @param array                   $section      The planned section (`kind`, `values`).
	 * @param array                   $kinds        The design's kinds.
	 * @param array                   $services     The services (title, slug).
	 * @param bool                    $has_services Whether the site has a services page.
	 * @param WPBun_AI_Builder_Design $design       The design.
	 * @param array                   $brief        The checked brief.
	 * @return array|null `pattern`, `key`, `content`, and on the home page `anchor`.
	 */
	private static function section( string $id, string $title, array $section, array $kinds, array $services, bool $has_services, WPBun_AI_Builder_Design $design, array $brief = array() ) {
		$kind    = (string) $section['kind'];
		$pattern = 'page-header' === $kind ? 'page-header' : (string) ( $kinds[ $kind ]['pattern'] ?? '' );
		if ( '' === $pattern || null === $design->pattern_file( $pattern ) ) {
			return null;
		}
		$content = self::content( $kind, (array) ( $section['values'] ?? array() ), (array) ( $kinds[ $kind ] ?? array() ), $services );
		if ( 'page-header' === $kind && '' === (string) ( $content['title'] ?? '' ) ) {
			$content['title'] = $title;
		}
		if ( 'page-header' === $kind && 'service' === $id && $has_services ) {
			$content['crumbs'] = array(
				array(
					'label' => (string) ( WPBun_AI_Builder_Scratch::block( $design )['offline']['labels']['services'] ?? 'Services' ),
					'href'  => '/services/',
				),
			);
		}
		// Round 10: with a page for each area, the contact details name them in one line with a link to the list.
		if ( 'contact-details' === $kind && array() !== WPBun_AI_Builder_Scratch_Links::areas_line( $brief ) ) {
			$content['areas'] = WPBun_AI_Builder_Scratch_Links::areas_line( $brief );
		}
		if ( ! self::shows( $kind, $content ) ) {
			return null;
		}
		$entry  = array(
			'pattern' => $pattern,
			'key'     => ( 'service' === $id ? 'service' : $id ) . '.' . lcfirst( str_replace( ' ', '', ucwords( str_replace( '-', ' ', $kind ) ) ) ),
			'content' => $content,
		);
		$anchor = WPBun_AI_Builder_Scratch_Targets::ANCHORS[ $kind ] ?? '';
		if ( 'home' === $id && '' !== $anchor ) {
			$entry['anchor'] = $anchor;
		}

		return $entry;
	}

	/**
	 * The content of one section from its values: a button gets its target (the plan's own, and the usual one of
	 * its place), service rows their page. The addresses of the buttons are set once every page is built
	 * (WPBun_AI_Builder_Scratch_Targets::resolve()).
	 *
	 * @param string $kind     The kind.
	 * @param array  $values   The values; `targets` is button slot => the plan's target.
	 * @param array  $about    The kind as the design describes it (`buttons`, `item_buttons`).
	 * @param array  $services The services (title, slug).
	 */
	private static function content( string $kind, array $values, array $about, array $services ): array {
		$buttons = (array) ( $about['buttons'] ?? array() );
		$targets = is_array( $values['targets'] ?? null ) ? $values['targets'] : array();
		$content = array();
		unset( $values['targets'] );
		foreach ( $values as $slot => $value ) {
			if ( isset( $buttons[ $slot ] ) ) {
				$button = self::button( $value, $targets[ $slot ] ?? '', (string) $buttons[ $slot ] );
				if ( null !== $button ) {
					$content[ $slot ] = $button;
				}
				continue;
			}
			if ( '' !== $value && array() !== $value ) {
				$content[ $slot ] = $value;
			}
		}
		// The button of each item of a list (the plans of plan-cards): the item's own target, `to`.
		foreach ( (array) ( $about['item_buttons'] ?? array() ) as $list => $slots ) {
			foreach ( is_array( $content[ $list ] ?? null ) ? $content[ $list ] : array() as $i => $item ) {
				foreach ( is_array( $item ) ? (array) $slots : array() as $slot => $usual ) {
					$button = self::button( $item[ $slot ] ?? '', $item['to'] ?? '', (string) $usual );
					unset( $content[ $list ][ $i ][ $slot ], $content[ $list ][ $i ]['to'] );
					if ( null !== $button ) {
						$content[ $list ][ $i ][ $slot ] = $button;
					}
				}
			}
		}
		// The rows or cards of the services (`links: services`): each leads to its service page.
		if ( 'service-list' === $kind || 'services' === ( $about['links'] ?? '' ) ) {
			$content['items'] = WPBun_AI_Builder_Scratch_Links::service_items( (array) ( $content['items'] ?? array() ), $services );
		}
		// The link block of the home page: its links are set once every page is known (WPBun_AI_Builder_Scratch_Links).
		if ( 'site-links' === $kind ) {
			$content['columns'] = true;
		}
		if ( 'contact-details' === $kind && ! isset( $content['map'] ) ) {
			$content['map'] = 'Open in maps';
		}

		return $content;
	}

	/**
	 * A button that still needs its address: its words, the plan's target and the usual target of its place. Null
	 * without words.
	 *
	 * @param mixed  $label The button's words.
	 * @param mixed  $to    The plan's target (a page's id or a section of the home page), or ''.
	 * @param string $usual The usual target of this button's place: contact or services.
	 * @return array|null `label`, `to`, `usual`.
	 */
	private static function button( $label, $to, string $usual ) {
		if ( ! is_string( $label ) || '' === trim( $label ) ) {
			return null;
		}

		return array(
			'label' => trim( $label ),
			'to'    => is_string( $to ) ? $to : '',
			'usual' => $usual,
		);
	}

	/**
	 * Whether a section has what it is for (a heading, its list), so no empty section is ever built.
	 *
	 * @param string $kind    The kind.
	 * @param array  $content The content.
	 */
	private static function shows( string $kind, array $content ): bool {
		$title = '' !== (string) ( $content['title'] ?? '' );
		switch ( $kind ) {
			case 'statement':
				return '' !== (string) ( $content['text'] ?? '' );
			case 'highlights':
			case 'trust-strip':
				return array() !== (array) ( $content['items'] ?? array() );
			case 'offer-pair':
				return count( (array) ( $content['items'] ?? array() ) ) >= 2;
			case 'signs':
			case 'price-factors':
			case 'service-list':
			case 'service-cards':
			case 'feature-grid':
			case 'steps':
			case 'faq':
			case 'team':
			case 'feature-rows':
			case 'steps-round':
			case 'faq-open':
				return $title && array() !== (array) ( $content['items'] ?? array() );
			case 'portrait-cards':
				return array() !== (array) ( $content['items'] ?? array() );
			case 'price-list':
				return $title && array() !== (array) ( $content['groups'] ?? array() );
			case 'plan-cards':
				return $title && array() !== (array) ( $content['plans'] ?? array() );
			case 'about-split':
				return $title && array() !== (array) ( $content['paragraphs'] ?? array() );
			default:
				return $title;
		}
	}
}
