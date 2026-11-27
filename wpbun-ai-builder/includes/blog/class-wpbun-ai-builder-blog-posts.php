<?php
/**
 * Blog posts read and written: a post as a row of a list and in full, its stamp (what an edit checks so it does not
 * write over a change made since it was read), the accounts that may write, and the writing of a post from what
 * WPBun_AI_Builder_Blog_Input checked.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Posts.
 */
final class WPBun_AI_Builder_Blog_Posts {

	/**
	 * A post of the blog by its id or its address (slug).
	 *
	 * @param mixed $post The id or the slug.
	 * @return WP_Post|WP_Error
	 */
	public static function find( $post ) {
		$post  = trim( (string) $post );
		$found = 1 === preg_match( '/^\d{1,12}$/', $post ) ? get_post( (int) $post ) : null;
		if ( ! $found instanceof WP_Post && '' !== $post ) {
			$list  = get_posts( array( 'post_type' => 'post', 'name' => sanitize_title( $post ), 'post_status' => 'any', 'numberposts' => 1 ) );
			$found = $list[0] ?? null;
		}
		if ( ! $found instanceof WP_Post || 'post' !== $found->post_type ) {
			return new WP_Error( 'wpbun_post_not_found', 'There is no blog post "' . substr( $post, 0, 80 ) . '". list_posts gives them (pages are get_page).' );
		}
		if ( ! current_user_can( 'edit_post', $found->ID ) ) {
			return new WP_Error( 'wpbun_forbidden', 'This WordPress account may not change "' . $found->post_title . '".' );
		}

		return $found;
	}

	/**
	 * A post as a row of a list.
	 *
	 * @param WP_Post $post The post.
	 */
	public static function row( WP_Post $post ): array {
		$extra = (array) WPBun_AI_Builder_Blog_Extra::read( (int) $post->ID );
		$names = static function ( array $ids ): array {
			$out = array();
			foreach ( $ids as $id ) {
				$term = get_term( (int) $id );
				if ( $term instanceof WP_Term ) {
					$out[] = (string) $term->name;
				}
			}

			return $out;
		};
		$link  = get_permalink( $post );
		$user  = get_userdata( (int) $post->post_author );

		return array(
			'id'         => (int) $post->ID,
			'title'      => (string) $post->post_title,
			'status'     => 'trash' === $post->post_status ? 'trash' : (string) $post->post_status,
			'date'       => (string) $post->post_date,
			'slug'       => (string) $post->post_name,
			'address'    => is_string( $link ) ? $link : '',
			'author'     => array( 'id' => (int) $post->post_author, 'name' => $user ? (string) $user->display_name : '' ),
			'categories' => $names( (array) ( $extra['categories'] ?? array() ) ),
			'tags'       => $names( (array) ( $extra['tags'] ?? array() ) ),
			'image'      => (int) ( $extra['image'] ?? 0 ),
			'sticky'     => ! empty( $extra['sticky'] ),
			'excerpt'    => (string) $post->post_excerpt,
			'comments'   => (int) ( $post->comment_count ?? 0 ),
		);
	}

	/**
	 * A post in full: the row, its words as parts, its SEO fields and its stamp.
	 *
	 * @param WP_Post $post The post.
	 */
	public static function full( WP_Post $post ): array {
		$extra = (array) WPBun_AI_Builder_Blog_Extra::read( (int) $post->ID );

		return self::row( $post ) + array(
			'body'        => WPBun_AI_Builder_Blog_Body::read( (string) $post->post_content ),
			'category_ids' => (array) ( $extra['categories'] ?? array() ),
			'tag_ids'     => (array) ( $extra['tags'] ?? array() ),
			'open'        => 'open' === ( $extra['comments'] ?? 'open' ),
			'seo'         => WPBun_AI_Builder_Seo_Fields::fields( (int) $post->ID ),
			'edit'        => (string) get_edit_post_link( $post->ID, 'raw' ),
			'stamp'       => self::stamp( $post ),
		);
	}

	/**
	 * What a post is now, in 12 characters: it changes with its title, words, status and extras. update_post with
	 * `stamp` refuses when the post changed since it was read.
	 *
	 * @param WP_Post $post The post.
	 */
	public static function stamp( WP_Post $post ): string {
		return substr( md5( $post->post_title . "\n" . $post->post_status . "\n" . md5( (string) $post->post_content ) . "\n" . (string) wp_json_encode( WPBun_AI_Builder_Blog_Extra::read( (int) $post->ID ) ) ), 0, 12 );
	}

	/**
	 * The accounts that may write posts, for the author field.
	 *
	 * @return array[] id, name.
	 */
	public static function authors(): array {
		$out = array();
		foreach ( get_users( array( 'capability' => array( 'edit_posts' ), 'number' => 50, 'fields' => array( 'ID', 'display_name' ) ) ) as $user ) {
			$out[] = array( 'id' => (int) $user->ID, 'name' => (string) $user->display_name );
		}

		return $out;
	}

	/**
	 * Write a post: a new one when $id is 0. The input is clean.
	 *
	 * @param int   $id    The post, or 0.
	 * @param array $clean What WPBun_AI_Builder_Blog_Input::clean() gave.
	 * @return array|WP_Error `id`, and `made`: the history things of the categories and tags it made.
	 */
	public static function write( int $id, array $clean ) {
		$made  = array();
		$extra = $clean['extra'];
		foreach ( array( 'categories' => 'category', 'tags' => 'post_tag' ) as $field => $taxonomy ) {
			if ( ! isset( $extra[ $field ] ) ) {
				continue;
			}
			foreach ( $extra[ $field ] as $n => $term ) {
				if ( is_string( $term ) ) {
					$new = wp_insert_term( substr( $term, 4 ), $taxonomy );
					if ( is_wp_error( $new ) ) {
						return $new;
					}
					$extra[ $field ][ $n ] = (int) $new['term_id'];
					$made[]                = 'term:' . (int) $new['term_id'];
				}
			}
		}
		$post = array_filter(
			array(
				'post_title'   => $clean['post']['title'] ?? null,
				'post_content' => $clean['post']['content'] ?? null,
				'post_status'  => $clean['post']['status'] ?? null,
			),
			static fn( $value ) => null !== $value
		);
		// The date goes with the status: WordPress publishes a "future" post at once when its date is not ahead yet.
		if ( isset( $extra['date'] ) ) {
			$post += array(
				'post_date'     => $extra['date'],
				'post_date_gmt' => get_gmt_from_date( $extra['date'] ),
				'edit_date'     => true,
			);
			unset( $extra['date'] );
		}
		if ( 0 === $id ) {
			$id = wp_insert_post( wp_slash( array( 'post_type' => 'post' ) + $post + array( 'post_status' => 'draft' ) ), true );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			$id = (int) $id;
		} elseif ( array() !== $post ) {
			wp_update_post( wp_slash( array( 'ID' => $id ) + $post ) );
		}
		WPBun_AI_Builder_Blog_Extra::write( $id, $extra );

		return array( 'id' => $id, 'made' => $made );
	}
}
