<?php
/**
 * The website the owner started from, as it is kept on this site (option WPBun_AI_Builder_Options::WEBSITE): read
 * by the copy of a website (clone/) and written by the wizard's "Start from a website" (WPBun_AI_Builder_Website).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The kept website.
 */
final class WPBun_AI_Builder_Website_Store {

	/**
	 * The option it is kept in.
	 */
	const OPTION = WPBun_AI_Builder_Options::WEBSITE;

	/**
	 * What is kept, or an empty array when no website was read.
	 */
	public static function stored(): array {
		$kept = get_option( self::OPTION, array() );

		return is_array( $kept ) && is_string( $kept['url'] ?? null ) ? $kept : array();
	}
}
