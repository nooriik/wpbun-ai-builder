<?php
/**
 * What an import would do, before it does anything: what is added, what on this site is replaced (a page with the
 * same address, the header and footer, the look, the home page), the add-ons the file uses that this site does not
 * have, the design the new site downloads, and what is left out and why.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Import preview.
 */
final class WPBun_AI_Builder_Transfer_Preview {

	/**
	 * Kinds of post that can meet one of the same address on this site, so the owner chooses.
	 */
	const CHOOSE = array( 'page', 'post', 'wp_block', WPBun_AI_Builder_Options::POSTS_POPUP );

	/**
	 * Kinds of post that are the site's frame: replaced when the file has one of the same name.
	 */
	const FRAME = array( 'wp_template', 'wp_template_part', 'wp_global_styles', 'wp_navigation', 'wp_font_family', 'wp_font_face' );

	/**
	 * The preview.
	 *
	 * @param array $parts    The checked parts.
	 * @param array $manifest The manifest.
	 * @param array $skip     Content ids left out => why.
	 * @param array $notes    Notes of the check.
	 * @return array
	 */
	public static function preview( array $parts, array $manifest, array $skip, array $notes ): array {
		$counts   = array();
		$same     = array();
		$replaced = array();
		$skipped  = array();
		foreach ( $parts['content'] as $row ) {
			if ( isset( $skip[ $row['id'] ] ) ) {
				$skipped[] = array(
					'title' => self::title( $row ),
					'why'   => (string) $skip[ $row['id'] ],
				);
				continue;
			}
			$counts[ $row['type'] ] = 1 + ( $counts[ $row['type'] ] ?? 0 );
			$existing               = self::existing( $row );
			if ( $existing > 0 && ! in_array( $row['type'], self::FRAME, true ) ) {
				$same[] = array(
					'type'  => (string) $row['type'],
					'title' => self::title( $row ),
					'slug'  => (string) $row['slug'],
					'url'   => (string) get_permalink( $existing ),
				);
			} elseif ( 'wp_font_face' !== $row['type'] && ( $existing > 0 || self::from_theme( $row ) ) ) {
				// A font's faces go with the font, which is named once.
				$replaced[] = self::frame_name( $row );
			}
		}
		$counts['media']  = count( array_filter( $parts['media'], static fn ( array $m ): bool => 'library' === $m['kind'] ) );
		$counts['terms']  = count( $parts['terms'] );
		$user             = wp_get_current_user();

		return array(
			'source'   => array(
				'site'   => (string) $manifest['site'],
				'name'   => is_string( $manifest['name'] ?? null ) ? sanitize_text_field( $manifest['name'] ) : '',
				'made'   => is_string( $manifest['made'] ?? null ) ? sanitize_text_field( $manifest['made'] ) : '',
				'photos' => ! empty( $manifest['photos'] ),
			),
			'counts'   => $counts,
			'same'     => $same,
			'replaced' => array_values( array_unique( $replaced ) ),
			'site'     => self::site_lines( $parts['options'] ),
			'addons'   => self::addons( $parts['addons'] ),
			'design'   => self::design( $parts['options'] ),
			'types'    => self::types( $parts['options'] ),
			'skipped'  => $skipped,
			'notes'    => array_map( 'strval', $notes ),
			'owner'    => $user instanceof WP_User ? (string) $user->display_name : '',
		);
	}

	/**
	 * A part of the site's frame in plain words: "Font: Inter", "The site's styles", or its title.
	 *
	 * @param array $row A content row.
	 */
	private static function frame_name( array $row ): string {
		if ( 'wp_global_styles' === $row['type'] ) {
			return __( 'The site’s styles (colours, spacing, typography)', 'wpbun-ai-builder' );
		}
		if ( 'wp_font_family' === $row['type'] ) {
			/* translators: %s: a font's name. */
			return sprintf( __( 'Font: %s', 'wpbun-ai-builder' ), self::title( $row ) );
		}

		return self::title( $row );
	}

	/**
	 * A row's title, or its address when it has none.
	 *
	 * @param array $row A content row.
	 */
	private static function title( array $row ): string {
		$title = trim( wp_strip_all_tags( (string) $row['title'] ) );

		return '' !== $title ? $title : (string) $row['slug'];
	}

	/**
	 * The post of this site a row would meet: the same kind and address (for the frame: of the active theme).
	 *
	 * @param array $row A content row.
	 * @return int Its id, or 0.
	 */
	public static function existing( array $row ): int {
		if ( '' === (string) $row['slug'] || ! post_type_exists( (string) $row['type'] ) ) {
			return 0;
		}
		$args = array(
			'post_type'        => (string) $row['type'],
			'name'             => (string) $row['slug'],
			'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'numberposts'      => 1,
			'fields'           => 'ids',
			'suppress_filters' => true,
		);
		if ( in_array( $row['type'], array( 'wp_template', 'wp_template_part', 'wp_global_styles' ), true ) ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'wp_theme',
					'field'    => 'name',
					'terms'    => get_stylesheet(),
				),
			);
			$args['name'] ='wp_global_styles' === $row['type'] ? 'wp-global-styles-' . urlencode( get_stylesheet() ) : (string) $row['slug'];
		}
		$found = get_posts( $args );

		return isset( $found[0] ) ? (int) $found[0] : 0;
	}

	/**
	 * Whether a row of the frame takes the place of what the active theme gives by itself: its header, footer or
	 * template of the same name (no saved copy on this site yet), or its styles. The import replaces those too.
	 *
	 * @param array $row A content row.
	 */
	public static function from_theme( array $row ): bool {
		if ( 'wp_global_styles' === $row['type'] ) {
			return true;
		}
		if ( ! in_array( $row['type'], array( 'wp_template', 'wp_template_part' ), true ) || '' === (string) $row['slug'] || ! function_exists( 'get_block_template' ) ) {
			return false;
		}

		return null !== get_block_template( get_stylesheet() . '//' . (string) $row['slug'], (string) $row['type'] );
	}

	/**
	 * The owner's content types the file brings: short name and the name for many, so the counts can say
	 * "1 project", "3 projects".
	 *
	 * @param array $options The part `options`.
	 * @return array[]
	 */
	private static function types( array $options ): array {
		$out = array();
		foreach ( WPBun_AI_Builder_Transfer_Types::of( $options )['types'] as $slug => $def ) {
			$out[] = array(
				'slug'     => (string) $slug,
				'singular' => (string) $def['singular'],
				'plural'   => (string) $def['plural'],
			);
		}

		return $out;
	}

	/**
	 * The site-wide settings the import replaces, as lines.
	 *
	 * @param array $options The part `options`.
	 * @return string[]
	 */
	private static function site_lines( array $options ): array {
		$lines = array();
		$named = array(
			'page_on_front'                         => __( 'The home page', 'wpbun-ai-builder' ),
			'site_logo'                             => __( 'The logo', 'wpbun-ai-builder' ),
			'site_icon'                             => __( 'The site icon', 'wpbun-ai-builder' ),
			'blogname'                              => __( 'The site title and tagline', 'wpbun-ai-builder' ),
			WPBun_AI_Builder_Options::LOOK          => __( 'The look (colours, buttons, fonts)', 'wpbun-ai-builder' ),
			WPBun_AI_Builder_Options::SITE          => __( 'The business details (phone, email, address, hours)', 'wpbun-ai-builder' ),
			WPBun_AI_Builder_Options::SEO           => __( 'The site-wide SEO settings', 'wpbun-ai-builder' ),
			WPBun_AI_Builder_Options::SEO_RULES     => __( 'The redirects', 'wpbun-ai-builder' ),
			WPBun_AI_Builder_Options::FORM          => __( 'The contact form settings', 'wpbun-ai-builder' ),
			WPBun_AI_Builder_Options::SETTINGS      => __( 'The plugin’s preferences (not MCP)', 'wpbun-ai-builder' ),
		);
		foreach ( $named as $name => $line ) {
			if ( array_key_exists( $name, $options ) ) {
				$lines[] = $line;
			}
		}

		return $lines;
	}

	/**
	 * The add-ons the file has settings for, and which of them this site lacks.
	 *
	 * @param array $addons The part `addons`.
	 * @return array `missing` (slug, name, version), `screen` (the Add-ons screen).
	 */
	private static function addons( array $addons ): array {
		$missing = array();
		$here    = WPBun_AI_Builder_Core_Above::addons();
		foreach ( $addons as $slug => $addon ) {
			if ( '' === $here || ! $here::has( (string) $slug ) ) {
				$missing[] = array(
					'slug'    => sanitize_key( (string) $slug ),
					'name'    => sanitize_text_field( (string) ( $addon['name'] ?? $slug ) ),
					'version' => sanitize_text_field( (string) ( $addon['version'] ?? '' ) ),
				);
			}
		}

		return array(
			'missing' => $missing,
			'screen'  => '' !== $here ? $here::screen_url() : '',
		);
	}

	/**
	 * The design the file's site uses, and whether this site has it.
	 *
	 * @param array $options The part `options`.
	 * @return array `slug`, `version`, `installed`.
	 */
	private static function design( array $options ): array {
		$slug    = sanitize_key( (string) ( $options['_design']['slug'] ?? '' ) );
		$version = (string) ( $options['_design']['version'] ?? '' );
		$version = 1 === preg_match( '/^\d{1,4}(\.\d{1,4}){0,3}$/D', $version ) ? $version : '';

		return array(
			'slug'      => $slug,
			'version'   => $version,
			'installed' => '' === $slug || null !== WPBun_AI_Builder_Designs::get( $slug ),
		);
	}
}
