<?php
/**
 * Writing the posts of a site file, in two passes so every link between them can be remapped: place() gives each
 * row its post on this site (a new one, or the one of the same address it replaces) and keeps old id => new id;
 * fill() then writes the words, blocks, parent, order, page template, meta fields, terms and featured picture, with
 * every id and address of the new site. A replaced page is changed with wp_update_post, so WordPress keeps the
 * revision of what it was.
 *
 * Every post belongs to the administrator who imports. No user is made, and no author is matched by name or email.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Posts of an import.
 */
final class WPBun_AI_Builder_Transfer_Write_Posts {

	/**
	 * Give a row its post on this site. Fills `posts` (old id => new id), `created` and `replaced` of the state.
	 *
	 * @param array $row   A content row.
	 * @param array $state The import (changed).
	 */
	public static function place( array $row, array &$state ): void {
		$id       = (int) $row['id'];
		$existing = WPBun_AI_Builder_Transfer_Preview::existing( $row );
		$choice   = in_array( $row['type'], WPBun_AI_Builder_Transfer_Preview::FRAME, true ) ? 'replace' : (string) ( $state['choices']['same'] ?? 'replace' );
		if ( $existing > 0 && 'skip' === $choice ) {
			$state['maps']['posts'][ $id ] = $existing;
			$state['kept'][]               = $id;
			return;
		}
		if ( $existing > 0 && 'replace' === $choice ) {
			$state['maps']['posts'][ $id ] = $existing;
			$state['replaced'][]           = $existing;
			return;
		}
		$new = wp_insert_post(
			wp_slash(
				array(
					'post_type'      => (string) $row['type'],
					'post_status'    => 'draft',
					'post_title'     => (string) $row['title'],
					'post_name'      => (string) $row['slug'],
					'post_author'    => get_current_user_id(),
					'post_content'   => '',
					'comment_status' => 'closed',
				)
			),
			true
		);
		if ( is_wp_error( $new ) || $new < 1 ) {
			/* translators: %s: a page's title. */
			$state['problems'][] = sprintf( __( '“%s” could not be made.', 'wpbun-ai-builder' ), (string) $row['title'] );
			return;
		}
		$state['maps']['posts'][ $id ] = (int) $new;
		$state['created']['posts'][]   = (int) $new;
	}

	/**
	 * Write a row into its post.
	 *
	 * @param array                          $row   A content row.
	 * @param WPBun_AI_Builder_Transfer_Remap $remap The maps.
	 * @param array                          $state The import (changed).
	 */
	public static function fill( array $row, WPBun_AI_Builder_Transfer_Remap $remap, array &$state ): void {
		$id = $remap->id( 'posts', $row['id'] );
		if ( $id < 1 || in_array( (int) $row['id'], (array) ( $state['kept'] ?? array() ), true ) ) {
			return;
		}
		$json    = in_array( $row['type'], array( 'wp_global_styles', 'wp_font_family', 'wp_font_face' ), true );
		$content = $json ? WPBun_AI_Builder_Transfer_Markup::safe_json( $remap->text( (string) $row['content'] ) ) : $remap->markup( (string) $row['content'] );
		$gmt     = 1 === preg_match( '/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/D', (string) ( $row['date'] ?? '' ) ) && '0000-00-00 00:00:00' !== $row['date'] ? (string) $row['date'] : gmdate( 'Y-m-d H:i:s' );
		$done    = wp_update_post(
			wp_slash(
				array(
					'post_date'      => get_date_from_gmt( $gmt ),
					'edit_date'      => true,
					'ID'             => $id,
					'post_title'     => (string) $row['title'],
					'post_content'   => $content,
					'post_excerpt'   => (string) ( $row['excerpt'] ?? '' ),
					'post_status'    => self::status( (string) $row['status'] ),
					'post_parent'    => $remap->id( 'posts', $row['parent'] ?? 0 ),
					'menu_order'     => (int) ( $row['order'] ?? 0 ),
					'post_author'    => get_current_user_id(),
					'post_date_gmt'  => $gmt,
					'comment_status' => ! empty( $row['comments'] ) ? 'open' : 'closed',
				)
			),
			true
		);
		if ( is_wp_error( $done ) ) {
			/* translators: 1: a page's title, 2: why. */
			$state['problems'][] = sprintf( __( '“%1$s” could not be written: %2$s', 'wpbun-ai-builder' ), (string) $row['title'], $done->get_error_message() );
			return;
		}
		self::meta( $id, $row, $remap );
		self::terms( $id, $row, $remap );
		self::frame( $id, $row );
		if ( 'post' === $row['type'] && ! empty( $row['sticky'] ) ) {
			stick_post( $id );
		}
	}

	/**
	 * The status a post gets: what it had, but a scheduled post whose time has passed is published by WordPress.
	 *
	 * @param string $status The old status.
	 */
	private static function status( string $status ): string {
		return in_array( $status, WPBun_AI_Builder_Transfer_Collect_Content::STATUSES, true ) ? $status : 'draft';
	}

	/**
	 * The meta fields, the featured picture and a popup's settings, with the new ids.
	 *
	 * @param int                            $id    The post.
	 * @param array                          $row   The row.
	 * @param WPBun_AI_Builder_Transfer_Remap $remap The maps.
	 */
	private static function meta( int $id, array $row, WPBun_AI_Builder_Transfer_Remap $remap ): void {
		$allowed = WPBun_AI_Builder_Transfer_Collect_Content::META;
		$prefix  = class_exists( 'WPBun_AI_Builder_Content_Types' ) && null !== WPBun_AI_Builder_Content_Types::get( (string) $row['type'] ) ? $row['type'] . '_' : '';
		foreach ( (array) ( $row['meta'] ?? array() ) as $key => $value ) {
			$key = (string) $key;
			if ( ( ! in_array( $key, $allowed, true ) && ( '' === $prefix || 0 !== strpos( $key, $prefix ) ) ) || WPBun_AI_Builder_Transfer::holds_secret( array( $key => 1 ) ) ) {
				continue;
			}
			if ( WPBun_AI_Builder_Options::META_SEO_OG_IMAGE === $key ) {
				$value = $remap->id( 'media', $value );
			} elseif ( WPBun_AI_Builder_Options::META_POPUP === $key ) {
				$value = self::popup( $value, $remap );
			} elseif ( '_wp_font_face_file' === $key ) {
				$value = sanitize_file_name( basename( (string) $value ) );
			} else {
				$value = $remap->value( $value );
			}
			update_post_meta( $id, $key, wp_slash( $value ) );
		}
		$image = $remap->id( 'media', $row['image'] ?? 0 );
		if ( $image > 0 ) {
			set_post_thumbnail( $id, $image );
		}
	}

	/**
	 * A popup's settings with the new page ids, through the popups' own check.
	 *
	 * @param mixed                          $value The settings.
	 * @param WPBun_AI_Builder_Transfer_Remap $remap The maps.
	 * @return string
	 */
	private static function popup( $value, WPBun_AI_Builder_Transfer_Remap $remap ): string {
		// Kept as JSON text, the way the popups store it (WPBun_AI_Builder_Popup_Store).
		$value = is_string( $value ) ? json_decode( $value, true ) : $value;
		$value = is_array( $value ) ? $remap->value( $value ) : array();
		if ( isset( $value['pages'] ) && is_array( $value['pages'] ) ) {
			$value['pages'] = array_values( array_filter( array_map( static fn ( $page ): int => $remap->id( 'posts', $page ), $value['pages'] ) ) );
		}

		return (string) wp_json_encode( WPBun_AI_Builder_Popup_Settings::clean( $value ) );
	}

	/**
	 * The categories, tags and an owner type's categories, by the new term ids.
	 *
	 * @param int                            $id    The post.
	 * @param array                          $row   The row.
	 * @param WPBun_AI_Builder_Transfer_Remap $remap The maps.
	 */
	private static function terms( int $id, array $row, WPBun_AI_Builder_Transfer_Remap $remap ): void {
		foreach ( (array) ( $row['terms'] ?? array() ) as $taxonomy => $slugs ) {
			if ( ! is_string( $taxonomy ) || ! taxonomy_exists( $taxonomy ) || ! is_object_in_taxonomy( (string) $row['type'], $taxonomy ) ) {
				continue;
			}
			$ids = array();
			foreach ( (array) $slugs as $slug ) {
				$term = get_term_by( 'slug', (string) $slug, $taxonomy );
				if ( $term instanceof WP_Term ) {
					$ids[] = (int) $term->term_id;
				}
			}
			wp_set_object_terms( $id, $ids, $taxonomy );
		}
		unset( $remap );
	}

	/**
	 * A theme's post: the active theme's, and a template part's area.
	 *
	 * @param int   $id  The post.
	 * @param array $row The row.
	 */
	private static function frame( int $id, array $row ): void {
		if ( in_array( $row['type'], WPBun_AI_Builder_Transfer_Collect_Content::THEMED, true ) ) {
			wp_set_object_terms( $id, get_stylesheet(), 'wp_theme' );
		}
		if ( 'wp_template_part' === $row['type'] ) {
			wp_set_object_terms( $id, (string) ( $row['area'] ?? 'uncategorized' ), 'wp_template_part_area' );
		}
		if ( 'wp_global_styles' === $row['type'] && class_exists( 'WP_Theme_JSON_Resolver' ) ) {
			WP_Theme_JSON_Resolver::clean_cached_data();
		}
	}
}
