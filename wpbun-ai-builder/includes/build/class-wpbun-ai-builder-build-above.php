<?php
/**
 * The classes of the folders above this one that a build works with: the signed requests to WPBun (edit/), the
 * owner's settings (settings/), the plugin's contact form (contact-form/) and what the site reports about itself
 * (rest/).
 *
 * The order of the folders (docs/wordpress-builder/refactor-plan.md, section 2) puts build/ below all of them, so a
 * class of this folder does not name one. It asks here, and gets the class to call. edit/ hands the signed requests
 * over itself with hand() when the plugin is loaded (WPBun_AI_Builder_Editor_Ai::hand()), and contact-form/ its form
 * (WPBun_AI_Builder_Contact_Form::hand()). Until the other folders do the same, the name is read from the `ABOVE`
 * table of the door that needs it: WPBun_AI_Builder_Ai_Copy (settings) and WPBun_AI_Builder_Admin_Plan (rest). A
 * name leaves its table when its folder hands it over.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Who a build calls outside its folder. Each method returns a class name, to be called statically.
 */
final class WPBun_AI_Builder_Build_Above {

	/**
	 * The classes a folder above handed over itself: `client`, `settings`, `rest`, `contact_form` => class name.
	 * Wiring made once when the plugin starts, not state of a request.
	 *
	 * @var string[]
	 */
	private static $handed = array();

	/**
	 * Hand a class over: called by the folder that owns it, in its boot().
	 *
	 * @param string $what  `client`, `settings`, `rest` or `contact_form`.
	 * @param string $class The class to call statically.
	 */
	public static function hand( string $what, string $class ): void {
		self::$handed[ $what ] = $class;
	}

	/**
	 * The signed requests to WPBun (`connection`, `copy`). No words and no logo come from WPBun without them, so a
	 * plugin that never handed them over stops here with a sentence that says so.
	 *
	 * @throws RuntimeException When nobody handed it over.
	 */
	public static function client(): string {
		if ( ! isset( self::$handed['client'] ) ) {
			throw new RuntimeException( 'A build was not handed the signed requests to WPBun. Edit with AI hands them over when the plugin is loaded.' );
		}

		return self::$handed['client'];
	}

	/**
	 * The owner's settings (`build_model`), or '' when they were not handed over: a test may load a build without
	 * them, so ask class_exists() first.
	 */
	public static function settings(): string {
		return self::$handed['settings'] ?? '';
	}

	/**
	 * What the site reports about itself (`status_data`).
	 *
	 * @throws RuntimeException When nobody handed it over.
	 */
	public static function rest(): string {
		if ( ! isset( self::$handed['rest'] ) ) {
			throw new RuntimeException( 'A build was not handed the REST routes of the plugin. The bootstrap hands them over when the plugin is loaded.' );
		}

		return self::$handed['rest'];
	}

	/**
	 * The plugin's contact form (`on_site`), or '' when it was not handed over: a test may load a build without it,
	 * so ask class_exists() first.
	 */
	public static function contact_form(): string {
		return self::$handed['contact_form'] ?? '';
	}

	/**
	 * The add-ons (`all`, `context`, `privacy_lines`), or '' when they were not handed over: a test may load this
	 * folder without them, so ask class_exists() first.
	 */
	public static function addons(): string {
		return self::$handed['addons'] ?? '';
	}
}
