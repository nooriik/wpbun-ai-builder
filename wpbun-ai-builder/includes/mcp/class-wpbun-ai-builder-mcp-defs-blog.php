<?php
/**
 * The blog's post tools (WPBun_AI_Builder_Mcp_Tools says what a row holds): list, read, change, trash and bring back
 * posts. create_post (WPBun_AI_Builder_Mcp_Defs_Content) takes the same fields. Carried out by
 * WPBun_AI_Builder_Mcp_Tools_Blog.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * list_posts, get_post, update_post, trash_post, restore_post.
 */
final class WPBun_AI_Builder_Mcp_Defs_Blog {

	const POST = 'The post: its id ("42") or its address (slug).';

	/**
	 * The rows.
	 *
	 * @return array[]
	 */
	public static function rows(): array {
		$s    = 'WPBun_AI_Builder_Mcp_Schema';
		$post = $s::text( self::POST, 200, 1 );
		$rows = array(
			'list_posts'   => array(
				'title'  => 'List blog posts',
				'about'  => 'The blog\'s posts, newest first: id, title, status (draft, pending, publish, future = scheduled, private, trash), date, address, author, categories, tags, featured image, sticky, excerpt, number of comments. Also the accounts that may be a post\'s author. Filter by status, category, tag or words.',
				'scope'  => 'read',
				'kind'   => 'read',
				'fields' => array(
					'status'   => $s::choice( 'Which posts. Default: any (all but the Trash).', array( 'any', 'draft', 'pending', 'publish', 'future', 'private', 'trash' ) ),
					'category' => $s::text( 'Only posts of this category: id, slug or name.', 200, 1 ),
					'tag'      => $s::text( 'Only posts with this tag: id, slug or name.', 200, 1 ),
					'search'   => $s::text( 'Only posts with these words.', 100, 1 ),
					'page'     => $s::number( 'Which page of the list. Default: 1.', 1, 1000 ),
					'per_page' => $s::number( 'Posts per page. Default: 20.', 1, 50 ),
				),
			),
			'get_post'     => array(
				'title'  => 'Read a blog post',
				'about'  => 'One post in full: what list_posts gives, its words as parts (the shape update_post takes), the ids of its categories and tags, whether comments are open, its SEO fields (set_page_seo with the post\'s id changes them), the link to edit it in WordPress, and its stamp. Send the stamp back with update_post so it does not write over a change made in the meantime.',
				'scope'  => 'read',
				'kind'   => 'read',
				'fields' => array( 'post' => $post ),
				'needs'  => array( 'post' ),
			),
			'update_post'  => array(
				'title'  => 'Change a blog post',
				'about'  => 'Change a post; send only what changes. ' . self::FIELDS_ABOUT . ' One version: undo_change takes all of it back.',
				'scope'  => 'edit',
				'kind'   => 'write',
				'again'  => true,
				'fields' => array( 'post' => $post ) + self::fields() + array(
					'stamp' => $s::text( 'The stamp get_post gave: the change is refused when the post changed since.', 12, 12 ),
				),
				'needs'  => array( 'post' ),
			),
		) + self::bin( $post );
		foreach ( $rows as $name => $row ) {
			$rows[ $name ] = $row + array( 'run' => array( 'WPBun_AI_Builder_Mcp_Tools_Blog', $name ) );
		}

		return $rows;
	}

	/**
	 * The Trash and back.
	 *
	 * @param array $post The schema of the post field.
	 * @return array[]
	 */
	private static function bin( array $post ): array {
		return array(
			'trash_post'   => array(
				'title'  => 'Move a blog post to the Trash',
				'about'  => 'Move a post to the Trash: it leaves the site and the lists, and WordPress empties the Trash after 30 days. restore_post or undo_change brings it back.',
				'scope'  => 'edit',
				'kind'   => 'destructive',
				'again'  => true,
				'fields' => array( 'post' => $post ),
				'needs'  => array( 'post' ),
			),
			'restore_post' => array(
				'title'  => 'Bring a blog post back from the Trash',
				'about'  => 'Bring a post back from the Trash, with the status it had (a post that was live goes live again only when this connection may publish; else it comes back as a draft).',
				'scope'  => 'edit',
				'kind'   => 'write',
				'again'  => true,
				'fields' => array( 'post' => $post ),
				'needs'  => array( 'post' ),
			),
		);
	}

	const FIELDS_ABOUT = 'The words: body (parts: heading with level 2 or 3, paragraph, list with items, image with a picture id and its alt text in text, quote) or text (plain: a blank line between paragraphs, "## " starts a heading, "- " a list row). status draft, pending (waiting for review), publish, future (scheduled: needs date) or private; publish and future need the permission to publish. date: "2026-12-01 09:00" in the site\'s time zone; publish with a date ahead schedules it. categories and tags by id, slug or name: a name that is not there yet is made. image: the featured picture (0 removes it). author: an account list_posts names. sticky keeps it at the top of the blog.';

	/**
	 * The fields of a post that create_post and update_post take.
	 *
	 * @return array[]
	 */
	public static function fields(): array {
		$s = 'WPBun_AI_Builder_Mcp_Schema';

		return array(
			'title'      => $s::text( 'The post\'s title.', 200, 1 ),
			'body'       => self::body(),
			'text'       => $s::text( 'The words as plain text, in place of body.', 40000, 1 ),
			'excerpt'    => $s::text( 'One or two sentences for lists of posts.', 400 ),
			'status'     => $s::choice( 'draft, pending, publish, future or private.', WPBun_AI_Builder_Blog_Input::STATUSES ),
			'date'       => $s::text( 'When it is (or will be) published: "2026-12-01 09:00", the site\'s time zone.', 40, 1 ),
			'slug'       => $s::text( 'The post\'s address after the blog\'s.', 200, 1 ),
			'categories' => $s::rows( 'Its categories: id, slug or name each. Replaces the ones it has.', $s::text( 'A category.', 100, 1 ), 0, WPBun_AI_Builder_Blog_Input::TERMS ),
			'tags'       => $s::rows( 'Its tags: id, slug or name each. Replaces the ones it has.', $s::text( 'A tag.', 100, 1 ), 0, WPBun_AI_Builder_Blog_Input::TERMS ),
			'image'      => $s::number( 'The featured picture: an id of the media library; 0 removes it.', 0, PHP_INT_MAX ),
			'author'     => $s::text( 'The author: an account\'s id or login (list_posts gives them).', 100, 1 ),
			'sticky'     => $s::flag( 'True keeps it at the top of the blog.' ),
			'comments'   => $s::choice( 'Whether visitors may comment.', array( 'open', 'closed' ) ),
		);
	}

	/**
	 * The parts of a post.
	 */
	public static function body(): array {
		$s = 'WPBun_AI_Builder_Mcp_Schema';

		return $s::rows(
			'The post, top to bottom.',
			$s::fields(
				array(
					'kind'    => $s::choice( 'What this part is.', array( 'heading', 'paragraph', 'list', 'image', 'quote' ) ),
					'text'    => $s::text( 'The words of a heading, paragraph or quote; the alt text of an image.', 5000 ),
					'level'   => $s::number( 'A heading\'s level: 2 (default) or 3.', 2, 3 ),
					'items'   => $s::rows( 'The rows of a list.', $s::text( 'One row.', 1000, 1 ), 1, 40 ),
					'image'   => $s::number( 'An image\'s picture id (list_media).', 1, PHP_INT_MAX ),
					'caption' => $s::text( 'An image\'s caption.', 300 ),
				),
				array( 'kind' )
			),
			1,
			WPBun_AI_Builder_Blog_Body::MOST
		);
	}
}
