<?php
/**
 * The tools of the MCP server: 24, one per thing an owner would ask for. Reading and writing never share a tool,
 * and what takes something away has a tool of its own, so the mark "destructive" is true.
 *
 * A row says: `title`, `about` (what the tool does), `scope` (the permission a connection needs), `kind`
 * (`read`, `write`, or `destructive`), `again` (true when a second call with the same arguments changes nothing),
 * `open` (true when it reaches outside the site or makes something public), `fields` and `needs` (its arguments),
 * `run` (what carries it out). The rows are in WPBun_AI_Builder_Mcp_Defs_Read and _Defs_Write.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The tool list.
 */
final class WPBun_AI_Builder_Mcp_Tools {

	/**
	 * Every tool, by name: the plugin's own, and what the filter `wpbun_ai_builder_mcp_tools` adds (the add-on, shop
	 * and booking tools of WPBun AI Builder Pro). A row the filter adds has the same shape as the plugin's own.
	 *
	 * @return array[]
	 */
	public static function all(): array {
		$own = WPBun_AI_Builder_Mcp_Defs_Read::rows() + WPBun_AI_Builder_Mcp_Defs_Write::rows() + WPBun_AI_Builder_Mcp_Defs_Pages::rows() + WPBun_AI_Builder_Mcp_Defs_Source::rows() + WPBun_AI_Builder_Mcp_Defs_Content::rows() + WPBun_AI_Builder_Mcp_Defs_Seo_More::rows() + WPBun_AI_Builder_Mcp_Defs_Blog::rows() + WPBun_AI_Builder_Mcp_Defs_Blog_More::rows() + WPBun_AI_Builder_Mcp_Defs_Site::rows() + WPBun_AI_Builder_Mcp_Defs_Custom::rows() + WPBun_AI_Builder_Mcp_Defs_Popups::rows() + WPBun_AI_Builder_Mcp_Defs_Transfer::rows();
		$all = function_exists( 'apply_filters' ) ? apply_filters( 'wpbun_ai_builder_mcp_tools', $own ) : $own;
		$out = array();
		foreach ( is_array( $all ) ? $all : $own as $name => $tool ) {
			if ( is_string( $name ) && is_array( $tool ) && isset( $tool['scope'], $tool['kind'], $tool['run'] ) ) {
				$out[ $name ] = $tool;
			}
		}

		return $out;
	}

	/**
	 * One tool.
	 *
	 * @param string $name Its name.
	 * @return array|null
	 */
	public static function get( string $name ) {
		return self::all()[ $name ] ?? null;
	}

	/**
	 * The schema of a tool's arguments. Every tool that writes also takes `dry_run`.
	 *
	 * @param array $tool Its row.
	 */
	public static function input( array $tool ): array {
		$fields = (array) $tool['fields'];
		if ( 'read' !== $tool['kind'] ) {
			$fields['dry_run'] = WPBun_AI_Builder_Mcp_Schema::flag( 'True to check only: nothing is changed, and the answer says whether it would work.' );
		}

		return WPBun_AI_Builder_Mcp_Schema::fields( $fields, (array) ( $tool['needs'] ?? array() ) );
	}

	/**
	 * The tools a connection may use, as MCP lists them.
	 *
	 * @param string[] $scopes What the connection may do.
	 * @return array[]
	 */
	public static function listing( array $scopes ): array {
		$out = array();
		foreach ( self::all() as $name => $tool ) {
			// A tool of an add-on (`when`) is listed only while that add-on is on.
			if ( in_array( $tool['scope'], $scopes, true ) && ( ! isset( $tool['when'] ) || call_user_func( $tool['when'] ) ) ) {
				$out[] = self::entry( (string) $name, $tool );
			}
		}

		return $out;
	}

	/**
	 * One tool as MCP lists it.
	 *
	 * @param string $name Its name.
	 * @param array  $tool Its row.
	 */
	public static function entry( string $name, array $tool ): array {
		$read  = 'read' === $tool['kind'];
		$entry = array(
			'name'         => $name,
			'title'        => (string) $tool['title'],
			'description'  => (string) $tool['about'],
			'inputSchema'  => self::input( $tool ),
			'outputSchema' => $read ? array( 'type' => 'object' ) : self::written(),
			'annotations'  => array(
				'title'           => (string) $tool['title'],
				'readOnlyHint'    => $read,
				'destructiveHint' => 'destructive' === $tool['kind'],
				'idempotentHint'  => $read || ! empty( $tool['again'] ),
				'openWorldHint'   => ! empty( $tool['open'] ),
			),
		);
		if ( ! empty( $tool['ask'] ) ) {
			// Claude asks the owner each time before it calls this one.
			$entry['_meta'] = array( 'anthropic/requiresUserInteraction' => true );
		}

		return $entry;
	}

	/**
	 * What every tool that writes answers.
	 */
	private static function written(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'ok'       => array( 'type' => 'boolean' ),
				'dry_run'  => array( 'type' => 'boolean' ),
				'changed'  => array(
					'type'        => 'array',
					'description' => 'What changed, one sentence each.',
					'items'       => array( 'type' => 'string' ),
				),
				'version'  => array(
					'type'        => array( 'string', 'null' ),
					'description' => 'The id of the version this made, for undo_change. Null when nothing changed.',
				),
				'warnings' => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
				'history'  => array(
					'type'        => 'object',
					'description' => 'How far back undo_change reaches now: can_undo (how many changes), oldest_version, oldest_at, keeps.',
				),
			),
			'required'   => array( 'ok', 'changed', 'version', 'warnings' ),
		);
	}
}
