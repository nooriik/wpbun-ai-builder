<?php
/**
 * SEO for pages, posts and the content types of the builder: the door to the fields, the site-wide settings, what a
 * page's title, description, address and picture are when a field is empty, and standing down for a real SEO plugin.
 *
 * This class holds the hooks and the names the rest of the plugin calls. The work is in:
 *
 *   WPBun_AI_Builder_Seo_Other_Plugin   which plugin does the SEO of the site
 *   WPBun_AI_Builder_Seo_Fields         the fields of a page: registered post meta, cleaned, read, written
 *   WPBun_AI_Builder_Seo_Settings       the site-wide settings, in ONE option (OPTION; more in _Settings_More)
 *   WPBun_AI_Builder_Seo_Business       the business details: the settings, or else what the builder knows
 *   WPBun_AI_Builder_Seo_Resolver       what a page's SEO comes to, every fallback applied
 *   WPBun_AI_Builder_Seo_Suggest        the title and description a built page gets, and keeps up to date
 *   WPBun_AI_Builder_Seo_Redirects      the old address of a page that moved (the owner's own: _Redirect_Rules)
 *   WPBun_AI_Builder_Seo_History, _Editor_Assets  the fields in the version history, the editor's panel
 *
 * What is printed is in WPBun_AI_Builder_Seo_Head, the check in WPBun_AI_Builder_Seo_Check, the REST routes in
 * WPBun_AI_Builder_Seo_Rest, the instructions in WPBun_AI_Builder_Protocol2_Seo. docs/wordpress-builder/round-5-seo.md.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * SEO fields and settings.
 */
final class WPBun_AI_Builder_Seo {

	// The names and tables the rest of the plugin reads here; each belongs to the class named.
	const OPTION = WPBun_AI_Builder_Options::SEO;
	const OPTION_REDIRECTS = WPBun_AI_Builder_Options::SEO_REDIRECTS;
	const MAX_REDIRECTS = WPBun_AI_Builder_Seo_Redirects::MAX;
	const META_FILLED = WPBun_AI_Builder_Seo_Suggest::META_FILLED;
	const META_AUTO = WPBun_AI_Builder_Seo_Suggest::META_AUTO;
	const FIELDS = WPBun_AI_Builder_Seo_Fields::FIELDS;
	const SCHEMAS = WPBun_AI_Builder_Seo_Fields::SCHEMAS;
	const SEPARATORS = WPBun_AI_Builder_Seo_Settings::SEPARATORS;
	const BUSINESS_TYPES = WPBun_AI_Builder_Seo_Settings::BUSINESS_TYPES;

	/**
	 * Add the hooks.
	 */
	public static function boot(): void {
		// After the builder's own content types exist (they register on init at the default priority).
		add_action( 'init', array( __CLASS__, 'register_meta' ), 99 );
		add_action( 'rest_api_init', array( 'WPBun_AI_Builder_Seo_Rest', 'register' ) );
		add_action( 'added_post_meta', array( __CLASS__, 'built' ), 10, 3 );
		add_action( 'updated_post_meta', array( __CLASS__, 'built' ), 10, 3 );
		add_action( 'post_updated', array( __CLASS__, 'moved' ), 10, 3 );
		add_action( 'post_updated', array( __CLASS__, 'followed' ), 20, 3 );
		// WordPress asks for the editor's panel only in wp-admin, and sends an old address on only outside it.
		is_admin() ? add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_assets' ) ) : add_action( 'template_redirect', array( __CLASS__, 'redirect' ), 1 );
		self::hand();
		WPBun_AI_Builder_Seo_Head::boot();
		WPBun_AI_Builder_Seo_Blocks::boot();
	}

	/**
	 * Name the SEO classes to the folders below this one, which may not name them: protocol 2 gets the fields, the
	 * check, the sums on text and the redirects; the history gets `seo:ID`, `term-seo:ID` and `alt:ID`.
	 */
	public static function hand(): void {
		WPBun_AI_Builder_Protocol2_Above::hand( 'seo', __CLASS__ );
		WPBun_AI_Builder_Protocol2_Above::hand( 'seo_check', 'WPBun_AI_Builder_Seo_Check' );
		WPBun_AI_Builder_Protocol2_Above::hand( 'seo_text', 'WPBun_AI_Builder_Seo_Text' );
		WPBun_AI_Builder_Protocol2_Above::hand( 'seo_rules', 'WPBun_AI_Builder_Seo_Redirect_Rules' );
		WPBun_AI_Builder_History_Above::seo_with( array( __CLASS__, 'history_state' ), array( __CLASS__, 'history_apply' ) );
		WPBun_AI_Builder_Edit_Above::hand( 'seo', __CLASS__ );
		WPBun_AI_Builder_Seo_Terms::hand();
	}

	/**
	 * The name of a real SEO plugin that is active, or '' (WPBun_AI_Builder_Seo_Other_Plugin).
	 */
	public static function other_plugin(): string {
		return WPBun_AI_Builder_Seo_Other_Plugin::name();
	}

	/**
	 * Whether this plugin prints SEO tags.
	 */
	public static function active(): bool {
		return '' === self::other_plugin();
	}

	/**
	 * The post types that carry the fields.
	 *
	 * @return string[]
	 */
	public static function post_types(): array {
		return WPBun_AI_Builder_Seo_Fields::post_types();
	}

	/**
	 * Register the fields as post meta.
	 */
	public static function register_meta(): void {
		WPBun_AI_Builder_Seo_Fields::register_meta();
	}

	/**
	 * One field's value, cleaned. Never refuses: what cannot be kept becomes the empty value.
	 *
	 * @param string $field The field.
	 * @param mixed  $value What was sent.
	 * @return string|bool|int
	 */
	public static function clean_field( string $field, $value ) {
		return WPBun_AI_Builder_Seo_Fields::clean_field( $field, $value );
	}

	/**
	 * Fields someone sent, checked: the clean fields, or what is wrong.
	 *
	 * @param mixed $in Field => value.
	 * @return array|WP_Error
	 */
	public static function check_fields( $in ) {
		return WPBun_AI_Builder_Seo_Fields::check_fields( $in );
	}

	/**
	 * The stored fields of a post.
	 *
	 * @param int $post_id The post.
	 * @return array
	 */
	public static function fields( int $post_id ): array {
		return WPBun_AI_Builder_Seo_Fields::fields( $post_id );
	}

	/**
	 * Store fields of a post.
	 *
	 * @param int   $post_id The post.
	 * @param array $fields  Clean fields (check_fields()).
	 * @return string[] The fields whose value changed.
	 */
	public static function save( int $post_id, array $fields ): array {
		return WPBun_AI_Builder_Seo_Fields::save( $post_id, $fields );
	}

	/**
	 * What a person calls a field.
	 *
	 * @param string $field The field.
	 */
	public static function label( string $field ): string {
		return WPBun_AI_Builder_Seo_Fields::label( $field );
	}

	/**
	 * One plain sentence a field change, for the History.
	 *
	 * @param string[] $changed Field names.
	 * @param array    $fields  Their new values.
	 * @return string[]
	 */
	public static function changes( array $changed, array $fields ): array {
		return WPBun_AI_Builder_Seo_Fields::changes( $changed, $fields );
	}

	/**
	 * The settings as stored, with every key present.
	 *
	 * @return array
	 */
	public static function settings(): array {
		return WPBun_AI_Builder_Seo_Settings::settings();
	}

	/**
	 * Settings checked and completed.
	 *
	 * @param mixed      $in   What was sent (any subset).
	 * @param array|null $base The settings to change, or null for the defaults.
	 * @return array|WP_Error
	 */
	public static function clean_settings( $in, $base = null ) {
		return WPBun_AI_Builder_Seo_Settings::clean_settings( $in, $base );
	}

	/**
	 * The business as structured data and the screen see it (WPBun_AI_Builder_Seo_Business).
	 *
	 * @return array
	 */
	public static function business(): array {
		return WPBun_AI_Builder_Seo_Business::business();
	}

	/**
	 * The settings for a screen.
	 *
	 * @return array
	 */
	public static function settings_view(): array {
		return WPBun_AI_Builder_Seo_Settings::settings_view();
	}

	/**
	 * The separator between the parts of a title.
	 */
	public static function separator(): string {
		return WPBun_AI_Builder_Seo_Settings::separator();
	}

	/**
	 * A picture of the media library for a screen or a tag.
	 *
	 * @param int $id The attachment.
	 * @return array|null `id`, `url`, `width`, `height`, `alt`.
	 */
	public static function image_data( int $id ) {
		return WPBun_AI_Builder_Seo_Resolver::image_data( $id );
	}

	/**
	 * A title pattern filled in.
	 *
	 * @param string $pattern The pattern.
	 * @param string $title   The page's own title.
	 */
	public static function fill_pattern( string $pattern, string $title ): string {
		return WPBun_AI_Builder_Seo_Resolver::fill_pattern( $pattern, $title );
	}

	/**
	 * Whether a post is the page shown at the site's own address.
	 *
	 * @param int $post_id The post.
	 */
	public static function is_front( int $post_id ): bool {
		return WPBun_AI_Builder_Seo_Resolver::is_front( $post_id );
	}

	/**
	 * What a post's SEO comes to: every field with its fallback applied.
	 *
	 * @param WP_Post    $post  The post.
	 * @param array|null $draft Fields to use instead of the stored ones (a preview of what is being typed).
	 * @return array
	 */
	public static function resolved( WP_Post $post, $draft = null ): array {
		return WPBun_AI_Builder_Seo_Resolver::resolved( $post, $draft );
	}

	/**
	 * The first paragraph of block content that is long enough to say something, as plain words.
	 *
	 * @param string $content Block markup.
	 */
	public static function first_paragraph( string $content ): string {
		return WPBun_AI_Builder_Seo_Resolver::first_paragraph( $content );
	}

	/**
	 * The first picture of block content that is in the media library.
	 *
	 * @param string $content Block markup.
	 */
	public static function first_image( string $content ): int {
		return WPBun_AI_Builder_Seo_Resolver::first_image( $content );
	}

	/**
	 * A compact summary of a post's SEO, for read_page and the lists.
	 *
	 * @param WP_Post $post The post.
	 * @return array
	 */
	public static function summary( WP_Post $post ): array {
		return WPBun_AI_Builder_Seo_Resolver::summary( $post );
	}

	/**
	 * The shortest summary, for the list of pages in read_site: no check is run.
	 *
	 * @param WP_Post $post The post.
	 * @return array
	 */
	public static function brief( WP_Post $post ): array {
		return WPBun_AI_Builder_Seo_Resolver::brief( $post );
	}

	/**
	 * The SEO fields of a post as a state of the version history (the thing `seo:ID`).
	 *
	 * @param int $post_id The post.
	 * @return array
	 */
	public static function history_state( int $post_id ): array {
		return WPBun_AI_Builder_Seo_History::state( $post_id );
	}

	/**
	 * Put the SEO fields of a post back to a state of the history.
	 *
	 * @param int   $post_id The post.
	 * @param array $state   A state history_state() gave.
	 */
	public static function history_apply( int $post_id, array $state ): void {
		WPBun_AI_Builder_Seo_History::apply( $post_id, $state );
	}

	/**
	 * When the builder has written a page, give it an SEO title and a description, once.
	 *
	 * @param mixed $meta_id  Unused.
	 * @param mixed $post_id  The post.
	 * @param mixed $meta_key The meta key that was written.
	 */
	public static function built( $meta_id, $post_id, $meta_key ): void {
		WPBun_AI_Builder_Seo_Suggest::built( $meta_id, $post_id, $meta_key );
	}

	/**
	 * Fill, or make again, the automatic fields of a built page.
	 *
	 * @param WP_Post $post The page.
	 */
	public static function refresh( WP_Post $post ): void {
		WPBun_AI_Builder_Seo_Suggest::refresh( $post );
	}

	/**
	 * A built page whose words changed outside the builder: its automatic fields follow.
	 *
	 * @param mixed $post_id The post.
	 * @param mixed $after   The post as it is now.
	 * @param mixed $before  The post as it was.
	 */
	public static function followed( $post_id, $after, $before ): void {
		WPBun_AI_Builder_Seo_Suggest::followed( $post_id, $after, $before );
	}

	/**
	 * A title and a description for a page, made from its own words and the business details.
	 *
	 * @param WP_Post $post The page.
	 * @return array `title`, `description`, `schema`.
	 */
	public static function suggest( WP_Post $post ): array {
		return WPBun_AI_Builder_Seo_Suggest::suggest( $post );
	}

	/**
	 * The redirects kept: old path (no slashes at the ends, lower case) => post id.
	 *
	 * @return array
	 */
	public static function redirects(): array {
		return WPBun_AI_Builder_Seo_Redirects::redirects();
	}

	/**
	 * The path of an address of this site, as the redirects key it.
	 *
	 * @param string $url An address or a path.
	 */
	public static function path_key( string $url ): string {
		return WPBun_AI_Builder_Seo_Redirects::path_key( $url );
	}

	/**
	 * A live page was given another address: the old one is remembered.
	 *
	 * @param mixed $post_id The post.
	 * @param mixed $after   The post as it is now.
	 * @param mixed $before  The post as it was.
	 */
	public static function moved( $post_id, $after, $before ): void {
		WPBun_AI_Builder_Seo_Redirects::moved( $post_id, $after, $before );
	}

	/**
	 * Where an old address leads now, or ''.
	 *
	 * @param string $path The path asked for.
	 */
	public static function redirect_target( string $path ): string {
		return WPBun_AI_Builder_Seo_Redirects::redirect_target( $path );
	}

	/**
	 * On an address that is not found: send the visitor to where the page went (301).
	 */
	public static function redirect(): void {
		WPBun_AI_Builder_Seo_Redirects::redirect();
	}

	/**
	 * The SEO panel of the block editor's document settings (WPBun_AI_Builder_Seo_Editor_Assets).
	 */
	public static function editor_assets(): void {
		WPBun_AI_Builder_Seo_Editor_Assets::enqueue();
	}
}
