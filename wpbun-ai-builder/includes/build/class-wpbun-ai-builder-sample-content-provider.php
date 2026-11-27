<?php
/**
 * The content provider of a build without AI (no connection to WPBun, or the owner chose the sample text): the
 * design's own sample in shape, with every fact of the sample business taken out and the owner's put in
 * (WPBun_AI_Builder_Own_Content, docs/wordpress-builder/round-6-ai-build.md): neutral text where the sample states a
 * fact, the owner's services, areas, hours and year, no client logos or sample reviews, and for another trade the
 * design's plainest photos. The business name and contact details replace the sample ones as before.
 *
 * No model is called and nothing leaves the site. The screen says before the build what the pages get.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sample words with the customer's name and details.
 */
final class WPBun_AI_Builder_Sample_Content_Provider implements WPBun_AI_Builder_Content_Provider {

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'sample';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param array $brief The checked brief.
	 */
	public function note( array $brief ): string {
		$text     = __( "The pages get the design's own text, made neutral, with your business name, contact details, areas and services in it. Change the text in the editor after the build.", 'wpbun-ai-builder' );
		$design   = WPBun_AI_Builder_Designs::get( (string) ( $brief['design'] ?? '' ) );
		if ( null !== $design && ! WPBun_AI_Builder_Own_Content::same_trade( $design, $brief ) && array() === WPBun_AI_Builder_Own_Content::services( $brief ) ) {
			$text .= ' ' . __( "This design's sample services are for another trade, so the service pages are left out. Add your services on the Business step to get a page for each.", 'wpbun-ai-builder' );
		}
		$language = WPBun_AI_Builder_Admin_Brief::find( 'languages', 'code', (string) ( $brief['language'] ?? '' ) );
		if ( is_array( $language ) && 0 !== strpos( (string) $language['code'], 'en' ) ) {
			/* translators: %s: a language name. */
			$text .= ' ' . sprintf( __( 'The sample text is in English, not in %s.', 'wpbun-ai-builder' ), (string) $language['name'] );
		}

		return $text;
	}

	/**
	 * {@inheritDoc}
	 *
	 * A contact field the customer left empty is written empty, so the sample phone number, email and address never
	 * reach the site. The sample opening hours and credentials are claims about the sample business: left out; the
	 * customer's own hours are used when given.
	 *
	 * @param WPBun_AI_Builder_Design $design The picked design.
	 * @param array                   $brief  The checked brief.
	 */
	public function site( WPBun_AI_Builder_Design $design, array $brief ) {
		$contact = is_array( $brief['contact'] ?? null ) ? $brief['contact'] : array();
		// The facts patterns read (links, labels, the header button), from the owner's content: the sample's claims
		// and its links to pages that are not built are gone (WPBun_AI_Builder_Own_Content).
		$own   = $this->own( $design, $brief );
		$facts = WPBun_AI_Builder_Content::fill( is_array( $design->manifest()['site'] ?? null ) ? $design->manifest()['site'] : array(), $own['content'] );
		$facts = array_filter(
			is_array( $facts ) ? $facts : array(),
			static function ( $value ) {
				return null !== $value;
			}
		);
		if ( '' === (string) ( $contact['phone'] ?? '' ) ) {
			unset( $facts['phoneLabel'] ); // A label for a number that is not there.
		}

		$country = (string) ( $contact['country'] ?? '' );
		$address = array_filter(
			array( (string) ( $contact['street'] ?? '' ), (string) ( $contact['city'] ?? '' ), (string) ( $contact['postcode'] ?? '' ), $country ),
			'strlen'
		);

		$facts['phone']       = (string) ( $contact['phone'] ?? '' );
		$facts['email']       = (string) ( $contact['email'] ?? '' );
		$facts['address']     = '' !== (string) ( $contact['street'] ?? '' ) ? implode( ', ', $address ) : '';
		// The opening hours and the areas served, as the customer wrote them (the setup wizard asks); else none, and
		// the town of the address as the one area.
		$facts['hours'] = (string) ( $contact['hours'] ?? '' );
		$facts['serviceArea'] = WPBun_AI_Builder_Own_Content::areas( $brief );
		// The footer's links lead only to pages and sections this build makes.
		if ( null !== WPBun_AI_Builder_Menu::rule( $design ) ) {
			// Round 8: the footer's links are the menu's, made from the pages (WPBun_AI_Builder_Menu).
			$facts['links'] = WPBun_AI_Builder_Menu::footer_of( $this->menu( $design, $brief ) );
		} elseif ( is_array( $facts['links'] ?? null ) ) {
			$facts['links'] = WPBun_AI_Builder_Own_Content::keep_links( $facts['links'], WPBun_AI_Builder_Own_Content::routes( $this->pages( $design, $brief ), array() !== $facts['serviceArea'] ) );
		}
		$facts['credentials'] = array();
		$facts['social']      = array_values( array_filter( (array) ( $contact['social'] ?? array() ), 'is_string' ) );
		// What the customer told us about the business, for the texts WPBun will write later.
		$facts['business'] = (string) ( $brief['business']['label'] ?? '' );
		$facts['language'] = (string) ( $brief['language'] ?? '' );

		$out     = array(
			'name'  => (string) ( $brief['name'] ?? '' ),
			'facts' => $facts,
		);
		$tagline = $own['content']['site']['tagline'] ?? null;
		if ( is_string( $tagline ) && '' !== $tagline ) {
			$out['tagline'] = $tagline;
		}

		return $out;
	}

	/**
	 * The owner's content tree, made once per brief and request.
	 *
	 * @param WPBun_AI_Builder_Design $design The picked design.
	 * @param array                   $brief  The checked brief.
	 * @return array `content`, `omit`, `omit_pages`.
	 */
	private function own( WPBun_AI_Builder_Design $design, array $brief ): array {
		$memory = WPBun_AI_Builder_Build_Memory::now();
		$key    = md5( $design->slug() . wp_json_encode( $brief ) );
		if ( ! isset( $memory->own[ $key ] ) ) {
			$memory->own[ $key ] = WPBun_AI_Builder_Own_Content::build( $design, $brief, $this->swaps( $design, $brief ) );
		}

		return $memory->own[ $key ];
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param WPBun_AI_Builder_Design $design The picked design.
	 * @param array                   $brief  The checked brief.
	 */
	public function pages( WPBun_AI_Builder_Design $design, array $brief ) {
		$swaps = $this->swaps( $design, $brief );
		$pages = array();
		foreach ( WPBun_AI_Builder_Own_Content::plan( $design, $this->own( $design, $brief ) ) as $page ) {
			$sections = array();
			foreach ( $page['sections'] as $section ) {
				$sections[] = array_filter(
					array(
						'pattern' => $section['pattern'],
						'key'     => $section['key'],
						'anchor'  => $section['anchor'] ?? null,
						'content' => $section['content'],
					),
					static function ( $value ) {
						return null !== $value && '' !== $value;
					}
				);
			}
			$pages[] = array(
				'slug'       => (string) $page['slug'],
				'title'      => (string) $this->swap( $page['title'], $swaps ),
				'front_page' => ! empty( $page['front_page'] ),
				'sections'   => $sections,
			);
		}
		// The page that lists every page of the site, when the design has the section for it.
		$pages = WPBun_AI_Builder_Site_Map::with_page( $pages, $design, $brief );
		// The pages the owner writes (privacy, terms): drafts with their prompts, as before.
		foreach ( $design->placeholder_pages() as $page ) {
			$pages[] = array(
				'slug'       => (string) $page['slug'],
				'title'      => (string) $page['title'],
				'front_page' => false,
				'sections'   => $page['sections'],
			);
		}

		return $pages;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param WPBun_AI_Builder_Design $design The picked design.
	 * @param array                   $brief  The checked brief.
	 */
	public function menu( WPBun_AI_Builder_Design $design, array $brief ) {
		$rule = WPBun_AI_Builder_Menu::rule( $design );
		if ( null !== $rule ) {
			// Round 8: one link per page this build makes, the service pages in the Services dropdown.
			return WPBun_AI_Builder_Menu::items( $rule, $this->pages( $design, $brief ) );
		}
		$own   = $this->own( $design, $brief );
		$items = array();
		$menu  = WPBun_AI_Builder_Content::fill( $design->manifest()['menu'] ?? null, $own['content'] );
		foreach ( is_array( $menu ) ? $menu : array() as $link ) {
			if ( is_array( $link ) && is_string( $link['label'] ?? null ) && is_string( $link['href'] ?? null ) && '' !== $link['label'] ) {
				$items[] = array(
					'label' => $link['label'],
					'url'   => $link['href'],
				);
			}
		}
		$items = WPBun_AI_Builder_Own_Content::keep_links( $items, WPBun_AI_Builder_Own_Content::routes( $this->pages( $design, $brief ), array() !== WPBun_AI_Builder_Own_Content::areas( $brief ) ) );
		foreach ( array( array( 'do' => 'set_menu', 'items' => $items ) ) as $instruction ) {
			if ( 'set_menu' === ( $instruction['do'] ?? '' ) && is_array( $instruction['items'] ?? null ) ) {
				// Without a town the footer has no service area column, so a link to it would lead nowhere
				// (the Astro header leaves it out for the same reason).
				$has_area = '' !== (string) ( $brief['contact']['city'] ?? '' ) || '' !== trim( (string) ( $brief['contact']['area'] ?? '' ) );

				return array_values(
					array_filter(
						$instruction['items'],
						static function ( $item ) use ( $has_area ) {
							return $has_area || ! is_array( $item ) || ! is_string( $item['url'] ?? null ) || '#service-area' !== substr( $item['url'], -13 );
						}
					)
				);
			}
		}

		return array();
	}

	/**
	 * What to find in the sample text and what to put there: the sample names (longest first) become the business
	 * name, the sample email and phone number become the customer's, or null when the customer gave none.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 * @return array find => replace (a string, or null to leave the sentence out).
	 */
	private function swaps( WPBun_AI_Builder_Design $design, array $brief ): array {
		$content = $design->generated( 'content' );
		$name    = (string) ( $brief['name'] ?? '' );
		$swaps   = array();

		$names = array_values( array_filter( (array) ( $content['sample_names'] ?? array() ), 'is_string' ) );
		if ( is_string( $content['site']['name'] ?? null ) ) {
			$names[] = $content['site']['name'];
		}
		usort(
			$names,
			static function ( string $a, string $b ): int {
				return strlen( $b ) - strlen( $a );
			}
		);
		foreach ( $names as $sample ) {
			// A sample name the owner's own name holds ("Brightline" in "Brightline Plumbing") is left alone, or
			// the owner's name would be written twice.
			if ( '' !== $sample && '' !== $name && false === stripos( $name, $sample ) ) {
				$swaps[ $sample ] = $name;
			}
		}

		foreach ( array( 'email', 'phone' ) as $field ) {
			$sample = $content['site'][ $field ] ?? null;
			$own    = (string) ( $brief['contact'][ $field ] ?? '' );
			if ( is_string( $sample ) && '' !== $sample ) {
				// Null: the customer gave none, so a sentence that names the sample one is left out (see swap()).
				$swaps[ $sample ] = '' !== $own ? $own : null;
			}
		}

		return $swaps;
	}

	/**
	 * Every text of a tree with the swaps made. Keys are left alone, and so are the values under the named keys
	 * (pattern names, block keys, photo addresses).
	 *
	 * @param mixed $value The tree.
	 * @param array $swaps find => replace.
	 * @param array $skip  Keys whose values are not text for a reader.
	 * @return mixed
	 */
	private function swap( $value, array $swaps, array $skip = array() ) {
		if ( is_string( $value ) ) {
			foreach ( $swaps as $find => $replace ) {
				if ( null !== $replace || false === strpos( $value, (string) $find ) ) {
					continue;
				}
				// A sample phone number or email with nothing to put in its place: the sentence that names it goes,
				// so it never reaches the customer's pages. A link to it (tel:, mailto:) becomes empty.
				if ( 1 === preg_match( '/^(tel|mailto):/i', $value ) ) {
					return '';
				}
				$kept = array();
				foreach ( (array) preg_split( '/(?<=[.!?])\s+/', $value ) as $sentence ) {
					if ( false === strpos( (string) $sentence, (string) $find ) ) {
						$kept[] = (string) $sentence;
					}
				}
				$value = implode( ' ', $kept );
			}
			$swaps = array_filter(
				$swaps,
				static function ( $replace ): bool {
					return null !== $replace;
				}
			);

			return array() === $swaps ? $value : strtr( $value, $swaps );
		}
		if ( ! is_array( $value ) ) {
			return $value;
		}
		foreach ( $value as $key => $item ) {
			if ( is_string( $key ) && in_array( $key, $skip, true ) ) {
				continue;
			}
			$value[ $key ] = $this->swap( $item, $swaps, $skip );
		}

		return $value;
	}
}
