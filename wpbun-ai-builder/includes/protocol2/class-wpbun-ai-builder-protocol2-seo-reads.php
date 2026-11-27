<?php
/**
 * read_seo of protocol 2: the SEO fields of a page, what they come to and its check, or the summary of the whole
 * site when no page is named.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads SEO.
 */
final class WPBun_AI_Builder_Protocol2_Seo_Reads {

	/**
	 * The post an instruction names.
	 *
	 * @param array $in The instruction.
	 * @return WP_Post|WP_Error
	 */
	public static function target( array $in ) {
		$named = array_intersect_key( $in, array_flip( array( 'page', 'post' ) ) );
		if ( 1 !== count( $named ) || ( isset( $in['page'] ) && ! is_string( $in['page'] ) ) || ( isset( $in['post'] ) && ! is_int( $in['post'] ) ) ) {
			return new WP_Error( 'wpbun_bad_target', 'Name the page: page (its address) or post (its number).' );
		}
		$targets = WPBun_AI_Builder_Protocol2_Above::target();
		$seo     = WPBun_AI_Builder_Protocol2_Above::seo();
		$target  = $targets::find( $named );
		if ( is_wp_error( $target ) ) {
			return $target;
		}
		$post = get_post( $target->id() );
		if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, $seo::post_types(), true ) ) {
			return new WP_Error( 'wpbun_page_not_found', __( 'That page is not on this site any more.', 'wpbun-ai-builder' ) );
		}
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return new WP_Error( 'wpbun_forbidden', __( 'Your WordPress account is not allowed to change this.', 'wpbun-ai-builder' ) );
		}

		return $post;
	}

	/**
	 * A check without what only a screen needs.
	 *
	 * @param array $check What the SEO check of a page gave.
	 * @return array
	 */
	private static function compact( array $check ): array {
		$items = array();
		foreach ( $check['items'] as $item ) {
			if ( 'good' === $item['status'] ) {
				continue;
			}
			$row = array(
				'id'      => $item['id'],
				'status'  => $item['status'],
				'message' => $item['message'],
			);
			if ( is_array( $item['fix'] ) ) {
				$row['fix'] = $item['fix']['fields'];
			}
			$items[] = $row;
		}

		return array(
			'score'  => $check['score'],
			'counts' => $check['counts'],
			'items'  => $items,
		);
	}

	/**
	 * The summary of the whole site: every page's check, the site-wide settings, the business.
	 *
	 * @return array|WP_Error
	 */
	private static function site() {
		if ( ! current_user_can( 'edit_pages' ) ) {
			return new WP_Error( 'wpbun_forbidden', __( 'Your WordPress account is not allowed to do this.', 'wpbun-ai-builder' ) );
		}
		$seo   = WPBun_AI_Builder_Protocol2_Above::seo();
		$check = WPBun_AI_Builder_Protocol2_Above::seo_check();
		$site  = $check::site();
		foreach ( $site['pages'] as $n => $row ) {
			unset( $site['pages'][ $n ]['edit'], $site['pages'][ $n ]['lost'] );
		}
		$view = $seo::settings_view();

		return array(
			'changed'  => false,
			'site'     => $site,
			'settings' => $view['settings'],
			'business' => array_diff_key( $view['business'], array( 'from' => 1 ) ),
			'files'    => $view['files'],
		);
	}

	/**
	 * read_seo.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function read( array $in, string $id, bool $dry ) {
		if ( ! isset( $in['page'] ) && ! isset( $in['post'] ) ) {
			return self::site();
		}
		$post = self::target( $in );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		$seo      = WPBun_AI_Builder_Protocol2_Above::seo();
		$check    = WPBun_AI_Builder_Protocol2_Above::seo_check();
		$resolved = $seo::resolved( $post );

		return array(
			'changed'    => false,
			'post'       => (int) $post->ID,
			'fields'     => $seo::fields( $post->ID ),
			'resolved'   => array(
				'title'       => $resolved['title'],
				'description' => $resolved['description'],
				'canonical'   => $resolved['canonical'],
				'noindex'     => $resolved['noindex'],
				'image'       => is_array( $resolved['image'] ) ? $resolved['image']['id'] : 0,
			),
			'check'      => self::compact( $check::page( $post ) ),
			'handled_by' => $seo::other_plugin(),
		);
	}
}
