<?php
/**
 * The drawn icons of the setup wizard, and its bunny: small pictures the steps show, made once here as HTML.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Setup wizard icons.
 */
final class WPBun_AI_Builder_Wizard_Icons {

	/**
	 * The icons (24 pixel grid, 1.75 stroke, the current colour), as Edit with AI draws its own: the size in pixels
	 * and the shapes, by name.
	 */
	const ICONS = array(
		'exit'        => array( 16, '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l-5-5 5-5M5 12h11"/>' ),
		'arrow-right' => array( 16, '<path d="M5 12h14M13 6l6 6-6 6"/>' ),
		'arrow-left'  => array( 16, '<path d="M19 12H5M11 6l-6 6 6 6"/>' ),
		'close'       => array( 18, '<path d="M6 6l12 12M18 6L6 18"/>' ),
		'search'      => array( 16, '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>' ),
		'eye'         => array( 16, '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/>' ),
		'template'    => array( 22, '<rect x="3.5" y="4" width="17" height="16" rx="2"/><path d="M3.5 9h17M10 9v11"/>' ),
		'sparkles'    => array( 22, '<path d="M11 3.5l1.8 4.7 4.7 1.8-4.7 1.8L11 16.5l-1.8-4.7L4.5 10l4.7-1.8zM18.5 15l.9 2.1 2.1.9-2.1.9-.9 2.1-.9-2.1-2.1-.9 2.1-.9z"/>' ),
		'lock'        => array( 14, '<rect x="5" y="10.5" width="14" height="9.5" rx="2"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/>' ),
		'check'       => array( 14, '<path d="M5 12.5l4.5 4.5L19 7.5"/>' ),
		'external'    => array( 16, '<path d="M14 4h6v6M20 4l-9 9M18 14v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4"/>' ),
	);

	/**
	 * One icon as HTML, with the white space around it the page always had; '' for a name that is not an icon.
	 *
	 * @param string $name The icon.
	 */
	public static function html( string $name ): string {
		if ( ! isset( self::ICONS[ $name ] ) ) {
			return '';
		}
		$size = (string) self::ICONS[ $name ][0];

		return "\t\t\t\t" . '<svg class="wwz-icon" viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" aria-hidden="true" focusable="false">' . self::ICONS[ $name ][1] . '</svg>' . "\n\t\t\t\t";
	}

	/**
	 * Every icon as HTML, by name: what a view is given.
	 */
	public static function all(): array {
		$all = array();
		foreach ( array_keys( self::ICONS ) as $name ) {
			$all[ $name ] = self::html( $name );
		}

		return $all;
	}

	/**
	 * The bunny of the WPBun app (BunnyAvatar.jsx), drawn the same way Edit with AI draws it. Decorative.
	 *
	 * @param int  $size    Pixels.
	 * @param bool $working A ring turns around it while something runs.
	 */
	public static function bunny( int $size, bool $working = false ): string {
		return WPBun_AI_Builder_Wizard_Parts::view(
			'bunny',
			array(
				'id'      => 'wwz-bunny-' . wp_rand( 1000, 999999 ),
				'size'    => $size,
				'working' => $working,
			)
		);
	}
}
