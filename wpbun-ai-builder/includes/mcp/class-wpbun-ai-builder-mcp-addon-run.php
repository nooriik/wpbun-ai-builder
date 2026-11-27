<?php
/**
 * One change through a connection outside protocol 2, as one version of the history: the states of the things it
 * touches (`addon:<slug>` on or off, `addon-data:<slug>` its settings, the add-ons' history in WPBun AI Builder Pro; the blog's
 * `post-extra`, `term` and `comment`, WPBun_AI_Builder_Blog) are read before and after, the version is recorded
 * and signed with the connection, and undo_change puts them back. Things the change made (`made`) were "not there"
 * before. A dry run puts every thing back at once; a tool whose change cannot be put back writes nothing on one.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Changes outside protocol 2 as versions (the blog, settings, pages, SEO and the add-ons all use it, so it stays in
 * the plugin; the name is from the add-ons, which used it first).
 */
final class WPBun_AI_Builder_Mcp_Addon_Run {

	/**
	 * Run a change.
	 *
	 * @param string[] $things What it touches (`addon-data:wpbun-booking`).
	 * @param string   $label  What the change touches, for the connection's log ("bookings").
	 * @param callable $make   Makes the change; answers an array with `changes` (sentences) and more to answer, or
	 *                         a WP_Error. It is called once.
	 * @param bool     $dry    True to check only.
	 * @return array|WP_Error
	 */
	public static function change( array $things, string $label, callable $make, bool $dry ) {
		$before = array();
		foreach ( $things as $thing ) {
			$before[ $thing ] = WPBun_AI_Builder_Edit_History::state( $thing );
		}
		$out = call_user_func( $make );
		if ( is_wp_error( $out ) ) {
			self::put_back( $before );

			return new WP_Error( $out->get_error_code(), rtrim( $out->get_error_message() ) . ' Nothing was changed.' );
		}
		// Things the change made (a new post, a category, a reply) were not there before: `made` names them.
		foreach ( (array) ( $out['made'] ?? array() ) as $thing ) {
			$before[ (string) $thing ] = 0 === strpos( (string) $thing, 'post:' ) ? WPBun_AI_Builder_History_State::gone() : array( 'value' => null, 'hash' => '' );
		}
		$changes = array_values( array_map( 'strval', (array) ( $out['changes'] ?? array() ) ) );
		unset( $out['changes'], $out['made'] );
		$version = '';
		if ( $dry ) {
			self::put_back( $before );
		} else {
			$after = array();
			foreach ( $before as $thing => $state ) {
				$after[ $thing ] = array(
					'before' => $state,
					'after'  => WPBun_AI_Builder_Edit_History::state( $thing ),
				);
			}
			$version = WPBun_AI_Builder_Edit_History::record(
				array(
					'things'  => $after,
					'changes' => $changes,
				)
			);
			WPBun_AI_Builder_Mcp_Run::sign( $version );
		}
		WPBun_AI_Builder_Mcp_Run::touched( $label, $version );

		return array(
			'ok'       => true,
			'dry_run'  => $dry,
			'changed'  => '' === $version && ! $dry ? array() : $changes,
			'version'  => '' === $version ? null : $version,
			'warnings' => array_values( (array) ( $out['warnings'] ?? array() ) ),
			'history'  => WPBun_AI_Builder_Mcp_Run::reach(),
		) + array_diff_key( $out, array( 'warnings' => true ) );
	}

	/**
	 * Every thing back to its state before.
	 *
	 * @param array $before Thing => state.
	 */
	private static function put_back( array $before ): void {
		foreach ( $before as $thing => $state ) {
			WPBun_AI_Builder_Edit_History::put( $thing, $state );
		}
	}

	/**
	 * Keys a connection may never send to an add-on: payment keys, secrets, card and bank details.
	 *
	 * @param mixed  $in   What was sent (nested arrays are looked through).
	 * @param string $what What it is, for the message.
	 * @return WP_Error|null
	 */
	public static function refuse_secrets( $in, string $what ) {
		if ( ! is_array( $in ) ) {
			return null;
		}
		foreach ( $in as $key => $value ) {
			if ( is_string( $key ) && 1 === preg_match( '/(key|secret|token|password|passwd|card|iban|bic|swift|account|bank|routing|sort_code|cvc|cvv|webhook)/i', $key ) ) {
				/* translators: 1: the setting, 2: what. */
				return new WP_Error( 'wpbun_no_secrets', sprintf( '%1$s in %2$s is not set through a connection: payment keys, passwords, card and bank details are entered by the owner in WordPress only. Nothing was changed.', $key, $what ) );
			}
			$deeper = self::refuse_secrets( $value, $what );
			if ( null !== $deeper ) {
				return $deeper;
			}
		}

		return null;
	}
}
