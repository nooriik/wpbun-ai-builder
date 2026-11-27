<?php
/**
 * The active design's patterns for the editor's inserter, with the sample content. Only where an editor can ask for
 * them (wp-admin and the REST API), so a visitor's page view never renders them.
 *
 * Two sets of categories. "WPBun: <design>" holds the sections the built pages are made of. Every section, those and
 * the ones of the section library, is also sorted by kind under "WPBun <design's short name>: <kind>"
 * (`pattern_categories` and each pattern's `category` in design.json), with its description and keywords for the
 * inserter's search. A pattern's `variants` are further ready-made forms of it.
 *
 * WPBun_AI_Builder_Plugin::register_patterns, on `init`, hands on to register().
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Patterns for the inserter.
 */
final class WPBun_AI_Builder_Pattern_Registrar {

	/**
	 * Register the categories and the patterns of the active design.
	 */
	public static function register(): void {
		$design = WPBun_AI_Builder_Plugin::active_design();
		if ( null === $design || ! function_exists( 'register_block_pattern' ) ) {
			return;
		}
		if ( ! is_admin() && ! self::is_rest_request() ) {
			return;
		}
		// admin-ajax.php counts as wp-admin: the Heartbeat (every 15 to 60 seconds on an open screen) and every AJAX
		// call would draw the whole library for nothing. No AJAX action reads the inserter's patterns (audit 1).
		if ( ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) || ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) ) {
			return;
		}

		$category = self::categories( $design );
		$kinds    = $design->pattern_categories();
		$site     = WPBun_AI_Builder_Plugin::site_facts( $design );
		$photos   = WPBun_AI_Builder_Designs::bundled_photos( $design );
		$library  = $design->library_samples();
		foreach ( $design->patterns() as $name ) {
			$info = $design->pattern_info( $name );
			if ( isset( $info['part'] ) ) {
				continue;
			}
			// A section of the library is listed by its kind only; a section of the built pages under both.
			$categories = isset( $library[ $name ] ) ? array() : array( $category );
			if ( is_string( $info['category'] ?? null ) && isset( $kinds[ $info['category'] ] ) ) {
				$categories[] = $category . '-' . $info['category'];
			}
			if ( array() === $categories ) {
				$categories[] = $category;
			}
			self::register_forms( $design, $name, $info, $categories, $site, $photos );
		}
	}

	/**
	 * Register the categories of a design: its own, and one per kind of section.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return string The slug of the design's own category.
	 */
	private static function categories( WPBun_AI_Builder_Design $design ): string {
		$category = 'wpbun-' . $design->slug();
		register_block_pattern_category(
			$category,
			array(
				/* translators: %s: design name. */
				'label' => sprintf( __( 'WPBun: %s', 'wpbun-ai-builder' ), $design->name() ),
			)
		);

		$short = explode( ': ', $design->name() );
		$short = (string) end( $short );
		$kinds = $design->pattern_categories();
		foreach ( $kinds as $kind => $label ) {
			register_block_pattern_category(
				$category . '-' . $kind,
				array(
					/* translators: 1: short design name, 2: kind of section, such as Heroes. */
					'label' => sprintf( __( 'WPBun %1$s: %2$s', 'wpbun-ai-builder' ), $short, $label ),
				)
			);
		}

		return $category;
	}

	/**
	 * Register one pattern in each of its forms: the pattern with its sample content, and its variants.
	 *
	 * @param WPBun_AI_Builder_Design $design     The design.
	 * @param string                  $name       The pattern.
	 * @param array                   $info       What design.json says about it.
	 * @param string[]                $categories The categories it is listed under.
	 * @param array                   $site       The site's facts.
	 * @param callable                $photos     The photo resolver.
	 */
	private static function register_forms( WPBun_AI_Builder_Design $design, string $name, array $info, array $categories, array $site, callable $photos ): void {
		$forms = array(
			'' => array(
				'title'       => (string) ( $info['title'] ?? $name ),
				'description' => is_string( $info['description'] ?? null ) ? $info['description'] : '',
				'content'     => $design->sample( $name )['content'],
			),
		);
		foreach ( $design->pattern_variants( $name ) as $variant => $form ) {
			$forms[ '-' . $variant ] = $form;
		}
		$keywords = array();
		foreach ( (array) ( $info['keywords'] ?? array() ) as $keyword ) {
			if ( is_string( $keyword ) && '' !== $keyword ) {
				$keywords[] = $keyword;
			}
		}
		foreach ( $forms as $suffix => $form ) {
			// No key here: a pattern dropped in by hand must not share its text keys with the page's own sections.
			$result = WPBun_AI_Builder_Designs::render( $design, $name, $form['content'], $site, $photos );
			if ( array() !== $result['errors'] ) {
				continue;
			}
			$args = array(
				'title'         => $form['title'],
				// A variant is listed by its kind only, so the design's own category keeps one entry per section.
				'categories'    => '' === $suffix ? $categories : array( end( $categories ) ),
				'content'       => $result['markup'],
				'viewportWidth' => 1440,
				'postTypes'     => array( 'page', 'wp_template' ),
			);
			if ( '' !== $form['description'] ) {
				$args['description'] = $form['description'];
			}
			if ( array() !== $keywords ) {
				$args['keywords'] = $keywords;
			}
			if ( in_array( '404', (array) ( $info['suits'] ?? array() ), true ) ) {
				$args['templateTypes'] = array( '404' );
			}
			register_block_pattern( 'wpbun-ai-builder/' . $design->slug() . '-' . $name . $suffix, $args );
		}
	}

	/**
	 * Whether this request is for the REST API. REST_REQUEST is not defined yet on `init`, so the address is read.
	 */
	private static function is_rest_request(): bool {
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return true;
		}
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';

		return false !== strpos( $uri, '/' . rest_get_url_prefix() . '/' ) || isset( $_GET['rest_route'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only read to tell what kind of request this is.
	}
}
