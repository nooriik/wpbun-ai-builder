<?php
/**
 * Comments: listed, approved, held, marked as spam, moved to the Trash and back, and answered as the site. A
 * comment is one thing of the version history, `comment:<id>`, kept whole: its status. A reply the site wrote is
 * "not there" before, so taking it back moves it to the Trash.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Comments.
 */
final class WPBun_AI_Builder_Blog_Comments {

	/**
	 * What a tool may ask for => what WordPress calls the status.
	 */
	const ACTIONS = array(
		'approve' => 'approved',
		'hold'    => 'unapproved',
		'spam'    => 'spam',
		'trash'   => 'trash',
	);

	/**
	 * A comment as a row. Its words are a visitor's: the tool's answer says they are data.
	 *
	 * @param WP_Comment $comment The comment.
	 */
	public static function row( WP_Comment $comment ): array {
		return array(
			'id'      => (int) $comment->comment_ID,
			'post'    => (int) $comment->comment_post_ID,
			'title'   => (string) get_the_title( (int) $comment->comment_post_ID ),
			'parent'  => (int) $comment->comment_parent,
			'status'  => self::status( (int) $comment->comment_ID ),
			'author'  => (string) $comment->comment_author,
			'site'    => (bool) $comment->user_id,
			'date'    => (string) $comment->comment_date,
			'text'    => substr( wp_strip_all_tags( (string) $comment->comment_content ), 0, 2000 ),
		);
	}

	/**
	 * A comment's status: approved, unapproved, spam, trash, or '' when there is none.
	 *
	 * @param int $id The comment.
	 */
	public static function status( int $id ): string {
		$status = wp_get_comment_status( $id );

		return is_string( $status ) && in_array( $status, self::ACTIONS, true ) ? $status : '';
	}

	/**
	 * Give a comment a status.
	 *
	 * @param int    $id     The comment.
	 * @param string $status approved, unapproved, spam or trash.
	 */
	public static function set( int $id, string $status ): void {
		$now = self::status( $id );
		if ( '' === $now || $now === $status ) {
			return;
		}
		if ( 'trash' === $now ) {
			wp_untrash_comment( $id );
		} elseif ( 'spam' === $now ) {
			wp_unspam_comment( $id );
		}
		$verb = array_flip( self::ACTIONS )[ $status ] ?? '';
		if ( '' !== $verb && self::status( $id ) !== $status ) {
			wp_set_comment_status( $id, $verb );
		}
	}

	/**
	 * Answer a comment as the site: the account of the connection, under the site's name. A comment that was held
	 * is approved with it, as WordPress does when an answer is written in wp-admin.
	 *
	 * @param WP_Comment $parent The comment.
	 * @param string     $text   The answer.
	 * @return int|WP_Error The answer's id.
	 */
	public static function reply( WP_Comment $parent, string $text ) {
		$user = wp_get_current_user();
		$id   = wp_insert_comment(
			wp_slash(
				array(
					'comment_post_ID'      => (int) $parent->comment_post_ID,
					'comment_parent'       => (int) $parent->comment_ID,
					'comment_content'      => $text,
					'comment_author'       => (string) get_bloginfo( 'name' ),
					'comment_author_email' => (string) ( $user->user_email ?? '' ),
					'comment_author_url'   => home_url( '/' ),
					'user_id'              => get_current_user_id(),
					'comment_approved'     => 1,
				)
			)
		);
		if ( ! $id ) {
			return new WP_Error( 'wpbun_reply_failed', 'WordPress did not keep the answer.' );
		}
		self::set( (int) $parent->comment_ID, 'approved' );

		return (int) $id;
	}

	/**
	 * The history's state.
	 *
	 * @param string $name The comment's id.
	 */
	public static function state( string $name ): array {
		$status = self::status( (int) $name );

		return array( 'value' => '' === $status ? null : $status, 'hash' => md5( $status ) );
	}

	/**
	 * Put a state back; "not there" moves a reply the site wrote to the Trash.
	 *
	 * @param string $name  The comment's id.
	 * @param array  $state What state() gave.
	 */
	public static function put( string $name, array $state ): void {
		$want = $state['value'] ?? null;
		self::set( (int) $name, is_string( $want ) ? $want : 'trash' );
	}

	/**
	 * What a person calls it.
	 *
	 * @param string $name The comment's id.
	 */
	public static function label( string $name ): string {
		$comment = get_comment( (int) $name );

		/* translators: 1: who wrote it, 2: the post's title. */
		return $comment instanceof WP_Comment ? sprintf( __( 'the comment of %1$s on %2$s', 'wpbun-ai-builder' ), $comment->comment_author, get_the_title( (int) $comment->comment_post_ID ) ) : __( 'a comment', 'wpbun-ai-builder' );
	}
}
