<?php
/**
 * Where the versions of "Edit with AI" are kept.
 *
 * The versions are posts of a private post type (POST_TYPE), one each, with the record in one post meta (META). Not
 * an option: an option is read and written whole, and this list holds up to KEEP entries with their states.
 *
 * One rule: the newest KEEP versions stay, whoever made them (the owner in Edit with AI or a connected app), and
 * the oldest goes when a new one is recorded. The pages' own WordPress revisions stay. A version is small: the
 * content of a page or post is not copied, its state points at a WordPress revision (WPBun_AI_Builder_History_Pins);
 * only what has no revision (the header or footer while it is the theme's file, options, SEO fields, a post's
 * extras, a term, a comment's status) is kept in the state itself.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The stored versions.
 */
final class WPBun_AI_Builder_History_Store {

	const POST_TYPE = WPBun_AI_Builder_Options::POSTS_VERSION;

	const META = '_wpbun_ai_version';

	/**
	 * Versions kept, all together: a build of many tool calls stays undoable from its first call, and the owner's
	 * own edits count the same. Not a setting.
	 */
	const KEEP = 100;

	/**
	 * Versions kept.
	 */
	public static function keep(): int {
		return self::KEEP;
	}

	/**
	 * The post type versions are stored as. Nobody sees it: no screen, no address, no REST route, no export.
	 */
	public static function register(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array( 'name' => __( 'Edit with AI versions', 'wpbun-ai-builder' ) ),
				'public'              => false,
				'show_ui'             => false,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'publicly_queryable'  => false,
				'can_export'          => false,
				'rewrite'             => false,
				'query_var'           => false,
				'supports'            => array( 'title', 'author' ),
			)
		);
	}

	/**
	 * Every kept version, newest first. Each is its record with `seq`, the number that orders them.
	 *
	 * @return array[]
	 */
	public static function all(): array {
		$memory = WPBun_AI_Builder_History_Memory::now();
		if ( null === $memory->versions ) {
			$memory->versions = self::read( self::keep() + 20 );
		}

		return $memory->versions;
	}

	/**
	 * The newest stored versions, read from the database.
	 *
	 * @param int $most How many at most.
	 * @return array[]
	 */
	private static function read( int $most ): array {
		$posts = get_posts(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => 'publish',
				'numberposts' => $most,
				'orderby'     => 'ID',
				'order'       => 'DESC',
			)
		);
		$out   = array();
		foreach ( $posts as $post ) {
			$data = get_post_meta( $post->ID, self::META, true );
			if ( is_array( $data ) && isset( $data['id'] ) ) {
				$data['seq']    = (int) $post->ID;
				$data['things'] = is_array( $data['things'] ?? null ) ? $data['things'] : array();
				$out[]          = $data;
			}
		}

		return $out;
	}

	/**
	 * Which versions stay and which go: the newest keep() stay, whoever made them.
	 *
	 * @param array[] $all Versions, newest first.
	 * @return array[] `kept`, `old`.
	 */
	public static function split( array $all ): array {
		$all = array_values( $all );

		return array(
			'kept' => array_slice( $all, 0, self::keep() ),
			'old'  => array_slice( $all, self::keep() ),
		);
	}

	/**
	 * One version by its id.
	 *
	 * @param string $id The id.
	 * @return array|null
	 */
	public static function find( string $id ) {
		foreach ( self::all() as $version ) {
			if ( $version['id'] === $id ) {
				return $version;
			}
		}

		return null;
	}

	/**
	 * Store a new version, and let the oldest go when there are more than keep().
	 *
	 * @param array $data The record: `id`, `summary`, `things` and the rest.
	 * @return bool False when WordPress did not store it.
	 */
	public static function add( array $data ): bool {
		$post = wp_insert_post(
			wp_slash(
				array(
					'post_type'   => self::POST_TYPE,
					'post_status' => 'publish',
					'post_title'  => $data['summary'],
					'post_name'   => $data['id'],
				)
			),
			true
		);
		if ( is_wp_error( $post ) || ! $post ) {
			return false;
		}
		update_post_meta( (int) $post, self::META, wp_slash( $data ) );
		WPBun_AI_Builder_History_Memory::now()->versions = null;
		self::prune();

		return true;
	}

	/**
	 * Change fields of a stored version.
	 *
	 * @param array $version The version (with `seq`).
	 * @param array $fields  The fields to set.
	 */
	public static function update( array $version, array $fields ): void {
		$data = array_merge( $version, $fields );
		unset( $data['seq'] );
		update_post_meta( (int) $version['seq'], self::META, wp_slash( $data ) );
		WPBun_AI_Builder_History_Memory::now()->versions = null;
	}

	/**
	 * Delete the versions that are not kept any more (split()), and pin the revisions the kept ones point at.
	 */
	public static function prune(): void {
		$parts = self::split( self::all() );
		foreach ( $parts['old'] as $old ) {
			wp_delete_post( (int) $old['seq'], true );
		}
		WPBun_AI_Builder_History_Pins::pin( $parts['kept'] );
		WPBun_AI_Builder_History_Memory::now()->versions = null;
	}

	/**
	 * What the newest version that touched a thing left it as.
	 *
	 * @param string $key The thing.
	 * @return array|null
	 */
	public static function last_after( string $key ) {
		foreach ( self::all() as $version ) {
			if ( isset( $version['things'][ $key ] ) ) {
				return $version['things'][ $key ]['after'];
			}
		}

		return null;
	}

	/**
	 * The state of a thing right after a version: what the newest version up to it left, or else what the first
	 * later version found.
	 *
	 * @param string $key The thing.
	 * @param int    $seq The version's number.
	 * @return array|null
	 */
	public static function state_after( string $key, int $seq ) {
		$found = null;
		foreach ( self::all() as $version ) {
			if ( ! isset( $version['things'][ $key ] ) ) {
				continue;
			}
			if ( $version['seq'] <= $seq ) {
				return $version['things'][ $key ]['after'];
			}
			$found = $version['things'][ $key ]['before'];
		}

		return $found;
	}

	/**
	 * How many versions are stored now (the Settings screen).
	 */
	public static function count(): int {
		return count( get_posts( array( 'post_type' => self::POST_TYPE, 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) ) );
	}

	/**
	 * Delete every version that is not kept (split()) at once, however many there are, and pin again (the Settings
	 * screen, after the number to keep was lowered). The pages' own revisions stay.
	 *
	 * @return int How many versions were deleted.
	 */
	public static function trim(): int {
		$old = self::split( self::read( 10000 ) )['old'];
		foreach ( $old as $version ) {
			wp_delete_post( (int) $version['seq'], true );
		}
		WPBun_AI_Builder_History_Memory::now()->versions = null;
		self::prune();

		return count( $old );
	}

	/**
	 * Delete every version and the pins. For uninstall, and "Clear history" on the Settings screen.
	 */
	public static function forget(): void {
		foreach ( get_posts( array( 'post_type' => self::POST_TYPE, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
			wp_delete_post( (int) $id, true );
		}
		WPBun_AI_Builder_History_Pins::forget();
		WPBun_AI_Builder_History_Memory::now()->versions = null;
	}
}
