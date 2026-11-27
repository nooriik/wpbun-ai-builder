<?php
/**
 * set_site: the site's name, tagline, the facts patterns read (phone, email, address...) and the header and footer
 * options (`parts`, WPBun_AI_Builder_Part_Options).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The instruction set_site.
 */
final class WPBun_AI_Builder_Instruction_Set_Site implements WPBun_AI_Builder_Instruction {

	/**
	 * The fields that are WordPress's own options.
	 */
	const OPTIONS = array(
		'name'    => 'blogname',
		'tagline' => 'blogdescription',
	);

	/**
	 * Carry the instruction out.
	 *
	 * @param array $in  The instruction.
	 * @param bool  $dry True to check only.
	 * @return array|WP_Error
	 */
	public function run( array $in, bool $dry ) {
		$undo = array();
		foreach ( self::OPTIONS as $field => $option ) {
			if ( ! isset( $in[ $field ] ) ) {
				continue;
			}
			$value  = sanitize_text_field( $in[ $field ] );
			$before = (string) get_option( $option, '' );
			if ( $value !== $before ) {
				$undo[ $option ] = $before;
				if ( ! $dry ) {
					update_option( $option, $value );
				}
			}
		}
		if ( isset( $in['facts'] ) ) {
			$facts  = $this->clean( $in['facts'] );
			$before = get_option( WPBun_AI_Builder_Options::SITE, array() );
			if ( $facts !== $before ) {
				$undo[ WPBun_AI_Builder_Options::SITE ] = $before;
				if ( ! $dry ) {
					update_option( WPBun_AI_Builder_Options::SITE, $facts, true );
				}
			}
		}

		if ( isset( $in['parts'] ) && is_array( $in['parts'] ) ) {
			$parts  = WPBun_AI_Builder_Part_Options::merged( $in['parts'] );
			$before = WPBun_AI_Builder_Part_Options::stored();
			if ( $parts !== $before ) {
				$undo[ WPBun_AI_Builder_Options::PART_OPTIONS ] = $before;
				if ( ! $dry ) {
					update_option( WPBun_AI_Builder_Options::PART_OPTIONS, $parts, true );
				}
			}
		}

		$changed = array() !== $undo && ! $dry;
		if ( $changed ) {
			// The header and footer show the name and the facts (the footer's "Ask ChatGPT" link names the business).
			// A build applies the design before it sets the name, so without this the footer of a first build
			// named WordPress's "My WordPress Website" until a second build (audit 1).
			WPBun_AI_Builder_Site_Parts::refresh_parts();
		}

		return array(
			'changed' => $changed,
			'undo'    => array( 'options' => $undo ),
		);
	}

	/**
	 * Every text of a tree passed through sanitize_text_field (tags and odd whitespace removed).
	 *
	 * @param mixed $value The tree.
	 * @return mixed
	 */
	private function clean( $value ) {
		if ( is_array( $value ) ) {
			return array_map( array( $this, 'clean' ), $value );
		}

		return is_string( $value ) ? sanitize_text_field( $value ) : $value;
	}
}
