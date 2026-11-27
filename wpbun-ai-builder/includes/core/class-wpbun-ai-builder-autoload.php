<?php
/**
 * Loads the plugin's classes from the generated classmap (includes/classmap.php: class name => file, from
 * includes/). The map is built by wordpress/tools/build-classmap.php and committed, so a class file may sit in any
 * folder under includes/ and a site never scans a folder.
 *
 * The main plugin file requires this file by its path: it is the one class that cannot be loaded by a classmap.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The plugin's class loader.
 */
final class WPBun_AI_Builder_Autoload {

	/**
	 * The classmap with its class names in lower case (PHP does not tell `Foo` from `foo` in a class name), or
	 * null before the first class is asked for.
	 *
	 * @var array<string, string>|null
	 */
	private static $map = null;

	/**
	 * Register the loader.
	 */
	public static function register(): void {
		spl_autoload_register( array( __CLASS__, 'load' ) );
	}

	/**
	 * Load one class of the plugin. Only names that start with the plugin's prefix and are made of letters, digits
	 * and underscores are looked at; a name that is not in the map is left to the next loader.
	 *
	 * @param mixed $class_name The class asked for.
	 */
	public static function load( $class_name ): void {
		if ( ! is_string( $class_name ) || 0 !== strpos( $class_name, 'WPBun_AI_Builder_' ) || 1 !== preg_match( '/^[A-Za-z0-9_]+$/', $class_name ) ) {
			return;
		}
		$file = self::file( $class_name );
		if ( null !== $file && is_file( $file ) ) {
			require_once $file;
		}
	}

	/**
	 * The file that holds a class, or null when the plugin has no such class.
	 *
	 * @param string $class_name The class.
	 * @return string|null
	 */
	public static function file( string $class_name ) {
		if ( null === self::$map ) {
			$map       = require dirname( __DIR__ ) . '/classmap.php';
			self::$map = is_array( $map ) ? array_change_key_case( $map, CASE_LOWER ) : array();
		}
		$key = strtolower( $class_name );

		return isset( self::$map[ $key ] ) ? dirname( __DIR__ ) . '/' . self::$map[ $key ] : null;
	}
}
