<?php
/**
 * The classes of the folders above design/ and templates/ that a design or the template repository works with: the
 * menu a build makes from its pages and what the owner's content leaves out (build/), and the setup wizard (wizard/).
 *
 * The order of the folders (docs/wordpress-builder/refactor-plan.md, section 2) puts design/ and templates/ below
 * all of them, so a class of these two folders does not name one. It asks here, and gets the class to call. The
 * plugin's main file hands the four over with hand() when the plugin is loaded; a test that loads classes by hand
 * gets them from wpbun_plugin_shared() (wordpress/tests/lib/plugin.php).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Who a design and the template repository call outside their folders. Each method returns a class name, to be
 * called statically.
 */
final class WPBun_AI_Builder_Design_Above {

	/**
	 * The classes handed over: `menu`, `own_content`, `wizard`, `wizard_ajax` => class name. Wiring made once when
	 * the plugin starts, not state of a request.
	 *
	 * @var string[]
	 */
	private static $handed = array();

	/**
	 * Hand a class over.
	 *
	 * @param string $what  `menu`, `own_content`, `wizard` or `wizard_ajax`.
	 * @param string $class The class to call statically.
	 */
	public static function hand( string $what, string $class ): void {
		self::$handed[ $what ] = $class;
	}

	/**
	 * The menu a build makes from the pages (`rule`, `items`, `footer_of`). The instructions of a design's sample
	 * site cannot be made without it, so a plugin that never handed it over stops here with a sentence that says so.
	 *
	 * @throws RuntimeException When nobody handed it over.
	 */
	public static function menu(): string {
		if ( ! isset( self::$handed['menu'] ) ) {
			throw new RuntimeException( 'A design was not handed the menu of a build. The plugin hands it over when it is loaded.' );
		}

		return self::$handed['menu'];
	}

	/**
	 * What the owner's content leaves out of a build (`always_left_out`), or '' when it was not handed over. A test
	 * may load the catalogue without it: ask class_exists() first.
	 */
	public static function own_content(): string {
		return self::$handed['own_content'] ?? '';
	}

	/**
	 * The setup wizard (`design_extras`), or '' when it was not handed over: ask class_exists() first.
	 */
	public static function wizard(): string {
		return self::$handed['wizard'] ?? '';
	}

	/**
	 * The wizard's requests (the constant `NONCE`), or '' when they were not handed over: ask class_exists() first.
	 */
	public static function wizard_ajax(): string {
		return self::$handed['wizard_ajax'] ?? '';
	}
}
