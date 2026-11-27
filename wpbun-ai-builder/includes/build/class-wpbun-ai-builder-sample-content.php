<?php
/**
 * WordPress's own sample content (round 7, docs/wordpress-builder/round-7.md): the "Sample Page" and the
 * "Hello world!" post every new WordPress starts with, and the sample comment on that post.
 *
 * A build moves them to the Trash, never deletes them, and only when each is still exactly what WordPress put
 * there: the same address, the same words, never edited (no revision, modified when it was made), and for the post
 * no comment but WordPress's own. Anything the owner touched stays. The build's undo list gets one entry that takes
 * them out of the Trash again, with the status they had.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * WordPress's sample page and post.
 */
final class WPBun_AI_Builder_Sample_Content {

	/**
	 * The name of the entry in the builder's undo list.
	 */
	const LOG = 'remove_samples';

	/**
	 * Move the untouched sample page and post to the Trash.
	 *
	 * @return array `trashed`: [post id => status before], and `entry`: the undo entry ('' when nothing moved).
	 */
	public static function remove(): array {
		$trashed = array();
		foreach ( self::untouched() as $post ) {
			$status = $post->post_status;
			if ( current_user_can( 'delete_post', $post->ID ) && wp_trash_post( $post->ID ) ) {
				$trashed[ $post->ID ] = $status;
			}
		}
		$entry = array() === $trashed ? '' : WPBun_AI_Builder_Handler::record( self::LOG, array( 'trashed' => $trashed ) );

		return array(
			'trashed' => $trashed,
			'entry'   => $entry,
		);
	}

	/**
	 * The sample page and post that are still exactly as WordPress made them.
	 *
	 * @return WP_Post[]
	 */
	public static function untouched(): array {
		$out  = array();
		$page = get_page_by_path( 'sample-page', OBJECT, 'page' );
		if ( $page instanceof WP_Post && self::same_page( $page ) && self::never_edited( $page ) ) {
			$out[] = $page;
		}
		$post = get_page_by_path( 'hello-world', OBJECT, 'post' );
		if ( $post instanceof WP_Post && self::same_post( $post ) && self::never_edited( $post ) && self::only_sample_comment( $post ) ) {
			$out[] = $post;
		}

		return $out;
	}

	/**
	 * WordPress's own draft "Privacy Policy" page (made at install, with its "Suggested text:" notes), while it is
	 * still exactly that: the site's privacy page, a draft, not made by this plugin, WordPress's default words
	 * (the site address in them may be another one) and never edited, or put back to those words by this plugin's
	 * undo. A build writes the privacy policy into it, so the site has one privacy page at its usual address instead
	 * of two (audit 1). Null otherwise: then the build makes its own page, as before.
	 *
	 * @return WP_Post|null
	 */
	public static function default_privacy_page() {
		$id   = (int) get_option( 'wp_page_for_privacy_policy', 0 );
		$page = $id > 0 ? get_post( $id ) : null;
		if ( ! $page instanceof WP_Post || 'page' !== $page->post_type || 'draft' !== $page->post_status ) {
			return null;
		}
		if ( '' !== (string) get_post_meta( $page->ID, WPBun_AI_Builder_Plugin::META_PAGE, true ) ) {
			return null;
		}
		$given_back = '' !== (string) get_post_meta( $page->ID, self::META_PRIVACY, true );
		if ( ! $given_back && ! self::never_edited( $page ) ) {
			return null;
		}

		return self::same_privacy( $page ) ? $page : null;
	}

	/**
	 * Post meta on WordPress's privacy page once a build's undo gave it back its default words: it counts as
	 * untouched again (the undo itself saved it, so it is no longer "never edited").
	 */
	const META_PRIVACY = '_wpbun_ai_builder_privacy_default';

	/**
	 * The privacy page's words are WordPress's default ones.
	 *
	 * @param WP_Post $page The page.
	 */
	private static function same_privacy( WP_Post $page ): bool {
		if ( ! class_exists( 'WP_Privacy_Policy_Content' ) ) {
			$file = ABSPATH . 'wp-admin/includes/class-wp-privacy-policy-content.php';
			if ( ! is_readable( $file ) ) {
				return false;
			}
			require_once $file;
		}
		$default = trim( str_replace( "\r\n", "\n", (string) WP_Privacy_Policy_Content::get_default_content() ) );
		if ( '' === $default ) {
			return false;
		}
		$quoted = preg_quote( $default, '/' );
		$url    = (string) get_bloginfo( 'url' );
		if ( '' !== $url ) {
			// The address WordPress wrote in at install may differ from today's (a moved or copied site).
			$quoted = str_replace( preg_quote( $url, '/' ), 'https?:\/\/[^"<>\s]{1,300}', $quoted );
		}

		return 1 === preg_match( '/^' . $quoted . '$/D', trim( str_replace( "\r\n", "\n", (string) $page->post_content ) ) );
	}

	/**
	 * The page's words are WordPress's own, word for word (the dashboard link may name another address).
	 *
	 * @param WP_Post $page The page.
	 */
	private static function same_page( WP_Post $page ): bool {
		if ( __( 'Sample Page' ) !== $page->post_title || ! in_array( $page->post_status, array( 'publish', 'draft' ), true ) ) { // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- WordPress's own string.
			return false;
		}
		$link    = '%%LINK%%';
		$content = "<!-- wp:paragraph -->\n<p>"
			. __( "This is an example page. It's different from a blog post because it will stay in one place and will show up in your site navigation (in most themes). Most people start with an About page that introduces them to potential site visitors. It might say something like this:" ) // phpcs:ignore WordPress.WP.I18n.MissingArgDomain
			. "</p>\n<!-- /wp:paragraph -->\n\n"
			. "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\">\n<!-- wp:paragraph -->\n<p>"
			. __( "Hi there! I'm a bike messenger by day, aspiring actor by night, and this is my website. I live in Los Angeles, have a great dog named Jack, and I like pi&#241;a coladas. (And gettin' caught in the rain.)" ) // phpcs:ignore WordPress.WP.I18n.MissingArgDomain
			. "</p>\n<!-- /wp:paragraph -->\n</blockquote>\n<!-- /wp:quote -->\n\n"
			. "<!-- wp:paragraph -->\n<p>"
			. __( '...or something like this:' ) // phpcs:ignore WordPress.WP.I18n.MissingArgDomain
			. "</p>\n<!-- /wp:paragraph -->\n\n"
			. "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\">\n<!-- wp:paragraph -->\n<p>"
			. __( 'The XYZ Doohickey Company was founded in 1971, and has been providing quality doohickeys to the public ever since. Located in Gotham City, XYZ employs over 2,000 people and does all kinds of awesome things for the Gotham community.' ) // phpcs:ignore WordPress.WP.I18n.MissingArgDomain
			. "</p>\n<!-- /wp:paragraph -->\n</blockquote>\n<!-- /wp:quote -->\n\n"
			. "<!-- wp:paragraph -->\n<p>"
			/* translators: WordPress's own string. */
			. sprintf( __( 'As a new WordPress user, you should go to <a href="%s">your dashboard</a> to delete this page and create new pages for your content. Have fun!' ), $link ) // phpcs:ignore WordPress.WP.I18n.MissingArgDomain, WordPress.WP.I18n.MissingTranslatorsComment
			. "</p>\n<!-- /wp:paragraph -->";
		$pattern = '/^' . str_replace( preg_quote( $link, '/' ), 'https?:\/\/[^"<>\s]{1,300}\/wp-admin\/', preg_quote( $content, '/' ) ) . '$/D';

		return 1 === preg_match( $pattern, str_replace( "\r\n", "\n", $page->post_content ) );
	}

	/**
	 * The post's words are WordPress's own.
	 *
	 * @param WP_Post $post The post.
	 */
	private static function same_post( WP_Post $post ): bool {
		$content = "<!-- wp:paragraph -->\n<p>"
			. __( 'Welcome to WordPress. This is your first post. Edit or delete it, then start writing!' ) // phpcs:ignore WordPress.WP.I18n.MissingArgDomain
			. "</p>\n<!-- /wp:paragraph -->";

		return __( 'Hello world!' ) === $post->post_title && 'publish' === $post->post_status // phpcs:ignore WordPress.WP.I18n.MissingArgDomain
			&& str_replace( "\r\n", "\n", $post->post_content ) === $content;
	}

	/**
	 * Never saved again since it was made: no revision, and modified when it was made.
	 *
	 * @param WP_Post $post The post or page.
	 */
	private static function never_edited( WP_Post $post ): bool {
		if ( $post->post_modified_gmt !== $post->post_date_gmt ) {
			return false;
		}
		$revisions = get_posts(
			array(
				'post_type'   => 'revision',
				'post_parent' => $post->ID,
				'post_status' => 'any',
				'numberposts' => 1,
				'fields'      => 'ids',
			)
		);

		return array() === $revisions;
	}

	/**
	 * The post has no comment but WordPress's sample one (that one goes to the Trash with the post).
	 *
	 * @param WP_Post $post The post.
	 */
	private static function only_sample_comment( WP_Post $post ): bool {
		$comments = get_comments(
			array(
				'post_id' => $post->ID,
				'status'  => 'all',
				'number'  => 3,
			)
		);
		if ( count( $comments ) > 1 ) {
			return false;
		}
		if ( array() === $comments ) {
			return true;
		}
		$one = $comments[0];
		/* translators: WordPress's own string. */
		$words = sprintf( __( "Hi, this is a comment.\nTo get started with moderating, editing, and deleting comments, please visit the Comments screen in the dashboard.\nCommenter avatars come from <a href=\"%s\">Gravatar</a>." ), esc_url( __( 'https://gravatar.com/' ) ) ); // phpcs:ignore WordPress.WP.I18n.MissingArgDomain, WordPress.WP.I18n.MissingTranslatorsComment

		return __( 'A WordPress Commenter' ) === $one->comment_author && 'wapuu@wordpress.example' === $one->comment_author_email // phpcs:ignore WordPress.WP.I18n.MissingArgDomain
			&& str_replace( "\r\n", "\n", $one->comment_content ) === $words;
	}

	/**
	 * Take the moved page and post out of the Trash, with the status each had (the handler's undo).
	 *
	 * @param array $trashed [post id => status before].
	 */
	public static function restore( array $trashed ): void {
		foreach ( $trashed as $id => $status ) {
			$id = (int) $id;
			if ( $id < 1 || 'trash' !== get_post_status( $id ) || ! current_user_can( 'delete_post', $id ) ) {
				continue;
			}
			wp_untrash_post( $id );
			// Since WordPress 5.6 a post comes out of the Trash as a draft.
			if ( in_array( $status, array( 'publish', 'draft' ), true ) && get_post_status( $id ) !== $status ) {
				wp_update_post(
					array(
						'ID'          => $id,
						'post_status' => $status,
					)
				);
			}
		}
	}
}
