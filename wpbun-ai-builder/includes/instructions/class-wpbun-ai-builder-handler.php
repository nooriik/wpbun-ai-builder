<?php
/**
 * The door to protocol 1 for the rest of the plugin: one name for running a request and for the few questions other
 * parts ask about what the instructions did. Nothing is carried out here.
 *
 * Every instruction: checks the capability of the current user, does one thing, can be sent twice with the same
 * result, and leaves an entry in the undo log when it changed something. A request that fails the protocol check
 * (WPBun_AI_Builder_Instructions) never reaches an instruction.
 *
 * Where the work is: WPBun_AI_Builder_Instruction_Runner (the loop), one WPBun_AI_Builder_Instruction_* class per
 * instruction, WPBun_AI_Builder_Site_Parts (header and footer), WPBun_AI_Builder_Undo_Log (the undo list).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Instruction handler.
 */
final class WPBun_AI_Builder_Handler {

	/**
	 * Entries kept in the undo log.
	 */
	const LOG_SIZE = WPBun_AI_Builder_Undo_Log::SIZE;

	/**
	 * Post meta that says a page is edited with a page builder. Such a page is never written to.
	 */
	const BUILDER_META = WPBun_AI_Builder_Page_Target::BUILDER_META;

	/**
	 * Whether a request is being carried out right now.
	 */
	public static function busy(): bool {
		return WPBun_AI_Builder_Instruction_Runner::busy();
	}

	/**
	 * Check and run a request.
	 *
	 * @param mixed $request The decoded JSON body.
	 * @return array The answer: protocol, id, ok, results or errors.
	 */
	public static function handle( $request ): array {
		return WPBun_AI_Builder_Instruction_Runner::handle( $request );
	}

	/**
	 * The site's facts with the footer's links to pages that do not open left out, so the footer never holds a dead
	 * link (WPBun_AI_Builder_Site_Parts::live_links).
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $facts  The site's facts.
	 */
	public static function live_links( WPBun_AI_Builder_Design $design, array $facts ): array {
		return WPBun_AI_Builder_Site_Parts::live_links( $design, $facts );
	}

	/**
	 * Write the footer again after a page it may link to went live or back to a draft. A footer edited by hand is
	 * kept, as always. Used when a placeholder page (privacy, terms) is published or unpublished in the editor.
	 */
	public static function refresh_footer(): void {
		WPBun_AI_Builder_Site_Parts::refresh_footer();
	}

	/**
	 * Whether a page is a placeholder nobody has written yet: built from placeholder patterns and not edited since.
	 *
	 * @param WP_Post $page The page.
	 */
	public static function is_unwritten_placeholder( WP_Post $page ): bool {
		return WPBun_AI_Builder_Instruction_Publish_Site::is_unwritten_placeholder( $page );
	}

	/**
	 * The undo log, newest first.
	 *
	 * @return array[]
	 */
	public static function entries(): array {
		return WPBun_AI_Builder_Undo_Log::entries();
	}

	/**
	 * Put a change the builder made outside an instruction into the undo list (round 7: WordPress's sample page
	 * and post moved to the Trash, WPBun_AI_Builder_Sample_Content). Only the keys undo knows are kept.
	 *
	 * @param string $what The name of the change.
	 * @param array  $undo What it was before: `trashed` [post id => status].
	 * @return string The id of the entry.
	 */
	public static function record( string $what, array $undo ): string {
		return WPBun_AI_Builder_Undo_Log::add( sanitize_key( $what ), array_intersect_key( $undo, array( 'trashed' => true ) ) );
	}
}
