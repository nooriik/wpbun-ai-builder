<?php
/**
 * The classes of the folders above core/ that the plugin's bootstrap hands a hook on to: the patterns of the active
 * design for the editor's inserter, and the design's stylesheet and script (both in design/).
 *
 * The order of the folders (docs/wordpress-builder/refactor-plan.md, section 2) puts core/ below every other folder,
 * so WPBun_AI_Builder_Plugin does not name these classes. It asks here, and gets the class to call. design/ hands
 * them over itself with hand() when the plugin is loaded (WPBun_AI_Builder_Designs::hand()).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Who the bootstrap calls outside its folder. Each method returns a class name, to be called statically.
 */
final class WPBun_AI_Builder_Core_Above {

	/**
	 * The classes a folder above handed over itself: `patterns`, `design_assets` => class name. Wiring made once
	 * when the plugin starts, not state of a request.
	 *
	 * @var string[]
	 */
	private static $handed = array();

	/**
	 * Hand a class over: called by the folder that owns it, when the plugin is loaded.
	 *
	 * @param string $what  `patterns`, `design_assets`, `designs`, `handler`, `bootstrap` or `addons`.
	 * @param string $class The class to call statically.
	 */
	public static function hand( string $what, string $class ): void {
		self::$handed[ $what ] = $class;
	}

	/**
	 * The patterns of the active design for the inserter (`register`).
	 *
	 * @throws RuntimeException When nobody handed it over.
	 */
	public static function patterns(): string {
		return self::handed( 'patterns' );
	}

	/**
	 * The active design's stylesheet and script (`enqueue`).
	 *
	 * @throws RuntimeException When nobody handed it over.
	 */
	public static function design_assets(): string {
		return self::handed( 'design_assets' );
	}

	/**
	 * The designs on this site (`get`), or '' when nobody handed them over: then the site has no design.
	 */
	public static function designs(): string {
		return self::$handed['designs'] ?? '';
	}

	/**
	 * The add-ons of this site (`all`, `has`, `settings`, `text`, `save_settings`, `set_texts`, `screen_url`), or ''
	 * when nothing handed them over: then the site has none.
	 */
	public static function addons(): string {
		return self::$handed['addons'] ?? '';
	}

	/**
	 * The door to the instructions (`busy`, `refresh_footer`).
	 *
	 * @throws RuntimeException When nobody handed it over.
	 */
	public static function handler(): string {
		return self::handed( 'handler' );
	}

	/**
	 * What starts every part of the plugin (`boot`): WPBun_AI_Builder_Bootstrap, at the top of the folders.
	 *
	 * @throws RuntimeException When nobody handed it over.
	 */
	public static function bootstrap(): string {
		return self::handed( 'bootstrap' );
	}

	/**
	 * A class that was handed over. A plugin that never handed it over stops here with a sentence that says so.
	 *
	 * @param string $what `patterns`, `design_assets`, `designs`, `handler` or `bootstrap`.
	 * @throws RuntimeException When nobody handed it over.
	 */
	private static function handed( string $what ): string {
		if ( ! isset( self::$handed[ $what ] ) ) {
			throw new RuntimeException( 'The plugin was not handed "' . $what . '". It is handed over when the plugin is loaded.' );
		}

		return self::$handed[ $what ];
	}
}
