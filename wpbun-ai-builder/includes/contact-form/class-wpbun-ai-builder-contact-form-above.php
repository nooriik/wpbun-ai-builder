<?php
/**
 * The classes of the folders above this one that the contact form works with: the plugin's screen in wp-admin
 * (admin/), under whose menu the messages are listed, and its REST routes (rest/), whose namespace the form's own
 * routes share.
 *
 * The order of the folders (docs/wordpress-builder/refactor-plan.md, section 2) puts contact-form/ below both, so a
 * class of this folder does not name one. It asks here, and gets the class to call. Until those folders hand their
 * class over themselves with hand(), the name is read from the `ABOVE` table of one door each:
 * WPBun_AI_Builder_Contact_Messages (admin) and WPBun_AI_Builder_Contact_Form_Send (rest). A name leaves its table
 * when its folder hands it over.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Who the contact form calls outside its folder. Each method returns a class name, to be called statically.
 */
final class WPBun_AI_Builder_Contact_Form_Above {

	/**
	 * The classes a folder above handed over itself: `admin`, `rest` => class name. Wiring made once when the plugin
	 * is loaded, not state of a request.
	 *
	 * @var string[]
	 */
	private static $handed = array();

	/**
	 * Hand a class over: called by the folder that owns it, when the plugin is loaded.
	 *
	 * @param string $what  `admin` or `rest`.
	 * @param string $class The class to call statically.
	 */
	public static function hand( string $what, string $class ): void {
		self::$handed[ $what ] = $class;
	}

	/**
	 * The plugin's screen in wp-admin (`PAGE`).
	 *
	 * @throws RuntimeException When nobody handed it over.
	 */
	public static function admin(): string {
		if ( ! isset( self::$handed['admin'] ) ) {
			throw new RuntimeException( 'The contact form was not handed the screen of the plugin. The bootstrap hands it over when the plugin is loaded.' );
		}

		return self::$handed['admin'];
	}

	/**
	 * The plugin's REST routes (`ROUTE_NAMESPACE`).
	 *
	 * @throws RuntimeException When nobody handed it over.
	 */
	public static function rest(): string {
		if ( ! isset( self::$handed['rest'] ) ) {
			throw new RuntimeException( 'The contact form was not handed the REST routes of the plugin. The bootstrap hands them over when the plugin is loaded.' );
		}

		return self::$handed['rest'];
	}
}
