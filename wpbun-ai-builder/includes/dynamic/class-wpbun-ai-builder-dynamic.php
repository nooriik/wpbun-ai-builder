<?php
/**
 * The pages of a site WordPress fills in itself: the blog, a post, the archives, the search results, and the list
 * and single page of every content type.
 *
 * Where their templates live, and why. A design ships them as files (<design folder>/templates/*.php, written
 * with the same helper as its sections), and this plugin registers them with WordPress as block templates
 * (register_block_template(), WordPress 6.7 and later) under the plugin's own name: `wpbun-ai-builder//home`,
 * `//single-post`, `//category`, `//search`, `//archive-<type>`. So
 *
 *  - the theme stays bare: Hello WPBun keeps its plain index, archive and single, which still serve a site whose
 *    design has no template, an older WordPress, and a site with the plugin switched off;
 *  - a template follows the design: another design, another look, nothing to copy or migrate;
 *  - nothing is written to the database. A template is built from the design's file and the site's own state on
 *    each request (the title of the blog page, which content types exist), so adding a content type gives it a
 *    list and a single page at once, and an undo takes them away again;
 *  - the owner can still change any of them in the Site Editor. WordPress then stores that copy and uses it, as
 *    for a template of a theme, and "Reset" brings the design's own back.
 *
 * WordPress picks the most specific template that exists. The theme has `index`, `archive` and `single`; the
 * names registered here are all more specific (`home`, `category`, `single-post`), so they win without replacing
 * a file of the theme.
 *
 * This class is the door: it adds the hooks, reads the owner's choices, tells what exists and keeps every method.
 * WPBun_AI_Builder_Dynamic_Templates fills and registers the templates, and WPBun_AI_Builder_Dynamic_Bindings shows
 * the fields of a content type on the site.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Templates, bindings and site state for the dynamic parts of a site.
 */
final class WPBun_AI_Builder_Dynamic {

	/**
	 * What the owner chose for the dynamic pages: `blog.intro` (the sentence under the blog's heading) and
	 * `search.header` (true while the header holds the search field).
	 */
	const OPTION = WPBun_AI_Builder_Options::DYNAMIC;

	/**
	 * The most posts one list may ask for. A Query Loop saved with a larger number is cut to this when shown.
	 */
	const MAX_PER_PAGE = 24;

	/**
	 * Add the hooks.
	 */
	public static function boot(): void {
		WPBun_AI_Builder_Content_Types::boot();
		add_action( 'init', array( __CLASS__, 'register_templates' ), 20 );
		add_action( 'init', array( __CLASS__, 'register_bindings' ) );
		add_filter( 'render_block_core/group', array( __CLASS__, 'hide_empty_field' ), 10, 2 );
		add_filter( 'query_loop_block_query_vars', array( __CLASS__, 'bound_query' ) );
		add_filter( 'render_block_core/search', array( __CLASS__, 'search_without_script' ), 10, 2 );
	}

	/**
	 * The stored choices.
	 *
	 * @return array
	 */
	public static function settings(): array {
		$stored = get_option( self::OPTION, array() );

		return is_array( $stored ) ? $stored : array();
	}

	/**
	 * The page that lists the posts, or 0.
	 */
	public static function blog_page(): int {
		$page = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_for_posts', 0 ) : 0;

		return $page > 0 && 'publish' === get_post_status( $page ) ? $page : 0;
	}

	/**
	 * Every template the active design gives this site: template slug => `name` (the design's file), `title`,
	 * `description`, `content` (what the file is filled with).
	 *
	 * @param WPBun_AI_Builder_Design|null $design The design, or null for the one in use.
	 * @return array[]
	 */
	public static function templates( $design = null ): array {
		return WPBun_AI_Builder_Dynamic_Templates::templates( $design );
	}

	/**
	 * Register the design's templates with WordPress. Only with Hello WPBun: the templates name its header and footer.
	 */
	public static function register_templates(): void {
		WPBun_AI_Builder_Dynamic_Templates::register();
	}

	/**
	 * What a paragraph of a template can be bound to besides post meta: a date field, shown in the site's own
	 * date format.
	 */
	public static function register_bindings(): void {
		WPBun_AI_Builder_Dynamic_Bindings::register();
	}

	/**
	 * A date field of the entry in view, in the site's date format. Only fields of the builder's own content types
	 * are read, so the binding cannot be pointed at other post meta.
	 *
	 * @param mixed $args  `key`: the post meta key.
	 * @param mixed $block The block.
	 * @return string|null
	 */
	public static function date_value( $args, $block ) {
		return WPBun_AI_Builder_Dynamic_Bindings::date_value( $args, $block );
	}

	/**
	 * Whether a post meta key is a field of a content type of this plugin.
	 *
	 * @param string $type The post type.
	 * @param string $key  The meta key.
	 */
	public static function is_field( string $type, string $key ): bool {
		return WPBun_AI_Builder_Dynamic_Bindings::is_field( $type, $key );
	}

	/**
	 * A search block that is only a button (the one of the header) keeps its field hidden until a script opens it.
	 * WordPress marks that hidden field as required, and a browser will not send a form whose required field it
	 * cannot show: without scripts the button would do nothing. Without the mark the button opens the search
	 * results page, which has the field.
	 *
	 * @param mixed $html  The rendered search block.
	 * @param mixed $block The parsed block.
	 * @return mixed
	 */
	public static function search_without_script( $html, $block ) {
		if ( ! is_string( $html ) || ! is_array( $block ) || 'button-only' !== ( $block['attrs']['buttonPosition'] ?? '' ) ) {
			return $html;
		}

		return (string) preg_replace( '/(<input\b[^>]*?)\s+required(?:=(["\'])required\2)?(?=[\s\/>])/', '$1', $html, 1 );
	}

	/**
	 * A row that shows a field (a group with the class `wpbun-field`) is left out when the entry in view has no
	 * value for it, so a card never shows a label with nothing beside it.
	 *
	 * @param mixed $html  The rendered group.
	 * @param mixed $block The parsed block.
	 * @return mixed
	 */
	public static function hide_empty_field( $html, $block ) {
		return WPBun_AI_Builder_Dynamic_Bindings::hide_empty_field( $html, $block );
	}

	/**
	 * No list asks the database for more than MAX_PER_PAGE posts, whatever number was typed in the editor.
	 *
	 * @param mixed $query The query a Query Loop is about to run.
	 * @return mixed
	 */
	public static function bound_query( $query ) {
		if ( is_array( $query ) && isset( $query['posts_per_page'] ) && ( (int) $query['posts_per_page'] > self::MAX_PER_PAGE || (int) $query['posts_per_page'] < 1 ) ) {
			$query['posts_per_page'] = self::MAX_PER_PAGE;
		}

		return $query;
	}

	/**
	 * What exists, for `read_site` and GET /status: the blog, the search, the content types, the templates.
	 *
	 * @return array
	 */
	public static function summary(): array {
		$design   = WPBun_AI_Builder_Plugin::active_design();
		$blog     = self::blog_page();
		$settings = self::settings();
		$posts    = wp_count_posts( 'post' );
		$topics   = array();
		$found    = get_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => false,
				'number'     => 30,
			)
		);
		foreach ( is_array( $found ) ? $found : array() as $term ) {
			$topics[] = array(
				'name'  => (string) $term->name,
				'slug'  => (string) $term->slug,
				'count' => (int) $term->count,
			);
		}
		$templates = function_exists( 'register_block_template' ) && WPBun_AI_Builder_Plugin::theme_ready() ? array_keys( WPBun_AI_Builder_Dynamic_Templates::templates( $design ) ) : array();
		$offers    = array();
		foreach ( array( 'listing', 'carousel' ) as $what ) {
			$offers[ $what ] = null === $design ? array() : array_keys( (array) $design->dynamic( $what ) );
		}

		return array(
			'blog'          => array(
				'set_up'     => $blog > 0,
				'page'       => $blog,
				'path'       => $blog > 0 ? WPBun_AI_Builder_Dynamic_Templates::path( (string) get_permalink( $blog ) ) : '',
				'intro'      => (string) ( $settings['blog']['intro'] ?? '' ),
				'per_page'   => (int) get_option( 'posts_per_page', 10 ),
				'posts'      => array(
					'live'   => (int) ( $posts->publish ?? 0 ),
					'drafts' => (int) ( $posts->draft ?? 0 ),
				),
				'categories' => $topics,
			),
			'search'        => array(
				'results' => in_array( 'search', $templates, true ),
				'header'  => ! empty( $settings['search']['header'] ),
			),
			'content_types' => WPBun_AI_Builder_Content_Types::summary(),
			'templates'     => $templates,
			'layouts'       => $offers,
		);
	}
}
