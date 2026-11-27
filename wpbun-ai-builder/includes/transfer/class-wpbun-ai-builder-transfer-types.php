<?php
/**
 * The owner's own content types of a site file ("Projects", "Team"), set up before any entry is written: each
 * definition passes the content types' own check (WPBun_AI_Builder_Content_Type_Cleaner), is stored beside the
 * types this site already has (the file's wins for the same short name), and is registered at once, with its
 * categories, its fields and new rewrite rules, so the entries, their categories and their addresses exist.
 *
 * The rewrite fingerprint (WPBun_AI_Builder_Options::TYPES_RULES) is this site's, never the file's: it is written
 * by the content types themselves when they make the rules again.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Content types of an import.
 */
final class WPBun_AI_Builder_Transfer_Types {

	/**
	 * The file's types that pass the check: slug => clean definition, and why the others were left out.
	 *
	 * @param array $options The part `options`.
	 * @return array `types` (slug => definition), `problems` (string[]).
	 */
	public static function of( array $options ): array {
		$out = array(
			'types'    => array(),
			'problems' => array(),
		);
		$file = $options[ WPBun_AI_Builder_Options::TYPES ] ?? null;
		if ( ! is_array( $file ) || ! class_exists( 'WPBun_AI_Builder_Content_Types' ) ) {
			return $out;
		}
		$mine  = WPBun_AI_Builder_Content_Types::all();
		$count = count( $mine );
		foreach ( $file as $slug => $def ) {
			$slug  = (string) $slug;
			$clean = is_array( $def ) ? WPBun_AI_Builder_Content_Types::clean( array( 'slug' => $slug ) + $def, isset( $mine[ $slug ] ) ) : null;
			if ( ! is_array( $clean ) ) {
				/* translators: 1: a content type's short name, 2: why. */
				$out['problems'][] = sprintf( __( 'The content type %1$s was left out: %2$s', 'wpbun-ai-builder' ), sanitize_key( $slug ), is_wp_error( $clean ) ? $clean->get_error_message() : __( 'its definition is not valid', 'wpbun-ai-builder' ) );
				continue;
			}
			if ( ! isset( $mine[ $slug ] ) && $count >= WPBun_AI_Builder_Content_Types::MAX_TYPES ) {
				/* translators: 1: a content type's short name, 2: how many content types a site may have. */
				$out['problems'][] = sprintf( __( 'The content type %1$s was left out: a site has at most %2$d content types of its own.', 'wpbun-ai-builder' ), $slug, WPBun_AI_Builder_Content_Types::MAX_TYPES );
				continue;
			}
			$count += isset( $mine[ $slug ] ) ? 0 : 1;
			unset( $clean['slug'] );
			$out['types'][ $slug ] = $clean;
		}

		return $out;
	}

	/**
	 * The short names of the file's types an import would set up.
	 *
	 * @param array $options The part `options`.
	 * @return string[]
	 */
	public static function slugs( array $options ): array {
		return array_map( 'strval', array_keys( self::of( $options )['types'] ) );
	}

	/**
	 * Store and register the file's types, before the terms and the posts. The value before is kept for undo.
	 *
	 * @param array $options The part `options`.
	 * @param array $state   The import (changed).
	 */
	public static function write( array $options, array &$state ): void {
		$read = self::of( $options );
		foreach ( $read['problems'] as $problem ) {
			$state['problems'][] = $problem;
		}
		if ( array() === $read['types'] ) {
			return;
		}
		WPBun_AI_Builder_Transfer_Undo::remember( WPBun_AI_Builder_Options::TYPES, $state );
		WPBun_AI_Builder_Transfer_Undo::remember( WPBun_AI_Builder_Options::TYPES_RULES, $state );
		$stored = get_option( WPBun_AI_Builder_Options::TYPES, array() );
		$stored = array_merge( is_array( $stored ) ? $stored : array(), $read['types'] );
		WPBun_AI_Builder_Content_Types::store( $stored );
		foreach ( WPBun_AI_Builder_Content_Types::all() as $slug => $def ) {
			if ( isset( $read['types'][ $slug ] ) ) {
				WPBun_AI_Builder_Content_Types::register_one( $slug, $def );
			}
		}
		WPBun_AI_Builder_Content_Types::rules();
		if ( class_exists( 'WPBun_AI_Builder_Dynamic' ) ) {
			WPBun_AI_Builder_Dynamic::register_templates();
		}
	}
}
