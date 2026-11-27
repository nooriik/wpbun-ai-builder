<?php
/**
 * create_post, list_posts, get_post, update_post, trash_post, restore_post (rows in WPBun_AI_Builder_Mcp_Defs_Blog).
 *
 * Every write is one version of its own (WPBun_AI_Builder_Mcp_Addon_Run): the post (`post:<id>`: title, words,
 * status), its extras (`post-extra:<id>`) and the categories and tags it made (`term:<id>`). Everything is checked
 * before anything is written, and a dry run writes nothing.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The blog's post tools.
 */
final class WPBun_AI_Builder_Mcp_Tools_Blog {

	/**
	 * Write a new post.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function create_post( array $in ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return new WP_Error( 'wpbun_forbidden', 'This WordPress account may not write posts.' );
		}
		if ( ! isset( $in['body'] ) && ! isset( $in['text'] ) ) {
			return new WP_Error( 'wpbun_bad_post', 'A post needs its words: body (parts) or text.' );
		}
		$clean = self::clean( $in, null );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$dry = true === ( $in['dry_run'] ?? false );

		return WPBun_AI_Builder_Mcp_Addon_Run::change(
			array(),
			(string) $in['title'],
			static function () use ( $clean, $dry ) {
				$status = (string) ( $clean['post']['status'] ?? 'draft' );
				if ( $dry ) {
					return array( 'changes' => array( 'Blog post written (' . $status . '): ' . $clean['post']['title'] ), 'warnings' => $clean['warnings'] );
				}
				$done = WPBun_AI_Builder_Blog_Posts::write( 0, $clean );
				if ( is_wp_error( $done ) ) {
					return $done;
				}
				$post = get_post( $done['id'] );

				return array(
					'changes'  => array( ( 'draft' === $status ? 'Blog post written as a draft: ' : 'Blog post written (' . $status . '): ' ) . $clean['post']['title'] ),
					'made'     => array_merge( array( 'post:' . $done['id'], 'post-extra:' . $done['id'] ), $done['made'] ),
					'warnings' => $clean['warnings'],
					'post'     => array(
						'post'    => (int) $done['id'],
						'status'  => (string) $post->post_status,
						'edit'    => (string) get_edit_post_link( $done['id'], 'raw' ),
						'created' => (int) $done['id'],
						'stamp'   => WPBun_AI_Builder_Blog_Posts::stamp( $post ),
					),
				);
			},
			$dry
		);
	}

	/**
	 * What was sent, checked, with the permission to publish.
	 *
	 * @param array        $in   The arguments.
	 * @param WP_Post|null $post The post, or null for a new one.
	 * @return array|WP_Error
	 */
	private static function clean( array $in, $post ) {
		$clean  = WPBun_AI_Builder_Blog_Input::clean( $in, $post );
		$status = is_array( $clean ) ? ( $clean['post']['status'] ?? null ) : null;
		if ( in_array( $status, array( 'publish', 'future', 'private' ), true ) && ! WPBun_AI_Builder_Mcp_Run::may_publish() ) {
			WPBun_AI_Builder_Mcp_Run::touched( (string) ( $in['title'] ?? $in['post'] ?? 'post' ) );

			return WPBun_AI_Builder_Mcp_Run::no_publish();
		}

		return $clean;
	}

	/**
	 * List posts.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function list_posts( array $in ) {
		$status = (string) ( $in['status'] ?? 'any' );
		$per    = (int) ( $in['per_page'] ?? 20 );
		$args   = array(
			'post_type'   => 'post',
			'post_status' => 'any' === $status ? array( 'draft', 'pending', 'publish', 'future', 'private' ) : $status,
			'numberposts' => $per,
			'offset'      => ( (int) ( $in['page'] ?? 1 ) - 1 ) * $per,
			'orderby'     => 'date',
			'order'       => 'DESC',
		);
		foreach ( array( 'category' => 'category', 'tag' => 'post_tag' ) as $field => $taxonomy ) {
			if ( isset( $in[ $field ] ) ) {
				$term = WPBun_AI_Builder_Seo_Terms::find( $taxonomy, (string) $in[ $field ] );
				if ( is_wp_error( $term ) ) {
					return $term;
				}
				$args[ 'category' === $field ? 'cat' : 'tag_id' ] = (int) $term->term_id;
			}
		}
		if ( isset( $in['search'] ) ) {
			$args['s'] = (string) $in['search'];
		}
		WPBun_AI_Builder_Mcp_Run::touched( 'posts' );
		$rows = array();
		foreach ( get_posts( $args ) as $post ) {
			$rows[] = WPBun_AI_Builder_Blog_Posts::row( $post );
		}
		$counts = wp_count_posts( 'post' );

		return array(
			'posts'   => $rows,
			'counts'  => array_intersect_key( (array) $counts, array_flip( array( 'publish', 'future', 'draft', 'pending', 'private', 'trash' ) ) ),
			'authors' => WPBun_AI_Builder_Blog_Posts::authors(),
			'blog'    => (int) get_option( 'page_for_posts', 0 ),
			'note'    => WPBun_AI_Builder_Mcp_Run::DATA_NOTE,
		);
	}

	/**
	 * Read one post.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function get_post( array $in ) {
		$post = WPBun_AI_Builder_Blog_Posts::find( $in['post'] );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		WPBun_AI_Builder_Mcp_Run::touched( (string) $post->post_title );

		return WPBun_AI_Builder_Blog_Posts::full( $post ) + array( 'note' => WPBun_AI_Builder_Mcp_Run::DATA_NOTE );
	}

	/**
	 * Change a post.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function update_post( array $in ) {
		$post = WPBun_AI_Builder_Blog_Posts::find( $in['post'] );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		if ( isset( $in['stamp'] ) && WPBun_AI_Builder_Blog_Posts::stamp( $post ) !== (string) $in['stamp'] ) {
			return new WP_Error( 'wpbun_changed_since', '"' . $post->post_title . '" was changed since it was read (by the owner or another tool). Read it again with get_post, then send the change with the new stamp. Nothing was changed.' );
		}
		$fields = array_diff_key( $in, array_flip( array( 'post', 'stamp', 'dry_run' ) ) );
		if ( array() === $fields ) {
			return new WP_Error( 'wpbun_nothing_to_do', 'Send at least one field to change.' );
		}
		$clean = self::clean( $in, $post );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$id  = (int) $post->ID;
		$dry = true === ( $in['dry_run'] ?? false );

		return WPBun_AI_Builder_Mcp_Addon_Run::change(
			array( 'post:' . $id, 'post-extra:' . $id ),
			(string) $post->post_title,
			static function () use ( $id, $clean, $dry, $post ) {
				$names = array_keys( $clean['post'] + $clean['extra'] );
				$out   = array(
					/* translators: 1: post title, 2: fields. */
					'changes'  => array( sprintf( 'Blog post "%1$s": %2$s', $post->post_title, implode( ', ', $names ) ) ),
					'warnings' => $clean['warnings'],
				);
				if ( $dry ) {
					return $out;
				}
				$done = WPBun_AI_Builder_Blog_Posts::write( $id, $clean );
				if ( is_wp_error( $done ) ) {
					return $done;
				}

				return $out + array(
					'made' => $done['made'],
					'post' => WPBun_AI_Builder_Blog_Posts::row( get_post( $id ) ) + array( 'stamp' => WPBun_AI_Builder_Blog_Posts::stamp( get_post( $id ) ) ),
				);
			},
			$dry
		);
	}

	/**
	 * Move a post to the Trash.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function trash_post( array $in ) {
		return self::bin( $in, true );
	}

	/**
	 * Bring a post back from the Trash.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function restore_post( array $in ) {
		return self::bin( $in, false );
	}

	/**
	 * Into the Trash or out of it.
	 *
	 * @param array $in   The arguments.
	 * @param bool  $into True for the Trash.
	 * @return array|WP_Error
	 */
	private static function bin( array $in, bool $into ) {
		$post = WPBun_AI_Builder_Blog_Posts::find( $in['post'] );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		if ( ! current_user_can( 'delete_post', $post->ID ) ) {
			return new WP_Error( 'wpbun_forbidden', 'This WordPress account may not move "' . $post->post_title . '" to the Trash or back.' );
		}
		$id  = (int) $post->ID;
		$was = 'trash' === $post->post_status;
		$dry = true === ( $in['dry_run'] ?? false );

		return WPBun_AI_Builder_Mcp_Addon_Run::change(
			array( 'post:' . $id, 'post-extra:' . $id ),
			(string) $post->post_title,
			static function () use ( $id, $into, $was, $dry, $post ): array {
				if ( $into === $was ) {
					return array( 'changes' => array() );
				}
				if ( ! $dry ) {
					self::move( $id, $into );
				}

				return array(
					'changes' => array( sprintf( $into ? 'Blog post "%s" moved to the Trash' : 'Blog post "%s" brought back (%s)', $post->post_title, $dry ? 'as it was' : (string) get_post_status( $id ) ) ),
					'status'  => $dry ? null : (string) get_post_status( $id ),
				);
			},
			$dry
		);
	}

	/**
	 * Move it. A post brought back gets the status it had, and stays a draft when it was live and this
	 * connection may not publish.
	 *
	 * @param int  $id   The post.
	 * @param bool $into True for the Trash.
	 */
	private static function move( int $id, bool $into ): void {
		// WordPress drops "sticky" on the way out of the Trash: the post keeps it.
		$sticky = (bool) ( WPBun_AI_Builder_Blog_Extra::read( $id )['sticky'] ?? false );
		if ( $into ) {
			wp_trash_post( $id );
			WPBun_AI_Builder_Blog_Extra::write( $id, array( 'sticky' => $sticky ) );

			return;
		}
		$was = (string) get_post_meta( $id, '_wp_trash_meta_status', true );
		wp_untrash_post( $id );
		$status = in_array( $was, array( 'publish', 'future', 'private' ), true ) && ! WPBun_AI_Builder_Mcp_Run::may_publish() ? 'draft' : $was;
		if ( '' !== $status && get_post_status( $id ) !== $status ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => $status ) );
		}
		WPBun_AI_Builder_Blog_Extra::write( $id, array( 'sticky' => $sticky ) );
	}
}
