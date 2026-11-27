<?php
/**
 * What create_post and update_post are sent, checked before anything is written: the title, the words (rows or
 * plain text), the status and date, the author (an existing account that may write posts), the categories and tags
 * (by id or name; a name that is not there yet is made when the post is written), the featured image, sticky and
 * comments. Nothing here writes, so a dry run gives the same refusals as the real call.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Post input.
 */
final class WPBun_AI_Builder_Blog_Input {

	/**
	 * The statuses a post may get.
	 */
	const STATUSES = array( 'draft', 'pending', 'publish', 'future', 'private' );

	/**
	 * At most this many categories and tags each.
	 */
	const TERMS = 10;

	/**
	 * Check what was sent.
	 *
	 * @param array        $in   The tool's arguments.
	 * @param WP_Post|null $post The post being changed, null for a new one.
	 * @return array|WP_Error `post` (title, content, status: what WordPress keeps as the post), `extra` (fields of
	 *                        WPBun_AI_Builder_Blog_Extra; categories and tags as ids or `new:<name>`), `warnings`.
	 */
	public static function clean( array $in, $post ) {
		$out = array( 'post' => array(), 'extra' => array(), 'warnings' => array() );
		if ( isset( $in['title'] ) ) {
			$title = trim( sanitize_text_field( (string) $in['title'] ) );
			if ( '' === $title || WPBun_AI_Builder_Text::length( $title ) > 200 ) {
				return new WP_Error( 'wpbun_bad_post', 'title is 1 to 200 characters.' );
			}
			$out['post']['title'] = $title;
		}
		if ( isset( $in['body'] ) || isset( $in['text'] ) ) {
			if ( isset( $in['body'], $in['text'] ) ) {
				return new WP_Error( 'wpbun_bad_post', 'Send the words as body (parts) or as text, not both.' );
			}
			$rows    = isset( $in['text'] ) ? WPBun_AI_Builder_Blog_Body::rows_from_text( (string) $in['text'] ) : (array) $in['body'];
			$content = WPBun_AI_Builder_Blog_Body::markup( $rows );
			if ( is_wp_error( $content ) ) {
				return $content;
			}
			$out['post']['content'] = $content;
		}
		foreach ( array( 'when', 'people', 'terms', 'rest' ) as $part ) {
			$done = call_user_func( array( __CLASS__, $part ), $in, $post, $out );
			if ( is_wp_error( $done ) ) {
				return $done;
			}
			$out = $done;
		}

		return $out;
	}

	/**
	 * The status and the date.
	 *
	 * @param array        $in   The arguments.
	 * @param WP_Post|null $post The post.
	 * @param array        $out  So far.
	 * @return array|WP_Error
	 */
	private static function when( array $in, $post, array $out ) {
		$status = isset( $in['status'] ) ? (string) $in['status'] : null;
		if ( null !== $status && ! in_array( $status, self::STATUSES, true ) ) {
			return new WP_Error( 'wpbun_bad_status', 'status is one of ' . implode( ', ', self::STATUSES ) . '.' );
		}
		$date = null;
		if ( isset( $in['date'] ) && '' !== trim( (string) $in['date'] ) ) {
			try {
				$date = new DateTimeImmutable( trim( (string) $in['date'] ), wp_timezone() );
			} catch ( Exception $e ) {
				return new WP_Error( 'wpbun_bad_date', 'date is a date and time like "2026-12-01 09:00" (the site\'s time zone).' );
			}
			$out['extra']['date'] = $date->format( 'Y-m-d H:i:s' );
		}
		$future = null !== $date && $date->getTimestamp() > time() + 60;
		if ( 'future' === $status && ! $future ) {
			return new WP_Error( 'wpbun_bad_date', 'A scheduled post (status future) needs a date in the future.' );
		}
		if ( 'publish' === $status && $future ) {
			$status              = 'future';
			$out['warnings'][] = 'The date is in the future, so the post is scheduled for ' . $out['extra']['date'] . ' (status future), not live now.';
		}
		if ( in_array( $status, array( 'publish', 'future', 'private' ), true ) && ! current_user_can( 'publish_posts' ) ) {
			return new WP_Error( 'wpbun_forbidden', 'This WordPress account may not publish posts. Use draft or pending (waiting for review).' );
		}
		if ( null !== $status ) {
			$out['post']['status'] = $status;
		}

		return $out;
	}

	/**
	 * The author.
	 *
	 * @param array        $in   The arguments.
	 * @param WP_Post|null $post The post.
	 * @param array        $out  So far.
	 * @return array|WP_Error
	 */
	private static function people( array $in, $post, array $out ) {
		if ( ! isset( $in['author'] ) ) {
			return $out;
		}
		$who  = trim( (string) $in['author'] );
		$user = 1 === preg_match( '/^\d{1,12}$/', $who ) ? get_user_by( 'id', (int) $who ) : ( get_user_by( 'login', $who ) ?: get_user_by( 'email', $who ) );
		if ( ! $user || ! user_can( $user, 'edit_posts' ) ) {
			return new WP_Error( 'wpbun_no_author', 'author "' . substr( $who, 0, 60 ) . '" is not an account of this site that may write posts. list_posts gives the authors. Accounts are made by the owner in WordPress.' );
		}
		if ( (int) $user->ID !== get_current_user_id() && ! current_user_can( 'edit_others_posts' ) ) {
			return new WP_Error( 'wpbun_forbidden', 'This WordPress account may not give a post another author.' );
		}
		$out['extra']['author'] = (int) $user->ID;

		return $out;
	}

	/**
	 * The categories and tags: an id, a slug or a name each; a name that is not there yet is made.
	 *
	 * @param array        $in   The arguments.
	 * @param WP_Post|null $post The post.
	 * @param array        $out  So far.
	 * @return array|WP_Error
	 */
	private static function terms( array $in, $post, array $out ) {
		foreach ( array( 'categories' => 'category', 'tags' => 'post_tag' ) as $field => $taxonomy ) {
			if ( ! isset( $in[ $field ] ) ) {
				continue;
			}
			$list = array();
			foreach ( array_slice( (array) $in[ $field ], 0, self::TERMS ) as $name ) {
				$name = trim( sanitize_text_field( (string) $name ) );
				if ( '' === $name ) {
					continue;
				}
				$term   = WPBun_AI_Builder_Seo_Terms::find( $taxonomy, $name );
				$list[] = $term instanceof WP_Term ? (int) $term->term_id : 'new:' . substr( $name, 0, 100 );
			}
			if ( array() !== array_filter( $list, 'is_string' ) && ! current_user_can( 'manage_categories' ) ) {
				return new WP_Error( 'wpbun_forbidden', 'This WordPress account may not make categories or tags; use ones that exist.' );
			}
			$out['extra'][ $field ] = array_values( array_unique( $list ) );
		}

		return $out;
	}

	/**
	 * The excerpt, the address, the featured image, sticky and comments.
	 *
	 * @param array        $in   The arguments.
	 * @param WP_Post|null $post The post.
	 * @param array        $out  So far.
	 * @return array|WP_Error
	 */
	private static function rest( array $in, $post, array $out ) {
		if ( isset( $in['excerpt'] ) ) {
			$out['extra']['excerpt'] = trim( sanitize_text_field( substr( (string) $in['excerpt'], 0, 400 ) ) );
		}
		if ( isset( $in['slug'] ) ) {
			$slug = sanitize_title( (string) $in['slug'] );
			if ( '' === $slug ) {
				return new WP_Error( 'wpbun_bad_slug', 'slug is the post\'s address: letters, numbers and hyphens.' );
			}
			$out['extra']['slug'] = $slug;
		}
		if ( isset( $in['image'] ) ) {
			$image = (int) $in['image'];
			if ( $image > 0 && ! wp_attachment_is_image( $image ) ) {
				return new WP_Error( 'wpbun_no_picture', 'image ' . $image . ' is not a picture of the media library. list_media gives the ids, upload_image adds one; 0 removes the featured image.' );
			}
			$out['extra']['image'] = $image;
		}
		if ( isset( $in['sticky'] ) ) {
			$out['extra']['sticky'] = true === $in['sticky'];
		}
		if ( isset( $in['comments'] ) ) {
			$out['extra']['comments'] = 'closed' === $in['comments'] ? 'closed' : 'open';
		}

		return $out;
	}
}
