<?php
/**
 * The tools that change one section or one part of a page. Each is one instruction of the plugin, so each is one
 * version of the history.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The section tools.
 */
final class WPBun_AI_Builder_Mcp_Tools_Sections {

	/**
	 * The section's content against the design, as an error or null.
	 *
	 * @param array $in The arguments: `section`, `content`.
	 * @return WP_Error|null
	 */
	private static function refused( array $in ) {
		if ( WPBun_AI_Builder_Protocol2_Custom::PATTERN === ( $in['section'] ?? '' ) ) {
			// Markup of the caller's own: checked where it is kept (WPBun_AI_Builder_Protocol2_Custom).
			return WPBun_AI_Builder_Mcp_Tools_Custom::refused();
		}
		$design = WPBun_AI_Builder_Mcp_Run::design();
		if ( is_wp_error( $design ) ) {
			return $design;
		}
		$why = WPBun_AI_Builder_Mcp_Guide::check( $design, array( $in ) );

		return '' === $why ? null : new WP_Error( 'wpbun_bad_content', $why . ' Nothing was changed.' );
	}

	/**
	 * A key for a new section that the page does not have yet.
	 *
	 * @param array  $where   `page` or `post`.
	 * @param string $section The section's name.
	 * @return string|WP_Error
	 */
	private static function free_key( array $where, string $section ) {
		$target = WPBun_AI_Builder_Edit_Target::find( $where );
		if ( is_wp_error( $target ) ) {
			return new WP_Error( $target->get_error_code(), $target->get_error_message() . ' get_site lists the pages.' );
		}
		$taken = array();
		foreach ( (array) ( WPBun_AI_Builder_Edit_Context::describe( $target )['sections'] ?? array() ) as $row ) {
			$taken[ (string) $row['ref'] ] = true;
		}
		$path = $target->path();
		$base = WPBun_AI_Builder_Mcp_Run::camel( '' === $path ? 'post' . $target->id() : $path, 'page' ) . '.' . WPBun_AI_Builder_Mcp_Run::camel( $section, 'section' );
		$key  = $base;
		for ( $n = 2; isset( $taken[ $key ] ) && $n < 200; $n++ ) {
			$key = $base . $n;
		}

		return $key;
	}

	/**
	 * Add a section.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function add_section( array $in ) {
		$refused = self::refused( $in );
		if ( null !== $refused ) {
			return $refused;
		}
		$where = WPBun_AI_Builder_Mcp_Run::target( (string) $in['page'] );
		$key   = self::free_key( $where, (string) $in['section'] );
		if ( is_wp_error( $key ) ) {
			return $key;
		}
		$do     = array( 'do' => 'add_section' ) + $where + array(
			'pattern' => (string) $in['section'],
			'content' => (array) $in['content'],
			'key'     => $key,
		);
		$place = self::place( $in );
		if ( is_wp_error( $place ) ) {
			return $place;
		}
		$do    += $place;
		$do    += '' === (string) ( $in['anchor'] ?? '' ) ? array() : array( 'anchor' => (string) $in['anchor'] );
		$answer = WPBun_AI_Builder_Mcp_Run::turn( array( $do ), $in, (string) $in['page'] );

		return is_wp_error( $answer ) ? $answer : WPBun_AI_Builder_Mcp_Run::written( $answer, array( 'key' => $key ), self::shadowed( $in ) );
	}

	/**
	 * Where a new section goes, for protocol 2: after a key, before a key, first or last.
	 *
	 * @param array $in after, before, position.
	 * @return array|WP_Error
	 */
	public static function place( array $in ) {
		$given = array_intersect_key( $in, array_flip( array( 'after', 'before', 'position' ) ) );
		if ( count( $given ) > 1 ) {
			return new WP_Error( 'wpbun_bad_position', 'Give one of after, before or position, not ' . implode( ' and ', array_keys( $given ) ) . '. Nothing was changed.' );
		}
		if ( isset( $in['after'] ) ) {
			return array( 'after' => (string) $in['after'] );
		}
		if ( isset( $in['before'] ) ) {
			return array( 'before' => (string) $in['before'] );
		}

		return 'first' === ( $in['position'] ?? '' ) ? array( 'before' => null ) : array();
	}

	/**
	 * Rewrite a section.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function replace_section( array $in ) {
		$refused = self::refused( $in );
		if ( null !== $refused ) {
			return $refused;
		}

		$answer = WPBun_AI_Builder_Mcp_Run::turn(
			array(
				array( 'do' => 'replace_section' ) + WPBun_AI_Builder_Mcp_Run::target( (string) $in['page'] ) + array(
					'key'     => (string) $in['key'],
					'pattern' => (string) $in['section'],
					'content' => (array) $in['content'],
				),
			),
			$in,
			(string) $in['page']
		);

		return is_wp_error( $answer ) ? $answer : WPBun_AI_Builder_Mcp_Run::written( $answer, array(), self::shadowed( $in ) );
	}

	/**
	 * For a custom section: the classes in it that the design styles too.
	 *
	 * @param array $in The arguments.
	 * @return string[]
	 */
	private static function shadowed( array $in ): array {
		$custom = WPBun_AI_Builder_Protocol2_Custom::PATTERN === ( $in['section'] ?? '' ) && is_string( $in['content']['markup'] ?? null );

		return $custom ? WPBun_AI_Builder_Mcp_Tools_Custom::shadowed( $in['content']['markup'] ) : array();
	}

	/**
	 * Move a section.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function move_section( array $in ) {
		$place = '' === (string) $in['after'] ? array( 'before' => null ) : array( 'after' => (string) $in['after'] );

		return WPBun_AI_Builder_Mcp_Run::one(
			array( 'do' => 'move_section' ) + WPBun_AI_Builder_Mcp_Run::target( (string) $in['page'] ) + array( 'key' => (string) $in['key'] ) + $place,
			$in,
			(string) $in['page']
		);
	}

	/**
	 * Remove a section.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function remove_section( array $in ) {
		return WPBun_AI_Builder_Mcp_Run::one(
			array( 'do' => 'remove_section' ) + WPBun_AI_Builder_Mcp_Run::target( (string) $in['page'] ) + array( 'key' => (string) $in['key'] ),
			$in,
			(string) $in['page']
		);
	}

	/**
	 * Change a text.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function set_text( array $in ) {
		return WPBun_AI_Builder_Mcp_Run::one(
			array( 'do' => 'update_block_text' ) + WPBun_AI_Builder_Mcp_Run::target( (string) $in['page'] ) + array(
				'key'  => (string) $in['block'],
				'text' => (string) $in['text'],
			) + ( isset( $in['href'] ) ? array( 'href' => (string) $in['href'] ) : array() ),
			$in,
			(string) $in['page']
		);
	}

	/**
	 * Change a picture.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function set_image( array $in ) {
		if ( ! isset( $in['media'] ) && ! isset( $in['alt'] ) ) {
			return new WP_Error( 'wpbun_nothing_to_do', 'Give "media" (a picture from list_media), "alt", or both.' );
		}
		if ( isset( $in['media'] ) && ! wp_attachment_is_image( (int) $in['media'] ) ) {
			return new WP_Error( 'wpbun_no_picture', 'There is no picture ' . (int) $in['media'] . ' in the media library. list_media shows the pictures.' );
		}

		return WPBun_AI_Builder_Mcp_Run::one(
			array( 'do' => 'set_image' ) + WPBun_AI_Builder_Mcp_Run::target( (string) $in['page'] ) + array( 'key' => (string) $in['block'] )
				+ ( isset( $in['media'] ) ? array( 'image' => array( 'attachment_id' => (int) $in['media'] ) ) : array() )
				+ ( isset( $in['alt'] ) ? array( 'alt' => (string) $in['alt'] ) : array() ),
			$in,
			(string) $in['page']
		);
	}

	/**
	 * Remove a part.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function remove_block( array $in ) {
		return WPBun_AI_Builder_Mcp_Run::one(
			array( 'do' => 'remove_block' ) + WPBun_AI_Builder_Mcp_Run::target( (string) $in['page'] ) + array( 'key' => (string) $in['block'] ),
			$in,
			(string) $in['page']
		);
	}
}
