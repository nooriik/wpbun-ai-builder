<?php
/**
 * Where the last checked brief is kept, so each build step can be made from it on the server. The browser never
 * sends an instruction, only the name of the step to run.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The stored brief.
 */
final class WPBun_AI_Builder_Brief_Store {

	/**
	 * The stored brief, or an empty array when nothing was built from this screen yet.
	 */
	public static function stored(): array {
		$brief = get_option( WPBun_AI_Builder_Options::BRIEF, array() );

		return is_array( $brief ) ? $brief : array();
	}

	/**
	 * Keep a checked brief.
	 *
	 * @param array $brief What clean() returned as `brief`.
	 */
	public static function store( array $brief ): void {
		update_option( WPBun_AI_Builder_Options::BRIEF, $brief, false );
	}
}
