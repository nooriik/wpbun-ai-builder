<?php
/**
 * The pages a design builds: the pages of the Astro template with their sections, over a content tree, and the
 * pages the owner has to write. One of the classes WPBun_AI_Builder_Design hands on to.
 *
 * Pure PHP: reads the design's manifest and generated files, uses no WordPress function.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The page plan of a design.
 */
final class WPBun_AI_Builder_Design_Plan {

	/**
	 * The pages of the design over a content tree, in the order they are built.
	 *
	 * The pages and the order of their sections come from the Astro template (generated/pages.json); design.json
	 * says which page of the template becomes which WordPress page and which pattern stands for which component.
	 *
	 * @param WPBun_AI_Builder_Design $design  The design.
	 * @param array                   $content A content tree in the shape of generated/content.json.
	 * @return array[] Each: slug, title, front_page, sections (pattern, key, anchor, content).
	 */
	public static function plan_for( WPBun_AI_Builder_Design $design, array $content ): array {
		$sources = (array) ( $design->generated( 'pages' )['pages'] ?? array() );
		$plan    = array();

		foreach ( (array) ( $design->manifest()['pages'] ?? array() ) as $page ) {
			if ( ! is_array( $page ) || ! isset( $page['slug'], $page['source'] ) || ! isset( $sources[ $page['source'] ] ) ) {
				continue;
			}
			// Round 8: a page built only when a value of the content is there (`needs`: "@site.serviceArea.1"
			// builds the areas page for two places or more), as WPBun's WordPressDesign::plan().
			if ( is_string( $page['needs'] ?? null ) && in_array( WPBun_AI_Builder_Content::fill( $page['needs'], $content ), array( null, '', array() ), true ) ) {
				continue;
			}
			$items = array( null );
			if ( isset( $page['each'] ) ) {
				$list  = WPBun_AI_Builder_Content::fill( $page['each'], $content );
				$items = WPBun_AI_Builder_Content::with_slugs( is_array( $list ) ? $list : array() );
			}

			foreach ( $items as $item ) {
				$data = $content;
				$vars = array();
				if ( null !== $item ) {
					$data['item'] = $item;
					$vars         = self::vars( $page, $data );
				}

				$sections = self::sections( $design, (array) ( $sources[ $page['source'] ]['sections'] ?? array() ), $data, $vars );
				if ( array() === $sections ) {
					continue;
				}

				$plan[] = array(
					'slug'       => WPBun_AI_Builder_Content::vars( (string) $page['slug'], $vars ),
					'title'      => WPBun_AI_Builder_Content::vars( (string) ( $page['title'] ?? $page['slug'] ), $vars ),
					'front_page' => true === ( $page['front_page'] ?? false ),
					'sections'   => $sections,
				);
			}
		}

		return $plan;
	}

	/**
	 * The variables of a page made once per item of a list (`vars` of the page in design.json), filled from the item.
	 *
	 * @param array $page A page of design.json.
	 * @param array $data The content tree with the item in it.
	 * @return string[] name => value.
	 */
	private static function vars( array $page, array $data ): array {
		$vars = array();
		foreach ( (array) ( $page['vars'] ?? array() ) as $name => $template ) {
			$value = WPBun_AI_Builder_Content::fill( $template, $data );
			if ( is_scalar( $value ) ) {
				$vars[ (string) $name ] = (string) $value;
			}
		}

		return $vars;
	}

	/**
	 * The sections of one page: each component of the template's page that the design has a pattern for, with its
	 * content.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $source The sections of the template's page (generated/pages.json).
	 * @param array                   $data   The content tree (with the item of an item page).
	 * @param array                   $vars   The variables of an item page.
	 * @return array[] Each: pattern, key, content, and anchor when the section has one.
	 */
	private static function sections( WPBun_AI_Builder_Design $design, array $source, array $data, array $vars ): array {
		$manifest   = $design->manifest();
		$components = is_array( $manifest['components'] ?? null ) ? $manifest['components'] : array();
		$templates  = is_array( $manifest['content'] ?? null ) ? $manifest['content'] : array();
		$sections   = array();
		foreach ( $source as $section ) {
			$pattern = $components[ $section['component'] ?? '' ] ?? null;
			if ( ! is_string( $pattern ) || null === $design->pattern_file( $pattern ) ) {
				continue;
			}
			$key   = (string) ( $section['key'] ?? '' );
			$value = WPBun_AI_Builder_Content::fill( $templates[ $key ] ?? '@pages.' . $key, $data, $vars );
			$entry = array(
				'pattern' => $pattern,
				'key'     => $key,
				'content' => is_array( $value ) ? $value : array(),
			);
			if ( isset( $section['id'] ) && is_string( $section['id'] ) ) {
				$entry['anchor'] = $section['id'];
			}
			$sections[] = $entry;
		}

		return $sections;
	}

	/**
	 * Pages the owner has to write: a privacy policy, terms. design.json lists them under `placeholder_pages`,
	 * each with one placeholder pattern and the prompts it shows. They are built as drafts and stay drafts until
	 * their text was changed (see publish_site). Not part of the plan: no text of theirs is written by a model.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return array[] Each: slug, title, front_page (false), placeholder (true), sections (pattern, key, content).
	 */
	public static function placeholder_pages( WPBun_AI_Builder_Design $design ): array {
		$pages = array();
		foreach ( (array) ( $design->manifest()['placeholder_pages'] ?? array() ) as $page ) {
			if ( ! is_array( $page ) || ! is_string( $page['slug'] ?? null ) || ! is_string( $page['pattern'] ?? null )
				|| 1 !== preg_match( '/^[a-z0-9][a-z0-9-]{0,80}$/', $page['slug'] ) || null === $design->pattern_file( $page['pattern'] ) ) {
				continue;
			}
			$pages[] = array(
				'slug'        => $page['slug'],
				'title'       => (string) ( $page['title'] ?? $page['slug'] ),
				'front_page'  => false,
				'placeholder' => true,
				// Round 7: a page the build writes from the owner's facts and publishes (`privacy_policy`:
				// WPBun_AI_Builder_Privacy_Policy). Its placeholder sections stay for a build without the facts.
				'from_facts'  => in_array( $page['from_facts'] ?? '', array( 'privacy_policy' ), true ) ? (string) $page['from_facts'] : '',
				'sections'    => array(
					array(
						'pattern' => $page['pattern'],
						'key'     => (string) ( $page['key'] ?? $page['slug'] . '.page' ),
						'content' => is_array( $page['content'] ?? null ) ? $page['content'] : array(),
					),
				),
			);
		}

		return $pages;
	}
}
