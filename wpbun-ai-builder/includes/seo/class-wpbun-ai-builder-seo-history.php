<?php
/**
 * The SEO fields of a page as a thing of the version history (`seo:ID`): read as a state, and put back to one.
 * The history asks for these two when it captures, lists or restores a version (WPBun_AI_Builder_History_Above);
 * WPBun_AI_Builder_Seo::hand() names them to it when the plugin starts.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The SEO fields in the version history.
 */
final class WPBun_AI_Builder_Seo_History {

	/**
	 * The SEO fields of a post as a state of the version history.
	 *
	 * @param int $post_id The post.
	 * @return array
	 */
	public static function state( int $post_id ): array {
		if ( ! get_post( $post_id ) instanceof WP_Post ) {
			return array(
				'none' => true,
				'hash' => '',
			);
		}
		$fields = array_filter(
			WPBun_AI_Builder_Seo_Fields::fields( $post_id ),
			static function ( $value ) {
				return '' !== $value && false !== $value && 0 !== $value;
			}
		);
		ksort( $fields );
		$json = (string) wp_json_encode( $fields );

		return array(
			'hash'    => md5( $json ),
			'content' => $json,
		);
	}

	/**
	 * Put the SEO fields of a post back to a state of the history.
	 *
	 * @param int   $post_id The post.
	 * @param array $state   A state state() gave.
	 */
	public static function apply( int $post_id, array $state ): void {
		$fields = json_decode( (string) ( $state['content'] ?? '' ), true );
		if ( ! empty( $state['none'] ) || ! is_array( $fields ) || ! get_post( $post_id ) instanceof WP_Post ) {
			return;
		}
		$all = array();
		foreach ( WPBun_AI_Builder_Seo_Fields::FIELDS as $field => $def ) {
			$all[ $field ] = WPBun_AI_Builder_Seo_Fields::clean_field( $field, $fields[ $field ] ?? WPBun_AI_Builder_Seo_Fields::nothing( $def[1] ) );
		}
		WPBun_AI_Builder_Seo_Fields::save( $post_id, $all );
	}
}
