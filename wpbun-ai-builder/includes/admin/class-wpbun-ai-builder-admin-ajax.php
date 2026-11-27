<?php
/**
 * The requests the "Build with AI" screen makes, through admin-ajax.php. This class is the door: it lists the
 * actions and hands each on to WPBun_AI_Builder_Ajax_Build, WPBun_AI_Builder_Ajax_Brand or WPBun_AI_Builder_Ajax_Site.
 * Every one starts with the shared guard (WPBun_AI_Builder_Ajax_Guard): a nonce and a capability, before anything is
 * read from the request.
 *
 *   wpbun_ai_builder_start      check the answers, keep them, answer the list of build steps
 *   wpbun_ai_builder_step       run one build step
 *   wpbun_ai_builder_rebuild    build one page again
 *   wpbun_ai_builder_undo       take one change back
 *   wpbun_ai_builder_publish    put the built pages online, or take them offline again
 *   wpbun_ai_builder_logo_mark  save a logo drawn from the initials to the media library
 *
 * None of them takes an instruction from the browser. The browser names a step, a page or an undo entry; the
 * instruction is made on the server and goes through the same handler WPBun uses.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * AJAX endpoints of the admin screen.
 */
final class WPBun_AI_Builder_Admin_Ajax {

	const NONCE = 'wpbun_ai_builder_admin';

	/**
	 * Each action with its method.
	 */
	const ACTIONS = array(
		'wpbun_ai_builder_start'     => 'start',
		'wpbun_ai_builder_step'      => 'step',
		'wpbun_ai_builder_rebuild'   => 'rebuild',
		'wpbun_ai_builder_undo'      => 'undo',
		'wpbun_ai_builder_publish'   => 'publish',
		'wpbun_ai_builder_logo_mark' => 'logo_mark',
	);

	/**
	 * Add the hooks. Signed-in users only: no `nopriv` action is registered.
	 */
	public static function boot(): void {
		foreach ( self::ACTIONS as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( __CLASS__, $method ) );
		}
	}

	/**
	 * Check the answers of the flow. With problems: say which, by field. Without: keep the brief and answer the
	 * steps of the build. A site that is already in use gets its reasons first and needs `confirmed`.
	 */
	public static function start(): void {
		WPBun_AI_Builder_Ajax_Build::start();
	}

	/**
	 * Run one step of the build that start() planned.
	 */
	public static function step(): void {
		WPBun_AI_Builder_Ajax_Build::step();
	}

	/**
	 * Build one page again from the design. Edits made by hand are only written over when the customer said yes.
	 */
	public static function rebuild(): void {
		WPBun_AI_Builder_Ajax_Site::rebuild();
	}

	/**
	 * Take one change of the undo list back.
	 */
	public static function undo(): void {
		WPBun_AI_Builder_Ajax_Site::undo();
	}

	/**
	 * Put the built pages online ("Publish my website"), or take them offline again ("Unpublish my website").
	 * The first request only looks (a dry run) and answers what would happen, in plain lines; the second, with
	 * `confirmed`, does it. Either way it is one publish_site instruction, so it is in the undo list.
	 */
	public static function publish(): void {
		WPBun_AI_Builder_Ajax_Site::publish();
	}

	/**
	 * Save a logo the screen drew from the initials (a PNG) to the media library, through WordPress's own upload
	 * handling. The file's real type and size are checked there again.
	 */
	public static function logo_mark(): void {
		WPBun_AI_Builder_Ajax_Brand::logo_mark();
	}
}
