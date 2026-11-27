<?php
/**
 * What a site that had an older version of the plugin needs changed once, in numbered steps. The number of the last
 * step a site has been through is kept in an option (WPBun_AI_Builder_Options::SCHEMA); run() goes through the
 * steps after it, in order, when the plugin starts.
 *
 * A step never loses or rewrites a value. It may run twice (two requests at the same moment) and may be cut short:
 * the number is written only after the step is seen to be done, so a step that did not finish runs again with the
 * next request and changes only what is still to change.
 *
 * Step 1, autoload: the small options every request reads are loaded with WordPress's own (autoload on), the large
 * and rarely read ones are not. Only the autoload flag of an option that exists is changed.
 *
 * Step 2, Connect Claude (round 12): the same flags again, now with the four options of the MCP server on the
 * list that is not autoloaded (apps, connections, token hashes, the list of tool calls). They are written that way
 * from the start; the step makes it so on a site where something else stored one of them first.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The upgrade steps.
 */
final class WPBun_AI_Builder_Upgrade {

	/**
	 * The number of the last step.
	 */
	const VERSION = 2;

	/**
	 * Go through the steps this site has not been through. Costs nothing once it has: the number is autoloaded.
	 */
	public static function run(): void {
		self::prime();
		$done = (int) get_option( WPBun_AI_Builder_Options::SCHEMA, 0 );
		if ( $done >= self::VERSION ) {
			return;
		}
		// Steps 1 and 2 are the same routine over the lists as they are now.
		if ( $done < 2 && ! self::autoload() ) {
			return;
		}
		update_option( WPBun_AI_Builder_Options::SCHEMA, self::VERSION, true );
	}

	/**
	 * Read the options every request reads in one query. One that was never stored is not autoloaded, and asked for
	 * by name it costs a query each time; asked for together, the ones not yet loaded cost one query in all, and none
	 * when every one of them is stored.
	 */
	public static function prime(): void {
		if ( function_exists( 'wp_prime_option_caches' ) ) {
			// Every screen of wp-admin also asks whether an email of the contact form failed.
			wp_prime_option_caches( array_merge( WPBun_AI_Builder_Options::autoloaded(), is_admin() ? array( WPBun_AI_Builder_Options::FORM_MAIL ) : array() ) );
		}
	}

	/**
	 * Step 1: set the autoload flag of the options on the two lists of WPBun_AI_Builder_Options. WordPress changes
	 * the flag only (wp_set_option_autoload_values(), WordPress 6.4), and only where it differs.
	 *
	 * @return bool True when every option on the lists that exists has the flag asked for.
	 */
	private static function autoload(): bool {
		if ( ! function_exists( 'wp_set_option_autoload_values' ) ) {
			return false;
		}
		$want = array_fill_keys( WPBun_AI_Builder_Options::autoloaded(), true ) + array_fill_keys( WPBun_AI_Builder_Options::not_autoloaded(), false );
		// The number itself is written by run(), when the step is done.
		unset( $want[ WPBun_AI_Builder_Options::SCHEMA ] );
		wp_set_option_autoload_values( $want );

		return self::autoload_is( $want );
	}

	/**
	 * Whether the stored flags are the ones asked for, read from the database again: an autoloaded option is among
	 * the options WordPress loads together, another is not. An option that does not exist has no flag.
	 *
	 * @param bool[] $want Option name => whether it is autoloaded.
	 */
	private static function autoload_is( array $want ): bool {
		wp_cache_delete( 'alloptions', 'options' );
		$loaded = wp_load_alloptions();
		foreach ( $want as $name => $on ) {
			$is = array_key_exists( $name, $loaded );
			if ( ( $is && ! $on ) || ( ! $is && $on && null !== get_option( $name, null ) ) ) {
				return false;
			}
		}

		return true;
	}
}
