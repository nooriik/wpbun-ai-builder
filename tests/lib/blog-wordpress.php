<?php
/**
 * The blog in the WordPress in memory: accounts, the featured image, sticky posts, the posts of a term, comments and
 * dates. Loaded after fake-wordpress.php, mcp-wordpress.php and term-wordpress.php. fake_blog_reset() empties the
 * comments; fake_wp_reset() empties the rest (sticky posts are an option, the featured image post meta).
 *
 * @package WPBun_AI_Builder
 */

if ( ! class_exists( 'WP_Comment' ) ) {
	/** Test stub of WP_Comment. */
	class WP_Comment {
		public $comment_ID = 0;
		public $comment_post_ID = 0;
		public $comment_parent = 0;
		public $comment_author = '';
		public $comment_author_email = '';
		public $comment_author_url = '';
		public $comment_content = '';
		public $comment_date = '';
		public $comment_approved = '0';
		public $user_id = 0;

		public function __construct( array $data ) {
			foreach ( $data as $key => $value ) {
				$this->$key = $value;
			}
		}
	}
}

function fake_blog_reset(): void {
	$GLOBALS['fake_blog'] = array(
		'comments' => array(),
		'next'     => 1,
	);
}
fake_blog_reset();

function wp_timezone() {
	return new DateTimeZone( 'UTC' );
}

function get_gmt_from_date( $date, $format = 'Y-m-d H:i:s' ) {
	return gmdate( $format, strtotime( $date . ' UTC' ) );
}

/** Accounts: the admins of fake_mcp may write; any other id is a subscriber. */
function get_user_by( $field, $value ) {
	if ( 'id' === $field ) {
		$id = (int) $value;
	} elseif ( 'login' === $field && 1 === preg_match( '/^user(\d+)$/', (string) $value, $m ) ) {
		$id = (int) $m[1];
	} else {
		return false;
	}

	return $id > 0 && $id < 100 ? (object) array( 'ID' => $id, 'display_name' => 'User ' . $id, 'user_login' => 'user' . $id, 'user_email' => 'user' . $id . '@example.test' ) : false;
}

function get_users( $args = array() ) {
	$out = array();
	foreach ( $GLOBALS['fake_mcp']['admins'] as $id ) {
		$out[] = get_user_by( 'id', $id );
	}

	return $out;
}

function set_post_thumbnail( $post, $thumbnail ) {
	return update_post_meta( (int) ( is_object( $post ) ? $post->ID : $post ), '_thumbnail_id', (int) $thumbnail );
}

function delete_post_thumbnail( $post ) {
	return delete_post_meta( (int) ( is_object( $post ) ? $post->ID : $post ), '_thumbnail_id' );
}

function stick_post( $id ) {
	$sticky = (array) get_option( 'sticky_posts', array() );
	if ( ! in_array( (int) $id, $sticky, true ) ) {
		$sticky[] = (int) $id;
	}
	update_option( 'sticky_posts', $sticky );
}

function unstick_post( $id ) {
	update_option( 'sticky_posts', array_values( array_diff( (array) get_option( 'sticky_posts', array() ), array( (int) $id ) ) ) );
}

function get_objects_in_term( $term, $taxonomy ) {
	$out = array();
	foreach ( $GLOBALS['fake_terms']['links'] as $post => $ids ) {
		if ( in_array( (int) $term, $ids, true ) ) {
			$out[] = (int) $post;
		}
	}

	return $out;
}

function wp_remove_object_terms( $post, $terms, $taxonomy ) {
	$GLOBALS['fake_terms']['links'][ (int) $post ] = array_values( array_diff( $GLOBALS['fake_terms']['links'][ (int) $post ] ?? array(), array_map( 'intval', (array) $terms ) ) );

	return true;
}

// ---------------------------------------------------------------------- comments

function wp_insert_comment( $data ) {
	$data = wp_unslash( $data );
	$id   = $GLOBALS['fake_blog']['next']++;
	$GLOBALS['fake_blog']['comments'][ $id ] = new WP_Comment(
		array(
			'comment_ID'       => $id,
			'comment_date'     => gmdate( 'Y-m-d H:i:s' ),
			'comment_approved' => (string) ( $data['comment_approved'] ?? '0' ),
		) + array_intersect_key( $data, array_flip( array( 'comment_post_ID', 'comment_parent', 'comment_author', 'comment_author_email', 'comment_author_url', 'comment_content', 'user_id' ) ) )
	);

	return $id;
}

function get_comment( $id ) {
	$comment = $GLOBALS['fake_blog']['comments'][ (int) $id ] ?? null;

	return $comment ? clone $comment : null;
}

function get_comments( $args = array() ) {
	$want = array( 'hold' => '0', 'approve' => '1', 'spam' => 'spam', 'trash' => 'trash' )[ $args['status'] ?? 'all' ] ?? null;
	$out  = array();
	foreach ( array_reverse( $GLOBALS['fake_blog']['comments'] ) as $comment ) {
		if ( ( null === $want || $comment->comment_approved === $want ) && ( ! isset( $args['post_id'] ) || (int) $comment->comment_post_ID === (int) $args['post_id'] ) ) {
			$out[] = clone $comment;
		}
	}

	return array_slice( $out, (int) ( $args['offset'] ?? 0 ), (int) ( $args['number'] ?? 20 ) );
}

function wp_get_comment_status( $id ) {
	$comment = $GLOBALS['fake_blog']['comments'][ (int) $id ] ?? null;

	return $comment ? ( array( '1' => 'approved', '0' => 'unapproved' )[ $comment->comment_approved ] ?? $comment->comment_approved ) : false;
}

function wp_set_comment_status( $id, $status ) {
	$comment = $GLOBALS['fake_blog']['comments'][ (int) $id ] ?? null;
	if ( $comment ) {
		$comment->comment_approved = array( 'approve' => '1', 'hold' => '0', 'spam' => 'spam', 'trash' => 'trash' )[ $status ];
	}

	return (bool) $comment;
}

function wp_untrash_comment( $id ) {
	return wp_set_comment_status( $id, 'hold' );
}

function wp_unspam_comment( $id ) {
	return wp_set_comment_status( $id, 'hold' );
}

function wp_count_comments( $post = 0 ) {
	$count = array( 'moderated' => 0, 'approved' => 0, 'spam' => 0, 'trash' => 0 );
	foreach ( $GLOBALS['fake_blog']['comments'] as $comment ) {
		++$count[ array( '1' => 'approved', '0' => 'moderated' )[ $comment->comment_approved ] ?? $comment->comment_approved ];
	}

	return (object) $count;
}

if ( ! function_exists( 'sanitize_file_name' ) ) {
	function sanitize_file_name( $name ) {
		return trim( (string) preg_replace( '/[^A-Za-z0-9._-]+/', '-', (string) $name ), '-.' );
	}
}

if ( ! function_exists( 'maybe_unserialize' ) ) {
	/** Test stub of maybe_unserialize(): the fake keeps meta as values, not serialized. */
	function maybe_unserialize( $value ) {
		return is_string( $value ) && 1 === preg_match( '/^(a|O|s|i|b|d):/', $value ) ? @unserialize( $value ) : $value; // phpcs:ignore
	}
}
