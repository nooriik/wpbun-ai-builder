<?php
/**
 * The two things setup_blog of protocol 2 can also set: the sentence under the blog's heading (`intro`) and how
 * many posts a page of the blog shows (`per_page`).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The blog's introduction and page size.
 */
final class WPBun_AI_Builder_Protocol2_Dynamic_Blog_Settings {

	/**
	 * Check `intro` and `per_page` and, unless this is a check only, store them. Called by setup_blog with what it
	 * is about to answer.
	 *
	 * @param array $in  The instruction.
	 * @param bool  $dry True to check only.
	 * @param array $out What setup_blog answers so far.
	 * @return array|WP_Error The answer, with these settings in it.
	 */
	public static function apply( array $in, bool $dry, array $out ) {
		$dynamic = WPBun_AI_Builder_Protocol2_Above::dynamic();
		$intro   = null;
		if ( array_key_exists( 'intro', $in ) ) {
			if ( ! is_string( $in['intro'] ) || strlen( $in['intro'] ) > 600 ) {
				return new WP_Error( 'wpbun_bad_blog', 'intro is one or two sentences, at most 240 characters.' );
			}
			$intro = WPBun_AI_Builder_Protocol2_Dynamic_Support::text( $in['intro'], 240 );
		}
		$per_page = null;
		if ( array_key_exists( 'per_page', $in ) ) {
			if ( ! is_int( $in['per_page'] ) || $in['per_page'] < 1 || $in['per_page'] > $dynamic::MAX_PER_PAGE ) {
				return new WP_Error( 'wpbun_bad_blog', 'per_page is a number from 1 to ' . $dynamic::MAX_PER_PAGE . '.' );
			}
			$per_page = $in['per_page'];
		}
		if ( $dry ) {
			return $out;
		}
		$design = WPBun_AI_Builder_Plugin::active_design();
		// A blog that is new shows as many posts a page as the design's grid is made for.
		if ( null === $per_page && ! empty( $out['changed'] ) && null !== $design && 10 === (int) get_option( 'posts_per_page', 10 ) ) {
			$suggested = (int) $design->dynamic( 'blog.per_page' );
			$per_page  = $suggested >= 1 && $suggested <= $dynamic::MAX_PER_PAGE ? $suggested : null;
		}
		$changes  = array();
		$settings = $dynamic::settings();
		if ( null !== $intro && $intro !== (string) ( $settings['blog']['intro'] ?? '' ) ) {
			$out['options']            = ( $out['options'] ?? array() ) + array( WPBun_AI_Builder_Options::DYNAMIC => $settings );
			$settings['blog']          = is_array( $settings['blog'] ?? null ) ? $settings['blog'] : array();
			$settings['blog']['intro'] = $intro;
			update_option( WPBun_AI_Builder_Options::DYNAMIC, $settings, true );
			$changes[] = __( 'Blog introduction changed', 'wpbun-ai-builder' );
		}
		if ( null !== $per_page && $per_page !== (int) get_option( 'posts_per_page', 10 ) ) {
			$out['options'] = ( $out['options'] ?? array() ) + array( 'posts_per_page' => (int) get_option( 'posts_per_page', 10 ) );
			update_option( 'posts_per_page', $per_page );
			/* translators: %d: number of posts. */
			$changes[] = sprintf( __( 'The blog now shows %d posts a page', 'wpbun-ai-builder' ), $per_page );
		}
		if ( array() !== $changes ) {
			$out['change']  = implode( '. ', array_merge( isset( $out['change'] ) && ! empty( $out['changed'] ) ? array( (string) $out['change'] ) : array(), $changes ) );
			$out['changed'] = true;
		}
		$out['blog'] = $dynamic::summary()['blog'];

		return $out;
	}
}
