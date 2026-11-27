<?php
/**
 * The sample of a design: the facts of its sample business, the sample content of one pattern, and the instructions
 * that build its sample site. One of the classes WPBun_AI_Builder_Design hands on to.
 *
 * Pure PHP: reads the design's manifest and generated files, uses no WordPress function. The menu of the sample
 * site is made by the menu of a build, which is asked for through WPBun_AI_Builder_Design_Above.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The sample site of a design.
 */
final class WPBun_AI_Builder_Design_Samples {

	/**
	 * The facts of the design's sample business, in the shape patterns read (see set_site in the protocol).
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 */
	public static function site( WPBun_AI_Builder_Design $design ): array {
		$content  = $design->generated( 'content' );
		$manifest = $design->manifest();
		$site     = WPBun_AI_Builder_Content::fill( is_array( $manifest['site'] ?? null ) ? $manifest['site'] : array(), $content );
		$site     = is_array( $site ) ? array_filter(
			$site,
			static function ( $value ) {
				return null !== $value;
			}
		) : array();

		$address = WPBun_AI_Builder_Content::get( $content, 'site.address' );
		$parts   = array();
		foreach ( array( 'street', 'locality', 'region', 'postalCode' ) as $field ) {
			if ( is_array( $address ) && isset( $address[ $field ] ) && is_string( $address[ $field ] ) && '' !== trim( $address[ $field ] ) ) {
				$parts[] = trim( $address[ $field ] );
			}
		}
		$site['address'] = implode( ', ', $parts );

		$hours = array();
		foreach ( (array) WPBun_AI_Builder_Content::get( $content, 'site.hours' ) as $row ) {
			if ( ! is_array( $row ) || ! is_array( $row['days'] ?? null ) || array() === $row['days'] ) {
				continue;
			}
			$days = array_values( array_filter( $row['days'], 'is_string' ) );
			$from = (string) ( $row['opens'] ?? '' );
			$to   = (string) ( $row['closes'] ?? '' );
			if ( 7 === count( $days ) && '00:00' === $from && '23:59' === $to ) {
				$hours[] = 'Open 24 hours';
				continue;
			}
			$hours[] = ( count( $days ) > 1 ? $days[0] . ' to ' . $days[ count( $days ) - 1 ] : $days[0] ) . ' ' . $from . ' to ' . $to;
		}
		$site['hours'] = implode( '; ', $hours );

		return $site;
	}

	/**
	 * Sample content for one pattern: the content of the first section of the plan that uses it.
	 *
	 * @param WPBun_AI_Builder_Design $design  The design.
	 * @param string                  $pattern The pattern.
	 * @return array `content`, `key`.
	 */
	public static function sample( WPBun_AI_Builder_Design $design, string $pattern ): array {
		foreach ( $design->plan() as $page ) {
			foreach ( $page['sections'] as $section ) {
				if ( $section['pattern'] === $pattern ) {
					return array(
						'content' => $section['content'],
						'key'     => $section['key'],
					);
				}
			}
		}

		foreach ( $design->placeholder_pages() as $page ) {
			if ( $page['sections'][0]['pattern'] === $pattern ) {
				return array(
					'content' => $page['sections'][0]['content'],
					'key'     => $page['sections'][0]['key'],
				);
			}
		}

		// A section of the library that no built page uses: its sample is in the design's samples.json.
		$samples = $design->library_samples();

		return array(
			'content' => isset( $samples[ $pattern ] ) && is_array( $samples[ $pattern ] ) ? $samples[ $pattern ] : array(),
			'key'     => '',
		);
	}

	/**
	 * The instructions that build the design's sample site: what WPBun would send, made here from the sample content.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param string                  $status draft or publish, for the pages.
	 * @return array[] Instructions of protocol 1.
	 */
	public static function instructions( WPBun_AI_Builder_Design $design, string $status = 'draft' ): array {
		$content = $design->generated( 'content' );
		$out     = array(
			array(
				'do'     => 'apply_design',
				'design' => $design->slug(),
			),
		);

		$name = WPBun_AI_Builder_Content::get( $content, 'site.name' );
		if ( is_string( $name ) && '' !== $name ) {
			$tagline = WPBun_AI_Builder_Content::get( $content, 'site.tagline' );
			$out[]   = array(
				'do'      => 'set_site',
				'name'    => $name,
				'tagline' => is_string( $tagline ) ? $tagline : '',
				'facts'   => $design->sample_site(),
			);
		}

		$out = array_merge( $out, self::page_instructions( $design, $status ) );

		return self::with_menu( $design, $out, $content );
	}

	/**
	 * One create_page per page of the plan, then one per page the owner has to write.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param string                  $status draft or publish, for the pages of the plan.
	 * @return array[]
	 */
	private static function page_instructions( WPBun_AI_Builder_Design $design, string $status ): array {
		$out = array();
		foreach ( $design->plan() as $page ) {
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
			$out[] = array(
				'do'         => 'create_page',
				'slug'       => $page['slug'],
				'title'      => $page['title'],
				'status'     => $status,
				'front_page' => $page['front_page'],
				'design'     => $design->slug(),
				'sections'   => $sections,
			);
		}

		// The pages the owner has to write are always drafts, whatever the status of the others.
		foreach ( $design->placeholder_pages() as $page ) {
			$out[] = array(
				'do'       => 'create_page',
				'slug'     => $page['slug'],
				'title'    => $page['title'],
				'status'   => 'draft',
				'design'   => $design->slug(),
				'sections' => $page['sections'],
			);
		}

		return $out;
	}

	/**
	 * The instructions with the menu at the end: the links design.json lists, or, for a design with a menu rule, one
	 * link per page of the plan (and the footer's links among the site's facts).
	 *
	 * @param WPBun_AI_Builder_Design $design  The design.
	 * @param array[]                 $out     The instructions so far.
	 * @param array                   $content The sample content.
	 * @return array[]
	 */
	private static function with_menu( WPBun_AI_Builder_Design $design, array $out, array $content ): array {
		$builder = WPBun_AI_Builder_Design_Above::menu();
		$items   = array();
		$rule    = $builder::rule( $design );
		$menu    = null === $rule ? WPBun_AI_Builder_Content::fill( $design->manifest()['menu'] ?? null, $content ) : array();
		foreach ( is_array( $menu ) ? $menu : array() as $link ) {
			if ( is_array( $link ) && isset( $link['label'], $link['href'] ) && is_string( $link['label'] ) && is_string( $link['href'] ) ) {
				$items[] = array(
					'label' => $link['label'],
					'url'   => $link['href'],
				);
			}
		}
		if ( null !== $rule ) {
			// Round 8: one link per page of the plan, the item pages in their parent's dropdown.
			$items = $builder::items( $rule, $design->plan() );
			foreach ( $out as $i => $instruction ) {
				if ( 'set_site' === $instruction['do'] ) {
					$out[ $i ]['facts']['links'] = $builder::footer_of( $items );
				}
			}
		}
		if ( array() !== $items ) {
			$out[] = array(
				'do'    => 'set_menu',
				'items' => $items,
			) + ( null !== $rule ? array( 'follow_pages' => true ) : array() );
		}

		return $out;
	}
}
