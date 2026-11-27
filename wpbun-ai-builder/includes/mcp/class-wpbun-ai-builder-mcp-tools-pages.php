<?php
/**
 * list_pages, update_page, duplicate_page, trash_page, restore_page (rows in WPBun_AI_Builder_Mcp_Defs_Pages).
 *
 * Every write is one version of its own (WPBun_AI_Builder_Mcp_Addon_Run): the page (`post:<id>`: words, status),
 * its extras (`page-extra:<id>`: title, address, parent, order) and, when its role changes, the reading settings
 * (`option:show_on_front`, `option:page_on_front`, `option:page_for_posts`). Everything is checked before anything
 * is written, and a dry run writes nothing.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The page tools.
 */
final class WPBun_AI_Builder_Mcp_Tools_Pages {

	/**
	 * List the pages.
	 *
	 * @param array $in The arguments.
	 * @return array
	 */
	public static function list_pages( array $in ): array {
		$status = (string) ( $in['status'] ?? 'any' );
		$found  = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => 'any' === $status ? array( 'draft', 'pending', 'publish', 'future', 'private' ) : $status,
				'numberposts' => 300,
				'orderby'     => 'menu_order title',
				'order'       => 'ASC',
			)
		);
		$rows   = array();
		foreach ( $found as $post ) {
			$rows[] = WPBun_AI_Builder_Page_Ops::row( $post );
		}
		WPBun_AI_Builder_Mcp_Run::touched( 'pages' );

		return array(
			'pages'   => $rows,
			'reading' => array(
				'home'  => 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front', 0 ) : 0,
				'posts' => (int) get_option( 'page_for_posts', 0 ),
			),
			'note'    => WPBun_AI_Builder_Mcp_Run::DATA_NOTE,
		);
	}

	/**
	 * Change a page's title, address, place, status or role.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function update_page( array $in ) {
		$post = WPBun_AI_Builder_Page_Ops::find( $in['page'] );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		if ( isset( $in['expect'] ) && WPBun_AI_Builder_Page_Outline::fingerprint( (string) $post->post_content ) !== (string) $in['expect'] ) {
			return new WP_Error( 'wpbun_page_changed', '"' . $post->post_title . '" was changed since it was read. Read it again with get_page or list_pages, then send the change with the new version. Nothing was changed.' );
		}
		if ( array() === array_diff_key( $in, array_flip( array( 'page', 'expect', 'dry_run' ) ) ) ) {
			return new WP_Error( 'wpbun_nothing_to_do', 'Send at least one of title, slug, parent, order, status or role.' );
		}
		$clean = WPBun_AI_Builder_Page_Ops::clean( $post, $in );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$live = in_array( $clean['post']['status'] ?? '', array( 'publish', 'private' ), true ) || null !== $clean['role'];
		if ( $live && ! WPBun_AI_Builder_Mcp_Run::may_publish() ) {
			WPBun_AI_Builder_Mcp_Run::touched( (string) $post->post_title );

			return WPBun_AI_Builder_Mcp_Run::no_publish();
		}
		$id     = (int) $post->ID;
		$things = array( 'post:' . $id, 'page-extra:' . $id );
		foreach ( null === $clean['role'] ? array() : WPBun_AI_Builder_Page_Ops::READING as $option ) {
			$things[] = 'option:' . $option;
		}

		$dry = true === ( $in['dry_run'] ?? false );

		return WPBun_AI_Builder_Mcp_Addon_Run::change(
			$things,
			(string) $post->post_title,
			static function () use ( $id, $clean, $post, $dry ): array {
				// A dry run writes nothing: a live page's new address would leave a redirect behind.
				if ( ! $dry ) {
					self::write( $id, $clean );
				}
				$names = array_keys( $clean['extra'] + $clean['post'] + ( null === $clean['role'] ? array() : array( 'role' => 1 ) ) );

				return array(
					/* translators: 1: page title, 2: fields. */
					'changes'  => array( sprintf( 'Page "%1$s": %2$s', $post->post_title, implode( ', ', $names ) ) ),
					'warnings' => $clean['warnings'],
					'page'     => WPBun_AI_Builder_Page_Ops::row( get_post( $id ) ),
				);
			},
			$dry
		);
	}

	/**
	 * Write what update_page checked.
	 *
	 * @param int   $id    The page.
	 * @param array $clean What Page_Ops::clean() gave.
	 */
	private static function write( int $id, array $clean ): void {
		WPBun_AI_Builder_Page_Extra::write( $id, $clean['extra'] );
		if ( isset( $clean['post']['status'] ) ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => $clean['post']['status'] ) );
		}
		if ( null !== $clean['role'] ) {
			WPBun_AI_Builder_Page_Ops::set_role( $id, $clean['role'] );
		}
	}

	/**
	 * Copy a page as a draft.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function duplicate_page( array $in ) {
		$post = WPBun_AI_Builder_Page_Ops::find( $in['page'] );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		if ( ! current_user_can( 'publish_pages' ) && ! current_user_can( 'edit_pages' ) ) {
			return new WP_Error( 'wpbun_forbidden', 'This WordPress account may not make pages.' );
		}
		/* translators: %s: page title. */
		$title = isset( $in['title'] ) ? sanitize_text_field( (string) $in['title'] ) : sprintf( '%s (copy)', $post->post_title );
		$slug  = isset( $in['slug'] ) ? sanitize_title( (string) $in['slug'] ) : '';
		$dry   = true === ( $in['dry_run'] ?? false );

		return WPBun_AI_Builder_Mcp_Addon_Run::change(
			array(),
			$title,
			static function () use ( $post, $title, $slug, $dry ) {
				$out = array( 'changes' => array( sprintf( 'Page "%1$s" copied as a draft: %2$s', $post->post_title, $title ) ) );
				if ( $dry ) {
					return $out;
				}
				$id = WPBun_AI_Builder_Page_Ops::copy( $post, $title, $slug );
				if ( is_wp_error( $id ) ) {
					return $id;
				}

				return $out + array(
					'made' => array( 'post:' . $id, 'page-extra:' . $id ),
					'page' => WPBun_AI_Builder_Page_Ops::row( get_post( $id ) ),
				);
			},
			$dry
		);
	}

	/**
	 * Move a page to the Trash.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function trash_page( array $in ) {
		return self::bin( $in, true );
	}

	/**
	 * Bring a page back from the Trash.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function restore_page( array $in ) {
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
		$post = WPBun_AI_Builder_Page_Ops::find( $in['page'] );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		$id   = (int) $post->ID;
		$role = WPBun_AI_Builder_Page_Ops::role( $id );
		if ( ! current_user_can( 'delete_post', $id ) ) {
			return new WP_Error( 'wpbun_forbidden', 'This WordPress account may not move "' . $post->post_title . '" to the Trash or back.' );
		}
		if ( $into && '' !== $role ) {
			return new WP_Error( 'wpbun_page_has_role', '"' . $post->post_title . '" is the ' . ( 'home' === $role ? 'home page' : 'posts page' ) . ', so it stays. Give that role to another page first (update_page role). Nothing was changed.' );
		}
		$was  = 'trash' === $post->post_status;
		$dry  = true === ( $in['dry_run'] ?? false );
		$live = WPBun_AI_Builder_Mcp_Run::may_publish();

		return WPBun_AI_Builder_Mcp_Addon_Run::change(
			array( 'post:' . $id, 'page-extra:' . $id ),
			(string) $post->post_title,
			static function () use ( $id, $into, $was, $dry, $live, $post ): array {
				if ( $into === $was ) {
					return array( 'changes' => array() );
				}
				if ( ! $dry ) {
					WPBun_AI_Builder_Page_Ops::move( $id, $into, $live );
				}

				return array(
					'changes' => array( sprintf( $into ? 'Page "%s" moved to the Trash' : 'Page "%s" brought back (%s)', $post->post_title, $dry ? 'as it was' : (string) get_post_status( $id ) ) ),
					'status'  => $dry ? null : (string) get_post_status( $id ),
				);
			},
			$dry
		);
	}
}
