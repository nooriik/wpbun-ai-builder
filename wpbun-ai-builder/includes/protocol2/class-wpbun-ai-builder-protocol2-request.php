<?php
/**
 * One request of protocol 2, from the check to the answer.
 *
 * A request is ONE turn. Its instructions run one after the other on working copies
 * (WPBun_AI_Builder_Protocol2_Workspace); the copies are stored at the end; everything the request changed is one
 * entry of the version history. When one instruction fails, the rest is skipped and what the earlier ones stored is
 * put back, so a turn is never half applied.
 *
 * What is the same for every instruction is here, once: the check of the request, the catch that keeps the answer
 * when a step stops with a PHP error, and the list of what to put back. How a turn ends (stored, put back or
 * recorded) is in WPBun_AI_Builder_Protocol2_Turn_End. What an instruction does is in the class the tables name:
 * INSTRUCTIONS here, and the tables of WPBun_AI_Builder_Protocol2_Dynamic and WPBun_AI_Builder_Protocol2_Seo for
 * theirs.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Checks and runs a request of protocol 2.
 */
final class WPBun_AI_Builder_Protocol2_Request {

	/**
	 * Each instruction of protocol 2's own with what carries it out: fn( array $in, string $id, bool $dry ).
	 */
	const INSTRUCTIONS = array(
		'read_site'         => array( 'WPBun_AI_Builder_Protocol2_Reads', 'site' ),
		'read_page'         => array( 'WPBun_AI_Builder_Protocol2_Reads', 'page' ),
		'update_block_text' => array( 'WPBun_AI_Builder_Protocol2_Text_Ops', 'update_block_text' ),
		'set_image'         => array( 'WPBun_AI_Builder_Protocol2_Text_Ops', 'set_image' ),
		'remove_block'      => array( 'WPBun_AI_Builder_Protocol2_Text_Ops', 'remove_block' ),
		'add_section'       => array( 'WPBun_AI_Builder_Protocol2_Section_Ops', 'add' ),
		'remove_section'    => array( 'WPBun_AI_Builder_Protocol2_Section_Ops', 'remove' ),
		'move_section'      => array( 'WPBun_AI_Builder_Protocol2_Section_Ops', 'move' ),
		'replace_section'   => array( 'WPBun_AI_Builder_Protocol2_Section_Ops', 'replace' ),
		'create_post'       => array( 'WPBun_AI_Builder_Protocol2_Post_Ops', 'create' ),
		'setup_blog'        => array( 'WPBun_AI_Builder_Protocol2_Blog_Setup', 'setup' ),
		'undo_turn'         => array( 'WPBun_AI_Builder_Protocol2_Legacy_Bridge', 'undo_turn' ),
		'set_part'          => array( 'WPBun_AI_Builder_Protocol2_Part_Ops', 'set' ),
	);

	/**
	 * Check and run a request.
	 *
	 * @param mixed $request The decoded JSON body.
	 * @return array The answer.
	 */
	public static function handle( $request ): array {
		$refused = self::check( $request );
		if ( null !== $refused ) {
			return $refused;
		}
		$id   = $request['id'];
		$list = $request['instructions'];
		$dry  = ! empty( $request['dry_run'] );

		WPBun_AI_Builder_Protocol2_Workspace::reset();
		$capture = self::capture( $list, $dry );
		$turn    = self::run_all( $list, $id, $dry );
		$answer  = WPBun_AI_Builder_Protocol2_Turn_End::finish( $turn, $id, $dry, $capture );
		WPBun_AI_Builder_Protocol2_Workspace::reset();

		return $answer;
	}

	/**
	 * The answer to a request that is not carried out.
	 *
	 * @param string $at      What is wrong: `id`, `instructions[2].do`.
	 * @param string $code    The error's code.
	 * @param string $message The error's message.
	 */
	private static function refuse( string $at, string $code, string $message ): array {
		return array(
			'protocol' => WPBun_AI_Builder_Protocol2::PROTOCOL,
			'ok'       => false,
			'errors'   => array(
				array(
					'at'      => $at,
					'code'    => $code,
					'message' => $message,
				),
			),
			'results'  => array(),
		);
	}

	/**
	 * Check the shape of a request: the protocol, the id, the list, each instruction's name and fields.
	 *
	 * @param mixed $request The decoded JSON body.
	 * @return array|null The refusal, or null when the request can run.
	 */
	private static function check( $request ): ?array {
		$fields = WPBun_AI_Builder_Protocol2::FIELDS;
		$most   = WPBun_AI_Builder_Protocol2::MAX_INSTRUCTIONS;
		if ( ! is_array( $request ) || WPBun_AI_Builder_Protocol2::PROTOCOL !== ( $request['protocol'] ?? null ) ) {
			return self::refuse( 'protocol', 'unsupported_protocol', 'This route takes protocol 2.' );
		}
		$id = $request['id'] ?? '';
		if ( ! is_string( $id ) || 1 !== preg_match( '/^[A-Za-z0-9_-]{8,64}$/', $id ) ) {
			return self::refuse( 'id', 'bad_id', 'The id must be 8 to 64 letters, digits, hyphens or underscores.' );
		}
		$list = $request['instructions'] ?? null;
		if ( ! is_array( $list ) || array() === $list || count( $list ) > $most || array_values( $list ) !== $list ) {
			return self::refuse( 'instructions', 'bad_instructions', 'Send a list of 1 to ' . $most . ' instructions.' );
		}
		foreach ( $list as $n => $in ) {
			$do = is_array( $in ) ? ( $in['do'] ?? null ) : null;
			if ( ! is_string( $do ) || ( ! isset( $fields[ $do ] ) && ! in_array( $do, WPBun_AI_Builder_Protocol2::PROTOCOL_1, true ) ) ) {
				return self::refuse( "instructions[$n].do", 'unknown_instruction', 'Protocol 2 has no such instruction.' );
			}
			if ( isset( $fields[ $do ] ) ) {
				foreach ( array_keys( $in ) as $field ) {
					if ( 'do' !== $field && ! in_array( $field, $fields[ $do ], true ) ) {
						return self::refuse( "instructions[$n].$field", 'unknown_field', 'This instruction has no such field.' );
					}
				}
			}
		}

		return null;
	}

	/**
	 * A request that carries a step of protocol 1 or sets up the blog may change the menu, the colours, site
	 * settings and other pages: what all of that holds now is read first, so the history knows what changed.
	 *
	 * @param array $list The instructions.
	 * @param bool  $dry  True to check only.
	 * @return mixed What the history captured, or null when the request cannot change any of it.
	 */
	private static function capture( array $list, bool $dry ) {
		foreach ( $list as $in ) {
			if ( ! $dry && ( in_array( $in['do'], WPBun_AI_Builder_Protocol2::PROTOCOL_1, true ) || 'setup_blog' === $in['do'] || in_array( $in['do'], WPBun_AI_Builder_Protocol2_Dynamic::SITE_WIDE, true ) || in_array( $in['do'], WPBun_AI_Builder_Protocol2_Seo::SITE_WIDE, true ) ) ) {
				$history = WPBun_AI_Builder_Protocol2_Above::history();

				return $history::capture();
			}
		}

		return null;
	}

	/**
	 * Run one instruction of the request: protocol 1's by its handler, the rest by what the tables name.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	private static function run( array $in, string $id, bool $dry ) {
		$do = $in['do'];
		if ( in_array( $do, WPBun_AI_Builder_Protocol2::PROTOCOL_1, true ) ) {
			return WPBun_AI_Builder_Protocol2_Legacy_Bridge::protocol_1( $in, $id, $dry );
		}
		if ( isset( WPBun_AI_Builder_Protocol2_Dynamic::FIELDS[ $do ] ) ) {
			// The blog's extras, content types, listings, carousels, search and pillar pages (round 5).
			return WPBun_AI_Builder_Protocol2_Dynamic::run( $in, $id, $dry );
		}
		if ( isset( WPBun_AI_Builder_Protocol2_Site_Icon::FIELDS[ $do ] ) ) {
			return WPBun_AI_Builder_Protocol2_Site_Icon::run( $in, $id, $dry );
		}
		if ( isset( WPBun_AI_Builder_Popup_Ops::FIELDS[ $do ] ) ) {
			// Popups: set_popup, remove_popup (includes/popups/).
			return WPBun_AI_Builder_Popup_Ops::run( $in, $id, $dry );
		}
		if ( isset( WPBun_AI_Builder_Protocol2_Seo::FIELDS[ $do ] ) ) {
			// SEO: read_seo, set_seo, set_site_seo, create_seo_page.
			return WPBun_AI_Builder_Protocol2_Seo::run( $in, $id, $dry );
		}

		return call_user_func( self::INSTRUCTIONS[ $do ], $in, $id, $dry );
	}

	/**
	 * Run one instruction of this protocol (or of protocol 1) inside the request that is running. Used by the
	 * instructions that are built from the ones here: add_listing is an add_section with a pattern picked and
	 * filled, create_pillar_page a create_page and more.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function step( array $in, string $id, bool $dry ) {
		$do = is_string( $in['do'] ?? null ) ? $in['do'] : '';
		if ( in_array( $do, WPBun_AI_Builder_Protocol2::PROTOCOL_1, true ) ) {
			return WPBun_AI_Builder_Protocol2_Legacy_Bridge::protocol_1( $in, $id, $dry );
		}
		if ( ! isset( self::INSTRUCTIONS[ $do ] ) ) {
			return new WP_Error( 'wpbun_unknown_instruction', 'Protocol 2 has no such instruction.' );
		}

		return call_user_func( self::INSTRUCTIONS[ $do ], $in, $id, $dry );
	}

	/**
	 * Run the instructions one after the other. After one that failed, the rest is skipped.
	 *
	 * @param array  $list The instructions.
	 * @param string $id   The request's id.
	 * @param bool   $dry  True to check only.
	 * @return array The turn: `ok`, `results`, `changes` (one line each), and what there is to put back: `handler`
	 *               (entries of protocol 1's undo list), `created` (posts), `options` (name => value before),
	 *               `extra` (thing of the history => its state before, for what is neither a page's content nor a
	 *               plain option: the SEO fields of a page, `seo:ID`).
	 */
	private static function run_all( array $list, string $id, bool $dry ): array {
		$turn = array(
			'ok'      => true,
			'results' => array(),
			'changes' => array(),
			'handler' => array(),
			'created' => array(),
			'options' => array(),
			'extra'   => array(),
		);
		foreach ( $list as $in ) {
			$do = $in['do'];
			if ( ! $turn['ok'] ) {
				$turn['results'][] = array(
					'do'      => $do,
					'ok'      => false,
					'skipped' => true,
				);
				continue;
			}
			try {
				$outcome = self::run( $in, $id, $dry );
			} catch ( Throwable $e ) {
				error_log( 'WPBun AI Builder: ' . $do . ' stopped: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				$outcome = new WP_Error( 'wpbun_step_failed', __( 'This step stopped with an error on the site. The PHP error log of the site says why.', 'wpbun-ai-builder' ) );
			}
			$turn = self::take( $turn, $do, $outcome );
		}

		return $turn;
	}

	/**
	 * Put what one instruction answered into the turn.
	 *
	 * @param array          $turn    The turn so far.
	 * @param string         $do      The instruction's name.
	 * @param array|WP_Error $outcome What it answered.
	 * @return array The turn.
	 */
	private static function take( array $turn, string $do, $outcome ): array {
		if ( is_wp_error( $outcome ) ) {
			$turn['ok']        = false;
			$turn['results'][] = array(
				'do'    => $do,
				'ok'    => false,
				'error' => array(
					'code'    => preg_replace( '/^wpbun_/', '', (string) $outcome->get_error_code() ),
					'message' => $outcome->get_error_message(),
				),
			);

			return $turn;
		}
		if ( isset( $outcome['handler_undo'] ) ) {
			$turn['handler'][] = (string) $outcome['handler_undo'];
		}
		if ( isset( $outcome['created'] ) ) {
			$turn['created'][] = (int) $outcome['created'];
		}
		// An instruction built from several steps of protocol 1 (a pillar page with child pages) has more to undo.
		foreach ( (array) ( $outcome['handler_undos'] ?? array() ) as $more ) {
			$turn['handler'][] = (string) $more;
		}
		unset( $outcome['handler_undo'], $outcome['handler_undos'], $outcome['created'] );
		if ( isset( $outcome['options'] ) ) {
			$turn['options'] += $outcome['options'];
			unset( $outcome['options'] );
		}
		if ( isset( $outcome['things'] ) ) {
			$turn['extra'] += (array) $outcome['things'];
			unset( $outcome['things'] );
		}
		if ( ! empty( $outcome['changed'] ) && isset( $outcome['change'] ) ) {
			$turn['changes'][] = (string) $outcome['change'];
		}
		$turn['results'][] = array(
			'do' => $do,
			'ok' => true,
		) + $outcome;

		return $turn;
	}
}
