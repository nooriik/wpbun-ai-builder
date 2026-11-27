<?php
/**
 * The checks of the instructions that carry words: set_site, create_page and update_block_text.
 * Pure PHP: no WordPress function is used here.
 *
 * Every check takes the instruction, where it is in the request, the function that records an error, and the known
 * designs (design slug => list of pattern names). It answers the clean fields.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Checks set_site, create_page and update_block_text.
 */
final class WPBun_AI_Builder_Instruction_Checks_Content {

	/**
	 * Check set_site.
	 *
	 * @param array    $in      The instruction.
	 * @param string   $at      Where it is in the request.
	 * @param callable $fail    Records an error.
	 * @param array    $designs Known designs.
	 */
	public static function set_site( array $in, string $at, callable $fail, array $designs ): array {
		$out = array();
		if ( ! isset( $in['name'] ) && ! isset( $in['tagline'] ) && ! isset( $in['facts'] ) && ! isset( $in['parts'] ) ) {
			$fail( $at, 'missing_field', 'set_site needs name, tagline, facts or parts.' );
		}
		// The header and footer options (WPBun_AI_Builder_Part_Options).
		if ( isset( $in['parts'] ) ) {
			$out['parts'] = WPBun_AI_Builder_Part_Options_Check::check( $in['parts'], $at . '.parts', $fail );
		}
		// The facts patterns read: phone, email, address, hours, serviceArea, credentials, headerCta, links, legal.
		if ( isset( $in['facts'] ) ) {
			$nodes = 0;
			$why   = WPBun_AI_Builder_Instruction_Check_Helpers::is_map( $in['facts'] ) ? WPBun_AI_Builder_Instruction_Check_Helpers::content_problem( $in['facts'], 0, $nodes ) : 'facts must be a JSON object.';
			if ( null !== $why ) {
				$fail( $at . '.facts', 'bad_content', $why );
			} else {
				$out['facts'] = $in['facts'];
			}
		}
		if ( isset( $in['name'] ) ) {
			$out['name'] = WPBun_AI_Builder_Instruction_Check_Helpers::text( $in['name'], 120, $at . '.name', $fail );
		}
		if ( isset( $in['tagline'] ) ) {
			$out['tagline'] = WPBun_AI_Builder_Instruction_Check_Helpers::text( $in['tagline'], 200, $at . '.tagline', $fail, true );
		}

		return $out;
	}

	/**
	 * Check create_page.
	 *
	 * @param array    $in      The instruction.
	 * @param string   $at      Where it is in the request.
	 * @param callable $fail    Records an error.
	 * @param array    $designs Known designs.
	 */
	public static function create_page( array $in, string $at, callable $fail, array $designs ): array {
		$out = self::page( $in, $at, $fail, $designs );

		$sections = $in['sections'] ?? null;
		if ( ! WPBun_AI_Builder_Instruction_Check_Helpers::is_filled_list( $sections ) ) {
			$fail( $at . '.sections', 'malformed', 'sections must be a list with at least one section.' );

			return $out;
		}
		if ( count( $sections ) > WPBun_AI_Builder_Instructions::MAX_SECTIONS ) {
			$fail( $at . '.sections', 'too_many', 'A page holds at most ' . WPBun_AI_Builder_Instructions::MAX_SECTIONS . ' sections.' );

			return $out;
		}

		// Without `design` the active design decides which patterns exist; the handler checks the name then.
		$patterns = null !== $out['design'] && isset( $designs[ $out['design'] ] ) ? $designs[ $out['design'] ] : null;
		foreach ( $sections as $index => $section ) {
			$clean = self::section( $section, $at . '.sections.' . $index, $fail, $patterns, (string) $out['design'] );
			if ( null !== $clean ) {
				$out['sections'][] = $clean;
			}
		}

		return $out;
	}

	/**
	 * The fields of create_page about the page itself: address, title, status, front page, replace and design.
	 *
	 * @param array    $in      The instruction.
	 * @param string   $at      Where it is in the request.
	 * @param callable $fail    Records an error.
	 * @param array    $designs Known designs.
	 * @return array The clean fields, with an empty list of `sections`.
	 */
	private static function page( array $in, string $at, callable $fail, array $designs ): array {
		$slug = WPBun_AI_Builder_Instruction_Check_Helpers::page_slug( $in['slug'] ?? null, $at . '.slug', $fail );
		$out  = array(
			'slug'       => $slug,
			'title'      => WPBun_AI_Builder_Instruction_Check_Helpers::text( $in['title'] ?? null, 200, $at . '.title', $fail ),
			// A built page goes live, unless the request asks for a draft.
			'status'     => $in['status'] ?? 'publish',
			'front_page' => true === ( $in['front_page'] ?? false ),
			'replace'    => true === ( $in['replace'] ?? false ),
			'design'     => null,
			'sections'   => array(),
		);
		if ( ! in_array( $out['status'], array( 'draft', 'publish' ), true ) ) {
			$fail( $at . '.status', 'bad_value', 'status must be draft or publish.' );
		}
		if ( isset( $in['front_page'] ) && ! is_bool( $in['front_page'] ) ) {
			$fail( $at . '.front_page', 'bad_value', 'front_page must be true or false.' );
		}
		if ( isset( $in['replace'] ) && ! is_bool( $in['replace'] ) ) {
			$fail( $at . '.replace', 'bad_value', 'replace must be true or false.' );
		}
		if ( $out['front_page'] && false !== strpos( (string) $slug, '/' ) ) {
			$fail( $at . '.front_page', 'bad_value', 'The front page cannot be a child page.' );
		}
		if ( isset( $in['design'] ) ) {
			$out['design'] = WPBun_AI_Builder_Instruction_Check_Helpers::design( $in['design'], $at . '.design', $fail, $designs );
		}

		return $out;
	}

	/**
	 * One section of a page: a pattern of the design, with its content, anchor and key.
	 *
	 * @param mixed         $section  What was sent.
	 * @param string        $here     Where it is in the request.
	 * @param callable      $fail     Records an error.
	 * @param string[]|null $patterns The patterns of the page's design; null when the design in use decides.
	 * @param string        $design   The page's design, for the message.
	 * @return array|null The clean section; null when it has no usable pattern.
	 */
	private static function section( $section, string $here, callable $fail, $patterns, string $design ) {
		if ( ! WPBun_AI_Builder_Instruction_Check_Helpers::is_object( $section ) ) {
			$fail( $here, 'malformed', 'A section must be a JSON object.' );

			return null;
		}
		if ( array() !== array_diff( array_keys( $section ), array( 'pattern', 'content', 'anchor', 'key' ) ) ) {
			$fail( $here, 'unknown_field', 'A section may hold pattern, content, anchor and key.' );
		}
		$pattern = $section['pattern'] ?? null;
		if ( ! is_string( $pattern ) || 1 !== preg_match( '/^[a-z][a-z0-9-]{1,60}$/', $pattern ) ) {
			$fail( $here . '.pattern', 'bad_value', 'pattern must be the name of a pattern of the design, for example photo-hero.' );

			return null;
		}
		if ( null !== $patterns && ! in_array( $pattern, $patterns, true ) ) {
			$fail( $here . '.pattern', 'unknown_pattern', 'The design ' . $design . ' has no pattern ' . $pattern . '.' );
		}
		$clean = array( 'pattern' => $pattern );
		if ( isset( $section['anchor'] ) ) {
			if ( ! is_string( $section['anchor'] ) || 1 !== preg_match( '/^[a-z][a-z0-9-]{0,60}$/', $section['anchor'] ) ) {
				$fail( $here . '.anchor', 'bad_value', 'anchor must be lowercase letters, digits and hyphens.' );
			} else {
				$clean['anchor'] = $section['anchor'];
			}
		}
		if ( isset( $section['key'] ) ) {
			if ( ! is_string( $section['key'] ) || 1 !== preg_match( '/^[a-z][a-zA-Z0-9]*(\.[a-zA-Z0-9]+){0,5}$/', $section['key'] ) ) {
				$fail( $here . '.key', 'bad_value', 'key must look like home.hero.' );
			} else {
				$clean['key'] = $section['key'];
			}
		}
		if ( array_key_exists( 'content', $section ) ) {
			$clean += self::content( $section['content'], $here . '.content', $fail );
		}

		return $clean;
	}

	/**
	 * The content of a section: a JSON object of words, numbers, true/false, lists and maps.
	 *
	 * @param mixed    $content What was sent.
	 * @param string   $at      Where it is in the request.
	 * @param callable $fail    Records an error.
	 * @return array `content` => the content, or nothing when it is not a JSON object.
	 */
	private static function content( $content, string $at, callable $fail ): array {
		if ( ! WPBun_AI_Builder_Instruction_Check_Helpers::is_map( $content ) ) {
			$fail( $at, 'bad_value', 'content must be a JSON object.' );

			return array();
		}
		$nodes = 0;
		$why   = WPBun_AI_Builder_Instruction_Check_Helpers::content_problem( $content, 0, $nodes );
		if ( null !== $why ) {
			$fail( $at, 'bad_content', $why );
		}

		return array( 'content' => $content );
	}

	/**
	 * Check update_block_text.
	 *
	 * @param array    $in      The instruction.
	 * @param string   $at      Where it is in the request.
	 * @param callable $fail    Records an error.
	 * @param array    $designs Known designs.
	 */
	public static function update_block_text( array $in, string $at, callable $fail, array $designs ): array {
		$key = $in['key'] ?? null;
		if ( ! is_string( $key ) || 1 !== preg_match( '/^[a-z][a-zA-Z0-9]*(\.[a-zA-Z0-9]+){1,7}$/', $key ) ) {
			$fail( $at . '.key', 'bad_value', 'key must be the key of a text block, for example home.hero.title.' );
		}

		return array(
			'page' => WPBun_AI_Builder_Instruction_Check_Helpers::page_slug( $in['page'] ?? null, $at . '.page', $fail ),
			'key'  => $key,
			'text' => WPBun_AI_Builder_Instruction_Check_Helpers::text( $in['text'] ?? null, 5000, $at . '.text', $fail ),
		);
	}
}
