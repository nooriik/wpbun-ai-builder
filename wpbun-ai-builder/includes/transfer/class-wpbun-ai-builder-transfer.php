<?php
/**
 * Whole-site export and import: one .zip moves a site built with this plugin to another WordPress site with the
 * plugin (docs/wordpress-builder/site-transfer.md).
 *
 * The file is `manifest.json`, one JSON file per part under `parts/` and the original uploads under `media/`. What
 * goes in and what never does is WPBun_AI_Builder_Transfer_Collect; how a file is read and checked is
 * WPBun_AI_Builder_Transfer_Zip and WPBun_AI_Builder_Transfer_Schema; the import runs in steps
 * (WPBun_AI_Builder_Transfer_Import) and can be undone (WPBun_AI_Builder_Transfer_Undo).
 *
 * Never in a file: the site key, a Claude key, the MCP tokens, apps and connections, users and passwords, the
 * version history, the contact form's messages, comments, anything named like a secret.
 *
 * This class is the door: the limits, the hooks, and the folder the jobs work in.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Site transfer.
 */
final class WPBun_AI_Builder_Transfer {

	/**
	 * The format of a site file. A file of another format is refused.
	 */
	const FORMAT = 1;

	/**
	 * The folder of the jobs, under the uploads folder.
	 */
	const DIR = 'wpbun-transfer';

	/**
	 * Limits: the whole file, the entries in it, one media file, one part, one uploaded piece.
	 */
	const MAX_ZIP     = 536870912;
	const MAX_ENTRIES = 4000;
	const MAX_MEDIA   = 67108864;
	const MAX_PART    = 8388608;
	const CHUNK       = 2097152;

	/**
	 * At most this many posts and media of each kind are carried.
	 */
	const MAX_ROWS = 5000;

	/**
	 * Media files added to the zip or brought into the library in one step.
	 */
	const MEDIA_STEP = 8;

	/**
	 * The kinds of file a site file may carry under media/, extension => MIME types.
	 */
	const MEDIA_TYPES = array(
		'jpg'   => 'image/jpeg',
		'jpeg'  => 'image/jpeg',
		'png'   => 'image/png',
		'gif'   => 'image/gif',
		'webp'  => 'image/webp',
		'avif'  => 'image/avif',
		'pdf'   => 'application/pdf',
		'mp4'   => 'video/mp4',
		'woff2' => 'font/woff2',
		'woff'  => 'font/woff',
		'ttf'   => 'font/ttf',
	);

	/**
	 * The parts of a site file, in the order the import writes them.
	 */
	const PARTS = array( 'media', 'terms', 'content', 'options', 'addons' );

	/**
	 * Add the hooks.
	 */
	public static function boot(): void {
		add_action( 'rest_api_init', array( 'WPBun_AI_Builder_Transfer_Rest', 'register' ) );
		add_action( 'wpbun_ai_builder_transfer_expire', array( 'WPBun_AI_Builder_Transfer_Jobs', 'expire' ) );
		if ( is_admin() ) {
			add_action( 'wpbun_ai_builder_settings_tab_transfer', array( 'WPBun_AI_Builder_Transfer_Tab', 'render' ) );
			add_action( 'admin_enqueue_scripts', array( 'WPBun_AI_Builder_Transfer_Tab', 'assets' ), 30 );
		}
	}

	/**
	 * Who may export and import: an administrator of this site.
	 */
	public static function capability(): string {
		return WPBun_AI_Builder_Settings_Above::capability();
	}

	/**
	 * Whether the person asking may export and import.
	 */
	public static function allowed(): bool {
		return current_user_can( self::capability() ) && ( ! is_multisite() || is_super_admin() );
	}

	/**
	 * Whether this PHP can read and write a zip.
	 */
	public static function ready(): bool {
		return class_exists( 'ZipArchive' );
	}

	/**
	 * The site's address without the scheme's slashes doubled at the end: "https://example.com".
	 */
	public static function home(): string {
		return untrailingslashit( (string) home_url() );
	}

	/**
	 * The address of the uploads folder, without a slash at the end.
	 */
	public static function uploads_url(): string {
		$dirs = wp_get_upload_dir();

		return untrailingslashit( (string) ( $dirs['baseurl'] ?? '' ) );
	}

	/**
	 * The path of the uploads folder, without a slash at the end.
	 */
	public static function uploads_dir(): string {
		$dirs = wp_get_upload_dir();

		return untrailingslashit( (string) ( $dirs['basedir'] ?? '' ) );
	}

	/**
	 * Whether a value holds anything named like a secret, at any depth (the same rule as a settings file).
	 *
	 * @param mixed $data The data.
	 */
	public static function holds_secret( $data ): bool {
		return is_array( $data ) && WPBun_AI_Builder_Settings_Transfer::holds_secret( $data );
	}

	/**
	 * Allow the time a step needs, where PHP lets us.
	 */
	public static function more_time(): void {
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, Squiz.PHP.DiscouragedFunctions.Discouraged
		}
	}
}
