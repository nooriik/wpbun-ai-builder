<?php
/**
 * The pages this plugin built that are not in the bin, and the order a person reads a site in.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The pages a build made.
 */
final class WPBun_AI_Builder_Built_Pages {

	/**
	 * The pages this plugin built that are not in the bin.
	 *
	 * @return array[] Each: id, title, slug, status, edited (changed by hand since), edit, view, address (where a
	 *                 visitor finds it, or will once it is published), front (it is, or is meant to be, the first
	 *                 page visitors see), own_words (a page the owner still has to write).
	 */
	public static function built_pages(): array {
		$found = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'numberposts' => 200,
				'meta_key'    => WPBun_AI_Builder_Options::META_PAGE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One lookup per screen.
				'orderby'     => 'ID',
				'order'       => 'ASC',
			)
		);
		$pages  = array();
		$design = WPBun_AI_Builder_Plugin::active_design();
		$home   = '';
		foreach ( null === $design ? array() : $design->plan() as $planned ) {
			$home = ! empty( $planned['front_page'] ) ? (string) $planned['slug'] : $home;
		}
		$front  = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
		$pretty = '' !== (string) get_option( 'permalink_structure', '' );
		foreach ( $found as $page ) {
			$slug     = (string) get_page_uri( $page );
			// The front page, or the page that becomes it when the site is published.
			$is_front = (int) $page->ID === $front || ( $slug === $home && ! in_array( $front, wp_list_pluck( $found, 'ID' ), true ) );
			// A draft has no address of its own yet (WordPress shows ?page_id=12): say where it will be.
			$address = $is_front ? home_url( '/' ) : ( $pretty ? home_url( user_trailingslashit( $slug ) ) : (string) get_permalink( $page ) );
			$pages[] = array(
				'address'   => (string) preg_replace( '#^https?://#', '', $address ),
				'front'     => $is_front,
				'own_words' => WPBun_AI_Builder_Handler::is_unwritten_placeholder( $page ),
				'id'     => (int) $page->ID,
				'title'  => (string) $page->post_title,
				'slug'   => (string) get_page_uri( $page ),
				'status' => (string) $page->post_status,
				'edited' => md5( $page->post_content ) !== (string) get_post_meta( $page->ID, WPBun_AI_Builder_Options::META_HASH, true ),
				'edit'   => (string) get_edit_post_link( $page->ID, 'raw' ),
				'view'   => (string) ( 'publish' === $page->post_status ? get_permalink( $page ) : get_preview_post_link( $page ) ),
			);
		}

		return self::in_site_order( $pages, 'slug', 'front' );
	}

	/**
	 * Pages in the order a person reads a site (audit 1): the home page first, then the menu order, then the order
	 * of the design's own pages, then the title; legal pages (the site's privacy policy page and the design's pages
	 * for the owner to write, such as privacy and terms) last. Never by id: WordPress's own privacy page is older
	 * than every built page. Stable: rows that tie keep their order.
	 *
	 * @param array[] $rows  Each with `id`, `title` and the two keys below.
	 * @param string  $path  The key of the page's address (`privacy`, `about/team`).
	 * @param string  $front The key of the flag "the home page", or ''.
	 * @return array[] The same rows, sorted.
	 */
	public static function in_site_order( array $rows, string $path, string $front = '' ): array {
		$design = WPBun_AI_Builder_Plugin::active_design();
		$plan   = array();
		$legal  = array();
		$home   = '';
		foreach ( null === $design ? array() : $design->plan() as $index => $planned ) {
			$plan[ (string) $planned['slug'] ] = (int) $index;
			$home                              = ! empty( $planned['front_page'] ) ? (string) $planned['slug'] : $home;
		}
		foreach ( null === $design ? array() : $design->placeholder_pages() as $page ) {
			$legal[ (string) $page['slug'] ] = true;
		}
		$privacy = (int) get_option( 'wp_page_for_privacy_policy', 0 );
		$on      = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front', 0 ) : 0;
		$ids     = array_map( 'intval', array_column( $rows, 'id' ) );
		$keys    = array();
		foreach ( array_values( $rows ) as $at => $row ) {
			$id   = (int) $row['id'];
			$slug = (string) ( $row[ $path ] ?? '' );
			$is   = ( '' !== $front && ! empty( $row[ $front ] ) ) || $id === $on || ( $slug === $home && '' !== $home && ! in_array( $on, $ids, true ) );
			// group (0 home, 1 the rest, 2 legal), menu order, place in the design, title, then as they came.
			$keys[ $at ] = array(
				$is ? 0 : ( $id === $privacy || isset( $legal[ $slug ] ) ? 2 : 1 ),
				(int) get_post_field( 'menu_order', $id ),
				$plan[ $slug ] ?? PHP_INT_MAX,
				strtolower( (string) ( $row['title'] ?? '' ) ),
				$at,
			);
		}
		$rows = array_values( $rows );
		uksort(
			$rows,
			static function ( $a, $b ) use ( $keys ): int {
				return $keys[ $a ] <=> $keys[ $b ];
			}
		);

		return array_values( $rows );
	}
}
