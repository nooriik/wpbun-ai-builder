<?php
/**
 * One design: its hand-written design.json and patterns, and the files the converter generated from the Astro
 * template (generated/tokens.json, variation.json, content.json, pages.json).
 *
 * This class loads a design and says what it is and where its files are. Its patterns and templates, its page plan
 * and its sample are worked out by WPBun_AI_Builder_Design_Patterns, WPBun_AI_Builder_Design_Plan and
 * WPBun_AI_Builder_Design_Samples; the methods here hand on to them.
 *
 * Pure PHP: reads local JSON files, uses no WordPress function.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * A design.
 */
final class WPBun_AI_Builder_Design {

	/**
	 * The design's folder, without a trailing slash.
	 *
	 * @var string
	 */
	private $dir;

	/**
	 * The contents of design.json.
	 *
	 * @var array
	 */
	private $manifest;

	/**
	 * Generated files already read: name => data.
	 *
	 * @var array
	 */
	private $generated = array();

	/**
	 * The page plan, once built.
	 *
	 * @var array|null
	 */
	private $plan = null;

	/**
	 * The address of the design's folder, without a trailing slash: where its stylesheet, script, fonts and photos
	 * are served from. Set by WPBun_AI_Builder_Designs (a downloaded design lives under the uploads folder).
	 *
	 * @var string
	 */
	private $url = '';

	/**
	 * Read a design folder. Returns null when it is not a usable design.
	 *
	 * @param string $dir  The folder.
	 * @param string $slug The slug the design must have: the folder's name when left out. A downloaded design lives
	 *                     in <slug>/<version>/, so its folder is named after the version.
	 * @return self|null
	 */
	public static function load( string $dir, string $slug = '' ) {
		$dir      = rtrim( $dir, '/\\' );
		$manifest = self::read_json( $dir . '/design.json' );
		if ( null === $manifest || ( $manifest['format'] ?? null ) !== 1 || ( $manifest['slug'] ?? null ) !== ( '' === $slug ? basename( $dir ) : $slug ) ) {
			return null;
		}
		if ( 1 !== preg_match( '/^[a-z0-9][a-z0-9-]{1,60}$/', (string) $manifest['slug'] ) || ! is_array( $manifest['patterns'] ?? null ) ) {
			return null;
		}
		$design           = new self();
		$design->dir      = $dir;
		$design->manifest = $manifest;

		return $design;
	}

	/**
	 * A JSON file as an array, or null.
	 *
	 * @param string $file The file.
	 * @return array|null
	 */
	private static function read_json( string $file ) {
		if ( ! is_file( $file ) || ! is_readable( $file ) ) {
			return null;
		}
		$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file of this plugin.

		return is_array( $data ) ? $data : null;
	}

	/**
	 * The design's slug, which is also its folder name.
	 */
	public function slug(): string {
		return (string) $this->manifest['slug'];
	}

	/**
	 * The design's name.
	 */
	public function name(): string {
		return (string) ( $this->manifest['name'] ?? $this->slug() );
	}

	/**
	 * One line about the design.
	 */
	public function summary(): string {
		return (string) ( $this->manifest['summary'] ?? '' );
	}

	/**
	 * The design's folder.
	 */
	public function dir(): string {
		return $this->dir;
	}

	/**
	 * The address of the design's folder, without a trailing slash ('' when it was never set: a test).
	 */
	public function url(): string {
		return $this->url;
	}

	/**
	 * The address of one file of the design.
	 *
	 * @param string $path A path inside the design folder.
	 */
	public function file_url( string $path ): string {
		return $this->url . '/' . ltrim( $path, '/' );
	}

	/**
	 * Set the address of the design's folder (WPBun_AI_Builder_Designs does, when it reads the design).
	 *
	 * @param string $url The address, without a trailing slash.
	 */
	public function set_url( string $url ): void {
		$this->url = rtrim( $url, '/' );
	}

	/**
	 * The design's version (design.json `version`), or '' for a design that names none.
	 */
	public function version(): string {
		return is_string( $this->manifest['version'] ?? null ) ? $this->manifest['version'] : '';
	}

	/**
	 * The classes the design gives a role (design.json `roles`): role => class names. The plugin asks for a role,
	 * never for a design's class by name, so it works with any design. Roles read today:
	 *   link_row     a paragraph that is a row of links (a breadcrumb the design wrote by hand), never a page's summary
	 *   old_crumbs   a hand-written two-link breadcrumb ("Home / All services") of pages built before the breadcrumb block
	 *   questions    a group that holds questions and answers (details blocks), for the FAQ schema
	 *
	 * @param string $role The role.
	 * @return string[]
	 */
	public function role_classes( string $role ): array {
		$classes = $this->manifest['roles'][ $role ] ?? array();
		$out     = array();
		foreach ( is_string( $classes ) ? array( $classes ) : (array) $classes as $class ) {
			if ( is_string( $class ) && 1 === preg_match( '/^[A-Za-z][A-Za-z0-9_-]{0,60}$/', $class ) ) {
				$out[] = $class;
			}
		}

		return $out;
	}

	/**
	 * The contents of design.json.
	 */
	public function manifest(): array {
		return $this->manifest;
	}

	/**
	 * A generated file (tokens, variation, content, pages, images) as an array; empty when missing.
	 *
	 * @param string $name The file name without .json.
	 */
	public function generated( string $name ): array {
		if ( ! isset( $this->generated[ $name ] ) ) {
			$data = 1 === preg_match( '/^[a-z]+$/', $name ) ? self::read_json( $this->dir . '/generated/' . $name . '.json' ) : null;
			// Round 8: design.json `overlay.<name>` is written by hand over the generated file (which the converter
			// rewrites from the Astro design): maps merged key by key, lists replaced. WPBun's WordPressDesign does the same.
			$overlay = $this->manifest['overlay'][ $name ] ?? null;
			if ( null !== $data && is_array( $overlay ) ) {
				$data = self::merge( $data, $overlay );
			}
			$this->generated[ $name ] = null === $data ? array() : $data;
		}

		return $this->generated[ $name ];
	}

	/**
	 * The names of the design's patterns that have a file.
	 *
	 * @return string[]
	 */
	public function patterns(): array {
		return WPBun_AI_Builder_Design_Patterns::patterns( $this );
	}

	/**
	 * What design.json says about a pattern (title, part).
	 *
	 * @param string $name The pattern.
	 */
	public function pattern_info( string $name ): array {
		return WPBun_AI_Builder_Design_Patterns::info( $this, $name );
	}

	/**
	 * The file of a pattern, or null. The name is checked against a strict shape, so it can never leave the folder.
	 *
	 * @param string $name The pattern.
	 * @return string|null
	 */
	public function pattern_file( string $name ) {
		return WPBun_AI_Builder_Design_Patterns::file( $this, 'patterns', $name );
	}

	/**
	 * The templates the design has for the pages WordPress fills in (the blog, a post, an archive, the search
	 * results, the list and the single page of a content type): `templates` of design.json, name => {title,
	 * description?, for: [template slugs], content?}. Only those with a file in templates/.
	 *
	 * @return array[]
	 */
	public function templates(): array {
		return WPBun_AI_Builder_Design_Patterns::templates( $this );
	}

	/**
	 * The file of a template, or null. The name is checked against a strict shape, so it can never leave the folder.
	 *
	 * @param string $name The template.
	 * @return string|null
	 */
	public function template_file( string $name ) {
		return WPBun_AI_Builder_Design_Patterns::file( $this, 'templates', $name );
	}

	/**
	 * What the design offers for the dynamic instructions (add_listing, add_carousel, setup_search,
	 * create_pillar_page): `dynamic` of design.json, which names the pattern for each layout.
	 *
	 * @param string $path Dotted path, for example `listing.grid`.
	 * @return mixed The value, or null.
	 */
	public function dynamic( string $path ) {
		return WPBun_AI_Builder_Content::get( (array) ( $this->manifest['dynamic'] ?? array() ), $path );
	}

	/**
	 * The pattern written into a template part of the theme (`header`, `footer`), or null.
	 *
	 * @param string $part The part.
	 * @return string|null
	 */
	public function part_pattern( string $part ) {
		return WPBun_AI_Builder_Design_Patterns::part( $this, $part );
	}

	/**
	 * The design's style variation: the generated one with the hand-written `theme_json` of design.json on top.
	 */
	public function variation(): array {
		$extra = is_array( $this->manifest['theme_json'] ?? null ) ? $this->manifest['theme_json'] : array();

		return self::merge( $this->generated( 'variation' ), $extra );
	}

	/**
	 * Two theme.json trees as one: maps are merged key by key, lists and plain values are replaced. An empty array
	 * counts as a map here, not as a list.
	 *
	 * @param array $base  The tree underneath.
	 * @param array $extra The tree on top.
	 */
	public static function merge( array $base, array $extra ): array {
		foreach ( $extra as $key => $value ) {
			$both_maps    = is_array( $value ) && isset( $base[ $key ] ) && is_array( $base[ $key ] )
				&& ! WPBun_AI_Builder_Text::is_list( $value, false ) && ! WPBun_AI_Builder_Text::is_list( $base[ $key ], false );
			$base[ $key ] = $both_maps ? self::merge( $base[ $key ], $value ) : $value;
		}

		return $base;
	}

	/**
	 * The facts of the design's sample business, in the shape patterns read (see set_site in the protocol).
	 */
	public function sample_site(): array {
		return WPBun_AI_Builder_Design_Samples::site( $this );
	}

	/**
	 * The pages of the design with their sections and sample content, in the order they are built
	 * (WPBun_AI_Builder_Design_Plan says where they come from).
	 *
	 * @return array[] Each: slug, title, front_page, sections (pattern, key, anchor, content).
	 */
	public function plan(): array {
		if ( null !== $this->plan ) {
			return $this->plan;
		}
		$this->plan = $this->plan_for( $this->generated( 'content' ) );

		return $this->plan;
	}

	/**
	 * The pages of the design over another content tree: the sample's shape with the owner's words and lists in it
	 * (WPBun_AI_Builder_Own_Content). Same rules as plan(); nothing is cached.
	 *
	 * @param array $content A content tree in the shape of generated/content.json.
	 * @return array[] Each: slug, title, front_page, sections (pattern, key, anchor, content).
	 */
	public function plan_for( array $content ): array {
		return WPBun_AI_Builder_Design_Plan::plan_for( $this, $content );
	}

	/**
	 * Pages the owner has to write (a privacy policy, terms): `placeholder_pages` of design.json. They are built as
	 * drafts and are not part of plan(): no text of theirs is written by a model.
	 *
	 * @return array[] Each: slug, title, front_page (false), placeholder (true), sections (pattern, key, content).
	 */
	public function placeholder_pages(): array {
		return WPBun_AI_Builder_Design_Plan::placeholder_pages( $this );
	}

	/**
	 * Sample content for one pattern: the content of the first section of the plan that uses it.
	 *
	 * @param string $pattern The pattern.
	 * @return array `content`, `key`.
	 */
	public function sample( string $pattern ): array {
		return WPBun_AI_Builder_Design_Samples::sample( $this, $pattern );
	}

	/**
	 * The sample content of the sections no built page uses (the section library): samples.json in the design's
	 * folder, pattern name => content. Empty when the design has none.
	 *
	 * @return array[]
	 */
	public function library_samples(): array {
		if ( ! isset( $this->generated['~samples'] ) ) {
			$data                        = self::read_json( $this->dir . '/samples.json' );
			$this->generated['~samples'] = null === $data ? array() : $data;
		}

		return $this->generated['~samples'];
	}

	/**
	 * The kinds a design sorts its sections into for the inserter: slug => label (`pattern_categories` of
	 * design.json), in the order they are written.
	 *
	 * @return string[]
	 */
	public function pattern_categories(): array {
		return WPBun_AI_Builder_Design_Patterns::categories( $this );
	}

	/**
	 * Other ready-made forms of a section, for the inserter: the same pattern with some of its content changed.
	 * `variants` of the pattern's entry in design.json, laid over the pattern's sample key by key.
	 *
	 * @param string $pattern The pattern.
	 * @return array[] name => `title`, `description`, `content` (the whole content of the variant).
	 */
	public function pattern_variants( string $pattern ): array {
		return WPBun_AI_Builder_Design_Patterns::variants( $this, $pattern );
	}

	/**
	 * The instructions that build the design's sample site: what WPBun would send, made here from the sample content.
	 *
	 * @param string $status draft or publish, for the pages.
	 * @return array[] Instructions of protocol 1.
	 */
	public function sample_instructions( string $status = 'draft' ): array {
		return WPBun_AI_Builder_Design_Samples::instructions( $this, $status );
	}
}
