<?php
/**
 * The header and the footer of the site: writing a design's part into the theme's template part of that name, and
 * writing it again when what it shows changed (the site's name and facts, a page that went live or back to a draft).
 *
 * A changed template part is a `wp_template_part` post tied to the theme, exactly what the Site Editor saves. The
 * plugin keeps a fingerprint of what it last wrote into each part (WPBun_AI_Builder_Options::PARTS), so a header or
 * footer the customer edited since is left alone.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Header and footer.
 */
final class WPBun_AI_Builder_Site_Parts {

	/**
	 * Write the design's header or footer into the theme's template part of that name.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param string                  $part   `header` or `footer`.
	 * @return array|WP_Error|null `changed`, `id`, `created`, `previous`; null when the design has no such part.
	 */
	public static function write_part( WPBun_AI_Builder_Design $design, string $part ) {
		$pattern = $design->part_pattern( $part );
		if ( null === $pattern || ! function_exists( 'get_block_template' ) ) {
			return null;
		}
		$photos = WPBun_AI_Builder_Designs::bundled_photos( $design );
		$facts  = self::live_links( $design, WPBun_AI_Builder_Plugin::site_facts( $design ) );
		// Round 9: a site started from a design may have a centred footer (the look's `footer`).
		$look = WPBun_AI_Builder_Look::stored();
		if ( is_array( $look ) && 'footer' === $part ) {
			$facts['footerStyle'] = (string) ( $look['footer'] ?? 'plain' );
		}
		$result = WPBun_AI_Builder_Designs::render( $design, $pattern, array(), $facts, $photos );
		if ( array() !== $result['errors'] ) {
			return new WP_Error( 'wpbun_bad_markup', sprintf( 'The %1$s of this design could not be built: %2$s', $part, $result['errors'][0] ) );
		}
		// The options that hold across designs: logo width, footer logo, sticky header, top bar.
		$result['markup'] = WPBun_AI_Builder_Part_Options::apply( $part, (string) $result['markup'] );

		$stylesheet = get_stylesheet();
		$existing   = get_block_template( $stylesheet . '//' . $part, 'wp_template_part' );
		$post_id    = $existing && ! empty( $existing->wp_id ) ? (int) $existing->wp_id : 0;

		$written = get_option( WPBun_AI_Builder_Options::PARTS, array() );
		$written = is_array( $written ) ? $written : array();

		return $post_id > 0
			? self::update( $post_id, $stylesheet . '//' . $part, (string) $result['markup'], $written )
			: self::create( $part, $stylesheet, (string) $result['markup'], $written );
	}

	/**
	 * Write new markup into a template part that exists, unless it is the same or the customer's own.
	 *
	 * @param int    $post_id The template part.
	 * @param string $key     `<stylesheet>//<part>`.
	 * @param string $markup  The markup to write.
	 * @param array  $written The fingerprints of what the plugin wrote.
	 * @return array|WP_Error
	 */
	private static function update( int $post_id, string $key, string $markup, array $written ) {
		$previous = (string) get_post_field( 'post_content', $post_id, 'raw' );
		$known    = md5( $previous ) === (string) ( $written[ $key ] ?? '' );
		// The same markup as last time, also when WordPress filtered it a little before storing it.
		if ( $previous === $markup || ( $known && md5( $markup ) === (string) ( $written[ $key . '//sent' ] ?? '' ) ) ) {
			return array( 'changed' => false );
		}
		// A header or footer edited in the Site Editor (by hand, or before this plugin wrote one) is the
		// customer's. It is kept, and the answer says so.
		if ( '' !== trim( $previous ) && ! $known ) {
			return array(
				'changed' => false,
				'kept'    => true,
			);
		}
		$saved = wp_update_post(
			wp_slash(
				array(
					'ID'           => $post_id,
					'post_content' => $markup,
				)
			),
			true
		);

		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		self::remember( $post_id, $key, $markup, $written );

		return array(
			'changed'  => true,
			'id'       => $post_id,
			'created'  => false,
			'previous' => $previous,
		);
	}

	/**
	 * Make the template part of a theme that has none of its own yet.
	 *
	 * @param string $part       `header` or `footer`.
	 * @param string $stylesheet The theme.
	 * @param string $markup     The markup to write.
	 * @param array  $written    The fingerprints of what the plugin wrote.
	 * @return array|WP_Error
	 */
	private static function create( string $part, string $stylesheet, string $markup, array $written ) {
		$post_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'wp_template_part',
					'post_status'  => 'publish',
					'post_name'    => $part,
					'post_title'   => ucfirst( $part ),
					'post_content' => $markup,
				)
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}
		wp_set_object_terms( $post_id, $stylesheet, 'wp_theme' );
		wp_set_object_terms( $post_id, $part, 'wp_template_part_area' );
		self::remember( (int) $post_id, $stylesheet . '//' . $part, $markup, $written );

		return array(
			'changed' => true,
			'id'      => (int) $post_id,
			'created' => true,
		);
	}

	/**
	 * Keep the fingerprints of a part just written: of what WordPress stored and of what was sent.
	 *
	 * @param int    $post_id The template part.
	 * @param string $key     `<stylesheet>//<part>`.
	 * @param string $markup  The markup that was sent.
	 * @param array  $written The fingerprints so far.
	 */
	private static function remember( int $post_id, string $key, string $markup, array $written ): void {
		$written[ $key ]            = md5( (string) get_post_field( 'post_content', $post_id, 'raw' ) );
		$written[ $key . '//sent' ] = md5( $markup );
		update_option( WPBun_AI_Builder_Options::PARTS, $written, false );
	}

	/**
	 * Whether the header or footer on the site is still the one the plugin wrote (not rewritten with set_component
	 * or in the Site Editor since). A part the theme still serves from its own file counts as the plugin's: the
	 * next write makes it so.
	 *
	 * @param string $name `header` or `footer`.
	 * @return bool
	 */
	public static function is_written( string $name ): bool {
		if ( ! function_exists( 'get_block_template' ) ) {
			return true;
		}
		$key      = get_stylesheet() . '//' . $name;
		$existing = get_block_template( $key, 'wp_template_part' );
		$post_id  = $existing && ! empty( $existing->wp_id ) ? (int) $existing->wp_id : 0;
		$written  = get_option( WPBun_AI_Builder_Options::PARTS, array() );

		return 0 === $post_id || ( is_array( $written ) && md5( (string) get_post_field( 'post_content', $post_id, 'raw' ) ) === (string) ( $written[ $key ] ?? '' ) );
	}

	/**
	 * The fingerprint of a part after an undo put its earlier content back: what is there now is again what the
	 * plugin wrote (or, for a part that was newly made, nothing). Without this the next build would take the
	 * restored header or footer for one edited by hand and never write it again.
	 *
	 * @param string $name `header` or `footer`.
	 * @param array  $part The undo record of the part: `id`, `created`.
	 */
	public static function restored( string $name, array $part ): void {
		$written = get_option( WPBun_AI_Builder_Options::PARTS, array() );
		$written = is_array( $written ) ? $written : array();
		$key     = get_stylesheet() . '//' . $name;
		unset( $written[ $key . '//sent' ] );
		if ( ! empty( $part['created'] ) || ! isset( $written[ $key ] ) ) {
			unset( $written[ $key ] );
		} else {
			$written[ $key ] = md5( (string) get_post_field( 'post_content', (int) ( $part['id'] ?? 0 ), 'raw' ) );
		}
		update_option( WPBun_AI_Builder_Options::PARTS, $written, false );
	}

	/**
	 * The addresses a design gives its privacy policy page (the placeholder page written from the facts).
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return string[]
	 */
	public static function privacy_slugs( WPBun_AI_Builder_Design $design ): array {
		$slugs = array();
		foreach ( $design->placeholder_pages() as $page ) {
			if ( 'privacy_policy' === ( $page['from_facts'] ?? '' ) && is_string( $page['slug'] ?? null ) ) {
				$slugs[] = $page['slug'];
			}
		}

		return $slugs;
	}

	/**
	 * The site's facts with the footer's links to pages that do not open left out, so the footer never holds a dead
	 * link. A link to a page of the design's plan stays (the build makes it). A link to anything else on this site
	 * (the blog, a placeholder page such as the privacy policy) stays only while a published page is there; the
	 * blog link follows the site's posts page when one is set.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $facts  The site's facts.
	 */
	public static function live_links( WPBun_AI_Builder_Design $design, array $facts ): array {
		// Round 8: while the menu follows the pages, the footer's links are the menu's links (without the home page
		// and the dropdowns), so a page added, renamed or taken offline changes both.
		$menu_links = WPBun_AI_Builder_Menu::footer_links();
		if ( null !== $menu_links && array() !== $menu_links ) {
			$facts['links'] = $menu_links;
		}
		// Round 10: the footer carries the sitemap. The live pages as link groups (the main pages, the services, the
		// areas) and a link to the Sitemap page, for a footer pattern that draws groups (WPBun_AI_Builder_Site_Map).
		// A menu placed in the footer (set_menu place "footer") gives the groups instead of the pages.
		$groups = WPBun_AI_Builder_Menu_Places::groups() ?? WPBun_AI_Builder_Site_Map::groups( true );
		if ( array() !== $groups ) {
			$facts['linkGroups'] = $groups;
		}
		$planned = array_column( $design->plan(), 'slug' );
		foreach ( array( 'links', 'legal' ) as $list ) {
			if ( ! is_array( $facts[ $list ] ?? null ) ) {
				continue;
			}
			$kept = array();
			foreach ( $facts[ $list ] as $item ) {
				$href = is_array( $item ) && is_string( $item['href'] ?? null ) ? $item['href'] : '';
				// Only a plain path on this site is looked up: /blog/, /privacy/. Anchors and other sites pass.
				if ( 1 !== preg_match( '#^/([a-z0-9][a-z0-9/-]*?)/?$#', $href, $found ) || in_array( $found[1], $planned, true ) ) {
					$kept[] = $item;
					continue;
				}
				$live = self::live_link( $design, $item, $found[1] );
				if ( null !== $live ) {
					$kept[] = $live;
				}
			}
			$facts[ $list ] = $kept;
		}

		return $facts;
	}

	/**
	 * One link to a path of this site that is not a planned page: as it is while a published page is there, at
	 * the posts page or the privacy page when the path is theirs, null when nothing opens.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param mixed                   $item   The link.
	 * @param string                  $path   Its path, without the slashes at its ends.
	 * @return mixed The link to keep, or null.
	 */
	private static function live_link( WPBun_AI_Builder_Design $design, $item, string $path ) {
		$page = get_page_by_path( $path, OBJECT, 'page' );
		if ( $page instanceof WP_Post && 'publish' === $page->post_status ) {
			return $item;
		}
		$posts = (int) get_option( 'page_for_posts', 0 );
		if ( 'blog' === $path && 'page' === get_option( 'show_on_front' ) && $posts > 0 && 'publish' === get_post_status( $posts ) ) {
			$item['href'] = '/' . trim( (string) get_page_uri( $posts ), '/' ) . '/';

			return $item;
		}
		// The privacy policy follows the site's privacy page: written into WordPress's own page, it lives at
		// that page's address (audit 1).
		$privacy = (int) get_option( 'wp_page_for_privacy_policy', 0 );
		if ( $privacy > 0 && 'publish' === get_post_status( $privacy ) && in_array( $path, self::privacy_slugs( $design ), true ) ) {
			$item['href'] = '/' . trim( (string) get_page_uri( $privacy ), '/' ) . '/';

			return $item;
		}

		return null;
	}

	/**
	 * Write the footer again after a page it may link to went live or back to a draft. A footer edited by hand is
	 * kept, as always. Nothing while an instruction is being carried out: the instruction writes it itself.
	 */
	public static function refresh_footer(): void {
		$design = WPBun_AI_Builder_Plugin::active_design();
		if ( null !== $design && WPBun_AI_Builder_Plugin::theme_ready() && ! WPBun_AI_Builder_Instruction_Runner::busy() ) {
			self::write_part( $design, 'footer' );
		}
	}

	/**
	 * Write the footer again inside an instruction, and answer what its undo record needs for it: the footer as it
	 * was under `parts`, or nothing when the footer did not change (the same markup, or one edited by hand).
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return array `parts` => array( 'footer' => what write_part() answered ), or an empty array.
	 */
	public static function footer_undo( WPBun_AI_Builder_Design $design ): array {
		$written = self::write_part( $design, 'footer' );

		return is_array( $written ) && ! empty( $written['changed'] ) ? array( 'parts' => array( 'footer' => $written ) ) : array();
	}

	/**
	 * Write the design's header and footer again from today's name and facts. Parts edited by hand are kept, as
	 * always. Nothing when no design is in use.
	 */
	public static function refresh_parts(): void {
		$design = WPBun_AI_Builder_Plugin::active_design();
		if ( null === $design || ! WPBun_AI_Builder_Plugin::theme_ready() ) {
			return;
		}
		foreach ( array( 'header', 'footer' ) as $part ) {
			self::write_part( $design, $part );
		}
	}
}
