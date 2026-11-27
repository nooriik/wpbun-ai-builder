<?php
/**
 * Content types the site owner adds: Services, Projects, Team, Locations, Properties, Menu items.
 *
 * A content type is a WordPress post type this plugin registers from a stored definition. Nothing else is needed:
 * no other plugin, no code. An entry has what every post has (title, summary, picture, content) and a few typed
 * fields of its own, kept as post meta and shown on the site through block bindings (WordPress 6.5 and later).
 * A type may have categories of its own, a list page (its archive) and a page for each entry.
 *
 * Where the definitions live: one option, OPTION, slug => definition. They stay when the plugin is switched off
 * and come back with it. Removing a type removes its definition only: its entries stay in the database, out of
 * sight while no type claims them, and show again when a type with the same slug is added. Deleting the plugin
 * keeps the definitions for as long as an entry exists (uninstall.php), so the entries can still be claimed.
 *
 * The addresses of a type (`/projects/`, `/projects/kitchen-refit/`, `/project-category/kitchens/`) are rewrite
 * rules. WordPress keeps them in the database, so they are written again once when the definitions change, never
 * on every page view: RULES holds a fingerprint of the definitions the stored rules were made for.
 *
 * This class is the door: it adds the hooks, reads and stores the definitions and keeps every method.
 * WPBun_AI_Builder_Content_Type_Cleaner checks a definition and a field's value, and
 * WPBun_AI_Builder_Content_Type_Registrar registers the types with WordPress and writes the rewrite rules.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Content types made by the builder.
 */
final class WPBun_AI_Builder_Content_Types {

	const OPTION = WPBun_AI_Builder_Options::TYPES;

	/**
	 * The fingerprint of the definitions the stored rewrite rules were written for.
	 */
	const RULES = WPBun_AI_Builder_Options::TYPES_RULES;

	const MAX_TYPES = 12;

	const MAX_FIELDS = 8;

	/**
	 * The kinds of field, each stored as text in post meta.
	 */
	const KINDS = array( 'text', 'number', 'date', 'link' );

	/**
	 * Names WordPress or this plugin keep for themselves, as a type's slug or as its address.
	 */
	const RESERVED = array(
		'post', 'page', 'attachment', 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset', 'oembed_cache',
		'user_request', 'action', 'author', 'order', 'theme', 'type', 'types', 'category', 'categories', 'tag', 'tags',
		'taxonomy', 'term', 'terms', 'search', 'feed', 'rss', 'embed', 'comments', 'comment', 'admin', 'login', 'blog',
		'home', 'index', 'date', 'day', 'month', 'year', 'name', 'paged', 'preview', 'robots', 'sitemap', 'favicon',
		'wp-admin', 'wp-content', 'wp-includes', 'wp-json', 'media', 'plugin', 'plugins', 'themes', 'site', 'sites',
		'user', 'users', 'post_type', 'post_format', 'post_tag', 'link_category', 'nav_menu', 'block', 'template',
	);

	/**
	 * Add the hooks.
	 */
	public static function boot(): void {
		// Before the patterns and templates of the design are registered: they ask which types exist.
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
		add_action( 'init', array( __CLASS__, 'rules' ), 99 );
		add_filter( 'wpbun_ai_builder_edit_post_types', array( __CLASS__, 'editable' ) );
	}

	/**
	 * Every stored definition that is still well formed: slug => definition.
	 *
	 * @return array[]
	 */
	public static function all(): array {
		$stored = get_option( self::OPTION, array() );
		$out    = array();
		foreach ( is_array( $stored ) ? $stored : array() as $slug => $def ) {
			if ( is_string( $slug ) && is_array( $def ) && self::slug_ok( $slug ) && isset( $def['singular'], $def['plural'], $def['path'] ) ) {
				$def['slug']       = $slug;
				$def['fields']     = array_values( array_filter( (array) ( $def['fields'] ?? array() ), 'is_array' ) );
				$def['categories'] = ! empty( $def['categories'] );
				$def['archive']    = false !== ( $def['archive'] ?? true );
				$out[ $slug ]      = $def;
			}
		}

		return $out;
	}

	/**
	 * One definition, or null.
	 *
	 * @param mixed $slug The type's slug.
	 * @return array|null
	 */
	public static function get( $slug ) {
		$all = self::all();

		return is_string( $slug ) && isset( $all[ $slug ] ) ? $all[ $slug ] : null;
	}

	/**
	 * Whether a slug has the shape of a post type name.
	 *
	 * @param string $slug The slug.
	 */
	public static function slug_ok( string $slug ): bool {
		return 1 === preg_match( '/^[a-z][a-z0-9_]{1,18}[a-z0-9]$/', $slug );
	}

	/**
	 * The taxonomy that holds the categories of a type.
	 *
	 * @param string $slug The type's slug.
	 */
	public static function taxonomy( string $slug ): string {
		return $slug . '_category';
	}

	/**
	 * The post meta key of a field.
	 *
	 * @param string $slug The type's slug.
	 * @param string $name The field's name.
	 */
	public static function meta_key( string $slug, string $name ): string {
		return $slug . '_' . $name;
	}

	/**
	 * The post types "Edit with AI" opens and its history watches: the builder's own types too.
	 *
	 * @param mixed $types Post type names.
	 * @return string[]
	 */
	public static function editable( $types ): array {
		return array_values( array_unique( array_merge( (array) $types, array_keys( self::all() ) ) ) );
	}

	/**
	 * Check a definition someone asks for, and give it back clean.
	 *
	 * @param mixed $in       `slug`, `singular`, `plural`, `path?`, `fields?`, `categories?`, `archive?`.
	 * @param bool  $existing True when the type is being changed, so its own slug and address are not "taken".
	 * @return array|WP_Error
	 */
	public static function clean( $in, bool $existing = false ) {
		return WPBun_AI_Builder_Content_Type_Cleaner::clean( $in, $existing );
	}

	/**
	 * A field's value as it is stored, or null when it is not a value of that kind.
	 *
	 * @param string $kind  The kind.
	 * @param mixed  $value The value.
	 * @return string|null
	 */
	public static function clean_value( string $kind, $value ) {
		return WPBun_AI_Builder_Content_Type_Cleaner::clean_value( $kind, $value );
	}

	/**
	 * Store the definitions.
	 *
	 * @param array[] $types slug => definition.
	 */
	public static function store( array $types ): void {
		if ( array() === $types ) {
			delete_option( self::OPTION );
		} else {
			update_option( self::OPTION, $types, true );
		}
	}

	/**
	 * Register every stored type with WordPress: the post type, its categories and its fields.
	 */
	public static function register(): void {
		WPBun_AI_Builder_Content_Type_Registrar::register();
	}

	/**
	 * Register one type. Also called right after a type is added, so the same request can write its entries.
	 *
	 * @param string $slug The slug.
	 * @param array  $def  The definition.
	 */
	public static function register_one( string $slug, array $def ): void {
		WPBun_AI_Builder_Content_Type_Registrar::register_one( $slug, $def );
	}

	/**
	 * Write the rewrite rules again when the definitions are not the ones they were written for: after a type was
	 * added, changed or removed, also by an undo or by switching the plugin on again.
	 */
	public static function rules(): void {
		WPBun_AI_Builder_Content_Type_Registrar::rules();
	}

	/**
	 * How many entries a type has, whatever their status, the bin left out. Also counts for a type that is no
	 * longer registered, so removing a type can say what stays.
	 *
	 * @param string $slug The type's slug.
	 * @return array `total`, `live`.
	 */
	public static function counts( string $slug ): array {
		$found = wp_count_posts( $slug );
		$live  = (int) ( $found->publish ?? 0 );
		$total = $live;
		foreach ( array( 'draft', 'pending', 'private', 'future' ) as $status ) {
			$total += (int) ( $found->$status ?? 0 );
		}

		return array(
			'total' => $total,
			'live'  => $live,
		);
	}

	/**
	 * The types as `read_site` and GET /status tell them: what exists, with its fields, addresses and counts.
	 *
	 * @return array[]
	 */
	public static function summary(): array {
		$out = array();
		foreach ( self::all() as $slug => $def ) {
			$counts = self::counts( $slug );
			$terms  = array();
			if ( $def['categories'] && taxonomy_exists( self::taxonomy( $slug ) ) ) {
				$found = get_terms(
					array(
						'taxonomy'   => self::taxonomy( $slug ),
						'hide_empty' => false,
						'number'     => 30,
					)
				);
				foreach ( is_array( $found ) ? $found : array() as $term ) {
					$terms[] = array(
						'name'  => (string) $term->name,
						'slug'  => (string) $term->slug,
						'count' => (int) $term->count,
					);
				}
			}
			$out[] = array(
				'slug'       => $slug,
				'singular'   => $def['singular'],
				'plural'     => $def['plural'],
				'path'       => '/' . $def['path'] . '/',
				'archive'    => $def['archive'],
				'fields'     => $def['fields'],
				'categories' => $def['categories'] ? $terms : null,
				'entries'    => $counts['total'],
				'live'       => $counts['live'],
			);
		}

		return $out;
	}
}
