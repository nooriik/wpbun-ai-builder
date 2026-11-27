<?php
/**
 * The WordPress revisions the version history points at, and keeping them.
 *
 * The content of a page, post, menu or styles post is not copied into a version. A state points at a revision of
 * that post (`rev`). revision() makes the revision itself when WordPress has none for that content, so it also works
 * on a site that switched revisions off or keeps only a few (WP_POST_REVISIONS false or low). A revision a kept
 * version points at is pinned: WordPress and clean-up plugins that delete through wp_delete_post() are told to leave
 * it (keep_pinned()). If one is deleted another way, the version says it cannot be restored instead of restoring
 * something else.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pinned revisions.
 */
final class WPBun_AI_Builder_History_Pins {

	/**
	 * The ids of the revisions kept versions point at (not autoloaded).
	 */
	const OPTION = WPBun_AI_Builder_Options::HISTORY_PINS;

	/**
	 * Remember that a post is being deleted for good.
	 *
	 * @param mixed $post_id The post.
	 */
	public static function deleting( $post_id ): void {
		WPBun_AI_Builder_History_Memory::now()->deleting[ (int) $post_id ] = true;
	}

	/**
	 * Refuse to delete a revision a kept version points at, unless its post goes too.
	 *
	 * @param mixed $check Null, or what an earlier filter decided.
	 * @param mixed $post  The post about to be deleted.
	 * @return mixed
	 */
	public static function keep_pinned( $check, $post ) {
		$memory = WPBun_AI_Builder_History_Memory::now();
		if ( null !== $check || ! $post instanceof WP_Post || 'revision' !== $post->post_type || isset( $memory->deleting[ (int) $post->post_parent ] ) ) {
			return $check;
		}
		if ( isset( $memory->holding[ (int) $post->ID ] ) ) {
			return false;
		}
		$pins = get_option( self::OPTION, array() );

		return is_array( $pins ) && in_array( (int) $post->ID, $pins, true ) ? false : $check;
	}

	/**
	 * The id of a WordPress revision that holds the post's content as it is now. Made here when WordPress has none,
	 * whatever WP_POST_REVISIONS says. 0 when this kind of post keeps no revisions at all.
	 *
	 * @param WP_Post $post The post.
	 */
	public static function revision( WP_Post $post ): int {
		if ( ! post_type_supports( $post->post_type, 'revisions' ) || ! function_exists( '_wp_put_post_revision' ) ) {
			return 0;
		}
		$latest = wp_get_post_revisions(
			$post->ID,
			array(
				'numberposts'   => 3,
				'check_enabled' => false,
			)
		);
		foreach ( $latest as $revision ) {
			if ( wp_is_post_autosave( $revision ) ) {
				continue;
			}
			if ( $revision->post_content === $post->post_content ) {
				WPBun_AI_Builder_History_Memory::now()->holding[ (int) $revision->ID ] = true;

				return (int) $revision->ID;
			}
			break;
		}
		$id = _wp_put_post_revision( $post->ID );
		if ( is_wp_error( $id ) || ! $id ) {
			return 0;
		}
		WPBun_AI_Builder_History_Memory::now()->holding[ (int) $id ] = true;

		return (int) $id;
	}

	/**
	 * Pin the revisions these versions point at, and no other.
	 *
	 * @param array[] $versions The versions that are kept.
	 */
	public static function pin( array $versions ): void {
		$pins = array();
		foreach ( $versions as $version ) {
			foreach ( $version['things'] as $pair ) {
				foreach ( array( 'before', 'after' ) as $side ) {
					if ( ! empty( $pair[ $side ]['rev'] ) ) {
						$pins[ (int) $pair[ $side ]['rev'] ] = true;
					}
				}
			}
		}
		update_option( self::OPTION, array_keys( $pins ), false );
	}

	/**
	 * Pin nothing any more.
	 */
	public static function forget(): void {
		delete_option( self::OPTION );
	}
}
