<?php
/**
 * The answer of a step that can be refused: `ok`, a machine `code`, a `message` for the owner, and whatever else
 * the caller's answers always carry. One shape, so a screen reads every answer the same way.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Answers.
 */
final class WPBun_AI_Builder_Result {

	/**
	 * A refusal.
	 *
	 * @param string $code    Machine code.
	 * @param string $message For the owner: what happened and what to do next.
	 * @param array  $more    The other fields of the caller's answers, at their empty values. Put after the three.
	 */
	public static function no( string $code, string $message, array $more = array() ): array {
		return array(
			'ok'      => false,
			'code'    => $code,
			'message' => $message,
		) + $more;
	}

	/**
	 * Done.
	 *
	 * @param array $more The other fields of the answer. Put after `ok`, `code` and `message`.
	 */
	public static function yes( array $more = array() ): array {
		return array(
			'ok'      => true,
			'code'    => '',
			'message' => '',
		) + $more;
	}
}
