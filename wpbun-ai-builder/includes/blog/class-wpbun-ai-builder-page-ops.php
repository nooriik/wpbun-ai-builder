<?php
/**
 * The pages of the site as the connection's page tools see them (WPBun_AI_Builder_Mcp_Tools_Pages): found by id or
 * path, listed, their changes checked before anything is written, copied, and moved to the Trash and back.
 *
 * The home page and the posts page are WordPress's reading settings (`show_on_front`, `page_on_front`,
 * `page_for_posts`); the version history keeps them as `option:` things, so a page made the home page is taken back
 * with the rest of its change.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pages.
 */
final class WPBun_AI_Builder_Page_Ops {

	/**
	 * The statuses a page may be given.
	 */
	const STATUSES = array( 'draft', 'publish', 'private' );

	/**
	 * The reading settings a page's role touches.
	 */
	const READING = array( 'show_on_front', 'page_on_front', 'page_for_posts' );

	/**
	 * Meta a copy does not take: the builder's own marks, the editor's lock, old addresses, the Trash, and the SEO
	 * fields (a copy with the same title and description would compete with the page in search results).
	 */
	const NOT_COPIED = '/^(_wpbun_ai_builder|_wpbun_seo_|_edit_|_wp_old_|_wp_trash_|_wp_desired_post_slug)/';

	/**
	 * A page by id ("42", also in the Trash) or by path ("services/roofing"; "home" is the home page).
	 *
	 * @param mixed $page What was sent.
	 * @return WP_Post|WP_Error
	 */
	public static function find( $page ) {
		$page = trim( (string) $page, " /\t\n" );
		$post = null;
		if ( 1 === preg_match( '/^[0-9]{1,12}$/', $page ) ) {
			$post = get_post( (int) $page );
		} elseif ( '' !== $page ) {
			$post = get_page_by_path( $page, OBJECT, 'page' );
			if ( ! $post instanceof WP_Post && 'home' === $page && 'page' === get_option( 'show_on_front' ) ) {
				$post = get_post( (int) get_option( 'page_on_front', 0 ) );
			}
		}
		if ( ! $post instanceof WP_Post || 'page' !== $post->post_type ) {
			return new WP_Error( 'wpbun_no_page', 'There is no page "' . $page . '". list_pages lists them, with their ids.' );
		}
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return new WP_Error( 'wpbun_forbidden', 'This WordPress account may not change the page "' . $post->post_title . '".' );
		}

		return $post;
	}

	/**
	 * The role of a page in the reading settings: home, posts or ''.
	 *
	 * @param int $id The page.
	 */
	public static function role( int $id ): string {
		if ( 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front', 0 ) === $id ) {
			return 'home';
		}

		return (int) get_option( 'page_for_posts', 0 ) === $id && $id > 0 ? 'posts' : '';
	}

	/**
	 * One page in a list.
	 *
	 * @param WP_Post $post The page.
	 */
	public static function row( WP_Post $post ): array {
		return array(
			'id'      => (int) $post->ID,
			'title'   => (string) $post->post_title,
			'path'    => (string) get_page_uri( $post ),
			'status'  => (string) $post->post_status,
			'parent'  => (int) $post->post_parent,
			'order'   => (int) $post->menu_order,
			'role'    => self::role( (int) $post->ID ),
			'address' => 'publish' === $post->post_status ? (string) get_permalink( $post ) : '',
			'version' => WPBun_AI_Builder_Page_Outline::fingerprint( (string) $post->post_content ),
		);
	}

	/**
	 * The changes of update_page, checked: page fields (status), extras (title, slug, parent, order) and the role.
	 *
	 * @param WP_Post $post The page.
	 * @param array   $in   What was sent.
	 * @return array|WP_Error `post`, `extra`, `role`, `warnings`.
	 */
	public static function clean( WP_Post $post, array $in ) {
		$out = array(
			'post'     => array(),
			'extra'    => array(),
			'role'     => null,
			'warnings' => array(),
		);
		if ( isset( $in['title'] ) ) {
			$out['extra']['title'] = sanitize_text_field( (string) $in['title'] );
		}
		if ( isset( $in['slug'] ) ) {
			$slug = sanitize_title( (string) $in['slug'] );
			if ( '' === $slug || 1 === preg_match( '/^[0-9]+$/', $slug ) ) {
				return new WP_Error( 'wpbun_bad_slug', 'slug needs letters: "our-team". Nothing was changed.' );
			}
			$out['extra']['slug'] = $slug;
		}
		if ( isset( $in['order'] ) ) {
			$out['extra']['order'] = (int) $in['order'];
		}
		if ( array_key_exists( 'parent', $in ) ) {
			$parent = self::parent( $post, (string) $in['parent'] );
			if ( is_wp_error( $parent ) ) {
				return $parent;
			}
			$out['extra']['parent'] = $parent;
		}

		return self::clean_status( $post, $in, $out );
	}

	/**
	 * The status and the role, checked.
	 *
	 * @param WP_Post $post The page.
	 * @param array   $in   What was sent.
	 * @param array   $out  What clean() has so far.
	 * @return array|WP_Error
	 */
	private static function clean_status( WP_Post $post, array $in, array $out ) {
		$role   = self::role( (int) $post->ID );
		$status = isset( $in['status'] ) ? (string) $in['status'] : (string) $post->post_status;
		if ( isset( $in['status'] ) && $status !== $post->post_status ) {
			if ( 'home' === $role && 'publish' !== $status ) {
				return new WP_Error( 'wpbun_home_page', '"' . $post->post_title . '" is the home page, so it stays published. Make another page the home page first (role "home"). Nothing was changed.' );
			}
			$out['post']['status'] = $status;
		}
		if ( isset( $in['role'] ) && $in['role'] !== $role ) {
			if ( 'publish' !== $status && '' !== $in['role'] ) {
				return new WP_Error( 'wpbun_not_live', 'Only a published page can be the home page or the posts page. Send status "publish" with it. Nothing was changed.' );
			}
			if ( '' === $in['role'] && 'home' === $role ) {
				$out['warnings'][] = 'The site has no home page of its own now: visitors see the latest posts first.';
			}
			$out['role'] = (string) $in['role'];
		}
		if ( 'publish' === $post->post_status && isset( $out['extra']['slug'] ) && $out['extra']['slug'] !== $post->post_name ) {
			$out['warnings'][] = 'The page has a new address. Visitors and search engines that still have the old one are sent on to it (301).';
		}

		return $out;
	}

	/**
	 * The page above a page: 0 for the top, an id or a path. Never the page itself or a page under it.
	 *
	 * @param WP_Post $post The page.
	 * @param string  $to   What was sent.
	 * @return int|WP_Error
	 */
	private static function parent( WP_Post $post, string $to ) {
		if ( '' === trim( $to ) || '0' === trim( $to ) ) {
			return 0;
		}
		$parent = self::find( $to );
		if ( is_wp_error( $parent ) ) {
			return $parent;
		}
		for ( $up = $parent; $up instanceof WP_Post; $up = $up->post_parent ? get_post( (int) $up->post_parent ) : null ) {
			if ( (int) $up->ID === (int) $post->ID ) {
				return new WP_Error( 'wpbun_bad_parent', 'A page cannot be put under itself or under a page that is below it. Nothing was changed.' );
			}
		}
		if ( 'trash' === $parent->post_status ) {
			return new WP_Error( 'wpbun_bad_parent', '"' . $parent->post_title . '" is in the Trash. Nothing was changed.' );
		}

		return (int) $parent->ID;
	}

	/**
	 * Make a page the home page or the posts page, or neither ('').
	 *
	 * @param int    $id   The page.
	 * @param string $role home, posts or ''.
	 */
	public static function set_role( int $id, string $role ): void {
		$was = self::role( $id );
		if ( 'home' === $was ) {
			update_option( 'show_on_front', 'posts' );
			update_option( 'page_on_front', 0 );
		} elseif ( 'posts' === $was ) {
			update_option( 'page_for_posts', 0 );
		}
		if ( 'home' === $role ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $id );
		} elseif ( 'posts' === $role ) {
			update_option( 'page_for_posts', $id );
		}
	}

	/**
	 * A copy of a page as a draft: its words, its template and its meta (not the builder's marks nor its SEO).
	 *
	 * @param WP_Post $post  The page.
	 * @param string  $title The copy's title.
	 * @param string  $slug  Its address, or '' for one from the title.
	 * @return int|WP_Error The copy.
	 */
	public static function copy( WP_Post $post, string $title, string $slug ) {
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => $title,
					'post_name'    => '' === $slug ? sanitize_title( $title ) : $slug,
					'post_content' => (string) $post->post_content,
					'post_excerpt' => (string) $post->post_excerpt,
					'post_parent'  => (int) $post->post_parent,
					'menu_order'   => (int) $post->menu_order,
				)
			),
			true
		);
		if ( is_wp_error( $id ) || 0 === (int) $id ) {
			return is_wp_error( $id ) ? $id : new WP_Error( 'wpbun_not_saved', 'The copy could not be saved.' );
		}
		foreach ( (array) get_post_meta( $post->ID ) as $key => $values ) {
			if ( 1 !== preg_match( self::NOT_COPIED, (string) $key ) ) {
				update_post_meta( (int) $id, (string) $key, wp_slash( maybe_unserialize( is_array( $values ) ? ( $values[0] ?? '' ) : $values ) ) );
			}
		}

		return (int) $id;
	}

	/**
	 * Into the Trash or out of it. A page brought back gets the status it had, and is a draft when it was live and
	 * this connection may not publish (`$live` false).
	 *
	 * @param int  $id   The page.
	 * @param bool $into True for the Trash.
	 * @param bool $live Whether it may go live again.
	 */
	public static function move( int $id, bool $into, bool $live ): void {
		if ( $into ) {
			wp_trash_post( $id );

			return;
		}
		$was = (string) get_post_meta( $id, '_wp_trash_meta_status', true );
		wp_untrash_post( $id );
		$status = in_array( $was, array( 'publish', 'private' ), true ) && ! $live ? 'draft' : $was;
		if ( '' !== $status && get_post_status( $id ) !== $status ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => $status ) );
		}
	}
}
