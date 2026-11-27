<?php
/**
 * The patterns and templates of a design: which it has a file for, what design.json says about each, the kinds they
 * are sorted into and their ready-made variants. One of the classes WPBun_AI_Builder_Design hands on to.
 *
 * Pure PHP: reads the design's manifest and looks for local files, uses no WordPress function.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Patterns and templates of a design.
 */
final class WPBun_AI_Builder_Design_Patterns {

	/**
	 * The names of the design's patterns that have a file.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return string[]
	 */
	public static function patterns( WPBun_AI_Builder_Design $design ): array {
		$names = array();
		foreach ( array_keys( $design->manifest()['patterns'] ) as $name ) {
			if ( null !== self::file( $design, 'patterns', (string) $name ) ) {
				$names[] = (string) $name;
			}
		}

		return $names;
	}

	/**
	 * What design.json says about a pattern (title, part).
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param string                  $name   The pattern.
	 */
	public static function info( WPBun_AI_Builder_Design $design, string $name ): array {
		$info = $design->manifest()['patterns'][ $name ] ?? array();

		return is_array( $info ) ? $info : array();
	}

	/**
	 * The file of a pattern or a template, or null. The name is checked against a strict shape, so it can never
	 * leave the folder.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param string                  $kind   `patterns` or `templates`: the key of design.json and the folder.
	 * @param string                  $name   The pattern or the template.
	 * @return string|null
	 */
	public static function file( WPBun_AI_Builder_Design $design, string $kind, string $name ) {
		if ( 1 !== preg_match( '/^[a-z][a-z0-9-]{1,60}$/', $name ) || ! isset( $design->manifest()[ $kind ][ $name ] ) ) {
			return null;
		}
		$file = $design->dir() . '/' . $kind . '/' . $name . '.php';

		return is_file( $file ) ? $file : null;
	}

	/**
	 * The templates the design has for the pages WordPress fills in (the blog, a post, an archive, the search
	 * results, the list and the single page of a content type): `templates` of design.json, name => {title,
	 * description?, for: [template slugs], content?}. Only those with a file in templates/.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return array[]
	 */
	public static function templates( WPBun_AI_Builder_Design $design ): array {
		$out = array();
		foreach ( (array) ( $design->manifest()['templates'] ?? array() ) as $name => $info ) {
			if ( is_string( $name ) && is_array( $info ) && null !== self::file( $design, 'templates', $name ) && is_array( $info['for'] ?? null ) ) {
				$out[ $name ] = $info;
			}
		}

		return $out;
	}

	/**
	 * The pattern written into a template part of the theme (`header`, `footer`), or null.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param string                  $part   The part.
	 * @return string|null
	 */
	public static function part( WPBun_AI_Builder_Design $design, string $part ) {
		foreach ( self::patterns( $design ) as $name ) {
			if ( ( self::info( $design, $name )['part'] ?? null ) === $part ) {
				return $name;
			}
		}

		return null;
	}

	/**
	 * The kinds a design sorts its sections into for the inserter: slug => label (`pattern_categories` of
	 * design.json), in the order they are written.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return string[]
	 */
	public static function categories( WPBun_AI_Builder_Design $design ): array {
		$out = array();
		foreach ( (array) ( $design->manifest()['pattern_categories'] ?? array() ) as $slug => $label ) {
			if ( is_string( $slug ) && 1 === preg_match( '/^[a-z][a-z0-9-]{1,30}$/', $slug ) && is_string( $label ) && '' !== trim( $label ) ) {
				$out[ $slug ] = trim( $label );
			}
		}

		return $out;
	}

	/**
	 * Other ready-made forms of a section, for the inserter: the same pattern with some of its content changed
	 * (a photo on the other side, two plans instead of three). `variants` of the pattern's entry in design.json,
	 * name => {title, description?, content}. The content is laid over the pattern's sample, key by key.
	 *
	 * @param WPBun_AI_Builder_Design $design  The design.
	 * @param string                  $pattern The pattern.
	 * @return array[] name => `title`, `description`, `content` (the whole content of the variant).
	 */
	public static function variants( WPBun_AI_Builder_Design $design, string $pattern ): array {
		$out    = array();
		$sample = $design->sample( $pattern )['content'];
		foreach ( (array) ( self::info( $design, $pattern )['variants'] ?? array() ) as $name => $variant ) {
			if ( ! is_string( $name ) || 1 !== preg_match( '/^[a-z][a-z0-9-]{1,40}$/', $name ) || ! is_array( $variant ) || ! is_string( $variant['title'] ?? null ) ) {
				continue;
			}
			$out[ $name ] = array(
				'title'       => $variant['title'],
				'description' => is_string( $variant['description'] ?? null ) ? $variant['description'] : '',
				'content'     => array_replace( $sample, is_array( $variant['content'] ?? null ) ? $variant['content'] : array() ),
			);
		}

		return $out;
	}
}
