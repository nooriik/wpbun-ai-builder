<?php
/**
 * The checks of the instructions that set how the site looks: apply_design, set_look and set_brand.
 * Pure PHP: no WordPress function is used here.
 *
 * Every check takes the instruction, where it is in the request, the function that records an error, and the known
 * designs (design slug => list of pattern names). It answers the clean fields.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Checks apply_design, set_look and set_brand.
 */
final class WPBun_AI_Builder_Instruction_Checks_Design {

	/**
	 * Check apply_design.
	 *
	 * @param array    $in      The instruction.
	 * @param string   $at      Where it is in the request.
	 * @param callable $fail    Records an error.
	 * @param array    $designs Known designs.
	 */
	public static function apply_design( array $in, string $at, callable $fail, array $designs ): array {
		$design = WPBun_AI_Builder_Instruction_Check_Helpers::design( $in['design'] ?? null, $at . '.design', $fail, $designs );
		foreach ( array( 'activate_theme', 'template_parts' ) as $flag ) {
			if ( isset( $in[ $flag ] ) && ! is_bool( $in[ $flag ] ) ) {
				$fail( $at . '.' . $flag, 'bad_value', $flag . ' must be true or false.' );
			}
		}

		return array(
			'design'         => $design,
			'activate_theme' => true === ( $in['activate_theme'] ?? false ),
			'template_parts' => false !== ( $in['template_parts'] ?? true ),
		);
	}

	/**
	 * Check set_look (round 9): the look is a map with exactly the fields of a look (and maybe its optional ones). Its values are checked against
	 * the design in use when it is applied (WPBun_AI_Builder_Look::check), where the font pairings are known.
	 *
	 * @param array    $in      The instruction.
	 * @param string   $at      Where it is in the request.
	 * @param callable $fail    Records an error.
	 * @param array    $designs Known designs.
	 */
	public static function set_look( array $in, string $at, callable $fail, array $designs ): array {
		$look = $in['look'] ?? null;
		// null takes the look off again (a site rebuilt without a screenshot).
		if ( null === $look && array_key_exists( 'look', $in ) ) {
			return array( 'look' => null );
		}
		if ( ! WPBun_AI_Builder_Instruction_Check_Helpers::is_object( $look ) || array() !== array_diff( array_keys( $look ), WPBun_AI_Builder_Look::KEYS, WPBun_AI_Builder_Look::OPTIONAL ) || array() !== array_diff( WPBun_AI_Builder_Look::KEYS, array_keys( $look ) ) ) {
			$fail( $at . '.look', 'bad_value', 'look must hold exactly ' . implode( ', ', WPBun_AI_Builder_Look::KEYS ) . '.' );

			return array();
		}

		return array( 'look' => $look );
	}

	/**
	 * Check set_brand.
	 *
	 * @param array    $in      The instruction.
	 * @param string   $at      Where it is in the request.
	 * @param callable $fail    Records an error.
	 * @param array    $designs Known designs.
	 */
	public static function set_brand( array $in, string $at, callable $fail, array $designs ): array {
		$out = array();
		if ( ! array_key_exists( 'colours', $in ) && ! array_key_exists( 'logo', $in ) && ! array_key_exists( 'fonts', $in ) ) {
			$fail( $at, 'missing_field', 'set_brand needs colours, logo, fonts or more than one of them.' );
		}

		// Round 8: a font pairing of the design (design.json `font_pairings`, for example "classic").
		if ( array_key_exists( 'fonts', $in ) ) {
			if ( ! is_string( $in['fonts'] ) || 1 !== preg_match( '/^[a-z][a-z0-9-]{0,30}$/', $in['fonts'] ) ) {
				$fail( $at . '.fonts', 'bad_value', 'fonts must be the name of one of the design\'s font pairings, such as "classic".' );
			} else {
				$out['fonts'] = $in['fonts'];
			}
		}
		if ( array_key_exists( 'colours', $in ) ) {
			$out += self::colours( $in['colours'], $at . '.colours', $fail );
		}
		if ( array_key_exists( 'logo', $in ) ) {
			$out['logo'] = self::logo( $in['logo'], $at . '.logo', $fail );
		}

		return $out;
	}

	/**
	 * The colours of set_brand: {"primary": "#rrggbb", "accent": "#rrggbb" or null}.
	 *
	 * @param mixed    $colours What was sent.
	 * @param string   $at      Where it is in the request.
	 * @param callable $fail    Records an error.
	 * @return array `colours` => the clean colours, or nothing when they are not a map of the two.
	 */
	private static function colours( $colours, string $at, callable $fail ): array {
		if ( ! WPBun_AI_Builder_Instruction_Check_Helpers::is_object( $colours ) || array() !== array_diff( array_keys( $colours ), array( 'primary', 'accent' ) ) ) {
			$fail( $at, 'bad_value', 'colours must be {"primary": "#rrggbb", "accent": "#rrggbb" or null}.' );

			return array();
		}
		$primary = WPBun_AI_Builder_Colour::hex( $colours['primary'] ?? null );
		$accent  = isset( $colours['accent'] ) ? WPBun_AI_Builder_Colour::hex( $colours['accent'] ) : null;
		if ( null === $primary ) {
			$fail( $at . '.primary', 'bad_colour', 'primary must be a hex colour such as #1a6fe0.' );
		}
		if ( isset( $colours['accent'] ) && null === $accent ) {
			$fail( $at . '.accent', 'bad_colour', 'accent must be a hex colour such as #fdd835, or left out.' );
		}

		return array(
			'colours' => array(
				'primary' => $primary,
				'accent'  => $accent,
			),
		);
	}

	/**
	 * The logo of set_brand: {"attachment_id": 12}, {"data": "...", "filename": "logo.png"} or null.
	 *
	 * @param mixed    $logo What was sent.
	 * @param string   $at   Where it is in the request.
	 * @param callable $fail Records an error.
	 * @return array|null The clean logo; null for no logo.
	 */
	private static function logo( $logo, string $at, callable $fail ) {
		if ( null === $logo ) {
			return null;
		}
		if ( ! WPBun_AI_Builder_Instruction_Check_Helpers::is_object( $logo ) ) {
			$fail( $at, 'bad_value', 'logo must be {"attachment_id": 12}, {"data": "...", "filename": "logo.png"} or null.' );

			return null;
		}
		if ( isset( $logo['attachment_id'] ) ) {
			if ( ! is_int( $logo['attachment_id'] ) || $logo['attachment_id'] < 1 || array( 'attachment_id' ) !== array_keys( $logo ) ) {
				$fail( $at, 'bad_value', 'logo.attachment_id must be the id of an image in the media library, with no other field.' );
			}

			return array( 'attachment_id' => (int) $logo['attachment_id'] );
		}

		return self::logo_file( $logo, $at, $fail );
	}

	/**
	 * A logo sent inside the request: the file as base64, its name and its alternative text.
	 *
	 * @param array    $logo What was sent.
	 * @param string   $at   Where it is in the request.
	 * @param callable $fail Records an error.
	 * @return array `data`, `filename`, `alt`.
	 */
	private static function logo_file( array $logo, string $at, callable $fail ): array {
		if ( array() !== array_diff( array_keys( $logo ), array( 'data', 'filename', 'alt' ) ) ) {
			$fail( $at, 'unknown_field', 'logo may hold data, filename and alt.' );
		}
		$data     = $logo['data'] ?? null;
		$filename = $logo['filename'] ?? null;
		// Only pictures WordPress resizes safely. An SVG is refused: WordPress does not accept one either.
		if ( ! is_string( $filename ) || 1 !== preg_match( '/^[a-z0-9][a-z0-9_-]{0,60}\.(png|jpe?g|webp)$/', $filename ) ) {
			$fail( $at . '.filename', 'bad_filename', 'filename must be a simple name ending in .png, .jpg or .webp.' );
		}
		if ( ! is_string( $data ) || 1 !== preg_match( '/^[A-Za-z0-9+\/]+={0,2}$/', $data ) ) {
			$fail( $at . '.data', 'bad_value', 'logo.data must be the file as base64.' );
		} elseif ( strlen( $data ) > (int) ceil( WPBun_AI_Builder_Instructions::MAX_LOGO_BYTES * 4 / 3 ) + 4 ) {
			$fail( $at . '.data', 'too_large', 'The logo is larger than 200 KB.' );
		}

		return array(
			'data'     => $data,
			'filename' => $filename,
			'alt'      => WPBun_AI_Builder_Instruction_Check_Helpers::text( $logo['alt'] ?? '', 200, $at . '.alt', $fail, true ),
		);
	}
}
