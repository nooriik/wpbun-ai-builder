<?php
/**
 * "Get Free WPBun Pro": what WPBun AI Builder Pro adds, and where to get it. Shown by the free plugin in three
 * places only: the last entry of its admin menu (WPBun_AI_Builder_Get_Pro_Screen), the Welcome step of the setup
 * wizard, and one notice on the Plugins screen after activation that the person can close for good
 * (WPBun_AI_Builder_Pro_Notice). Nothing is tracked and nothing is sent: the button is a plain link.
 *
 * While Pro is active it says so through the filter FILTER (false), and none of them shows.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The Pro offer's words and link.
 */
final class WPBun_AI_Builder_Pro_Offer {

	/**
	 * Whether the offer shows: true until WPBun AI Builder Pro is active.
	 */
	const FILTER = 'wpbun_ai_builder_show_get_pro';

	/**
	 * Where the button goes: WPBun sends a signed-out visitor to sign up, then to the Pro download.
	 */
	const URL = 'https://app.wpbun.com/wordpress/pro';

	/**
	 * Whether the offer shows on this site.
	 */
	public static function shown(): bool {
		return (bool) apply_filters( self::FILTER, true );
	}

	/**
	 * The offer's title.
	 */
	public static function title(): string {
		return __( 'Get Free WPBun Pro', 'wpbun-ai-builder' );
	}

	/**
	 * What Pro adds, one line each.
	 *
	 * @return string[]
	 */
	public static function points(): array {
		return array(
			__( 'All templates', 'wpbun-ai-builder' ),
			__( 'Add-ons', 'wpbun-ai-builder' ),
			__( 'Your Claude key kept on WPBun, not on this site', 'wpbun-ai-builder' ),
			__( 'AI credits, later', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * The price line.
	 */
	public static function price(): string {
		return __( 'Free now with a WPBun account. $39 later.', 'wpbun-ai-builder' );
	}

	/**
	 * The button's words.
	 */
	public static function button(): string {
		return __( 'Create your free WPBun account', 'wpbun-ai-builder' );
	}
}
