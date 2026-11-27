<?php
/**
 * get_seo through a connection: the SEO settings and checks of the site or a page, with the structured data a
 * page emits and the old addresses that are sent on.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reading SEO.
 */
final class WPBun_AI_Builder_Mcp_Tools_Seo {

	/**
	 * Read the SEO of the site or of one page.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function get_seo( array $in ) {
		if ( isset( $in['term'] ) ) {
			return self::term_seo( $in );
		}
		$read   = array( 'do' => 'read_seo' ) + ( isset( $in['page'] ) ? WPBun_AI_Builder_Mcp_Run::target( (string) $in['page'] ) : array() );
		$answer = WPBun_AI_Builder_Mcp_Run::turn( array( $read ), array( 'dry_run' => true ), (string) ( $in['page'] ?? 'site' ) );
		if ( is_wp_error( $answer ) ) {
			return new WP_Error( $answer->get_error_code(), str_replace( ' Nothing was changed.', '', $answer->get_error_message() ) );
		}
		$result = (array) $answer['results'][0];
		unset( $result['do'], $result['ok'] );

		return $result + self::emitted( (int) ( $result['post'] ?? 0 ) ) + array( 'note' => WPBun_AI_Builder_Mcp_Run::DATA_NOTE );
	}

	/**
	 * What a page emits as structured data (JSON-LD) and what is wrong with it; for the whole site, the old
	 * addresses that are sent on to a page.
	 *
	 * @param int $post_id The page, or 0 for the site.
	 * @return array
	 */
	private static function emitted( int $post_id ): array {
		if ( 0 === $post_id ) {
			$view = WPBun_AI_Builder_Seo_Redirect_Rules::view();
			foreach ( $view['moved_pages'] as $n => $row ) {
				$view['moved_pages'][ $n ]['to'] = (string) wp_make_link_relative( (string) get_permalink( $row['page'] ) );
			}

			return array(
				'redirects_list' => $view['redirects'],
				'moved_pages'    => $view['moved_pages'],
				'not_found'      => $view['not_found'],
				'terms'          => WPBun_AI_Builder_Seo_Terms::listing(),
				'redirects_note' => 'redirects_list is the owner\'s own (set_redirect). Old addresses of pages that moved are sent on by themselves (moved_pages). not_found: addresses asked for that do not exist, most asked first, with the referring site only; a set_redirect fixes the ones that matter.',
			) + self::alarms() + self::hidden_settings();
		}
		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post ) {
			return array();
		}
		$graph = WPBun_AI_Builder_Seo_Schema_Graph::graph( WPBun_AI_Builder_Seo_Head_Context::context_of( $post ) );

		return array(
			'schema'          => $graph,
			'schema_problems' => WPBun_AI_Builder_Seo_Check_Graph::validate( $graph, (array) WPBun_AI_Builder_Seo_Settings::settings()['rating'] ),
		);
	}

	/**
	 * The SEO of a category or tag: its fields, its address and what its list gets now.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	private static function term_seo( array $in ) {
		$term = WPBun_AI_Builder_Seo_Terms::find( (string) ( $in['taxonomy'] ?? 'category' ), $in['term'] );
		if ( is_wp_error( $term ) ) {
			return $term;
		}
		$link     = get_term_link( $term );
		$settings = WPBun_AI_Builder_Seo_Settings::settings();
		$kind     = 'category' === $term->taxonomy ? 'categories' : 'tags';
		$fields   = WPBun_AI_Builder_Seo_Terms::fields( (int) $term->term_id );
		WPBun_AI_Builder_Mcp_Run::touched( 'SEO of ' . $term->name );

		return array(
			'term'     => array(
				'id'       => (int) $term->term_id,
				'taxonomy' => $term->taxonomy,
				'name'     => $term->name,
				'slug'     => $term->slug,
				'posts'    => (int) $term->count,
				'address'  => is_string( $link ) ? $link : '',
			),
			'fields'   => $fields,
			'resolved' => array(
				'title'       => '' !== $fields['title'] ? $fields['title'] : WPBun_AI_Builder_Seo_Resolver::fill_pattern( $settings['title_pattern'], $term->name ),
				'description' => '' !== $fields['description'] ? $fields['description'] : WPBun_AI_Builder_Text::plain( (string) $term->description ),
				'noindex'     => is_bool( $fields['noindex'] ) ? $fields['noindex'] : ! empty( $settings['noindex'][ $kind ] ),
			),
			'note'     => WPBun_AI_Builder_Mcp_Run::DATA_NOTE,
		);
	}

	/**
	 * Site-wide settings a page's own field hides (WPBun_AI_Builder_Seo_Overrides), as `overridden`.
	 */
	public static function hidden_settings(): array {
		$warnings = WPBun_AI_Builder_Seo_Overrides::warnings();

		return array() === $warnings ? array() : array( 'overridden' => $warnings );
	}

	/**
	 * What the owner must know first: the site is hidden from search engines, or another SEO plugin does the tags.
	 */
	private static function alarms(): array {
		$out = array();
		if ( '0' === (string) get_option( 'blog_public', '1' ) ) {
			$out[] = 'SEARCH ENGINES ARE TOLD NOT TO LIST THIS SITE (WordPress, Settings, Reading, "Discourage search engines"). Nothing here helps until that is off: set_settings "search_engines": "visible" once the owner says the site is ready.';
		}
		$other = WPBun_AI_Builder_Seo::other_plugin();
		if ( '' !== $other ) {
			$out[] = $other . ' is active, so WPBun\'s SEO settings are not used while it is on: it prints the SEO tags, sitemap and structured data, and the builder prints none of its own. Ask the owner to deactivate ' . $other . ' to use these settings.';
		}

		return array() === $out ? array() : array( 'alarms' => $out );
	}
}
