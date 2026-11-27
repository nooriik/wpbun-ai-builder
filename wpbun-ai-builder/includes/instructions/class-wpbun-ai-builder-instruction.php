<?php
/**
 * One instruction of protocol 1: a class that carries out one kind of request.
 *
 * An instruction arrives checked (WPBun_AI_Builder_Instructions) and with the capability of its kind already asked
 * (WPBun_AI_Builder_Instruction_Runner). It does one thing, can be sent twice with the same result, and says how to
 * take its change back.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * An instruction.
 */
interface WPBun_AI_Builder_Instruction {

	/**
	 * Carry the instruction out.
	 *
	 * @param array $in  The checked instruction, with its `do`.
	 * @param bool  $dry True to check only: nothing on the site may change.
	 * @return array|WP_Error The answer: `changed`, what the instruction reports, and `undo` (what it was before,
	 *                        which the runner keeps in the undo list and leaves out of the answer).
	 */
	public function run( array $in, bool $dry );
}
