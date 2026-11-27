<?php
/**
 * What a turn with steps of protocol 1 changed: the site is read into memory before the turn runs, and compared
 * with what is there after it.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Before and after of a turn that may change anything site-wide.
 */
final class WPBun_AI_Builder_History_Capture {

	/**
	 * Everything site-wide a turn may change, read into memory before the turn runs: the settings, the header and
	 * footer, and every page, post, menu and styles post. Only taken for turns that carry an instruction of
	 * protocol 1 or set up the blog; a plain page edit knows what it touches.
	 *
	 * @return array
	 */
	public static function capture(): array {
		$out = array(
			'things' => array(),
			'posts'  => array(),
		);
		foreach ( WPBun_AI_Builder_History_State::OPTIONS as $option ) {
			$out['things'][ 'option:' . $option ] = WPBun_AI_Builder_History_State::state( 'option:' . $option );
		}
		foreach ( WPBun_AI_Builder_Edit_Target::PARTS as $part ) {
			$out['things'][ 'part:' . $part ] = WPBun_AI_Builder_History_State::state( 'part:' . $part );
		}
		foreach ( self::site_posts() as $post ) {
			$out['posts'][ (int) $post->ID ] = WPBun_AI_Builder_History_State::post_state( $post, false ) + array( 'content' => (string) $post->post_content );
		}

		return $out;
	}

	/**
	 * The posts capture() looks at.
	 *
	 * @return WP_Post[]
	 */
	private static function site_posts(): array {
		return get_posts(
			array(
				'post_type'   => array_merge( WPBun_AI_Builder_Edit_Target::post_types(), WPBun_AI_Builder_History_State::SITE_TYPES ),
				'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
				'numberposts' => 400,
				'orderby'     => 'ID',
				'order'       => 'ASC',
			)
		);
	}

	/**
	 * What changed since capture(): key => before, after.
	 *
	 * @param array    $capture What capture() gave.
	 * @param string[] $skip    Things the caller already has.
	 * @return array
	 */
	public static function captured( array $capture, array $skip = array() ): array {
		$out = array();
		foreach ( (array) ( $capture['things'] ?? array() ) as $key => $before ) {
			if ( in_array( $key, $skip, true ) ) {
				continue;
			}
			$now = WPBun_AI_Builder_History_State::state( $key, false );
			if ( WPBun_AI_Builder_History_State::differs( $before, $now, 'content' ) ) {
				$out[ $key ] = array(
					'before' => $before,
					'after'  => WPBun_AI_Builder_History_State::state( $key ),
				);
			}
		}
		$posts = (array) ( $capture['posts'] ?? array() );
		foreach ( self::site_posts() as $post ) {
			$key = 'post:' . (int) $post->ID;
			if ( in_array( $key, $skip, true ) ) {
				continue;
			}
			$before = $posts[ (int) $post->ID ] ?? WPBun_AI_Builder_History_State::gone();
			$now    = WPBun_AI_Builder_History_State::post_state( $post, false );
			if ( WPBun_AI_Builder_History_State::changed( $before, $now ) ) {
				$out[ $key ] = array(
					'before' => $before,
					'after'  => WPBun_AI_Builder_History_State::post_state( $post, true ),
				);
			}
		}

		return $out;
	}
}
