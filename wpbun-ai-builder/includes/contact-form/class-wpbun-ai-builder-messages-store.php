<?php
/**
 * Where the messages of the contact form are kept: private posts of the type `wpbun_message`, with the visitor's
 * details as post meta (WPBun_AI_Builder_Contact_Messages::META). The visitor's network address is not kept.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The post type of the messages, and writing and counting them.
 */
final class WPBun_AI_Builder_Messages_Store {

	/**
	 * The post type. Private, never on the site, not in the REST API, listed under the plugin's menu.
	 */
	public static function register(): void {
		register_post_type(
			WPBun_AI_Builder_Options::POSTS_MESSAGE,
			array(
				'labels'              => self::labels(),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				// Listed under the plugin's menu by WPBun_AI_Builder_Messages_Menu, after Edit with AI and before Settings.
				'show_in_menu'        => false,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'can_export'          => false,
				'delete_with_user'    => false,
				'supports'            => false,
				'map_meta_cap'        => false,
				'capabilities'        => self::capabilities(),
			)
		);
	}

	/**
	 * The words of the post type.
	 */
	private static function labels(): array {
		return array(
			'name'               => __( 'Submissions', 'wpbun-ai-builder' ),
			'singular_name'      => __( 'Submission', 'wpbun-ai-builder' ),
			'menu_name'          => __( 'Submissions', 'wpbun-ai-builder' ),
			'all_items'          => __( 'Submissions', 'wpbun-ai-builder' ),
			'edit_item'          => __( 'Submission', 'wpbun-ai-builder' ),
			'view_item'          => __( 'View submission', 'wpbun-ai-builder' ),
			'search_items'       => __( 'Search submissions', 'wpbun-ai-builder' ),
			'not_found'          => __( 'No submissions yet. When someone sends a form on your website, it shows here.', 'wpbun-ai-builder' ),
			'not_found_in_trash' => __( 'No submissions in the Trash.', 'wpbun-ai-builder' ),
			'item_trashed'       => __( 'Submission moved to the Trash.', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * Who may do what with a message: an administrator everything but writing one.
	 */
	private static function capabilities(): array {
		$cap = WPBun_AI_Builder_Contact_Messages::CAPABILITY;

		return array(
			'edit_post'              => $cap,
			'read_post'              => $cap,
			'delete_post'            => $cap,
			'edit_posts'             => $cap,
			'edit_others_posts'      => $cap,
			'edit_private_posts'     => $cap,
			'edit_published_posts'   => $cap,
			'publish_posts'          => 'do_not_allow',
			'read_private_posts'     => $cap,
			'delete_posts'           => $cap,
			'delete_private_posts'   => $cap,
			'delete_others_posts'    => $cap,
			'delete_published_posts' => $cap,
			'create_posts'           => 'do_not_allow',
		);
	}

	/**
	 * Store one message.
	 *
	 * @param array $values  The clean values.
	 * @param int    $post_id The page or popup the form is on.
	 * @param string $form    The form's key ("12-0": the post and which form of it).
	 * @param string $from    The path of the page the visitor sent it from.
	 * @return int The message's id, or 0.
	 */
	public static function store( array $values, int $post_id, string $form = '', string $from = '' ): int {
		$id = wp_insert_post(
			array(
				'post_type'    => WPBun_AI_Builder_Options::POSTS_MESSAGE,
				'post_status'  => 'private',
				'post_title'   => (string) $values['name'],
				'post_content' => (string) $values['message'],
				'post_author'  => 0,
			),
			true
		);
		if ( is_wp_error( $id ) || (int) $id < 1 ) {
			return 0;
		}
		$meta = array(
			'email' => (string) ( $values['email'] ?? '' ),
			'phone' => (string) ( $values['phone'] ?? '' ),
			'topic' => (string) ( $values['topic'] ?? '' ),
			'place' => (string) ( $values['place'] ?? '' ),
			'consent' => (string) ( $values['consent'] ?? '' ),
			'page'  => (string) $post_id,
			'form'  => $form,
			'from'  => $from,
			'read'  => '0',
		);
		foreach ( $meta as $field => $value ) {
			update_post_meta( (int) $id, WPBun_AI_Builder_Contact_Messages::META[ $field ], $value );
		}

		return (int) $id;
	}

	/**
	 * What a person calls the form a submission came from: the popup's name, or the page the form is on.
	 *
	 * @param int $id The submission.
	 */
	public static function form_name( int $id ): string {
		$post = get_post( (int) self::detail( $id, 'page' ) );
		if ( ! $post instanceof WP_Post ) {
			return '';
		}
		/* translators: %s: popup name. */
		$popup = __( 'Popup: %s', 'wpbun-ai-builder' );

		return WPBun_AI_Builder_Options::POSTS_POPUP === $post->post_type ? sprintf( $popup, $post->post_title ) : (string) $post->post_title;
	}

	/**
	 * Note whether a stored message was emailed.
	 *
	 * @param int  $id     The message.
	 * @param bool $mailed Whether wp_mail accepted it.
	 */
	public static function mailed( int $id, bool $mailed ): void {
		update_post_meta( $id, WPBun_AI_Builder_Contact_Messages::META['mail'], $mailed ? 'sent' : 'failed' );
	}

	/**
	 * One detail of a message, as text ('' when it has none).
	 *
	 * @param int    $id    The message.
	 * @param string $field A key of WPBun_AI_Builder_Contact_Messages::META.
	 */
	public static function detail( int $id, string $field ): string {
		return (string) get_post_meta( $id, WPBun_AI_Builder_Contact_Messages::META[ $field ], true );
	}

	/**
	 * How many messages are unread.
	 */
	public static function unread(): int {
		$found = get_posts(
			array(
				'post_type'        => WPBun_AI_Builder_Options::POSTS_MESSAGE,
				'post_status'      => 'private',
				'numberposts'      => 100,
				'fields'           => 'ids',
				'suppress_filters' => true,
				'meta_key'         => WPBun_AI_Builder_Contact_Messages::META['read'], // phpcs:ignore WordPress.DB.SlowDBQuery -- A short list of private posts.
				'meta_value'       => '0', // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);

		return count( $found );
	}

	/**
	 * The address of the list of messages in wp-admin, with a query added to it or not.
	 *
	 * @param string $more More of the query, `&name=value`.
	 */
	public static function list_url( string $more = '' ): string {
		return admin_url( self::list_file() . $more );
	}

	/**
	 * The file and query of the list of messages, as WordPress's menu names it.
	 */
	public static function list_file(): string {
		return 'edit.php?post_type=' . WPBun_AI_Builder_Options::POSTS_MESSAGE;
	}
}
