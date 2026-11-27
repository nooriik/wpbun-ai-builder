<?php
/**
 * Where the plugin's scripts, stylesheets, data files and pictures are, and the version each is enqueued with.
 * The one place that knows the assets folder: a screen asks here instead of building a path or an address itself.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The plugin's assets.
 */
final class WPBun_AI_Builder_Assets {

	/**
	 * The folder of the scripts and stylesheets inside the plugin: built from assets/src by
	 * wordpress/tools/build-plugin-assets.mjs, one file a bundle, and committed.
	 */
	const FOLDER = 'assets/build';

	/**
	 * The folder of what is not built: data files and pictures.
	 */
	const DATA = 'assets/data';

	/**
	 * The folder a file is in: a script or a stylesheet is a built bundle, anything else is data.
	 *
	 * @param string $file The file's name, `wizard.js`.
	 */
	private static function folder( string $file ): string {
		$kind = strtolower( (string) pathinfo( $file, PATHINFO_EXTENSION ) );

		return in_array( $kind, array( 'js', 'css' ), true ) ? self::FOLDER : self::DATA;
	}

	/**
	 * The file on disk.
	 *
	 * @param string $file The file's name, `wizard.js`.
	 */
	public static function path( string $file ): string {
		return WPBUN_AI_BUILDER_DIR . '/' . self::folder( $file ) . '/' . $file;
	}

	/**
	 * The address of the folder of the scripts and stylesheets, without a slash at its end.
	 */
	public static function base(): string {
		return plugins_url( self::FOLDER, WPBUN_AI_BUILDER_FILE );
	}

	/**
	 * The address of one file.
	 *
	 * @param string $file The file's name, `wpbun-icon-white.svg`.
	 */
	public static function url( string $file ): string {
		return plugins_url( self::folder( $file ) . '/' . $file, WPBUN_AI_BUILDER_FILE );
	}

	/**
	 * The plugin's version alone: the version of a file whose address never had the file's own time in it (the
	 * tokens, the styles and scripts of the one-page form, the contact form, the editor panels).
	 */
	public static function plain(): string {
		return WPBUN_AI_BUILDER_VERSION;
	}

	/**
	 * The version a file is enqueued with: the plugin's version and the time the file last changed, so a browser
	 * asks again after an update or an edit. A file that is not there gives the plugin's version and a zero.
	 *
	 * @param string $file The file's name.
	 */
	public static function version( string $file ): string {
		return WPBUN_AI_BUILDER_VERSION . '.' . (int) @filemtime( self::path( $file ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}
}
