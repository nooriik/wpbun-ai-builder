<?php
/**
 * The resources: the same reading as the read tools, for clients that list resources. The site, the overview of
 * the design guide and the rules of writing; one section of the design and one page by a template.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * MCP resources.
 */
final class WPBun_AI_Builder_Mcp_Resources {

	/**
	 * The fixed resources.
	 *
	 * @return array[]
	 */
	public static function listing(): array {
		$rows = array(
			'wpbun://site'           => array( 'The site', 'Name, design, business facts, pages and menu of this website.' ),
			'wpbun://guide/overview' => array( 'Design guide: overview', 'Every section of the design in use, in a line.' ),
			'wpbun://guide/pages'    => array( 'Design guide: pages', 'The page kinds with their recommended sections.' ),
			'wpbun://guide/writing'  => array( 'Design guide: writing', 'The rules for the words of a page.' ),
		);
		$out  = array();
		foreach ( $rows as $uri => $row ) {
			$out[] = array(
				'uri'         => $uri,
				'name'        => substr( $uri, 8 ),
				'title'       => $row[0],
				'description' => $row[1],
				'mimeType'    => 'application/json',
			);
		}

		return $out;
	}

	/**
	 * The resources with a name in their address.
	 *
	 * @return array[]
	 */
	public static function templates(): array {
		return array(
			array(
				'uriTemplate' => 'wpbun://guide/section/{name}',
				'name'        => 'guide/section',
				'title'       => 'Design guide: one section',
				'description' => 'The content shape, limits and an example of one section of the design.',
				'mimeType'    => 'application/json',
			),
			array(
				'uriTemplate' => 'wpbun://page/{path}',
				'name'        => 'page',
				'title'       => 'One page',
				'description' => 'A page with its sections, texts and pictures.',
				'mimeType'    => 'application/json',
			),
		);
	}

	/**
	 * Read one resource.
	 *
	 * @param mixed $uri Its address.
	 * @return array|null The result, or null when there is none.
	 */
	public static function read( $uri ) {
		if ( ! is_string( $uri ) || 0 !== strpos( $uri, 'wpbun://' ) || strlen( $uri ) > 300 ) {
			return null;
		}
		$path = substr( $uri, 8 );
		$read = 'WPBun_AI_Builder_Mcp_Tools_Read';
		if ( 'site' === $path ) {
			$data = $read::get_site( array() );
		} elseif ( in_array( $path, array( 'guide/overview', 'guide/pages', 'guide/writing' ), true ) ) {
			$data = $read::get_design_guide( array( 'part' => substr( $path, 6 ) ) );
		} elseif ( 1 === preg_match( '#^guide/section/([a-z0-9-]{1,60})$#', $path, $m ) ) {
			$data = $read::get_design_guide(
				array(
					'part'  => 'sections',
					'names' => array( $m[1] ),
				)
			);
		} elseif ( 1 === preg_match( '#^page/([A-Za-z0-9/_-]{1,200})$#', $path, $m ) ) {
			$data = $read::get_page(
				array(
					'page'   => $m[1],
					'detail' => 'content',
				)
			);
		} else {
			return null;
		}
		if ( is_wp_error( $data ) ) {
			return null;
		}

		return array(
			'contents' => array(
				array(
					'uri'      => $uri,
					'mimeType' => 'application/json',
					'text'     => (string) wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ),
				),
			),
		);
	}
}
