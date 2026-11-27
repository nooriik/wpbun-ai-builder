<?php
/**
 * The instruction protocol, version 1: what WPBun may ask this plugin to do, and the check every request passes
 * before anything is changed.
 *
 * A request is {"protocol": 1, "id": "...", "dry_run": false, "instructions": [{"do": "...", ...}]}.
 * An instruction carries words, colours, addresses and ids. It never carries markup, CSS, PHP or a file path: the
 * markup of a page comes from the block patterns in this plugin, which escape every value they print.
 *
 * The check is strict: an unknown instruction, an unknown field or a value of the wrong shape refuses the whole
 * request, so a typo never half-applies. Pure PHP: no WordPress function is used here.
 *
 * This class holds the tables and the check of the request itself. The check of each instruction is in
 * WPBun_AI_Builder_Instruction_Checks_Design, _Checks_Content and _Checks_Site (the CHECKS table says which), on
 * the shared checks of WPBun_AI_Builder_Instruction_Check_Helpers.
 *
 * See docs/wordpress-builder/README.md in the WPBun repository, "Instruction protocol".
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Validates instruction requests.
 */
final class WPBun_AI_Builder_Instructions {

	const PROTOCOL = 1;

	/**
	 * Most instructions in one request.
	 */
	const MAX_INSTRUCTIONS = 50;

	/**
	 * Most sections on one page.
	 */
	const MAX_SECTIONS = 30;

	/**
	 * Most bytes of a logo sent inside a request (the file, before base64).
	 */
	const MAX_LOGO_BYTES = 204800;

	/**
	 * Each instruction with the WordPress capability it needs. The handler checks the capability again per target
	 * (for example edit_post on the page that is changed).
	 */
	const CAPABILITIES = array(
		'apply_design'      => 'edit_theme_options',
		'set_brand'         => 'edit_theme_options',
		'set_look'          => 'edit_theme_options',
		'set_site'          => 'manage_options',
		'create_page'       => 'edit_pages',
		'update_block_text' => 'edit_pages',
		'set_menu'          => 'edit_theme_options',
		'publish_site'      => 'publish_pages',
		'undo'              => 'edit_theme_options',
	);

	/**
	 * The fields each instruction may carry, besides `do`.
	 */
	const FIELDS = array(
		'apply_design'      => array( 'design', 'activate_theme', 'template_parts' ),
		'set_brand'         => array( 'colours', 'logo', 'fonts' ),
		'set_look'          => array( 'look' ),
		'set_site'          => array( 'name', 'tagline', 'facts', 'parts' ),
		'create_page'       => array( 'slug', 'title', 'sections', 'status', 'front_page', 'design', 'replace' ),
		'update_block_text' => array( 'page', 'key', 'text' ),
		'set_menu'          => array( 'name', 'items', 'follow_pages', 'place' ),
		'publish_site'      => array( 'pages', 'front_page', 'status' ),
		'undo'              => array( 'entry' ),
	);

	/**
	 * The check of each instruction: called with the instruction, where it is in the request, the function that
	 * records an error, and the known designs. It answers the clean fields.
	 */
	const CHECKS = array(
		'apply_design'      => array( 'WPBun_AI_Builder_Instruction_Checks_Design', 'apply_design' ),
		'set_brand'         => array( 'WPBun_AI_Builder_Instruction_Checks_Design', 'set_brand' ),
		'set_look'          => array( 'WPBun_AI_Builder_Instruction_Checks_Design', 'set_look' ),
		'set_site'          => array( 'WPBun_AI_Builder_Instruction_Checks_Content', 'set_site' ),
		'create_page'       => array( 'WPBun_AI_Builder_Instruction_Checks_Content', 'create_page' ),
		'update_block_text' => array( 'WPBun_AI_Builder_Instruction_Checks_Content', 'update_block_text' ),
		'set_menu'          => array( 'WPBun_AI_Builder_Instruction_Checks_Site', 'set_menu' ),
		'publish_site'      => array( 'WPBun_AI_Builder_Instruction_Checks_Site', 'publish_site' ),
		'undo'              => array( 'WPBun_AI_Builder_Instruction_Checks_Site', 'undo' ),
	);

	/**
	 * Check a request.
	 *
	 * @param mixed $request The decoded JSON body.
	 * @param array $designs What this site has: design slug => list of pattern names.
	 * @return array `ok`, `errors` (list of {at, code, message}), and when ok: `id`, `dry_run`, `instructions`.
	 */
	public static function validate( $request, array $designs ): array {
		$errors = array();
		$fail   = static function ( string $at, string $code, string $message ) use ( &$errors ): void {
			$errors[] = array(
				'at'      => $at,
				'code'    => $code,
				'message' => $message,
			);
		};

		$list = self::envelope( $request, $fail );
		if ( null === $list ) {
			return self::refused( $errors );
		}
		$clean = array();
		foreach ( $list as $index => $instruction ) {
			$before = count( $errors );
			$item   = self::instruction( $instruction, 'instructions.' . $index, $fail, $designs );
			if ( null !== $item && count( $errors ) === $before ) {
				$clean[] = $item;
			}
		}
		if ( array() !== $errors ) {
			return self::refused( $errors );
		}

		return array(
			'ok'           => true,
			'errors'       => array(),
			'id'           => $request['id'],
			'dry_run'      => true === ( $request['dry_run'] ?? false ),
			'instructions' => $clean,
		);
	}

	/**
	 * Check the request around its instructions: an object of protocol 1 with an id and a list of instructions.
	 *
	 * @param mixed    $request The decoded JSON body.
	 * @param callable $fail    Records an error.
	 * @return array|null The list of instructions; null when the request is refused before any of them is read.
	 */
	private static function envelope( $request, callable $fail ) {
		if ( ! WPBun_AI_Builder_Instruction_Check_Helpers::is_object( $request ) ) {
			$fail( 'request', 'malformed', 'The request must be a JSON object.' );

			return null;
		}
		foreach ( array_keys( $request ) as $key ) {
			if ( ! in_array( $key, array( 'protocol', 'id', 'dry_run', 'instructions' ), true ) ) {
				$fail( 'request', 'unknown_field', 'Unknown field: ' . WPBun_AI_Builder_Instruction_Check_Helpers::show( $key ) . '.' );
			}
		}
		if ( ( $request['protocol'] ?? null ) !== self::PROTOCOL ) {
			$fail( 'protocol', 'unsupported_protocol', 'This plugin speaks protocol ' . self::PROTOCOL . '. Update the plugin or send protocol ' . self::PROTOCOL . '.' );

			return null;
		}
		$id = $request['id'] ?? null;
		if ( ! is_string( $id ) || 1 !== preg_match( '/^[A-Za-z0-9_-]{8,64}$/', $id ) ) {
			$fail( 'id', 'bad_id', 'id must be 8 to 64 letters, digits, hyphens or underscores.' );
		}
		if ( isset( $request['dry_run'] ) && ! is_bool( $request['dry_run'] ) ) {
			$fail( 'dry_run', 'bad_value', 'dry_run must be true or false.' );
		}
		$list = $request['instructions'] ?? null;
		if ( ! WPBun_AI_Builder_Instruction_Check_Helpers::is_filled_list( $list ) ) {
			$fail( 'instructions', 'malformed', 'instructions must be a list with at least one instruction.' );

			return null;
		}
		if ( count( $list ) > self::MAX_INSTRUCTIONS ) {
			$fail( 'instructions', 'too_many', 'One request holds at most ' . self::MAX_INSTRUCTIONS . ' instructions.' );

			return null;
		}

		return $list;
	}

	/**
	 * Check one instruction: a known `do`, no field it does not have, and the check of its kind.
	 *
	 * @param mixed    $instruction What was sent.
	 * @param string   $at          Where it is in the request.
	 * @param callable $fail        Records an error.
	 * @param array    $designs     Known designs.
	 * @return array|null The clean instruction, `do` first; null when it could not be read at all.
	 */
	private static function instruction( $instruction, string $at, callable $fail, array $designs ) {
		if ( ! WPBun_AI_Builder_Instruction_Check_Helpers::is_object( $instruction ) ) {
			$fail( $at, 'malformed', 'An instruction must be a JSON object.' );

			return null;
		}
		$do = $instruction['do'] ?? null;
		if ( ! is_string( $do ) || ! isset( self::FIELDS[ $do ] ) ) {
			$fail( $at . '.do', 'unknown_instruction', 'Unknown instruction: ' . WPBun_AI_Builder_Instruction_Check_Helpers::show( $do ) . '. Known: ' . implode( ', ', array_keys( self::FIELDS ) ) . '.' );

			return null;
		}
		foreach ( array_keys( $instruction ) as $key ) {
			if ( 'do' !== $key && ! in_array( $key, self::FIELDS[ $do ], true ) ) {
				$fail( $at, 'unknown_field', $do . ' has no field ' . WPBun_AI_Builder_Instruction_Check_Helpers::show( $key ) . '.' );
			}
		}

		return array( 'do' => $do ) + call_user_func( self::CHECKS[ $do ], $instruction, $at, $fail, $designs );
	}

	/**
	 * The answer for a refused request.
	 *
	 * @param array $errors The errors.
	 */
	private static function refused( array $errors ): array {
		return array(
			'ok'     => false,
			'errors' => $errors,
		);
	}
}
