<?php
/**
 * add_content_type and remove_content_type of protocol 2: a new kind of content beside pages and posts (Projects,
 * Team, Locations), and taking one away again. The entries of a type that is removed stay in the database.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Content types.
 */
final class WPBun_AI_Builder_Protocol2_Dynamic_Types {

	/**
	 * The content types as they are stored: slug => definition.
	 *
	 * @return array
	 */
	private static function stored(): array {
		$stored = get_option( WPBun_AI_Builder_Options::TYPES, array() );

		return is_array( $stored ) ? $stored : array();
	}

	/**
	 * Add a content type, or change one that exists (its names, address, fields).
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function add( array $in, string $id, bool $dry ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'wpbun_forbidden', __( 'A content type changes how the whole site is built. Ask an administrator of this site to add it.', 'wpbun-ai-builder' ) );
		}
		$types = WPBun_AI_Builder_Protocol2_Above::types();
		$all   = $types::all();
		$slug  = is_string( $in['slug'] ?? null ) ? $in['slug'] : '';
		$known = isset( $all[ $slug ] );
		$def   = $types::clean( array_diff_key( $in, array_flip( array( 'do', 'menu' ) ) ), $known );
		if ( is_wp_error( $def ) ) {
			return $def;
		}
		if ( ! $known && count( $all ) >= $types::MAX_TYPES ) {
			/* translators: %d: how many content types a site may have. */
			return new WP_Error( 'wpbun_too_many_types', sprintf( __( 'This site already has %d content types, which is the most the builder keeps. Remove one first.', 'wpbun-ai-builder' ), $types::MAX_TYPES ) );
		}
		$slug   = $def['slug'];
		$stored = self::stored();
		$next   = $def;
		unset( $next['slug'] );
		$same = $known && isset( $stored[ $slug ] ) && wp_json_encode( $stored[ $slug ] ) === wp_json_encode( $next );
		$out  = array(
			'changed'  => false,
			'type'     => $slug,
			'path'     => '/' . $def['path'] . '/',
			'taxonomy' => $def['categories'] ? $types::taxonomy( $slug ) : null,
			'fields'   => $def['fields'],
		);
		if ( $dry || $same ) {
			return $out;
		}
		$before          = $stored;
		$stored[ $slug ] = $next;
		$types::store( $stored );
		// Usable at once, by the next instruction of the same request: the type, its addresses, its templates.
		$dynamic = WPBun_AI_Builder_Protocol2_Above::dynamic();
		$types::register_one( $slug, $types::get( $slug ) );
		$types::rules();
		$dynamic::register_templates();

		return self::added( $out, $def, $known, $before, true === ( $in['menu'] ?? false ) );
	}

	/**
	 * What add answers once the type is stored, with the link in the menu when one was asked for.
	 *
	 * @param array $out    The answer so far.
	 * @param array $def    The type's definition.
	 * @param bool  $known  True when the type was there and has changed.
	 * @param array $before The stored types before this one was written.
	 * @param bool  $menu   True to link the type's list from the menu.
	 * @return array
	 */
	private static function added( array $out, array $def, bool $known, array $before, bool $menu ): array {
		$out['changed'] = true;
		$out['options'] = array( WPBun_AI_Builder_Options::TYPES => $before );
		$out['view']    = $def['archive'] ? home_url( '/' . $def['path'] . '/' ) : null;
		$out['change']  = $known
			/* translators: %s: name of the content type. */
			? sprintf( __( 'Content type changed: %s', 'wpbun-ai-builder' ), $def['plural'] )
			/* translators: 1: name of the content type, 2: its address. */
			: sprintf( __( 'Content type added: %1$s, at /%2$s/', 'wpbun-ai-builder' ), $def['plural'], $def['path'] );
		if ( $menu && $def['archive'] ) {
			$undo = WPBun_AI_Builder_Protocol2_Legacy_Bridge::menu_link( $def['plural'], '/' . $def['path'] . '/', 'menu-link-' );
			if ( '' !== $undo ) {
				$out['handler_undo'] = $undo;
			}
		}

		return $out;
	}

	/**
	 * Take a content type away. Its entries are not deleted: they stay in the database, out of sight, and come
	 * back when a type with the same short name is added again.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function remove( array $in, string $id, bool $dry ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'wpbun_forbidden', __( 'A content type changes how the whole site is built. Ask an administrator of this site to remove it.', 'wpbun-ai-builder' ) );
		}
		$types = WPBun_AI_Builder_Protocol2_Above::types();
		$slug  = is_string( $in['slug'] ?? null ) ? $in['slug'] : '';
		if ( ! $types::slug_ok( $slug ) ) {
			return new WP_Error( 'wpbun_bad_type', 'slug is the short name of the content type, for example project.' );
		}
		$def = $types::get( $slug );
		if ( null === $def ) {
			return array(
				'changed' => false,
				'type'    => $slug,
			);
		}
		$kept = $types::counts( $slug )['total'];
		if ( $dry ) {
			return array(
				'changed' => false,
				'type'    => $slug,
				'kept'    => $kept,
			);
		}
		$stored = self::stored();
		$before = $stored;
		unset( $stored[ $slug ] );
		$types::store( $stored );

		return array(
			'changed' => true,
			'type'    => $slug,
			'kept'    => $kept,
			'options' => array( WPBun_AI_Builder_Options::TYPES => $before ),
			'change'  => 0 === $kept
				/* translators: %s: name of the content type. */
				? sprintf( __( 'Content type removed: %s', 'wpbun-ai-builder' ), $def['plural'] )
				/* translators: 1: name of the content type, 2: number of entries. */
				: sprintf( _n( 'Content type removed: %1$s. Its %2$d entry is kept but no longer shown; add the content type again to bring it back', 'Content type removed: %1$s. Its %2$d entries are kept but no longer shown; add the content type again to bring them back', $kept, 'wpbun-ai-builder' ), $def['plural'], $kept ),
		);
	}
}
