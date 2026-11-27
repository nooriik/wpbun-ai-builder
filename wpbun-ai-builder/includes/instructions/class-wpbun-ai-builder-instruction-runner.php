<?php
/**
 * Checks a request of protocol 1 and runs its instructions, one after the other.
 *
 * What is the same for every instruction is here, once: the protocol check before anything runs, the capability of
 * the current user, the flag that keeps the plugin's own hooks out of the way, the catch that keeps the answer when
 * a step stops with a PHP error, and the entry in the undo list when a step changed something. What an instruction
 * does is in its own class (WPBun_AI_Builder_Instruction).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Runs instructions.
 */
final class WPBun_AI_Builder_Instruction_Runner {

	/**
	 * Each instruction with the class that carries it out.
	 */
	const INSTRUCTIONS = array(
		'apply_design'      => 'WPBun_AI_Builder_Instruction_Apply_Design',
		'set_brand'         => 'WPBun_AI_Builder_Instruction_Set_Brand',
		'set_look'          => 'WPBun_AI_Builder_Instruction_Set_Look',
		'set_site'          => 'WPBun_AI_Builder_Instruction_Set_Site',
		'create_page'       => 'WPBun_AI_Builder_Instruction_Create_Page',
		'update_block_text' => 'WPBun_AI_Builder_Instruction_Update_Block_Text',
		'set_menu'          => 'WPBun_AI_Builder_Instruction_Set_Menu',
		'publish_site'      => 'WPBun_AI_Builder_Instruction_Publish_Site',
		'undo'              => 'WPBun_AI_Builder_Instruction_Undo',
	);

	/**
	 * True while a request is being carried out, so the plugin's own hooks leave the instruction's work alone.
	 *
	 * @var bool
	 */
	private static $busy = false;

	/**
	 * Whether a request is being carried out right now.
	 */
	public static function busy(): bool {
		return self::$busy;
	}

	/**
	 * Check and run a request.
	 *
	 * @param mixed $request The decoded JSON body.
	 * @return array The answer: protocol, id, ok, results or errors.
	 */
	public static function handle( $request ): array {
		$checked = WPBun_AI_Builder_Instructions::validate( $request, WPBun_AI_Builder_Designs::known() );
		if ( ! $checked['ok'] ) {
			return array(
				'protocol' => WPBun_AI_Builder_Instructions::PROTOCOL,
				'ok'       => false,
				'errors'   => $checked['errors'],
				'results'  => array(),
			);
		}

		$results = array();
		$ok      = true;
		foreach ( $checked['instructions'] as $instruction ) {
			// One failed: the rest is not attempted, so a page is never built on a design that was not applied.
			$result    = $ok ? self::step( $instruction, $checked['dry_run'] ) : array(
				'do'      => $instruction['do'],
				'ok'      => false,
				'skipped' => true,
			);
			$ok        = $ok && $result['ok'];
			$results[] = $result;
		}

		return array(
			'protocol' => WPBun_AI_Builder_Instructions::PROTOCOL,
			'id'       => $checked['id'],
			'ok'       => $ok,
			'dry_run'  => $checked['dry_run'],
			'results'  => $results,
		);
	}

	/**
	 * One instruction: the capability, the work, and its line of the answer.
	 *
	 * @param array $instruction The checked instruction.
	 * @param bool  $dry         True to check only.
	 * @return array `do`, `ok`, then `error` or what the instruction reports, with the id of its undo entry.
	 */
	private static function step( array $instruction, bool $dry ): array {
		$do = $instruction['do'];
		if ( ! current_user_can( WPBun_AI_Builder_Instructions::CAPABILITIES[ $do ] ) ) {
			$outcome = new WP_Error( 'wpbun_forbidden', __( 'Your WordPress account is not allowed to do this.', 'wpbun-ai-builder' ) );
		} else {
			$outcome = self::carry_out( $instruction, $dry );
		}

		if ( is_wp_error( $outcome ) ) {
			return array(
				'do'    => $do,
				'ok'    => false,
				'error' => array(
					'code'    => preg_replace( '/^wpbun_/', '', (string) $outcome->get_error_code() ),
					'message' => $outcome->get_error_message(),
				),
			);
		}

		$undo = $outcome['undo'] ?? null;
		unset( $outcome['undo'] );
		$result = array(
			'do' => $do,
			'ok' => true,
		) + $outcome;
		if ( ! $dry && is_array( $undo ) && ! empty( $outcome['changed'] ) ) {
			$result['undo'] = WPBun_AI_Builder_Undo_Log::add( $do, $undo );
		}

		return $result;
	}

	/**
	 * Run the class of an instruction. While it runs, the plugin's own hooks (the footer after a status change)
	 * stay out of its way.
	 *
	 * @param array $instruction The checked instruction.
	 * @param bool  $dry         True to check only.
	 * @return array|WP_Error
	 */
	private static function carry_out( array $instruction, bool $dry ) {
		$do         = $instruction['do'];
		$class      = self::INSTRUCTIONS[ $do ];
		self::$busy = true;
		try {
			$outcome = ( new $class() )->run( $instruction, $dry );
		} catch ( Throwable $e ) {
			// A PHP error inside one step must not lose the answer for the steps before it: they changed
			// the site and their undo ids are in this answer. The reason goes to the PHP error log.
			error_log( 'WPBun AI Builder: ' . $do . ' stopped: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			$outcome = new WP_Error( 'wpbun_step_failed', __( 'This step stopped with an error on the site, so the steps after it were not run. The PHP error log of the site says why.', 'wpbun-ai-builder' ) );
		}
		self::$busy = false;

		return $outcome;
	}
}
