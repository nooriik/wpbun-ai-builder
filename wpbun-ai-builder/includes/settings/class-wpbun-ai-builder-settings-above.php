<?php
/**
 * The classes of the folders above settings/ that the Settings screen works with: the plugin's screen in wp-admin
 * (its menu and its capability) and the setup wizard (its address, and whether a website is built).
 *
 * The order of the folders (docs/wordpress-builder/refactor-plan.md, section 2) puts settings/ below admin/ and
 * wizard/, so the classes of this folder do not name those two. They ask here. The top of the folders hands both over
 * with hand() when the plugin is loaded (WPBun_AI_Builder_Bootstrap::hand()).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Who the settings call outside their folder.
 */
final class WPBun_AI_Builder_Settings_Above {

	/**
	 * The classes handed over: `admin`, `wizard` => class name. Wiring made once when the plugin is loaded, not state
	 * of a request.
	 *
	 * @var string[]
	 */
	private static $handed = array();

	/**
	 * Hand a class over.
	 *
	 * @param string $what  `admin` or `wizard`.
	 * @param string $class The class to call statically.
	 */
	public static function hand( string $what, string $class ): void {
		self::$handed[ $what ] = $class;
	}

	/**
	 * The slug of the plugin's menu in wp-admin, which the Settings screen is listed under.
	 */
	public static function page(): string {
		return (string) constant( self::admin() . '::PAGE' );
	}

	/**
	 * The capability the plugin's screens need.
	 */
	public static function capability(): string {
		return (string) constant( self::admin() . '::CAPABILITY' );
	}

	/**
	 * The setup wizard (`url`, `built`), or '' when it was not handed over: a test may load the settings without it,
	 * so ask class_exists() first.
	 */
	public static function wizard(): string {
		return self::$handed['wizard'] ?? '';
	}

	/**
	 * The plugin's screen in wp-admin (`PAGE`, `CAPABILITY`).
	 *
	 * @throws RuntimeException When nobody handed it over.
	 */
	private static function admin(): string {
		if ( ! isset( self::$handed['admin'] ) ) {
			throw new RuntimeException( 'The settings were not handed the screen of the plugin. The bootstrap hands it over when the plugin is loaded.' );
		}

		return self::$handed['admin'];
	}
}
