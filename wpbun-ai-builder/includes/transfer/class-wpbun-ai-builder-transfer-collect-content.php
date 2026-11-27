<?php
/**
 * The posts a site file carries (the part `content`): pages, blog posts, the entries of the owner's content types,
 * popups, menus (wp_navigation), synced patterns, the active theme's templates and template parts, its global
 * styles, and the fonts of the font library. Drafts, pending, scheduled and private ones are carried too.
 *
 * Of each, only what makes the site: the words and blocks, the address, the status, the order, the page template,
 * the categories and tags, the featured picture, and the meta fields of the builder, its SEO, its popups and the
 * owner's content types (META below). Never the author (the import gives every post to the administrator who
 * imports), never comments, never the version history's own records or the contact form's messages.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Posts of a site file.
 */
final class WPBun_AI_Builder_Transfer_Collect_Content {

	/**
	 * The statuses carried.
	 */
	const STATUSES = array( 'publish', 'draft', 'pending', 'private', 'future' );

	/**
	 * The kinds of post of the site, besides the owner's content types.
	 */
	const TYPES = array( 'page', 'post', 'wp_block', 'wp_navigation', WPBun_AI_Builder_Options::POSTS_POPUP, 'wp_template', 'wp_template_part', 'wp_global_styles', 'wp_font_family', 'wp_font_face' );

	/**
	 * Kinds of post that belong to a theme (the term `wp_theme`).
	 */
	const THEMED = array( 'wp_template', 'wp_template_part', 'wp_global_styles' );

	/**
	 * The meta fields carried, on every kind of post.
	 */
	const META = array(
		WPBun_AI_Builder_Options::META_PAGE,
		WPBun_AI_Builder_Options::META_MARK,
		WPBun_AI_Builder_Options::META_PLACEHOLDER,
		WPBun_AI_Builder_Options::META_SEO_TITLE,
		WPBun_AI_Builder_Options::META_SEO_DESCRIPTION,
		WPBun_AI_Builder_Options::META_SEO_CANONICAL,
		WPBun_AI_Builder_Options::META_SEO_NOINDEX,
		WPBun_AI_Builder_Options::META_SEO_NOFOLLOW,
		WPBun_AI_Builder_Options::META_SEO_OG_TITLE,
		WPBun_AI_Builder_Options::META_SEO_OG_DESCRIPTION,
		WPBun_AI_Builder_Options::META_SEO_OG_IMAGE,
		WPBun_AI_Builder_Options::META_SEO_FOCUS,
		WPBun_AI_Builder_Options::META_SEO_SCHEMA,
		WPBun_AI_Builder_Options::META_SEO_AREA,
		WPBun_AI_Builder_Options::META_SEO_FILLED,
		WPBun_AI_Builder_Options::META_SEO_AUTO,
		WPBun_AI_Builder_Options::META_POPUP,
		'_wp_page_template',
		'_wp_font_face_file',
		'_wpbun_ai_builder_addon',
		'_wpbun_clone_css',
	);

	/**
	 * Every kind of post carried.
	 *
	 * @return string[]
	 */
	public static function types(): array {
		$owned = class_exists( 'WPBun_AI_Builder_Content_Types' ) ? array_keys( WPBun_AI_Builder_Content_Types::all() ) : array();

		return array_values( array_unique( array_merge( self::TYPES, array_map( 'strval', $owned ) ) ) );
	}

	/**
	 * The posts, oldest first, each as a row of the part.
	 *
	 * @return array[]
	 */
	public static function rows(): array {
		$rows = array();
		foreach ( self::types() as $type ) {
			$ids = get_posts(
				array(
					'post_type'        => $type,
					'post_status'      => 'wp_font_face' === $type || 'wp_font_family' === $type ? array( 'publish' ) : self::STATUSES,
					'numberposts'      => WPBun_AI_Builder_Transfer::MAX_ROWS,
					'orderby'          => 'ID',
					'order'            => 'ASC',
					'fields'           => 'ids',
					'suppress_filters' => true,
				)
			);
			foreach ( $ids as $id ) {
				$post = get_post( (int) $id );
				if ( $post instanceof WP_Post && self::ours( $post ) ) {
					$rows[] = self::row( $post );
				}
			}
		}

		return array_slice( $rows, 0, WPBun_AI_Builder_Transfer::MAX_ROWS );
	}

	/**
	 * Whether a post belongs in the file: a theme's post only when it is of the active theme.
	 *
	 * @param WP_Post $post The post.
	 */
	private static function ours( WP_Post $post ): bool {
		if ( ! in_array( $post->post_type, self::THEMED, true ) ) {
			return true;
		}
		$themes = wp_get_post_terms( $post->ID, 'wp_theme', array( 'fields' => 'slugs' ) );

		return is_array( $themes ) && in_array( get_stylesheet(), $themes, true );
	}

	/**
	 * One post as a row.
	 *
	 * @param WP_Post $post The post.
	 * @return array
	 */
	public static function row( WP_Post $post ): array {
		$row = array(
			'id'       => (int) $post->ID,
			'type'     => (string) $post->post_type,
			'slug'     => (string) $post->post_name,
			'title'    => (string) $post->post_title,
			'content'  => (string) $post->post_content,
			'excerpt'  => (string) $post->post_excerpt,
			'status'   => (string) $post->post_status,
			'parent'   => (int) $post->post_parent,
			'order'    => (int) $post->menu_order,
			'date'     => (string) $post->post_date_gmt,
			'image'    => (int) get_post_thumbnail_id( $post ),
			'sticky'   => 'post' === $post->post_type && is_sticky( $post->ID ),
			'comments' => 'open' === $post->comment_status,
			'meta'     => self::meta( $post ),
			'terms'    => self::terms( $post ),
		);
		if ( 'wp_template_part' === $post->post_type ) {
			$areas       = wp_get_post_terms( $post->ID, 'wp_template_part_area', array( 'fields' => 'slugs' ) );
			$row['area'] = is_array( $areas ) && isset( $areas[0] ) ? (string) $areas[0] : 'uncategorized';
		}

		return $row;
	}

	/**
	 * The meta fields carried: META, and for an entry of the owner's content types its own fields.
	 *
	 * @param WP_Post $post The post.
	 * @return array
	 */
	private static function meta( WP_Post $post ): array {
		$out    = array();
		$prefix = class_exists( 'WPBun_AI_Builder_Content_Types' ) && null !== WPBun_AI_Builder_Content_Types::get( $post->post_type ) ? $post->post_type . '_' : '';
		foreach ( (array) get_post_meta( $post->ID ) as $key => $values ) {
			$key = (string) $key;
			if ( ! in_array( $key, self::META, true ) && ( '' === $prefix || 0 !== strpos( $key, $prefix ) ) ) {
				continue;
			}
			$value = maybe_unserialize( is_array( $values ) && isset( $values[0] ) ? $values[0] : '' );
			if ( is_scalar( $value ) || is_array( $value ) ) {
				$out[ $key ] = $value;
			}
		}

		return $out;
	}

	/**
	 * The terms of a post by taxonomy: the slugs of each (its categories, its tags, an owner type's categories).
	 *
	 * @param WP_Post $post The post.
	 * @return array
	 */
	private static function terms( WP_Post $post ): array {
		$out = array();
		foreach ( WPBun_AI_Builder_Transfer_Collect_Terms::taxonomies() as $taxonomy ) {
			if ( ! is_object_in_taxonomy( $post->post_type, $taxonomy ) ) {
				continue;
			}
			$slugs = wp_get_post_terms( $post->ID, $taxonomy, array( 'fields' => 'slugs' ) );
			if ( is_array( $slugs ) && array() !== $slugs ) {
				$out[ $taxonomy ] = array_values( array_map( 'strval', $slugs ) );
			}
		}

		return $out;
	}
}
