<?php
/**
 * "Edit with AI": the REST routes the screen talks to, under /wp-json/wpbun-ai-builder/v1/.
 *
 *   GET  /edit/state         what the screen shows: the page, the other pages, the undo list, the preview address
 *   POST /edit/chat          one chat message: sent to WPBun (signed, from this site's PHP), the answer's
 *                            instructions carried out as one turn
 *   POST /edit/undo          take one turn back
 *   GET  /edit/history       the version history of one page (also served as /history)
 *   POST /edit/history/restore   put the site back to one version (also /history/restore)
 *   POST /edit/inline        store texts typed over in the preview (assets/edit-inline.js)
 *   POST /edit/page          rename, publish, move to draft, make home page, move to the trash (the Pages panel)
 *   POST /edit/direct        a change made by hand on the screen (move or remove a section): one version by you
 *   POST /v2/instructions    a request of protocol 2 from WPBun (signed) or a signed-in user, as /instructions is
 *                            for protocol 1
 *
 * All but the last need a signed-in user with the REST nonce, and the right to edit the page the request names
 * (`edit_post` for that post; `edit_theme_options` when the header or footer is changed). The browser never talks
 * to WPBun and never sees the site key.
 *
 * This class is the door: it starts the screen and keeps every method, and hands on to WPBun_AI_Builder_Edit_Routes
 * (the routes), WPBun_AI_Builder_Edit_Permission (who may), WPBun_AI_Builder_Edit_State (what the screen shows),
 * WPBun_AI_Builder_Edit_Chat with WPBun_AI_Builder_Edit_Chat_Turn (a chat message), WPBun_AI_Builder_Edit_Direct
 * (undo, inline, direct, protocol 2), WPBun_AI_Builder_Edit_Page_Actions (the Pages panel) and
 * WPBun_AI_Builder_History_Rest (the version history).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * REST controller and chat turn of "Edit with AI".
 */
final class WPBun_AI_Builder_Editor_Ai {

	/**
	 * How often one message may go back to WPBun with more pages loaded.
	 */
	const MAX_ROUNDS = 3;

	const MAX_MESSAGE = 4000;

	/**
	 * The classes of the folders above this one that the screen works with: the plugin's screen in wp-admin and its
	 * REST routes. The classes of this folder ask WPBun_AI_Builder_Edit_Above for them and do not name them. The table
	 * is empty: both are handed over when the plugin is loaded.
	 */
	const ABOVE = array();

	/**
	 * Add the hooks. Called once from the plugin's boot.
	 */
	public static function boot(): void {
		self::hand();
		add_action( 'rest_api_init', array( __CLASS__, 'register' ) );
		WPBun_AI_Builder_Edit_Preview::boot();
		// The screen's theme per user: written through the REST API, so registered on every request.
		add_action( 'init', array( 'WPBun_AI_Builder_Edit_Screen', 'register_theme_meta' ) );
		if ( is_admin() ) {
			WPBun_AI_Builder_Edit_Screen::boot();
		}
	}

	/**
	 * Hand the page as something to read and store, its outline and what the AI is told about the site to
	 * protocol2/, and the signed requests to WPBun to build/: both are below this folder and may not name them.
	 * Called when the plugin is loaded, so that the request that activates the plugin has them too; nothing is
	 * hooked and nothing is read here.
	 */
	public static function hand(): void {
		WPBun_AI_Builder_Protocol2_Above::hand( 'target', 'WPBun_AI_Builder_Edit_Target' );
		WPBun_AI_Builder_Protocol2_Above::hand( 'outline', 'WPBun_AI_Builder_Page_Outline' );
		WPBun_AI_Builder_Protocol2_Above::hand( 'context', 'WPBun_AI_Builder_Edit_Context' );
		WPBun_AI_Builder_Build_Above::hand( 'client', 'WPBun_AI_Builder_Wpbun_Client' );
	}

	/**
	 * Register the routes.
	 */
	public static function register(): void {
		WPBun_AI_Builder_Edit_Routes::register();
	}

	/**
	 * Who may use the screen's routes: a signed-in user who can edit pages. WordPress has checked the cookie and
	 * the REST nonce by now; each route then checks the page it is asked about.
	 *
	 * @return true|WP_Error
	 */
	public static function permission() {
		return WPBun_AI_Builder_Edit_Permission::permission();
	}

	/**
	 * GET /edit/state.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function state( $request ) {
		return WPBun_AI_Builder_Edit_State::state( $request );
	}

	/**
	 * How many sections (top-level blocks the outline counts) a page has.
	 *
	 * @param int $post_id The page.
	 */
	public static function section_count( int $post_id ): int {
		return WPBun_AI_Builder_Edit_State::section_count( $post_id );
	}

	/**
	 * What the screen shows about one page.
	 *
	 * @param WPBun_AI_Builder_Edit_Target $target The page.
	 * @return array
	 */
	public static function state_data( WPBun_AI_Builder_Edit_Target $target ): array {
		return WPBun_AI_Builder_Edit_State::data( $target );
	}

	/**
	 * The sentence for a problem, by its code. One idea a sentence, and what to do next.
	 *
	 * @param string $code The code.
	 */
	public static function sentence( string $code ): string {
		return WPBun_AI_Builder_Edit_Chat::sentence( $code );
	}

	/**
	 * POST /edit/chat.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function chat( $request ) {
		return WPBun_AI_Builder_Edit_Chat::chat( $request );
	}

	/**
	 * POST /edit/undo.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function undo( $request ) {
		return WPBun_AI_Builder_Edit_Direct::undo( $request );
	}

	/**
	 * GET /edit/history: the versions that touched this page or something site-wide, newest first.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function history( $request ) {
		return WPBun_AI_Builder_History_Rest::listing( $request );
	}

	/**
	 * POST /edit/history/restore: `{ id, post }`.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function restore( $request ) {
		return WPBun_AI_Builder_History_Rest::restore( $request );
	}

	/**
	 * POST /edit/inline: `{ post, edits: [ { slot, ref, html, was } ] }`, from the preview's own script.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function inline( $request ) {
		return WPBun_AI_Builder_Edit_Direct::inline( $request );
	}

	/**
	 * POST /edit/direct: `{ post, instructions: [ … ] }`. A change the user made by hand on the screen, not through
	 * the chat: a few instructions of protocol 2 on the open page or its header and footer. One version, by you.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function direct( $request ) {
		return WPBun_AI_Builder_Edit_Direct::direct( $request );
	}

	/**
	 * POST /edit/page: what the Pages panel does to a page by hand. `{ post, do, title?, open? }` with `do` one of
	 * `rename`, `publish`, `draft`, `home`, `trash`. `open` is the page the screen shows (for the state and the
	 * versions in the answer). Nothing is ever deleted for good: `trash` moves the page to the WordPress trash.
	 * A change of status, of the home page or a trashed page is one version of the history, made by "you".
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function page( $request ) {
		return WPBun_AI_Builder_Edit_Page_Actions::page( $request );
	}

	/**
	 * POST /v2/instructions.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function instructions( $request ) {
		return WPBun_AI_Builder_Edit_Direct::instructions( $request );
	}
}
