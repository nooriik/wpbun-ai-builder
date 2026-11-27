<?php
/**
 * The JSON-LD graph of a page, one script with: WebSite, Organization or LocalBusiness, WebPage (also AboutPage,
 * ContactPage, CollectionPage, FAQPage from the questions the page shows), BreadcrumbList, BlogPosting for a post,
 * Service for a service or an area page.
 *
 * Never in it: ratings and reviews. A design's sample badge ("5.0 rated") is decoration; a star rating in
 * structured data needs real reviews, and this plugin has no way to know they are.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The structured data of a page.
 */
final class WPBun_AI_Builder_Seo_Schema_Graph {

	/**
	 * Whether the site has a page of search results a visitor can reach.
	 */
	public static function has_search(): bool {
		$settings = WPBun_AI_Builder_Dynamic::settings();

		/**
		 * Whether the site offers a search to its visitors (the header holds the search field).
		 *
		 * @param bool $has What the builder's own setting says.
		 */
		return (bool) apply_filters( 'wpbun_ai_builder_seo_has_search', ! empty( $settings['search']['header'] ) );
	}

	/**
	 * The graph of the page in view (or of one post: WPBun_AI_Builder_Seo_Head_Context::context_of()).
	 *
	 * @param array $context The page in view, or one post as if it were.
	 * @return array[] The nodes.
	 */
	public static function graph( array $context ): array {
		if ( in_array( $context['kind'], array( '404', 'search', 'other' ), true ) ) {
			return array();
		}
		$home   = home_url( '/' );
		$post   = $context['post'] instanceof WP_Post ? $context['post'] : null;
		$front  = 'home' === $context['kind'] ? ( null === $post ) : ( null !== $post && WPBun_AI_Builder_Seo_Resolver::is_front( $post->ID ) );
		$url    = '' !== $context['canonical'] ? $context['canonical'] : ( null !== $post ? (string) get_permalink( $post ) : $home );
		$schema = (string) ( $context['schema'] ?? '' );
		// The pages that are about the business itself: the home page, About and Contact.
		$about = $front || in_array( $schema, array( 'about', 'contact' ), true );
		$graph = array( self::website( $home ), WPBun_AI_Builder_Seo_Schema_Business::node( $about ) );
		$page  = self::page( $context, $post, $url, $home, $front, $about );

		$trail = null !== $post ? WPBun_AI_Builder_Seo_Schema_Trail::trail( $post ) : ( 'archive' === $context['kind'] ? WPBun_AI_Builder_Seo_Schema_Trail::trail() : array() );
		if ( count( $trail ) > 1 ) {
			$page['breadcrumb'] = array( '@id' => $url . '#breadcrumb' );
			$graph[]            = $page;
			$graph[]            = self::breadcrumb( $trail, $url );
		} else {
			$graph[] = $page;
		}
		if ( null !== $post && 'singular' === $context['kind'] && 'post' === $post->post_type ) {
			$graph[] = self::article( $context, $post, $url, $home );
		}
		if ( null !== $post && in_array( $schema, array( 'service', 'area' ), true ) ) {
			$graph[] = self::service( $context, $post, $url, $home, $schema );
		}

		return $graph;
	}

	/**
	 * The site.
	 *
	 * @param string $home The site's own address.
	 * @return array
	 */
	private static function website( string $home ): array {
		$website = array(
			'@type'      => 'WebSite',
			'@id'        => $home . '#website',
			'url'        => $home,
			'name'       => wp_specialchars_decode( (string) get_option( 'blogname', '' ), ENT_QUOTES ),
			'inLanguage' => (string) get_bloginfo( 'language' ),
			'publisher'  => array( '@id' => $home . '#business' ),
		);
		$tagline = wp_specialchars_decode( (string) get_option( 'blogdescription', '' ), ENT_QUOTES );
		if ( '' !== $tagline ) {
			$website['description'] = $tagline;
		}
		if ( self::has_search() ) {
			$website['potentialAction'] = array(
				'@type'       => 'SearchAction',
				'target'      => array(
					'@type'       => 'EntryPoint',
					'urlTemplate' => $home . '?s={search_term_string}',
				),
				'query-input' => 'required name=search_term_string',
			);
		}

		return $website;
	}

	/**
	 * The page itself, with its questions when it shows at least two.
	 *
	 * @param array        $context The page in view.
	 * @param WP_Post|null $post    Its post, if it is one.
	 * @param string       $url     Its address.
	 * @param string       $home    The site's own address.
	 * @param bool         $front   Whether it is the page at the site's own address.
	 * @param bool         $about   Whether it is about the business itself.
	 * @return array
	 */
	private static function page( array $context, $post, string $url, string $home, bool $front, bool $about ): array {
		$schema = (string) ( $context['schema'] ?? '' );
		$types  = array( 'WebPage' );
		if ( 'about' === $schema ) {
			$types[] = 'AboutPage';
		} elseif ( 'contact' === $schema ) {
			$types[] = 'ContactPage';
		} elseif ( 'archive' === $context['kind'] || ( 'home' === $context['kind'] && ! $front ) ) {
			$types[] = 'CollectionPage';
		}
		$page = array(
			'@type'      => $types,
			'@id'        => $url . '#webpage',
			'url'        => $url,
			'name'       => $context['title'],
			'isPartOf'   => array( '@id' => $home . '#website' ),
			'inLanguage' => (string) get_bloginfo( 'language' ),
		);
		if ( '' !== $context['description'] ) {
			$page['description'] = $context['description'];
		}
		if ( $about ) {
			$page['about'] = array( '@id' => $home . '#business' );
		}
		if ( null !== $post ) {
			// A page published from a draft that never had a GMT date answers false for it: the local date stands
			// in, and an empty date is left out rather than printed as "".
			$dates = array(
				'datePublished' => get_post_time( 'c', true, $post ) ? get_post_time( 'c', true, $post ) : get_post_time( 'c', false, $post ),
				'dateModified'  => get_post_modified_time( 'c', true, $post ) ? get_post_modified_time( 'c', true, $post ) : get_post_modified_time( 'c', false, $post ),
			);
			$page += array_filter( array_map( 'strval', $dates ) );
		}
		if ( is_array( $context['image'] ) && in_array( (string) ( $context['image_source'] ?? '' ), array( 'field', 'featured', 'content' ), true ) ) {
			$page['primaryImageOfPage'] = array(
				'@type'  => 'ImageObject',
				'@id'    => $url . '#primaryimage',
				'url'    => $context['image']['url'],
				'width'  => $context['image']['width'],
				'height' => $context['image']['height'],
			);
		}
		$questions = null !== $post && 'singular' === $context['kind'] ? WPBun_AI_Builder_Seo_Schema_Questions::questions( (string) $post->post_content ) : array();
		if ( count( $questions ) >= 2 ) {
			$page['@type'][]    = 'FAQPage';
			$page['mainEntity'] = WPBun_AI_Builder_Seo_Schema_Questions::main_entity( $questions );
		}

		return $page;
	}

	/**
	 * The breadcrumb trail as a list.
	 *
	 * @param array[] $trail The steps: `name`, `url`.
	 * @param string  $url   The page's address.
	 * @return array
	 */
	private static function breadcrumb( array $trail, string $url ): array {
		$items = array();
		foreach ( $trail as $n => $step ) {
			$item = array(
				'@type'    => 'ListItem',
				'position' => $n + 1,
				'name'     => $step['name'],
			);
			if ( '' !== $step['url'] ) {
				$item['item'] = $step['url'];
			}
			$items[] = $item;
		}

		return array(
			'@type'           => 'BreadcrumbList',
			'@id'             => $url . '#breadcrumb',
			'itemListElement' => $items,
		);
	}

	/**
	 * A post as an article.
	 *
	 * @param array   $context The page in view.
	 * @param WP_Post $post    The post.
	 * @param string  $url     Its address.
	 * @param string  $home    The site's own address.
	 * @return array
	 */
	private static function article( array $context, WP_Post $post, string $url, string $home ): array {
		$author  = get_userdata( (int) $post->post_author );
		$article = array(
			'@type'            => 'BlogPosting',
			'@id'              => $url . '#article',
			'headline'         => WPBun_AI_Builder_Seo_Text::trim_words( wp_specialchars_decode( wp_strip_all_tags( (string) $post->post_title ), ENT_QUOTES ), 110 ),
			'datePublished'    => (string) get_post_time( 'c', true, $post ),
			'dateModified'     => (string) get_post_modified_time( 'c', true, $post ),
			'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
			'isPartOf'         => array( '@id' => $url . '#webpage' ),
			'publisher'        => array( '@id' => $home . '#business' ),
			'author'           => $author
				? array(
					'@type' => 'Person',
					'name'  => (string) $author->display_name,
				)
				: array( '@id' => $home . '#business' ),
			'inLanguage'       => (string) get_bloginfo( 'language' ),
		);
		if ( '' !== $context['description'] ) {
			$article['description'] = $context['description'];
		}
		if ( is_array( $context['image'] ) ) {
			$article['image'] = $context['image']['url'];
		}

		return $article;
	}

	/**
	 * A service page or an area page as a service of the business.
	 *
	 * @param array   $context The page in view.
	 * @param WP_Post $post    The post.
	 * @param string  $url     Its address.
	 * @param string  $home    The site's own address.
	 * @param string  $schema  service or area.
	 * @return array
	 */
	private static function service( array $context, WP_Post $post, string $url, string $home, string $schema ): array {
		$business = WPBun_AI_Builder_Seo_Business::business();
		$service  = array(
			'@type'    => 'Service',
			'@id'      => $url . '#service',
			'name'     => wp_specialchars_decode( wp_strip_all_tags( (string) $post->post_title ), ENT_QUOTES ),
			'url'      => $url,
			'provider' => array( '@id' => $home . '#business' ),
		);
		if ( '' !== $context['description'] ) {
			$service['description'] = $context['description'];
		}
		// An area page serves the one place it is about; a service page every place the business serves.
		$place = 'area' === $schema ? (string) get_post_meta( $post->ID, WPBun_AI_Builder_Options::META_SEO_AREA, true ) : '';
		$areas = '' !== $place ? array( $place ) : array_values( $business['areas'] );
		if ( array() !== $areas ) {
			$service['areaServed'] = $areas;
		}

		return $service;
	}
}
