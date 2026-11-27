<?php
/**
 * The designs on this site, as the gallery of the setup wizard shows them: the card of each, the pages a build of it
 * makes, and its pictures. The wizard and list_designs read it with no request; the template repository's list
 * (WPBun AI Builder Pro) hands on to it for the designs a site has.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The installed designs for the gallery.
 */
final class WPBun_AI_Builder_Catalogue_Local {

	/**
	 * How many cards one page of a list of designs has.
	 */
	const PER_PAGE = 24;

	/**
	 * The designs installed on this site, as the gallery shows them.
	 *
	 * @return array[] Each: slug, name, kind, word, best_for, description, pages (count), page_list, images
	 *                 (card, desktop, phone: addresses in the design's folder, or ''), demo (''), installable (true),
	 *                 source, version.
	 */
	public static function local(): array {
		$out = array();
		foreach ( WPBun_AI_Builder_Designs::all() as $design ) {
			$out[] = self::describe( $design );
		}

		return $out;
	}

	/**
	 * One installed design for the gallery.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 */
	public static function describe( WPBun_AI_Builder_Design $design ): array {
		$manifest = $design->manifest();
		$names    = self::split_name( $design->name() );
		$pages    = self::page_list( $design );
		$images   = self::images( $design );

		return array(
			'slug'        => $design->slug(),
			// Round 8: false for a design that is never a card of the gallery (base, "Start from scratch").
			'listed'      => false !== ( $manifest['listed'] ?? true ),
			'name'        => $design->name(),
			'kind'        => $names['kind'],
			'word'        => $names['word'],
			'best_for'    => is_string( $manifest['best_for'] ?? null ) ? trim( $manifest['best_for'] ) : '',
			'description' => $design->summary(),
			'pages'       => count( $pages ),
			'page_list'   => $pages,
			'images'      => $images,
			'demo'        => '',
			'installable' => true,
			'source'      => 'local',
			'version'     => $design->version(),
		);
	}

	/**
	 * "Cafe: Brew" is the kind "Cafe" and the word "Brew" (the app's naming of templates). A name
	 * without the colon is a word with no kind.
	 *
	 * @param string $name The design's name.
	 * @return array kind, word.
	 */
	public static function split_name( string $name ): array {
		$at = strrpos( $name, ': ' );
		if ( false === $at ) {
			return array(
				'kind' => '',
				'word' => trim( $name ),
			);
		}

		return array(
			'kind' => trim( substr( $name, 0, $at ) ),
			'word' => trim( substr( $name, $at + 2 ) ),
		);
	}

	/**
	 * The pages a build of the design makes, in order, with what each holds.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return array[] Each: slug, title, front (the home page), group (main, service, own_words), sections (titles),
	 *                 links_from (titles of the other pages that link to it).
	 */
	public static function page_list( WPBun_AI_Builder_Design $design ): array {
		$pages = array();
		$texts = array();
		// What a build leaves out until the owner has real ones is known to the folder above (build/).
		$own      = WPBun_AI_Builder_Design_Above::own_content();
		$left_out = class_exists( $own ) ? $own::always_left_out( $design ) : array();
		foreach ( $design->plan() as $page ) {
			$sections = array();
			$built    = array();
			foreach ( $page['sections'] as $section ) {
				$info       = $design->pattern_info( (string) $section['pattern'] );
				$name       = is_string( $info['title'] ?? null ) ? $info['title'] : (string) $section['pattern'];
				$sections[] = $name;
				if ( ! in_array( (string) $section['key'], $left_out, true ) ) {
					$built[] = $name;
				}
			}
			$slug           = (string) $page['slug'];
			$pages[ $slug ] = array(
				'slug'       => $slug,
				'title'      => (string) $page['title'],
				'front'      => ! empty( $page['front_page'] ),
				'group'      => false !== strpos( $slug, '/' ) ? 'service' : 'main',
				// Every section of the template (its preview), and the ones a build makes (the Pages step): client
				// logos and reviews are left out until the owner has real ones.
				'sections'   => $sections,
				'built'      => $built,
				'links_from' => array(),
			);
			$texts[ $slug ] = (string) wp_json_encode( $page['sections'], JSON_UNESCAPED_SLASHES );
		}
		foreach ( $design->placeholder_pages() as $page ) {
			$slug           = (string) $page['slug'];
			$pages[ $slug ] = array(
				'slug'       => $slug,
				'title'      => (string) $page['title'],
				'front'      => false,
				// Round 7: the privacy policy is written from the owner's facts and published with the main pages.
				'group'      => '' !== ( $page['from_facts'] ?? '' ) ? 'main' : 'own_words',
				'sections'   => '' !== ( $page['from_facts'] ?? '' ) ? array( __( 'Written from your business details', 'wpbun-ai-builder' ) ) : array(),
				'built'      => '' !== ( $page['from_facts'] ?? '' ) ? array( __( 'Written from your business details', 'wpbun-ai-builder' ) ) : array(),
				'links_from' => array(),
			);
		}
		// Which other page has a link to it: a page that is left out leaves those links leading nowhere.
		foreach ( $pages as $slug => $page ) {
			foreach ( $texts as $from => $text ) {
				if ( $from !== $slug && ( false !== strpos( $text, '"/' . $slug . '/"' ) || false !== strpos( $text, '"/' . $slug . '/#' ) ) ) {
					$pages[ $slug ]['links_from'][] = $pages[ $from ]['title'];
				}
			}
		}

		return array_values( $pages );
	}

	/**
	 * The pictures of a design: the card (preview of design.json, or preview.jpg), and full-page screenshots at a
	 * desktop and a phone width when the design has them (screenshots/desktop.* and screenshots/phone.*).
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return array card, desktop, phone: addresses in this plugin, or ''.
	 */
	public static function images( WPBun_AI_Builder_Design $design ): array {
		$find = static function ( array $names ) use ( $design ): string {
			foreach ( $names as $name ) {
				if ( is_file( $design->dir() . '/' . $name ) ) {
					return $design->file_url( $name );
				}
			}

			return '';
		};
		$card = WPBun_AI_Builder_Design_Preview::url( $design );

		return array(
			'card'    => $card,
			'desktop' => $find( array( 'screenshots/desktop.webp', 'screenshots/desktop.jpg', 'screenshots/desktop.png' ) ),
			'phone'   => $find( array( 'screenshots/phone.webp', 'screenshots/phone.jpg', 'screenshots/phone.png' ) ),
		);
	}
}
