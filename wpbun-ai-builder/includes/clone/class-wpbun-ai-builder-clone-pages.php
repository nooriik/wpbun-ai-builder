<?php
/**
 * Round 11, the site clone: a cloned page, and the cloned header and footer, written on this site. A page keeps the
 * place it had at the source (`/services/<slug>/`, `/service-areas/<region>/<town>/`), its title and its search
 * description; its stylesheet is kept with it (`_wpbun_clone_css`) and printed by WPBun_AI_Builder_Clone_Styles.
 * The header and the footer are the theme's template parts, kept in the database as a customised part is, so the
 * design's own header and footer are not written over them (WPBun_AI_Builder_Site_Parts keeps a part it did not
 * write).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Writes the pages and the parts of a clone.
 */
final class WPBun_AI_Builder_Clone_Pages {

	const META_CSS = '_wpbun_clone_css';

	/** The font faces a cloned page uses, and what its build counted. */
	const META_FONTS  = '_wpbun_clone_fonts';
	const META_REPORT = '_wpbun_clone_report';

	/**
	 * Write one page.
	 *
	 * @param array  $page    The checked payload, pictures already placed: `content`, `css`, `title`, `description`.
	 * @param string $path    The page's path, '' for the home page.
	 * @param string $title   The page's name in menus and lists.
	 * @param string $status  `publish` or `draft`.
	 * @param string $design  The slug of the design in use.
	 * @return int|WP_Error The page.
	 */
	public static function write( array $page, string $path, string $title, string $status, string $design ) {
		$slug     = '' === $path ? 'home' : basename( $path );
		$above    = false === strpos( $path, '/' ) ? '' : substr( $path, 0, (int) strrpos( $path, '/' ) );
		$parent   = '' === $above ? null : get_page_by_path( $above, OBJECT, 'page' );
		$existing = get_page_by_path( '' === $path ? 'home' : $path, OBJECT, 'page' );
		$post     = array(
			'post_type'    => 'page',
			'post_title'   => sanitize_text_field( $title ),
			'post_name'    => sanitize_title( $slug ),
			'post_parent'  => $parent instanceof WP_Post ? (int) $parent->ID : 0,
			'post_content' => $page['content'],
			'post_status'  => $status,
		);
		if ( WPBun_AI_Builder_Plugin::theme_ready() && array_key_exists( 'wpbun-canvas', wp_get_theme()->get_page_templates( null, 'page' ) ) ) {
			$post['page_template'] = 'wpbun-canvas';
		}
		if ( $existing instanceof WP_Post ) {
			$post['ID'] = (int) $existing->ID;
			// A page that is already online stays online.
			$post['post_status'] = 'publish' === $existing->post_status ? 'publish' : $status;
		}
		$id = $existing instanceof WP_Post ? wp_update_post( wp_slash( $post ), true ) : wp_insert_post( wp_slash( $post ), true );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$id = (int) $id;
		update_post_meta( $id, WPBun_AI_Builder_Options::META_PAGE, $design );
		update_post_meta( $id, WPBun_AI_Builder_Options::META_HASH, md5( (string) get_post_field( 'post_content', $id, 'raw' ) ) );
		update_post_meta( $id, WPBun_AI_Builder_Options::META_SENT, md5( (string) $page['content'] ) );
		update_post_meta( $id, self::META_CSS, wp_slash( (string) $page['css'] ) );
		$seo = array(
			WPBun_AI_Builder_Options::META_SEO_TITLE       => self::line( $page['title'] ?? '', 200 ),
			WPBun_AI_Builder_Options::META_SEO_DESCRIPTION => self::line( $page['description'] ?? '', 400 ),
		);
		foreach ( $seo as $key => $value ) {
			if ( '' !== $value ) {
				update_post_meta( $id, $key, wp_slash( $value ) );
			}
		}
		if ( '' === $path && 'publish' === get_post_status( $id ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $id );
		}

		return $id;
	}

	/**
	 * Write the header or the footer of the clone as the theme's template part.
	 *
	 * @param string $part   `header` or `footer`.
	 * @param string $markup The checked markup, pictures already placed.
	 * @return int|WP_Error The part's post.
	 */
	public static function part( string $part, string $markup ) {
		$stylesheet = get_stylesheet();
		$existing   = function_exists( 'get_block_template' ) ? get_block_template( $stylesheet . '//' . $part, 'wp_template_part' ) : null;
		$post_id    = $existing && ! empty( $existing->wp_id ) ? (int) $existing->wp_id : 0;
		if ( $post_id > 0 ) {
			$saved = wp_update_post(
				wp_slash(
					array(
						'ID'           => $post_id,
						'post_content' => $markup,
					)
				),
				true
			);

			return is_wp_error( $saved ) ? $saved : $post_id;
		}
		$post_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'wp_template_part',
					'post_status'  => 'publish',
					'post_name'    => $part,
					'post_title'   => ucfirst( $part ),
					'post_content' => $markup,
				)
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}
		wp_set_object_terms( $post_id, $stylesheet, 'wp_theme' );
		wp_set_object_terms( $post_id, $part, 'wp_template_part_area' );

		return (int) $post_id;
	}

	/**
	 * The logo and the icon of the source become the site's own, when the site has none.
	 *
	 * @param int $logo The logo's attachment, 0 for none.
	 * @param int $icon The icon's attachment, 0 for none.
	 */
	public static function marks( int $logo, int $icon ): void {
		if ( $logo > 0 && wp_attachment_is_image( $logo ) ) {
			set_theme_mod( 'custom_logo', $logo );
		}
		if ( $icon > 0 && wp_attachment_is_image( $icon ) && 0 === (int) get_option( 'site_icon', 0 ) ) {
			update_option( 'site_icon', $icon );
		}
	}

	/**
	 * One line of text of the source, as text.
	 *
	 * @param mixed $value What arrived.
	 * @param int   $max   The most characters.
	 */
	public static function line( $value, int $max ): string {
		$text = is_string( $value ) ? trim( (string) preg_replace( '/\s+/u', ' ', sanitize_text_field( $value ) ) ) : '';

		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max, 'UTF-8' ) : substr( $text, 0, $max );
	}
}
