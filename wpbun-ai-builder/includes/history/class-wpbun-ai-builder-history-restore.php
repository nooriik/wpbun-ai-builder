<?php
/**
 * Going back to a version: what a restore would do (the plan), whether the user may, and carrying it out.
 *
 * A restore puts the site back to how it was right after a version, as far as the history of one page goes. It is
 * itself a new version, so it can be taken back the same way.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Restores a version.
 */
final class WPBun_AI_Builder_History_Restore {

	/**
	 * Whether the current user may put one side of a thing back.
	 *
	 * @param string $key    The thing.
	 * @param string $aspect `content` or `status`.
	 * @param array  $want   The state it should get.
	 */
	public static function may( string $key, string $aspect, array $want ): bool {
		list( $kind, $name ) = WPBun_AI_Builder_History_State::parts( $key );
		if ( 'part' === $kind ) {
			return current_user_can( 'edit_theme_options' );
		}
		if ( 'seo' === $kind ) {
			return current_user_can( 'edit_post', (int) $name );
		}
		if ( 'option' === $kind ) {
			return current_user_can( in_array( $name, array( WPBun_AI_Builder_Options::SEO, 'blogname', 'blogdescription', 'show_on_front', 'page_on_front', 'page_for_posts', 'posts_per_page', WPBun_AI_Builder_Options::TYPES, WPBun_AI_Builder_Options::DYNAMIC ), true ) ? 'manage_options' : 'edit_theme_options' );
		}
		$post = get_post( (int) $name );
		if ( ! $post instanceof WP_Post ) {
			return true;
		}
		if ( in_array( $post->post_type, WPBun_AI_Builder_History_State::SITE_TYPES, true ) ) {
			return current_user_can( 'edit_theme_options' );
		}
		if ( 'status' === $aspect ) {
			if ( ! empty( $want['gone'] ) ) {
				return current_user_can( 'delete_post', $post->ID );
			}
			if ( 'publish' === ( $want['status'] ?? '' ) ) {
				return current_user_can( 'publish_post', $post->ID );
			}
		}

		return current_user_can( 'edit_post', $post->ID );
	}

	/**
	 * The sides of things that the versions after one changed, as far as the history of one page goes.
	 *
	 * @param array $version The version to go back to.
	 * @param int   $post    The page the history is shown for.
	 * @return array key => aspect => true.
	 */
	private static function sides( array $version, int $post ): array {
		$sides = array();
		foreach ( WPBun_AI_Builder_History_Store::all() as $later ) {
			if ( $later['seq'] <= $version['seq'] ) {
				break;
			}
			foreach ( $later['things'] as $key => $pair ) {
				foreach ( WPBun_AI_Builder_History_Listing::scope( $key, $pair, $post ) as $aspect ) {
					if ( WPBun_AI_Builder_History_State::differs( $pair['before'], $pair['after'], $aspect ) ) {
						$sides[ $key ][ $aspect ] = true;
					}
				}
			}
		}

		return $sides;
	}

	/**
	 * What a restore of a version from one page would do: every side of every thing that later versions changed and
	 * that is not already as it was right after that version. It only reads.
	 *
	 * @param array $version The version to go back to.
	 * @param int   $post    The page the history is shown for.
	 * @return array[]|WP_Error Each: `key`, `aspect`, `want` (the state to put back), `now`.
	 */
	public static function plan( array $version, int $post ) {
		$plan = array();
		foreach ( self::sides( $version, $post ) as $key => $aspects ) {
			$want = WPBun_AI_Builder_History_Store::state_after( $key, (int) $version['seq'] );
			if ( null === $want ) {
				continue;
			}
			$now = WPBun_AI_Builder_History_State::state( $key, false );
			// Whether it exists comes first: a page is taken out of the bin before its content is put back.
			foreach ( array( 'status', 'content' ) as $aspect ) {
				if ( ! isset( $aspects[ $aspect ] ) || ! WPBun_AI_Builder_History_State::differs( $want, $now, $aspect ) ) {
					continue;
				}
				if ( ! self::may( $key, $aspect, $want ) ) {
					return new WP_Error( 'wpbun_forbidden', __( 'Your WordPress account is not allowed to restore this version. It changes things only an administrator may change. Ask an administrator of this site.', 'wpbun-ai-builder' ), array( 'status' => 403 ) );
				}
				if ( WPBun_AI_Builder_History_State::lost( $key, $aspect, $want ) ) {
					return new WP_Error(
						'wpbun_version_incomplete',
						/* translators: %s: "Home", "the menu". */
						sprintf( __( 'This version cannot be restored. WordPress no longer has the saved copy of %s from then, because its revisions were deleted. Pick a newer version.', 'wpbun-ai-builder' ), WPBun_AI_Builder_History_Labels::label( $key, $want ) ),
						array( 'status' => 409 )
					);
				}
				$plan[] = array(
					'key'    => $key,
					'aspect' => $aspect,
					'want'   => $want,
					'now'    => $now,
				);
			}
		}

		return $plan;
	}

	/**
	 * Carry out a plan and say what it changed.
	 *
	 * @param array[] $plan The steps.
	 * @return array `things` (key => before, after), `changes` (plain sentences).
	 */
	private static function carry_out( array $plan ): array {
		$before = array();
		foreach ( $plan as $step ) {
			if ( ! isset( $before[ $step['key'] ] ) ) {
				$before[ $step['key'] ] = WPBun_AI_Builder_History_State::state( $step['key'] );
			}
		}
		$changes = array();
		foreach ( $plan as $step ) {
			$changes[] = WPBun_AI_Builder_History_Apply::apply( $step );
		}
		$things = array();
		foreach ( $before as $key => $state ) {
			$things[ $key ] = array(
				'before' => $state,
				'after'  => WPBun_AI_Builder_History_State::state( $key ),
			);
		}

		return array(
			'things'  => $things,
			'changes' => array_values( array_unique( array_filter( $changes, 'strlen' ) ) ),
		);
	}

	/**
	 * The versions made after one that the history of a page shows, newest first.
	 *
	 * @param array $version The version to go back to.
	 * @param int   $post    The page.
	 * @return array[]
	 */
	private static function passed( array $version, int $post ): array {
		$passed = array();
		foreach ( WPBun_AI_Builder_History_Store::all() as $later ) {
			if ( $later['seq'] <= $version['seq'] ) {
				break;
			}
			if ( WPBun_AI_Builder_History_Listing::visible( $later, $post ) ) {
				$passed[] = $later;
			}
		}

		return $passed;
	}

	/**
	 * The versions gone back over count as taken back; one that had itself taken others back gives them effect again.
	 *
	 * @param array[] $passed The versions gone back over.
	 * @return string[] The ids of the versions that now count as taken back.
	 */
	private static function take_back( array $passed ): array {
		$undid = array();
		$again = array();
		foreach ( $passed as $later ) {
			if ( empty( $later['undone'] ) && 'outside' !== ( $later['kind'] ?? '' ) ) {
				$undid[] = (string) $later['id'];
			}
			$again = array_merge( $again, array_map( 'strval', (array) ( $later['undid'] ?? array() ) ) );
		}
		$again = array_values( array_diff( $again, $undid ) );
		WPBun_AI_Builder_History_Undo::mark( $undid, true );
		WPBun_AI_Builder_History_Undo::mark( $again, false );

		return $undid;
	}

	/**
	 * Put the site back to how it was right after a version, as far as the history of one page goes: that page,
	 * the header, the footer, the menu, colours, site details, and which pages exist and are live. The restore is a
	 * new version, so it can be taken back the same way.
	 *
	 * @param string $id   The version.
	 * @param int    $post The page whose history this is.
	 * @return array|WP_Error `version` (the new version's id), `changes`, `notice`.
	 */
	public static function restore( string $id, int $post ) {
		$version = WPBun_AI_Builder_History_Store::find( $id );
		if ( null === $version ) {
			return new WP_Error(
				'wpbun_version_not_found',
				/* translators: %d: how many versions are kept. */
				sprintf( __( 'That version is no longer in the history. The history keeps the last %d changes. The page\'s own revisions in the editor still have earlier versions.', 'wpbun-ai-builder' ), WPBun_AI_Builder_History_Store::keep() ),
				array( 'status' => 404 )
			);
		}
		// Whether the user may do this at all, before anything is written (audit 1: a refused restore used to leave
		// an "outside" version and new revisions behind). plan() only reads.
		$plan = self::plan( $version, $post );
		if ( is_wp_error( $plan ) ) {
			return $plan;
		}
		// What was changed outside this screen becomes a version first: it is then part of what is put back, and it
		// can be restored itself. Recording it may prune the version being restored when it is the oldest one kept
		// (audit 1: that was a fatal error); its copy read above is still the version to go back to.
		$outside = WPBun_AI_Builder_History_Recorder::record_outside( WPBun_AI_Builder_History_Listing::drift( $post, true ) );
		if ( array() !== $outside ) {
			$plan = self::plan( WPBun_AI_Builder_History_Store::find( $id ) ?? $version, $post );
			if ( is_wp_error( $plan ) ) {
				return $plan;
			}
		}
		if ( array() === $plan ) {
			return new WP_Error( 'wpbun_nothing_to_restore', __( 'Your site already is as it was in this version, so nothing was changed.', 'wpbun-ai-builder' ), array( 'status' => 409 ) );
		}
		$passed = self::passed( $version, $post );
		$done   = self::carry_out( $plan );
		$undid  = self::take_back( $passed );

		$new = WPBun_AI_Builder_History_Recorder::record(
			array(
				'by'      => 'you',
				'kind'    => 'restore',
				'origin'  => $post,
				/* translators: %s: date and time, "12 Nov, 14:05". */
				'summary' => sprintf( __( 'Restored the version from %s', 'wpbun-ai-builder' ), wp_date( 'j M, H:i', (int) $version['at'] ) ),
				'changes' => $done['changes'],
				'things'  => $done['things'],
				'undid'   => $undid,
			)
		);

		return array(
			'version' => $new,
			'changes' => $done['changes'],
			'notice'  => array() === $outside ? '' : sprintf(
				/* translators: %s: what was changed: "Home, the header". */
				__( 'Changes made outside this screen (%s) were replaced. They are kept in this list as "Edited outside this screen", so you can restore them.', 'wpbun-ai-builder' ),
				implode( ', ', $outside )
			),
		);
	}
}
