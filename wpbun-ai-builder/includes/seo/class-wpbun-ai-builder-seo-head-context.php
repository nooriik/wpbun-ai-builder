<?php
/**
 * What a request shows, as the SEO tags need it: the kind of page, its title, description, address, robots and
 * picture. Worked out once a request for the page in view (WPBun_AI_Builder_Seo_Memory), and for one post as if it
 * were in view, for the check and the preview, which run in wp-admin.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The page in view.
 */
final class WPBun_AI_Builder_Seo_Head_Context {

	/**
	 * The page in view: its kind, title, description, address, robots and picture.
	 *
	 * @return array `kind` (singular, home, archive, search, 404, other), `post` (WP_Post or null), `title`,
	 *               `description`, `canonical`, `noindex`, `nofollow`, `image`, `social_title`,
	 *               `social_description`, `type` (website or article), `paged`.
	 */
	public static function context(): array {
		$known = WPBun_AI_Builder_Seo_Memory::now()->context;
		if ( null !== $known ) {
			return $known;
		}
		$paged    = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
		$context  = self::blank( $paged );
		$settings = WPBun_AI_Builder_Seo_Settings::settings();
		$site_img = $settings['social_image'] > 0 ? WPBun_AI_Builder_Seo_Resolver::image_data( (int) $settings['social_image'] ) : null;
		if ( null === $site_img && (int) get_option( 'site_logo', 0 ) > 0 ) {
			$site_img = WPBun_AI_Builder_Seo_Resolver::image_data( (int) get_option( 'site_logo', 0 ) );
		}
		$post = null;
		if ( is_singular() ) {
			$post = get_queried_object();
		} elseif ( is_home() && ! is_front_page() && (int) get_option( 'page_for_posts', 0 ) > 0 ) {
			// The page that lists the posts: its own fields apply.
			$post = get_post( (int) get_option( 'page_for_posts', 0 ) );
		}

		if ( is_404() ) {
			$context['kind']    = '404';
			$context['title']   = WPBun_AI_Builder_Seo_Resolver::fill_pattern( $settings['title_pattern'], __( 'Page not found', 'wpbun-ai-builder' ) );
			$context['noindex'] = true;
		} elseif ( is_search() ) {
			$context['kind'] = 'search';
			/* translators: %s: what was searched for. */
			$context['title']   = WPBun_AI_Builder_Seo_Resolver::fill_pattern( $settings['title_pattern'], sprintf( __( 'Search results for "%s"', 'wpbun-ai-builder' ), get_search_query( false ) ) );
			$context['noindex'] = ! empty( $settings['noindex']['search'] );
		} elseif ( $post instanceof WP_Post && in_array( $post->post_type, WPBun_AI_Builder_Seo_Fields::post_types(), true ) ) {
			$context = self::of_post_in_view( $context, $post, $paged );
		} elseif ( is_front_page() || is_home() ) {
			// The latest posts at the site's own address.
			$context['kind']        = 'home';
			$context['title']       = WPBun_AI_Builder_Seo_Resolver::fill_pattern( $settings['home_pattern'], '' );
			$context['description'] = wp_specialchars_decode( (string) get_option( 'blogdescription', '' ), ENT_QUOTES );
			$context['canonical']   = $paged > 1 ? (string) get_pagenum_link( $paged, false ) : home_url( '/' );
		} elseif ( is_archive() ) {
			$context = self::of_archive( $context, $settings, $paged );
		}
		if ( 'home' === $context['kind'] && is_front_page() ) {
			// The latest posts at the site's own address: the home title and description, when set.
			$context['title']       = '' !== $settings['home_title'] ? $settings['home_title'] : $context['title'];
			$context['description'] = '' !== $settings['home_description'] ? $settings['home_description'] : $context['description'];
		}
		$context = self::finished( $context, $site_img, $paged );
		WPBun_AI_Builder_Seo_Memory::now()->context = $context;

		return $context;
	}

	/**
	 * A context with nothing known yet.
	 *
	 * @param int $paged The page of a list in view, 1 for the first.
	 * @return array
	 */
	private static function blank( int $paged ): array {
		return array(
			'kind'               => 'other',
			'post'               => null,
			'title'              => '',
			'description'        => '',
			'canonical'          => '',
			'noindex'            => false,
			'nofollow'           => false,
			'image'              => null,
			'image_source'       => 'none',
			'social_title'       => '',
			'social_description' => '',
			'type'               => 'website',
			'paged'              => $paged,
			'schema'             => '',
		);
	}

	/**
	 * A page, post or entry in view, or the page that lists the posts: its own fields apply.
	 *
	 * @param array   $context The context so far.
	 * @param WP_Post $post    The post.
	 * @param int     $paged   The page of a list in view.
	 * @return array
	 */
	private static function of_post_in_view( array $context, WP_Post $post, int $paged ): array {
		$resolved        = WPBun_AI_Builder_Seo_Resolver::resolved( $post );
		$context         = array_merge( $context, array_intersect_key( $resolved, $context ) );
		$context['kind'] = is_singular() ? 'singular' : 'home';
		$context['post'] = $post;
		$context['type'] = 'post' === $post->post_type && is_singular() ? 'article' : 'website';
		if ( is_singular() ) {
			// WordPress works out the address of a post split into pages; the field is applied by canonical_of().
			$own = wp_get_canonical_url( $post );
			if ( is_string( $own ) && '' !== $own ) {
				$context['canonical'] = $own;
			}
		} elseif ( $paged > 1 ) {
			$context['canonical'] = (string) get_pagenum_link( $paged, false );
		}

		return $context;
	}

	/**
	 * A list in view: of a category or tag, of a content type, of an author, of a date.
	 *
	 * @param array $context  The context so far.
	 * @param array $settings The site-wide settings.
	 * @param int   $paged    The page of the list in view.
	 * @return array
	 */
	private static function of_archive( array $context, array $settings, int $paged ): array {
		$context['kind'] = 'archive';
		$name            = '';
		$link            = '';
		$object          = get_queried_object();
		$noindex = (array) ( $settings['noindex'] ?? array() );
		if ( is_category() || is_tag() ) {
			$context['noindex'] = ! empty( $noindex[ is_tag() ? 'tags' : 'categories' ] );
		}
		if ( is_category() || is_tag() || is_tax() ) {
			$name                   = (string) single_term_title( '', false );
			$term_link              = $object instanceof WP_Term ? get_term_link( $object ) : '';
			$link                   = is_string( $term_link ) ? $term_link : '';
			$context['description'] = WPBun_AI_Builder_Seo_Text::trim_words( WPBun_AI_Builder_Text::plain( (string) term_description() ), WPBun_AI_Builder_Seo_Text::DESCRIPTION_CHARS );
		} elseif ( is_post_type_archive() ) {
			$name = (string) post_type_archive_title( '', false );
			$link = (string) get_post_type_archive_link( (string) get_query_var( 'post_type' ) );
		} elseif ( is_author() ) {
			$name = (string) get_the_author_meta( 'display_name', (int) get_query_var( 'author' ) );
			$link = (string) get_author_posts_url( (int) get_query_var( 'author' ) );
			$context['noindex'] = ! empty( $noindex['authors'] );
		} else {
			// A date archive: thin, and the same posts as the blog. Not for search engines unless switched on.
			$name               = wp_strip_all_tags( (string) get_the_archive_title() );
			$context['noindex'] = ! empty( $noindex['dates'] );
		}
		$context['title'] = WPBun_AI_Builder_Seo_Resolver::fill_pattern( $settings['title_pattern'], $name );
		if ( $object instanceof WP_Term && in_array( $object->taxonomy, WPBun_AI_Builder_Seo_Terms::TAXONOMIES, true ) ) {
			$context = WPBun_AI_Builder_Seo_Terms::context( $context, $object );
		}
		if ( '' !== $link && ! $context['noindex'] ) {
			$context['canonical'] = $paged > 1 ? (string) get_pagenum_link( $paged, false ) : $link;
		}

		return $context;
	}

	/**
	 * What holds for every kind of page: the page number in the title, the site's picture when the page has none,
	 * the social words when none were given, and no canonical address on a page hidden from search engines.
	 *
	 * @param array      $context  The context so far.
	 * @param array|null $site_img The site's default picture, or its logo.
	 * @param int        $paged    The page of a list in view.
	 * @return array
	 */
	private static function finished( array $context, $site_img, int $paged ): array {
		if ( $paged > 1 && '' !== $context['title'] && in_array( $context['kind'], array( 'home', 'archive', 'singular' ), true ) ) {
			/* translators: 1: page title, 2: page number. */
			$context['title'] = sprintf( __( '%1$s, page %2$d', 'wpbun-ai-builder' ), $context['title'], $paged );
		}
		if ( null === $context['image'] ) {
			$context['image'] = $site_img;
		}
		if ( '' === $context['social_title'] ) {
			$context['social_title'] = $context['title'];
		}
		if ( '' === $context['social_description'] ) {
			$context['social_description'] = $context['description'];
		}
		// A page hidden from search engines names no canonical address: the two would say different things.
		if ( $context['noindex'] ) {
			$context['canonical'] = '';
		}

		return $context;
	}

	/**
	 * The context of one post, as if it were the page in view. For the check and the preview, which run in wp-admin.
	 *
	 * @param WP_Post    $post  The post.
	 * @param array|null $draft Fields to use instead of the stored ones.
	 * @return array
	 */
	public static function context_of( WP_Post $post, $draft = null ): array {
		$resolved = WPBun_AI_Builder_Seo_Resolver::resolved( $post, $draft );

		return array(
			'kind'               => 'singular',
			'post'               => $post,
			'title'              => $resolved['title'],
			'description'        => $resolved['description'],
			'canonical'          => $resolved['noindex'] ? '' : $resolved['canonical'],
			'noindex'            => $resolved['noindex'],
			'nofollow'           => $resolved['nofollow'],
			'image'              => $resolved['image'],
			'image_source'       => $resolved['image_source'],
			'social_title'       => $resolved['social_title'],
			'social_description' => $resolved['social_description'],
			'type'               => 'post' === $post->post_type ? 'article' : 'website',
			'paged'              => 1,
			'schema'             => $resolved['schema'],
		);
	}
}
