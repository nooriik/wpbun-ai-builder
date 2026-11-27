<?php
/**
 * What a visitor can pick in a contact form's "What do you need help with?": the owner's own list, or else the
 * site's services.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The topics of a form.
 */
final class WPBun_AI_Builder_Form_Choices {

	/**
	 * The most topics a form offers, "Something else" not counted.
	 */
	const MAX = 20;

	/**
	 * The topics a visitor can pick: the owner's list (one per line), or else the services the owner named in the
	 * build, or else the titles of the pages under Services. "Something else" comes last. Empty when there are none.
	 *
	 * @param array $settings What WPBun_AI_Builder_Form_Settings::settings() gave.
	 * @return string[]
	 */
	public static function topics( array $settings ): array {
		$list = array();
		foreach ( preg_split( '/\R/', (string) $settings['topics'] ) ?: array() as $line ) {
			$list[] = $line;
		}
		if ( array() === array_filter( array_map( 'trim', $list ), 'strlen' ) ) {
			$list = self::services();
		}
		$out = array();
		foreach ( $list as $item ) {
			$item = WPBun_AI_Builder_Text::cut( trim( wp_strip_all_tags( (string) $item ) ), 80 );
			if ( '' !== $item && ! in_array( $item, $out, true ) ) {
				$out[] = $item;
			}
			if ( count( $out ) >= self::MAX ) {
				break;
			}
		}
		if ( array() === $out ) {
			return array();
		}
		$out[] = __( 'Something else', 'wpbun-ai-builder' );

		return $out;
	}

	/**
	 * The site's services: the list the owner typed when the site was built, or the published pages under the
	 * page with the address `services`.
	 *
	 * @return string[]
	 */
	public static function services(): array {
		$brief = get_option( WPBun_AI_Builder_Options::BRIEF, array() );
		$named = is_array( $brief ) && is_array( $brief['services'] ?? null ) ? $brief['services'] : array();
		$named = array_values( array_filter( array_map( 'strval', $named ), 'strlen' ) );
		if ( array() !== $named ) {
			return $named;
		}
		$parent = function_exists( 'get_page_by_path' ) ? get_page_by_path( 'services', OBJECT, 'page' ) : null;
		if ( ! $parent instanceof WP_Post ) {
			return array();
		}
		$children = get_posts(
			array(
				'post_type'        => 'page',
				'post_status'      => 'publish',
				'post_parent'      => $parent->ID,
				'numberposts'      => self::MAX,
				'orderby'          => array(
					'menu_order' => 'ASC',
					'ID'         => 'ASC',
				),
				'suppress_filters' => true,
			)
		);
		$out      = array();
		foreach ( $children as $child ) {
			$out[] = wp_specialchars_decode( (string) $child->post_title, ENT_QUOTES );
		}

		return $out;
	}
}
