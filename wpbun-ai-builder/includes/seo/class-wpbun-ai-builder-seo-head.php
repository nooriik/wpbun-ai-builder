<?php
/**
 * What the SEO tools print on the site, once each:
 *
 *   <title>              through WordPress's own `pre_get_document_title` and `document_title_separator`
 *   meta description     the field, else the excerpt, else the first paragraph, cut on a word at 155 characters
 *   rel=canonical        ONE: WordPress's own tag is taken out and this plugin prints the only one
 *   meta robots          through WordPress's `wp_robots`, so there is one tag and "Discourage search engines" wins
 *   Open Graph, Twitter  title, description, address, picture with its size
 *   JSON-LD              one script with a graph: WebSite, Organization or LocalBusiness, WebPage, BlogPosting,
 *                        Service, FAQPage (from the questions the page shows), BreadcrumbList
 *   the sitemap          WordPress's own (wp-sitemap.xml), without pages hidden from search engines
 *
 * Nothing of this runs while a real SEO plugin is active (WPBun_AI_Builder_Seo::other_plugin()).
 *
 * Never printed: ratings and reviews. A design's sample badge ("5.0 rated") is decoration; a star rating in
 * structured data needs real reviews, and this plugin has no way to know they are.
 *
 * This class is the door: it holds the hooks and the names the rest of the plugin calls. The work is in
 * WPBun_AI_Builder_Seo_Head_Context (what the request shows), _Head_Tags (title and head), _Robots, _Sitemap, and
 * _Schema_Graph with _Schema_Business, _Schema_Trail and _Schema_Questions (the structured data).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Front-end SEO output.
 */
final class WPBun_AI_Builder_Seo_Head {

	/**
	 * Add the hooks. Each one first asks whether another SEO plugin is in charge.
	 */
	public static function boot(): void {
		// In wp-admin the title, the robots and the eager pictures hand back what they are given, so they are not
		// added there. The others stay on every request: wp-admin can draw a head (the preview of a legacy widget)
		// and reads the canonical address and the sitemap's address of a page.
		$front = ! is_admin();
		if ( $front ) {
			add_filter( 'pre_get_document_title', array( __CLASS__, 'title' ), 20 );
			add_filter( 'wp_robots', array( __CLASS__, 'robots' ), 20 );
		}
		add_filter( 'document_title_separator', array( __CLASS__, 'separator' ), 20 );
		add_filter( 'get_canonical_url', array( __CLASS__, 'canonical_of' ), 20, 2 );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 1 );
		add_action( 'wp_head', array( __CLASS__, 'preload_font' ), 2 );
		// WordPress leaves the first three pictures of a page without loading="lazy". On a built page the second and
		// third are far below the first screen (the other services, the gallery): only the first stays eager.
		if ( $front ) {
			add_filter( 'wp_omit_loading_attr_threshold', array( __CLASS__, 'eager_pictures' ) );
		}
		add_filter( 'wp_sitemaps_posts_query_args', array( __CLASS__, 'sitemap_query' ), 20, 2 );
		add_filter( 'wp_sitemaps_posts_entry', array( __CLASS__, 'sitemap_entry' ), 20, 2 );
		add_filter( 'wp_sitemaps_add_provider', array( __CLASS__, 'sitemap_provider' ), 20, 2 );
		add_filter( 'robots_txt', array( __CLASS__, 'robots_txt' ), 20, 2 );
		add_filter( 'wp_sitemaps_enabled', array( 'WPBun_AI_Builder_Seo_Sitemap', 'enabled' ), 20 );
		add_filter( 'wp_sitemaps_post_types', array( 'WPBun_AI_Builder_Seo_Sitemap', 'types' ), 20 );
		add_action( 'wp_sitemaps_init', array( 'WPBun_AI_Builder_Seo_Sitemap_Images', 'install' ), 20 );
		if ( $front ) {
			add_action( 'template_redirect', array( 'WPBun_AI_Builder_Seo_Redirect_Rules', 'attachment' ), 2 );
		}
	}

	/**
	 * Forget what was worked out (tests).
	 */
	public static function reset(): void {
		WPBun_AI_Builder_Seo_Memory::now()->context = null;
	}

	/**
	 * The page in view: its kind, title, description, address, robots and picture.
	 *
	 * @return array
	 */
	public static function context(): array {
		return WPBun_AI_Builder_Seo_Head_Context::context();
	}

	/**
	 * The document title.
	 *
	 * @param mixed $title What an earlier filter decided ('' for none).
	 * @return mixed
	 */
	public static function title( $title ) {
		return WPBun_AI_Builder_Seo_Head_Tags::title( $title );
	}

	/**
	 * The separator WordPress puts between the parts of a title it makes itself.
	 *
	 * @param mixed $separator WordPress's separator.
	 * @return mixed
	 */
	public static function separator( $separator ) {
		return WPBun_AI_Builder_Seo_Head_Tags::separator( $separator );
	}

	/**
	 * The robots directives. WordPress prints the one tag; a site that discourages search engines stays hidden.
	 *
	 * @param mixed $robots The directives so far.
	 * @return mixed
	 */
	public static function robots( $robots ) {
		return WPBun_AI_Builder_Seo_Robots::directives( $robots );
	}

	/**
	 * The canonical address of a post: the field when it is filled in.
	 *
	 * @param mixed $url  WordPress's own.
	 * @param mixed $post The post.
	 * @return mixed
	 */
	public static function canonical_of( $url, $post ) {
		return WPBun_AI_Builder_Seo_Head_Tags::canonical_of( $url, $post );
	}

	/**
	 * Print the description, the canonical address, the social tags, the verification codes and the JSON-LD.
	 */
	public static function head(): void {
		WPBun_AI_Builder_Seo_Head_Tags::head();
	}

	/**
	 * How many pictures of a page load at once: the first one.
	 *
	 * @param mixed $count What WordPress would do.
	 * @return int
	 */
	public static function eager_pictures( $count ) {
		return WPBun_AI_Builder_Seo_Head_Tags::eager_pictures( $count );
	}

	/**
	 * Ask the browser for the design's text font early, so the first words show in it.
	 */
	public static function preload_font(): void {
		WPBun_AI_Builder_Seo_Head_Tags::preload_font();
	}

	/**
	 * The way from the home page to a post: Home, the pages above it (or the blog, or the list of its type), itself.
	 *
	 * @param WP_Post|null $post The post, or null for the page in view.
	 * @return array[] Each: `name`, `url`.
	 */
	public static function trail( $post = null ): array {
		return WPBun_AI_Builder_Seo_Schema_Trail::trail( $post );
	}

	/**
	 * The questions and answers a page shows.
	 *
	 * @param string $content Block markup.
	 * @return array[] Each: `question`, `answer` (plain words).
	 */
	public static function questions( string $content ): array {
		return WPBun_AI_Builder_Seo_Schema_Questions::questions( $content );
	}

	/**
	 * The business as a node of the graph.
	 *
	 * @param bool $full True for every detail (home, about, contact); false for name, address and phone only.
	 * @return array
	 */
	public static function business_node( bool $full ): array {
		return WPBun_AI_Builder_Seo_Schema_Business::node( $full );
	}

	/**
	 * Whether the site has a page of search results a visitor can reach.
	 */
	public static function has_search(): bool {
		return WPBun_AI_Builder_Seo_Schema_Graph::has_search();
	}

	/**
	 * The graph of the page in view (or of one post: context_of()).
	 *
	 * @param array $context context() or context_of().
	 * @return array[] The nodes.
	 */
	public static function graph( array $context ): array {
		return WPBun_AI_Builder_Seo_Schema_Graph::graph( $context );
	}

	/**
	 * The context of one post, as if it were the page in view. For the check and the preview, which run in wp-admin.
	 *
	 * @param WP_Post    $post  The post.
	 * @param array|null $draft Fields to use instead of the stored ones.
	 * @return array
	 */
	public static function context_of( WP_Post $post, $draft = null ): array {
		return WPBun_AI_Builder_Seo_Head_Context::context_of( $post, $draft );
	}

	/**
	 * The ids of placeholder pages nobody has written yet (privacy, terms).
	 *
	 * @return int[]
	 */
	public static function unwritten(): array {
		return WPBun_AI_Builder_Seo_Sitemap::unwritten();
	}

	/**
	 * Leave pages hidden from search engines out of WordPress's sitemap.
	 *
	 * @param mixed $args The query of one sitemap page.
	 * @param mixed $type The post type.
	 * @return mixed
	 */
	public static function sitemap_query( $args, $type ) {
		return WPBun_AI_Builder_Seo_Sitemap::query( $args, $type );
	}

	/**
	 * An entry of the sitemap: when it was last changed.
	 *
	 * @param mixed $entry The entry.
	 * @param mixed $post  The post.
	 * @return mixed
	 */
	public static function sitemap_entry( $entry, $post ) {
		return WPBun_AI_Builder_Seo_Sitemap::entry( $entry, $post );
	}

	/**
	 * The list of authors is left out of the sitemap.
	 *
	 * @param mixed $provider The sitemap provider.
	 * @param mixed $name     Its name.
	 * @return mixed
	 */
	public static function sitemap_provider( $provider, $name ) {
		return WPBun_AI_Builder_Seo_Sitemap::provider( $provider, $name );
	}

	/**
	 * robots.txt names the sitemap.
	 *
	 * @param mixed $output The file.
	 * @param mixed $public Whether search engines may list the site.
	 * @return mixed
	 */
	public static function robots_txt( $output, $public ) {
		return WPBun_AI_Builder_Seo_Robots::txt( $output, $public );
	}
}
