<?php
/**
 * Which of a page's SEO fields are the owner's and which the builder filled in itself, and where a site-wide
 * setting does not show because a page's own field wins.
 *
 * A title or description the build wrote (WPBun_AI_Builder_Seo_Suggest, kept in META_SEO_AUTO) is not the owner's:
 * a site-wide setting the owner chose (home_title, home_description, a changed home or title pattern, a title per
 * kind) takes its place. A field set by hand (set_page_seo, the editor's SEO panel) still wins over every setting.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Automatic fields and the settings they give way to.
 */
final class WPBun_AI_Builder_Seo_Overrides {

	/**
	 * Most pages a warning names.
	 */
	const NAMED = 5;

	/**
	 * Whether a stored field still holds the value the build wrote, so it is not the owner's.
	 *
	 * @param int    $post_id The post.
	 * @param string $field   title, description or schema.
	 * @param mixed  $value   The field's value now.
	 */
	public static function is_auto( int $post_id, string $field, $value ): bool {
		if ( '' === (string) $value ) {
			return false;
		}
		$auto = get_post_meta( $post_id, WPBun_AI_Builder_Options::META_SEO_AUTO, true );
		if ( is_array( $auto ) ) {
			return array_key_exists( $field, $auto ) && (string) $auto[ $field ] === (string) $value;
		}

		// Filled before META_SEO_AUTO existed: what the build wrote then is taken as automatic (as in Seo_Suggest).
		return '' !== (string) get_post_meta( $post_id, WPBun_AI_Builder_Options::META_SEO_FILLED, true ) && in_array( $field, array( 'title', 'description' ), true );
	}

	/**
	 * Whether the owner chose a site-wide title for this page: home_title or a changed home pattern for the front
	 * page, a title for its kind or a changed title pattern for the others.
	 *
	 * @param WP_Post $post     The post.
	 * @param array   $settings The site-wide settings.
	 * @param bool    $front    Whether it is the page at the site's own address.
	 */
	public static function site_title_chosen( WP_Post $post, array $settings, bool $front ): bool {
		$defaults = WPBun_AI_Builder_Seo_Settings::defaults();
		if ( $front ) {
			return '' !== (string) ( $settings['home_title'] ?? '' ) || (string) ( $settings['home_pattern'] ?? '' ) !== (string) $defaults['home_pattern'];
		}

		return '' !== (string) ( $settings['kind_titles'][ $post->post_type ] ?? '' ) || (string) ( $settings['title_pattern'] ?? '' ) !== (string) $defaults['title_pattern'];
	}

	/**
	 * Whether the owner chose a site-wide description for this page: home_description, for the front page only.
	 *
	 * @param array $settings The site-wide settings.
	 * @param bool  $front    Whether it is the page at the site's own address.
	 */
	public static function site_description_chosen( array $settings, bool $front ): bool {
		return $front && '' !== (string) ( $settings['home_description'] ?? '' );
	}

	/**
	 * Whether a page's stored field is used, or gives way to a site-wide setting the owner chose.
	 *
	 * @param WP_Post $post     The post.
	 * @param string  $field    title or description.
	 * @param string  $value    The field's value (may be a draft).
	 * @param array   $settings The site-wide settings.
	 * @param bool    $front    Whether it is the page at the site's own address.
	 */
	public static function field_wins( WP_Post $post, string $field, string $value, array $settings, bool $front ): bool {
		if ( '' === $value ) {
			return false;
		}
		if ( ! self::is_auto( $post->ID, $field, $value ) ) {
			return true;
		}

		return 'title' === $field ? ! self::site_title_chosen( $post, $settings, $front ) : ! self::site_description_chosen( $settings, $front );
	}

	/**
	 * The site-wide settings that do not show on some page because the page has its own field, in words, naming
	 * the pages. For get_seo and set_site_seo.
	 *
	 * @param array|null $settings The site-wide settings; null for the stored ones.
	 * @return string[]
	 */
	public static function warnings( $settings = null ): array {
		$settings = is_array( $settings ) ? $settings : WPBun_AI_Builder_Seo_Settings::settings();
		$out      = array();
		$front_id = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front', 0 ) : 0;
		$front    = $front_id > 0 ? get_post( $front_id ) : null;
		if ( $front instanceof WP_Post ) {
			$out = array_merge( $out, self::front_warnings( $front, $settings ), self::front_left_out( $front, $settings ) );
		}
		$defaults = WPBun_AI_Builder_Seo_Settings::defaults();
		foreach ( WPBun_AI_Builder_Seo_Fields::post_types() as $type ) {
			$kind    = '' !== (string) ( $settings['kind_titles'][ $type ] ?? '' );
			$pattern = (string) ( $settings['title_pattern'] ?? '' ) !== (string) $defaults['title_pattern'];
			if ( ! $kind && ! $pattern ) {
				continue;
			}
			$own = self::own_titles( $type, $front_id );
			if ( array() !== $own ) {
				$out[] = sprintf(
					'%1$s does not show on %2$d %3$s with their own SEO title: %4$s. set_page_seo with title "" on a page lets the site-wide one show; leave it when the page\'s own title is wanted.',
					$kind ? 'kind_titles.' . $type : 'title_pattern',
					count( $own ),
					1 === count( $own ) ? 'page' : 'pages',
					self::names( $own )
				);
			}
		}

		return $out;
	}

	/**
	 * home_title and home_description hidden by the front page's own fields.
	 *
	 * @param WP_Post $front    The front page.
	 * @param array   $settings The site-wide settings.
	 * @return string[]
	 */
	private static function front_warnings( WP_Post $front, array $settings ): array {
		$fields = WPBun_AI_Builder_Seo_Fields::fields( $front->ID );
		$name   = self::names( array( $front ) );
		$out    = array();
		if ( self::site_title_chosen( $front, $settings, true ) && '' !== $fields['title'] && ! self::is_auto( $front->ID, 'title', $fields['title'] ) ) {
			$what  = '' !== (string) ( $settings['home_title'] ?? '' ) ? 'home_title' : 'home_pattern';
			$out[] = sprintf( '%1$s does not show: the home page %2$s has its own SEO title "%3$s". set_page_seo with title "" on that page lets the site-wide one show.', $what, $name, $fields['title'] );
		}
		if ( self::site_description_chosen( $settings, true ) && '' !== $fields['description'] && ! self::is_auto( $front->ID, 'description', $fields['description'] ) ) {
			$out[] = sprintf( 'home_description does not show: the home page %1$s has its own SEO description "%2$s". set_page_seo with description "" on that page lets the site-wide one show.', $name, $fields['description'] );
		}

		return $out;
	}

	/**
	 * The home page left out of the sitemap or of llms.txt: allowed, but almost never what the owner wants.
	 *
	 * @param WP_Post $front    The front page.
	 * @param array   $settings The site-wide settings.
	 * @return string[]
	 */
	private static function front_left_out( WP_Post $front, array $settings ): array {
		$out  = array();
		$name = self::names( array( $front ) );
		if ( in_array( (int) $front->ID, array_map( 'intval', (array) ( $settings['sitemap']['exclude'] ?? array() ) ), true ) ) {
			$out[] = sprintf( 'sitemap.exclude holds the home page %s: search engines no longer find it in the sitemap, and a site with no other page has no page sitemap at all. Send sitemap.exclude without id %d unless the owner asked for this.', $name, (int) $front->ID );
		}
		if ( in_array( (int) $front->ID, array_map( 'intval', (array) ( $settings['llms']['exclude'] ?? array() ) ), true ) ) {
			$out[] = sprintf( 'llms.exclude holds the home page %s: AI assistants reading llms.txt and llms-full.txt do not see it. Send llms.exclude without id %d unless the owner asked for this.', $name, (int) $front->ID );
		}

		return $out;
	}

	/**
	 * The posts of a kind (the front page left out) whose SEO title is their own.
	 *
	 * @param string $type     The post type.
	 * @param int    $front_id The front page, left out.
	 * @return WP_Post[]
	 */
	private static function own_titles( string $type, int $front_id ): array {
		$posts = get_posts(
			array(
				'post_type'   => $type,
				'post_status' => array( 'publish', 'draft', 'future', 'private' ),
				'meta_key'    => WPBun_AI_Builder_Options::META_SEO_TITLE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'numberposts' => 200,
				'order'       => 'ASC',
			)
		);
		$out   = array();
		foreach ( $posts as $post ) {
			$title = (string) get_post_meta( $post->ID, WPBun_AI_Builder_Options::META_SEO_TITLE, true );
			if ( $post->ID !== $front_id && '' !== $title && ! self::is_auto( $post->ID, 'title', $title ) ) {
				$out[] = $post;
			}
		}

		return $out;
	}

	/**
	 * Pages named for a warning: "Home" (id 12), at most NAMED, then how many more.
	 *
	 * @param WP_Post[] $posts The posts.
	 */
	private static function names( array $posts ): string {
		$names = array();
		foreach ( array_slice( $posts, 0, self::NAMED ) as $post ) {
			$names[] = '"' . wp_specialchars_decode( wp_strip_all_tags( (string) $post->post_title ), ENT_QUOTES ) . '" (id ' . (int) $post->ID . ')';
		}
		$more = count( $posts ) - count( $names );

		return implode( ', ', $names ) . ( $more > 0 ? ' and ' . $more . ' more' : '' );
	}
}
