<?php
/**
 * create_post of protocol 2: a blog post written from plain pieces (headings, paragraphs and lists), as a draft
 * unless the instruction says publish and the account may.
 *
 * create_entry (WPBun_AI_Builder_Protocol2_Dynamic_Entries) writes the text of an entry of a content type through
 * this same instruction, and names the type in `_type`, a field a request cannot carry.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Writes a post.
 */
final class WPBun_AI_Builder_Protocol2_Post_Ops {

	/**
	 * Write a blog post as a draft, from plain pieces: headings, paragraphs and lists.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function create( array $in, string $id, bool $dry ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return new WP_Error( 'wpbun_forbidden', __( 'Your WordPress account is not allowed to write posts.', 'wpbun-ai-builder' ) );
		}
		$title = isset( $in['title'] ) && is_string( $in['title'] ) ? sanitize_text_field( $in['title'] ) : '';
		if ( '' === $title || strlen( $title ) > 200 || ! is_array( $in['blocks'] ?? null ) || array() === $in['blocks'] || count( $in['blocks'] ) > 80 ) {
			return new WP_Error( 'wpbun_bad_post', 'A post needs a title (at most 200 characters) and 1 to 80 blocks.' );
		}
		$status = $in['status'] ?? 'draft';
		if ( ! in_array( $status, array( 'draft', 'publish' ), true ) || ( 'publish' === $status && ! current_user_can( 'publish_posts' ) ) ) {
			return new WP_Error( 'wpbun_bad_status', __( 'A post is saved as a draft, or published when your account may publish.', 'wpbun-ai-builder' ) );
		}
		$content = self::content( $in['blocks'] );
		if ( is_wp_error( $content ) ) {
			return $content;
		}
		if ( $dry ) {
			return array( 'changed' => false );
		}
		$types = WPBun_AI_Builder_Protocol2_Above::types();
		$post  = array(
			// `_type` is set by create_entry only (a request cannot carry it): an entry of one of the builder's content types.
			'post_type'    => isset( $in['_type'] ) && null !== $types::get( $in['_type'] ) ? $in['_type'] : 'post',
			'post_title'   => $title,
			'post_content' => $content,
			'post_status'  => $status,
			'post_excerpt' => isset( $in['excerpt'] ) && is_string( $in['excerpt'] ) ? sanitize_text_field( substr( $in['excerpt'], 0, 400 ) ) : '',
		);
		$made  = wp_insert_post( wp_slash( $post ), true );
		if ( is_wp_error( $made ) ) {
			return $made;
		}
		self::categories( (int) $made, $in['categories'] ?? null );

		return array(
			'changed' => true,
			'post'    => (int) $made,
			'status'  => $status,
			'edit'    => (string) get_edit_post_link( $made, 'raw' ),
			'created' => (int) $made,
			/* translators: %s: post title. */
			'change'  => sprintf( 'draft' === $status ? __( 'Blog post written as a draft: %s', 'wpbun-ai-builder' ) : __( 'Blog post published: %s', 'wpbun-ai-builder' ), $title ),
		);
	}

	/**
	 * The markup of a post from the blocks an instruction carries, checked.
	 *
	 * @param array $blocks The blocks: { type: heading | paragraph | list, text or items }.
	 * @return string|WP_Error
	 */
	private static function content( array $blocks ) {
		$out = array();
		foreach ( $blocks as $block ) {
			$markup = self::block( $block );
			if ( null === $markup ) {
				return new WP_Error( 'wpbun_bad_post', 'A block of a post is { type: heading | paragraph | list, text or items }.' );
			}
			if ( '' !== $markup ) {
				$out[] = $markup;
			}
		}
		$content = implode( "\n\n", $out );
		if ( '' === $content || array() !== WPBun_AI_Builder_Blocks::check( $content )['errors'] ) {
			return new WP_Error( 'wpbun_bad_markup', 'The post could not be built from these blocks.' );
		}

		return $content;
	}

	/**
	 * The markup of one block of a post. The blog's update_post (WPBun_AI_Builder_Blog_Body) writes with it too.
	 *
	 * @param mixed $block What was sent.
	 * @return string|null '' for a list with nothing in it, null for what is not a block of a post.
	 */
	public static function block( $block ): ?string {
		$outline = WPBun_AI_Builder_Protocol2_Above::outline();
		$type    = is_array( $block ) ? ( $block['type'] ?? '' ) : '';
		$text    = is_array( $block ) && is_string( $block['text'] ?? null ) ? $outline::clean_text( substr( $block['text'], 0, WPBun_AI_Builder_Protocol2::MAX_TEXT ) ) : '';
		if ( 'heading' === $type && '' !== $text ) {
			$level = 3 === ( $block['level'] ?? 2 ) ? 3 : 2;

			return WPBun_AI_Builder_Blocks::open( 'heading', 3 === $level ? array( 'level' => 3 ) : array() ) . "\n" . '<h' . $level . ' class="wp-block-heading">' . $text . '</h' . $level . '>' . "\n" . WPBun_AI_Builder_Blocks::close( 'heading' );
		}
		if ( 'paragraph' === $type && '' !== $text ) {
			return WPBun_AI_Builder_Blocks::open( 'paragraph' ) . "\n" . '<p>' . $text . '</p>' . "\n" . WPBun_AI_Builder_Blocks::close( 'paragraph' );
		}
		if ( 'list' !== $type || ! is_array( $block['items'] ?? null ) ) {
			return null;
		}
		$items = array();
		foreach ( array_slice( $block['items'], 0, 40 ) as $item ) {
			$item = is_string( $item ) ? $outline::clean_text( substr( $item, 0, WPBun_AI_Builder_Protocol2::MAX_TEXT ) ) : '';
			if ( '' !== $item ) {
				$items[] = WPBun_AI_Builder_Blocks::open( 'list-item' ) . "\n" . '<li>' . $item . '</li>' . "\n" . WPBun_AI_Builder_Blocks::close( 'list-item' );
			}
		}

		return array() === $items ? '' : WPBun_AI_Builder_Blocks::open( 'list' ) . "\n" . '<ul class="wp-block-list">' . implode( "\n\n", $items ) . '</ul>' . "\n" . WPBun_AI_Builder_Blocks::close( 'list' );
	}

	/**
	 * Put a new post into the categories named, making the ones that are not there yet.
	 *
	 * @param int   $post  The post.
	 * @param mixed $names Up to five names.
	 */
	private static function categories( int $post, $names ): void {
		if ( ! is_array( $names ) || ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		$terms = array();
		foreach ( array_slice( $names, 0, 5 ) as $name ) {
			$name = is_string( $name ) ? sanitize_text_field( $name ) : '';
			if ( '' === $name ) {
				continue;
			}
			$term = term_exists( $name, 'category' );
			$term = $term ? $term : wp_insert_term( $name, 'category' );
			if ( is_array( $term ) ) {
				$terms[] = (int) $term['term_id'];
			}
		}
		if ( array() !== $terms ) {
			wp_set_post_categories( $post, $terms );
		}
	}
}
