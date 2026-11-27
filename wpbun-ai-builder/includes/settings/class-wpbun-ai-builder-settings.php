<?php
/**
 * The plugin's own preferences, shown on WPBun AI Builder > Settings (docs/wordpress-builder/round-5-settings.md).
 *
 * One option, `wpbun_ai_builder_settings` (autoloaded: the toolbar reads it on every page view):
 *
 *   toolbar_link   bool                    "Edit with AI" in the toolbar of the site
 *   edit_types     post type names         what Edit with AI opens, besides the content types WPBun adds (always)
 *   build_model    a model id of MODEL_TIERS          the AI that writes the pages of a build (round 9)
 *   edit_model     auto | a model id of MODEL_TIERS   the AI of Edit with AI (auto: WPBun decides by the message)
 *
 * The two model settings are stored as model ids (claude-sonnet-5-5) and sent to WPBun as the token of their tier
 * (`balanced`): MODEL_TIERS is the one place that maps them; WPBun's own map is App\Services\WordPressBuilder * ModelTier. A token stored by an older version (fast, balanced, best) is read as its model id. This plugin holds
 * no model key and calls no model.
 *
 * Gone, and harmless when still stored: `editor_theme` (Edit with AI and the setup are always dark),
 * `history_keep` (the history keeps its newest WPBun_AI_Builder_History_Store::KEEP versions, not a setting) and
 * `remove_data` (deleting the plugin keeps all its data; uninstall.php reads no switch).
 * all() skips keys it does not know.
 *
 * None of these change the site's content, so none of them is a version in the history. The connection to WPBun
 * is not here: it is `wpbun_ai_builder_connection` (WPBun_AI_Builder_Wpbun_Client), autoload off, and never
 * exported.
 *
 * This class holds the settings and is the door to the rest: the check is WPBun_AI_Builder_Settings_Cleaner, export
 * and import WPBun_AI_Builder_Settings_Transfer.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin preferences.
 */
final class WPBun_AI_Builder_Settings {

	const OPTION = WPBun_AI_Builder_Options::SETTINGS;

	/**
	 * Edit with AI opens these until the owner picks others.
	 */
	const EDIT_TYPES = array( 'page', 'post' );

	/**
	 * The models the owner can pick, and the tier token each is sent to WPBun as. The one map on this side.
	 */
	const MODEL_TIERS = array(
		'claude-haiku-5-5'  => 'fast',
		'claude-sonnet-5-5' => 'balanced',
		'claude-opus-5-5'   => 'best',
	);

	/**
	 * The model a build uses until the owner picks another.
	 */
	const BUILD_DEFAULT = 'claude-sonnet-5-5';

	/**
	 * The models a build may ask WPBun for (round 9).
	 */
	const BUILD_MODELS = array( 'claude-haiku-5-5', 'claude-sonnet-5-5', 'claude-opus-5-5' );

	/**
	 * The choices of Edit with AI; `auto` sends none and WPBun decides by the kind of message.
	 */
	const EDIT_MODELS = array( 'auto', 'claude-haiku-5-5', 'claude-sonnet-5-5', 'claude-opus-5-5' );

	/**
	 * The format of an exported file.
	 */
	const FORMAT = 1;

	/**
	 * The largest settings file import() reads, in bytes.
	 */
	const IMPORT_MAX = 65536;

	/**
	 * Add the hooks.
	 */
	public static function boot(): void {
		self::hand();
		// Before the content types WPBun adds (10), which come on top of the owner's pick.
		add_filter( 'wpbun_ai_builder_edit_post_types', array( __CLASS__, 'picked_types' ), 5 );
		add_action( 'rest_api_init', array( 'WPBun_AI_Builder_Settings_Rest', 'register' ) );
		if ( is_admin() ) {
			WPBun_AI_Builder_Settings_Page::boot();
		}
	}

	/**
	 * Hand the settings to the folders below that ask for one: a build and "Edit with AI" (the model of the AI).
	 * Called when the plugin is loaded, and in boot().
	 */
	public static function hand(): void {
		WPBun_AI_Builder_Build_Above::hand( 'settings', __CLASS__ );
		WPBun_AI_Builder_Edit_Above::hand( 'settings', __CLASS__ );
	}

	/**
	 * Every setting at its default.
	 */
	public static function defaults(): array {
		return array(
			'toolbar_link' => true,
			'edit_types'   => self::EDIT_TYPES,
			'build_model'  => self::BUILD_DEFAULT,
			'edit_model'   => 'auto',
			// Round 12: "Allow Claude to connect" (the MCP server). Off until the owner switches it on.
			'mcp_enabled'  => false,
		);
	}

	/**
	 * The settings as stored, every key present. A stored value that is not valid any more counts as the default.
	 */
	public static function all(): array {
		$stored = get_option( self::OPTION, array() );
		$out    = self::defaults();
		foreach ( is_array( $stored ) ? $stored : array() as $key => $value ) {
			if ( ! is_string( $key ) || ! array_key_exists( $key, $out ) ) {
				continue;
			}
			$clean = self::clean_one( $key, $value );
			if ( ! is_wp_error( $clean ) ) {
				$out[ $key ] = $clean;
			}
		}

		return $out;
	}

	/**
	 * One setting.
	 *
	 * @param string $key The setting.
	 * @return mixed
	 */
	public static function get( string $key ) {
		$all = self::all();

		return $all[ $key ] ?? null;
	}

	/**
	 * Whether "Edit with AI" shows in the toolbar.
	 */
	public static function toolbar_link(): bool {
		return true === self::get( 'toolbar_link' );
	}

	/**
	 * The post types the owner ticked for Edit with AI that are still on the site.
	 *
	 * @return string[]
	 */
	public static function edit_types(): array {
		$value = self::get( 'edit_types' );
		$value = is_array( $value ) ? $value : self::EDIT_TYPES;
		if ( function_exists( 'did_action' ) && ! did_action( 'init' ) ) {
			return $value;
		}

		return array_values( array_intersect( $value, array_keys( self::choosable_types() ) ) );
	}

	/**
	 * The filter `wpbun_ai_builder_edit_post_types` at 5: the owner's pick instead of the plain page and post.
	 * Content types WPBun adds come on top at 10 (WPBun_AI_Builder_Content_Types::editable).
	 *
	 * @param mixed $types The types so far.
	 * @return string[]
	 */
	public static function picked_types( $types ): array {
		$types = array_diff( (array) $types, self::EDIT_TYPES );

		return array_values( array_unique( array_merge( self::edit_types(), $types ) ) );
	}

	/**
	 * Every public post type the owner may tick: name => plural label. Not attachments, not the plugin's own private
	 * types, not the content types WPBun adds (those are always on).
	 *
	 * @return array<string, string>
	 */
	public static function choosable_types(): array {
		$out   = array();
		$added = self::wpbun_types();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $name => $object ) {
			if ( 'attachment' === $name || in_array( $name, $added, true ) || ! is_object( $object ) ) {
				continue;
			}
			$out[ (string) $name ] = isset( $object->labels->name ) ? (string) $object->labels->name : (string) $name;
		}

		return $out;
	}

	/**
	 * The names of the content types WPBun added to this site, or none without that module.
	 *
	 * @return string[]
	 */
	public static function wpbun_types(): array {
		if ( ! class_exists( 'WPBun_AI_Builder_Content_Types' ) ) {
			return array();
		}

		return array_values( array_filter( array_map( 'strval', array_keys( WPBun_AI_Builder_Content_Types::all() ) ) ) );
	}

	/**
	 * A stored model setting as a model id: an id as it is, an older version's token (fast, balanced, best) as the
	 * id of that tier, `auto` as it is; null for anything else.
	 *
	 * @param mixed $value What is stored or sent.
	 */
	public static function model_id( $value ): ?string {
		if ( ! is_string( $value ) ) {
			return null;
		}
		if ( 'auto' === $value || isset( self::MODEL_TIERS[ $value ] ) ) {
			return $value;
		}
		$id = array_search( $value, self::MODEL_TIERS, true );

		return false === $id ? null : (string) $id;
	}

	/**
	 * The tier token of a model id, for WPBun (`fast`, `balanced`, `best`), or '' for `auto` and anything unknown.
	 *
	 * @param string $id A model id.
	 */
	public static function tier( string $id ): string {
		return self::MODEL_TIERS[ $id ] ?? '';
	}

	/**
	 * The tier a build asks WPBun for: `fast`, `balanced` or `best`. Sent with the copy and plan requests.
	 */
	public static function build_model(): string {
		$tier = self::tier( (string) self::model_id( self::get( 'build_model' ) ) );

		return '' !== $tier ? $tier : self::MODEL_TIERS[ self::BUILD_DEFAULT ];
	}

	/**
	 * The tier Edit with AI asks for, or '' when WPBun decides (the default): then nothing is sent.
	 */
	public static function edit_model(): string {
		return self::tier( (string) self::model_id( self::get( 'edit_model' ) ) );
	}

	/**
	 * The "Connect WPBun account" address (the Settings connect flow) for the user who may connect this site, else ''
	 * (WPBun_AI_Builder_Account_Status: a WPBun account gives it).
	 * Edit with AI and the wizard show it while the site is not connected.
	 */
	public static function connect_url(): string {
		return WPBun_AI_Builder_Account_Status::get()['connect_url'];
	}

	/** Settings > AI, where the owner adds their Claude key, for who may change the settings; else ''. */
	public static function key_url(): string {
		return current_user_can( WPBun_AI_Builder_Settings_Above::capability() ) ? WPBun_AI_Builder_Settings_Page::url( 'ai' ) : '';
	}

	/**
	 * The choices of the two model settings as the Settings screen shows them: value, name, model and one line.
	 * The costs are measured ones (docs/wordpress-builder/round-9-model-choice.md), never a price list.
	 *
	 * @return array{build: array[], edit: array[]}
	 */
	public static function model_choices(): array {
		$haiku  = __( 'Claude Haiku 5.5', 'wpbun-ai-builder' );
		$sonnet = __( 'Claude Sonnet 5.5', 'wpbun-ai-builder' );
		$opus   = __( 'Claude Opus 5.5', 'wpbun-ai-builder' );

		return array(
			'build' => array(
				array(
					'value' => 'claude-haiku-5-5',
					'name'  => $haiku,
					'note'  => __( 'Quick and cheapest, plainer writing. About 1 cent for a site with four service pages.', 'wpbun-ai-builder' ),
				),
				array(
					'value'   => 'claude-sonnet-5-5',
					'name'    => $sonnet,
					'default' => true,
					'note'    => __( 'Good writing at a fair cost. About 16 cents for a site with four service pages.', 'wpbun-ai-builder' ),
				),
				array(
					'value' => 'claude-opus-5-5',
					'name'  => $opus,
					'note'  => __( 'The most careful writing, costs the most. About 31 cents for a site with four service pages.', 'wpbun-ai-builder' ),
				),
			),
			'edit'  => array(
				array(
					'value'   => 'auto',
					'name'    => __( 'Automatic', 'wpbun-ai-builder' ),
					'default' => true,
					'note'    => __( 'Haiku for wording changes, Sonnet when you add, remove or move something.', 'wpbun-ai-builder' ),
				),
				array(
					'value' => 'claude-haiku-5-5',
					'name'  => $haiku,
					'note'  => __( 'Every edit on Haiku, the cheapest. Rewording one section costs less than a tenth of a cent.', 'wpbun-ai-builder' ),
				),
				array(
					'value' => 'claude-sonnet-5-5',
					'name'  => $sonnet,
					'note'  => __( 'Every edit on Sonnet, small ones too. Rewording one section costs about 1 cent.', 'wpbun-ai-builder' ),
				),
				array(
					'value' => 'claude-opus-5-5',
					'name'  => $opus,
					'note'  => __( 'Every edit on Opus, the most careful. Rewording one section costs 1 to 2 cents; bigger changes cost more.', 'wpbun-ai-builder' ),
				),
			),
		);
	}

	/**
	 * One value checked.
	 *
	 * @param string $key   The setting.
	 * @param mixed  $value What was sent.
	 * @return mixed|WP_Error The clean value.
	 */
	public static function clean_one( string $key, $value ) {
		return WPBun_AI_Builder_Settings_Cleaner::clean_one( $key, $value );
	}

	/**
	 * Settings checked: only the keys given, on top of the current ones. Nothing is stored here.
	 *
	 * @param mixed $in What was sent: setting => value.
	 * @return array|WP_Error The whole set, or an error whose data `fields` says what is wrong with each one.
	 */
	public static function clean( $in ) {
		return WPBun_AI_Builder_Settings_Cleaner::clean( $in );
	}

	/**
	 * Check and store settings.
	 *
	 * @param mixed $in What was sent: setting => value (any subset).
	 * @return array|WP_Error The settings now.
	 */
	public static function save( $in ) {
		$clean = self::clean( $in );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		update_option( self::OPTION, $clean, true );

		return $clean;
	}

	/**
	 * Every setting back to its default. The connection and the history are not touched.
	 */
	public static function reset(): array {
		delete_option( self::OPTION );

		return self::all();
	}

	/**
	 * The settings as a file: preferences only, never the connection, a key or anything about a person.
	 */
	public static function export(): array {
		return WPBun_AI_Builder_Settings_Transfer::export();
	}

	/**
	 * Store the settings of an exported file. All or nothing: one bad value and nothing changes.
	 *
	 * @param mixed $json The file's text.
	 * @return array|WP_Error `settings` (now), `skipped` (names of settings this version does not know).
	 */
	public static function import( $json ) {
		return WPBun_AI_Builder_Settings_Transfer::import( $json );
	}

	/**
	 * Whether data holds anything named like a secret, at any depth.
	 *
	 * @param array $data The data.
	 */
	public static function holds_secret( array $data ): bool {
		return WPBun_AI_Builder_Settings_Transfer::holds_secret( $data );
	}
}
