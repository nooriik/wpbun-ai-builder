<?php
/**
 * The settings of a popup: what kind it is, when it opens, how often, and where it shows. One array, stored as the
 * popup's meta field (WPBun_AI_Builder_Options::META_POPUP) and read the same by the tools of Claude, the block
 * editor's side panel and the site.
 *
 *   kind       modal (centred, the page behind dimmed), corner (a small box in a lower corner), top or bottom (a
 *              bar across the page), full (the whole screen)
 *   size       small, medium or large: the width of a modal or a corner box
 *   corner     right or left: the corner of a corner box
 *   padding    normal, or none for a design whose section draws its own space (a picture to the edges)
 *   backdrop   the colour behind a modal (#rrggbb), '' for the plugin's dark grey, none for no backdrop
 *   close      icon (×) or text ("Close")
 *   delay      open after so many seconds on the page (0: not by time)
 *   scroll     open when the visitor scrolled this far down, in per cent (0: not by scrolling)
 *   exit       open when the pointer leaves the top of the window, on a computer
 *   load       open as soon as the page is there
 *   frequency  every (each page view), visit (once until the browser is closed) or days (once every `days` days)
 *   stop_sent  never again in this browser once its form was sent
 *   show       all, only (the pages and kinds listed) or except (everywhere but those)
 *   pages      page ids for `show`
 *   kinds      front, pages, posts, blog, archives, search, notfound
 *   phone      false: the timed openings are skipped on a phone (a link still opens it)
 *   start/end  dates (YYYY-MM-DD, the site's time zone) between which it shows; '' for no limit
 *
 * A link or button to `#popup-<name>` opens a popup whatever these say. What is remembered (shown, sent) is kept in
 * the visitor's browser (localStorage, sessionStorage): no cookie, nothing sent to the site.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The settings of a popup.
 */
final class WPBun_AI_Builder_Popup_Settings {

	/**
	 * Each setting with its default.
	 */
	const DEFAULTS = array(
		'kind'      => 'modal',
		'size'      => 'medium',
		'corner'    => 'right',
		'padding'   => 'normal',
		'backdrop'  => '',
		'close'     => 'icon',
		'delay'     => 0,
		'scroll'    => 0,
		'exit'      => false,
		'load'      => false,
		'frequency' => 'visit',
		'days'      => 7,
		'stop_sent' => true,
		'show'      => 'all',
		'pages'     => array(),
		'kinds'     => array(),
		'phone'     => true,
		'start'     => '',
		'end'       => '',
	);

	/**
	 * The words a setting may take.
	 */
	const CHOICES = array(
		'kind'      => array( 'modal', 'corner', 'top', 'bottom', 'full' ),
		'size'      => array( 'small', 'medium', 'large' ),
		'corner'    => array( 'right', 'left' ),
		'padding'   => array( 'normal', 'none' ),
		'close'     => array( 'icon', 'text' ),
		'frequency' => array( 'every', 'visit', 'days' ),
		'show'      => array( 'all', 'only', 'except' ),
	);

	/**
	 * The kinds of page `kinds` may name.
	 */
	const KINDS = array( 'front', 'pages', 'posts', 'blog', 'archives', 'search', 'notfound' );

	/**
	 * Lowest and highest of each number.
	 */
	const NUMBERS = array(
		'delay'  => array( 0, 600 ),
		'scroll' => array( 0, 100 ),
		'days'   => array( 1, 365 ),
	);

	/**
	 * Check settings strictly: every problem named, nothing guessed. For the tools and the side panel.
	 *
	 * @param mixed $in    The settings given (only the ones to change).
	 * @param array $base  The settings they change (the popup's, or the defaults).
	 * @return array `settings` (all of them), `errors` (sentences).
	 */
	public static function check( $in, array $base = array() ): array {
		$out    = self::clean( $base );
		$errors = array();
		foreach ( is_array( $in ) ? $in : array() as $name => $value ) {
			if ( ! array_key_exists( $name, self::DEFAULTS ) ) {
				$errors[] = 'There is no popup setting "' . $name . '". The settings are ' . implode( ', ', array_keys( self::DEFAULTS ) ) . '.';
				continue;
			}
			$why = self::why( (string) $name, $value );
			if ( '' !== $why ) {
				$errors[] = $why;
				continue;
			}
			$out[ $name ] = self::one( (string) $name, $value );
		}
		if ( '' !== $out['start'] && '' !== $out['end'] && $out['end'] < $out['start'] ) {
			$errors[] = 'end is before start.';
		}

		return array(
			'settings' => $out,
			'errors'   => $errors,
		);
	}

	/**
	 * Settings made whole: every setting there, each a value of its kind (a wrong one is the default). For what was
	 * stored.
	 *
	 * @param mixed $in Settings, or a JSON text of them.
	 * @return array
	 */
	public static function clean( $in ): array {
		if ( is_string( $in ) ) {
			$in = json_decode( $in, true );
		}
		$out = self::DEFAULTS;
		foreach ( is_array( $in ) ? $in : array() as $name => $value ) {
			if ( array_key_exists( $name, self::DEFAULTS ) && '' === self::why( (string) $name, $value ) ) {
				$out[ $name ] = self::one( (string) $name, $value );
			}
		}

		return $out;
	}

	/**
	 * Why a value is wrong for a setting; '' when it is right.
	 *
	 * @param string $name  The setting.
	 * @param mixed  $value The value.
	 */
	private static function why( string $name, $value ): string {
		$default = self::DEFAULTS[ $name ];
		if ( isset( self::CHOICES[ $name ] ) ) {
			return in_array( $value, self::CHOICES[ $name ], true ) ? '' : $name . ' is one of ' . implode( ', ', self::CHOICES[ $name ] ) . '.';
		}
		if ( isset( self::NUMBERS[ $name ] ) ) {
			list( $low, $high ) = self::NUMBERS[ $name ];

			return is_int( $value ) && $value >= $low && $value <= $high ? '' : $name . ' is a whole number from ' . $low . ' to ' . $high . '.';
		}
		if ( is_bool( $default ) ) {
			return is_bool( $value ) ? '' : $name . ' is true or false.';
		}

		return self::why_other( $name, $value );
	}

	/**
	 * Why a colour, a list or a date is wrong; ''.
	 *
	 * @param string $name  The setting.
	 * @param mixed  $value The value.
	 */
	private static function why_other( string $name, $value ): string {
		if ( 'backdrop' === $name ) {
			return is_string( $value ) && 1 === preg_match( '/^(|none|#[0-9a-fA-F]{6})$/', $value ) ? '' : 'backdrop is a colour like #111827, "none" or "".';
		}
		if ( 'pages' === $name ) {
			return is_array( $value ) && count( $value ) <= 100 && array() === array_filter( $value, static fn( $id ) => ! is_int( $id ) || $id <= 0 ) ? '' : 'pages is a list of page ids (at most 100).';
		}
		if ( 'kinds' === $name ) {
			return is_array( $value ) && array() === array_diff( $value, self::KINDS ) ? '' : 'kinds is a list of ' . implode( ', ', self::KINDS ) . '.';
		}

		return is_string( $value ) && ( '' === $value || 1 === preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) ? '' : $name . ' is a date like 2026-12-31, or "".';
	}

	/**
	 * A right value as it is kept.
	 *
	 * @param string $name  The setting.
	 * @param mixed  $value The value.
	 * @return mixed
	 */
	private static function one( string $name, $value ) {
		if ( 'pages' === $name ) {
			return array_values( array_unique( array_map( 'intval', $value ) ) );
		}
		if ( 'kinds' === $name ) {
			return array_values( array_unique( $value ) );
		}

		return 'backdrop' === $name ? strtolower( $value ) : $value;
	}

	/**
	 * Whether a popup opens by itself (not only from a link).
	 *
	 * @param array $settings Whole settings.
	 */
	public static function opens_by_itself( array $settings ): bool {
		return $settings['load'] || $settings['exit'] || $settings['delay'] > 0 || $settings['scroll'] > 0;
	}

	/**
	 * The classes of a popup on the page: its kind, size and corner, and how it looks.
	 *
	 * @param array $settings Whole settings.
	 * @return string[]
	 */
	public static function classes( array $settings ): array {
		$out = array( 'wpbun-popup', 'wpbun-popup--' . $settings['kind'] );
		if ( in_array( $settings['kind'], array( 'modal', 'corner' ), true ) ) {
			$out[] = 'wpbun-popup--' . $settings['size'];
		}
		if ( 'corner' === $settings['kind'] && 'left' === $settings['corner'] ) {
			$out[] = 'wpbun-popup--left';
		}
		if ( 'none' === $settings['padding'] ) {
			$out[] = 'wpbun-popup--flush';
		}

		return $out;
	}

	/**
	 * What the script reads from the popup: when it opens and how often (data-wpbun-popup).
	 *
	 * @param array $settings Whole settings.
	 * @param int   $id       The popup's id (for the numbers; 0 for a popup that is a section of a page).
	 */
	public static function data( array $settings, int $id ): array {
		return array(
			'id'        => $id,
			'delay'     => $settings['delay'],
			'scroll'    => $settings['scroll'],
			'exit'      => $settings['exit'],
			'load'      => $settings['load'],
			'frequency' => $settings['frequency'],
			'days'      => $settings['days'],
			'stopSent'  => $settings['stop_sent'],
			'phone'     => $settings['phone'],
			'backdrop'  => $settings['backdrop'],
			'close'     => $settings['close'],
		);
	}
}
