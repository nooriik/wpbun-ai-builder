<?php
/**
 * The sentence the overview shows once after a change made from it: kept for a minute for the person who made the
 * change, shown on the next screen, then forgotten.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The overview's one-time notice.
 */
final class WPBun_AI_Builder_Admin_Notice {

	/**
	 * The start of the transient's name; the person's id follows.
	 */
	private const PREFIX = 'wpbun_ai_builder_notice_';

	/**
	 * Keep a sentence for the overview, which is reloaded after a change.
	 *
	 * @param string $text The sentence.
	 */
	public static function keep( string $text ): void {
		set_transient(
			self::PREFIX . get_current_user_id(),
			array(
				'ok'   => true,
				'text' => $text,
			),
			60
		);
	}

	/**
	 * The sentence kept for this person, taken away as it is read: false when there is none.
	 *
	 * @return mixed What was kept.
	 */
	public static function take() {
		$notice = get_transient( self::PREFIX . get_current_user_id() );
		delete_transient( self::PREFIX . get_current_user_id() );

		return $notice;
	}
}
