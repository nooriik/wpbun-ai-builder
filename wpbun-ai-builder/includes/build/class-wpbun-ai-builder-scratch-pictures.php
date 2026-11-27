<?php
/**
 * Round 8, "Start from scratch": the pictures of a build. The design's photos for the family of the business, one a
 * page, placed by code and never by a model. Nothing is ever fetched.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The pictures of a site started from scratch.
 */
final class WPBun_AI_Builder_Scratch_Pictures {

	/**
	 * The pictures of this build: the design's photos for the family of the business (`scratch.photos.families`),
	 * each {src, alt}. Nothing is ever fetched: they are files of the design, put in the media library when a page
	 * that shows one is built. A family without photos has none, and its slots draw the panel in the site's colours.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 * @return array[] Each `src`, `alt`.
	 */
	public static function pictures( WPBun_AI_Builder_Design $design, array $brief ): array {
		$photos = is_array( WPBun_AI_Builder_Scratch::block( $design )['photos'] ?? null ) ? WPBun_AI_Builder_Scratch::block( $design )['photos'] : array();
		$family = (string) ( WPBun_AI_Builder_Scratch::family( $design, $brief )['name'] ?? '' );
		$out    = array();
		foreach ( (array) ( $photos['families'][ $family ] ?? array() ) as $src ) {
			if ( is_string( $src ) && null !== WPBun_AI_Builder_Designs::bundled_file( $design, $src ) ) {
				$out[] = array(
					'src' => $src,
					'alt' => (string) ( $photos['alts'][ $src ] ?? '' ),
				);
			}
		}

		return $out;
	}

	/**
	 * A page's sections with its picture: one a page, in the first section that has a picture slot. Code places
	 * them, never a model.
	 *
	 * - Home: the hero, the family's first photo.
	 * - About: the about section, the second photo.
	 * - A service page: its about section (else its page header), the photos after those two in turn.
	 * - The services page and the areas page: the page header, the panel in the site's colours.
	 *
	 * Every picture carries `art` (1 to 3): parts/picture.php draws that panel when the photo is not there, so a
	 * slot is never an empty box.
	 *
	 * @param string  $id       The page's id.
	 * @param array[] $sections The sections sections() returned.
	 * @param array[] $pictures What pictures() returned.
	 * @param int     $nth      Which service page this is, from 0.
	 */
	public static function with_picture( string $id, array $sections, array $pictures, int $nth ): array {
		$slots = array(
			'home'     => array( 'hero-statement', 'hero-photo', 'hero-centred', 'hero-split' ),
			'about'    => array( 'about-split' ),
			'service'  => array( 'about-split', 'page-header' ),
			'services' => array( 'page-header' ),
			'areas'    => array( 'page-header' ),
			'region'   => array( 'page-header' ),
			'town'     => array( 'page-header' ),
		)[ $id ] ?? array();
		$rest  = array_slice( $pictures, 2 );
		$photo = array(
			'home'    => $pictures[0] ?? null,
			'about'   => $pictures[1] ?? null,
			'service' => array() === $rest ? null : $rest[ $nth % count( $rest ) ],
		)[ $id ] ?? null;
		$art   = array(
			'home'     => 1,
			'about'    => 2,
			'service'  => 1 + ( ( $nth + 2 ) % 3 ),
			'services' => 2,
			'areas'    => 3,
			'region'   => 2,
			'town'     => 1 + ( $nth % 3 ),
		)[ $id ] ?? 1;
		foreach ( $slots as $pattern ) {
			foreach ( $sections as $at => $section ) {
				if ( ( $section['pattern'] ?? '' ) === $pattern && ! isset( $section['content']['photo'] ) ) {
					$sections[ $at ]['content']['photo'] = ( null === $photo ? array() : $photo ) + array( 'art' => $art );

					return $sections;
				}
			}
		}

		return $sections;
	}

	/**
	 * The home page's sections with the pictures of the sections that take more than one (round 10): the picture
	 * beside the service cards, and one behind each of the two offer cards. They are the family's photos after the
	 * hero's, each used once on the page. A service card gets a picture of its own only when the family has one
	 * left for every card; otherwise every card keeps its sign, so no picture stands twice and none is forced on a
	 * service it does not fit. A family without photos changes nothing.
	 *
	 * @param string  $id       The page's id.
	 * @param array[] $sections The sections with_picture() returned.
	 * @param array[] $pictures What pictures() returned.
	 */
	public static function extras( string $id, array $sections, array $pictures ): array {
		$spare = 'home' === $id ? array_slice( $pictures, 1 ) : array();
		foreach ( $sections as $at => $section ) {
			$pattern = (string) ( $section['pattern'] ?? '' );
			if ( 'service-cards' === $pattern && array() !== $spare && ! isset( $section['content']['photo'] ) ) {
				$sections[ $at ]['content']['photo'] = array_shift( $spare );
			}
			$items = is_array( $section['content']['items'] ?? null ) ? $section['content']['items'] : array();
			if ( 'offer-pair' === $pattern && count( $spare ) >= 2 && count( $items ) >= 2 ) {
				foreach ( array( 0, 1 ) as $n ) {
					$sections[ $at ]['content']['items'][ $n ]['photo'] = array_shift( $spare );
				}
			}
		}
		foreach ( $sections as $at => $section ) {
			$items = is_array( $section['content']['items'] ?? null ) ? array_values( $section['content']['items'] ) : array();
			if ( 'service-cards' !== ( $section['pattern'] ?? '' ) || array() === $items || count( $spare ) < count( $items ) ) {
				continue;
			}
			foreach ( $items as $n => $item ) {
				$items[ $n ]['photo'] = array_shift( $spare );
			}
			$sections[ $at ]['content']['items'] = $items;
		}

		return $sections;
	}
}
