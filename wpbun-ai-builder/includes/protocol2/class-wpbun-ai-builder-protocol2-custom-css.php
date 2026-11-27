<?php
/**
 * The stylesheet of a custom section, or of a header or footer written through set_part. It is kept with the
 * section's own block and printed scoped to it (WPBun_AI_Builder_Protocol2_Custom_Styles), so it can change nothing
 * outside the section: every selector starts with `.section`, which stands for the section's own class.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Checks and scopes the CSS of a custom section.
 */
final class WPBun_AI_Builder_Protocol2_Custom_Css {

	/**
	 * Most bytes of one stylesheet.
	 */
	const BYTES = 20000;

	/**
	 * What a media query may look like.
	 */
	const MEDIA = '@media\s*\((?:min|max)-width:\s*\d{2,4}px\)(?:\s*and\s*\((?:min|max)-width:\s*\d{2,4}px\))?\s*\{';

	/**
	 * An animation of the section's own: its name starts with "section-", its steps are from, to or percentages.
	 */
	const KEYFRAMES = '@keyframes\s+section-[a-z0-9-]{1,40}\s*\{(?:\s*(?:from|to|\d{1,3}%)(?:\s*,\s*(?:from|to|\d{1,3}%))*\s*\{[^{}]*\})+\s*\}';

	/**
	 * Why a stylesheet is refused; '' when it may be kept.
	 *
	 * @param string $css The stylesheet.
	 * @return string
	 */
	public static function why( string $css ): string {
		if ( strlen( $css ) > self::BYTES ) {
			return 'The CSS is ' . strlen( $css ) . ' bytes, the limit is ' . self::BYTES . '.';
		}
		$banned = array(
			'#@(?:import|font-face|charset|namespace)\b#i' => '%s is not allowed: fonts and stylesheets from elsewhere cannot be loaded',
			'#position\s*:\s*(?:fixed|sticky)#i'           => '"%s" is not allowed: a section cannot lie over the page',
			'#expression\s*\(|behavior\s*:|javascript:|-moz-binding|\\\\|</|<!--#i' => '"%s" is not allowed',
		);
		foreach ( $banned as $pattern => $reason ) {
			if ( 1 === preg_match( $pattern, $css, $m, PREG_OFFSET_CAPTURE ) ) {
				return self::at( $css, (int) $m[0][1] ) . sprintf( $reason, $m[0][0] ) . '.';
			}
		}
		$uploads = self::uploads();
		preg_match_all( '#url\(\s*["\']?([^)"\']*)["\']?\s*\)#i', $css, $urls, PREG_OFFSET_CAPTURE );
		foreach ( $urls[1] as $url ) {
			if ( '' === $uploads || 0 !== strpos( $url[0], $uploads ) || false !== strpos( $url[0], '..' ) ) {
				return self::at( $css, (int) $url[1] ) . 'url() may only name a picture of this site\'s media library (list_media gives the addresses).';
			}
		}
		$rest = (string) preg_replace( '#' . self::KEYFRAMES . '#i', '', $css );
		if ( 1 === preg_match( '#@(?!' . substr( self::MEDIA, 1 ) . ')#i', $rest, $m ) ) {
			return self::at( $css, (int) strpos( $css, substr( $rest, (int) strpos( $rest, $m[0] ), 24 ) ) ) . 'the @ rules allowed are @media with min-width or max-width in px, and @keyframes with a name that starts with "section-" (from, to and percentages inside, not within @media).';
		}

		return self::rules( $rest );
	}

	/**
	 * Every rule under `.section`, and nothing left over.
	 *
	 * @param string $css The stylesheet, its banned words already ruled out.
	 * @return string
	 */
	private static function rules( string $css ): string {
		$flat = (string) preg_replace( '#' . self::MEDIA . '((?:[^{}]*\{[^{}]*\})*)\s*\}#i', '$1', $css );
		if ( false !== strpos( $flat, '@' ) ) {
			return 'CSS: a media query is not closed, or holds another one.';
		}
		preg_match_all( '#([^{}]+)\{([^{}]*)\}#', $flat, $rules, PREG_SET_ORDER );
		foreach ( $rules as $rule ) {
			foreach ( explode( ',', $rule[1] ) as $selector ) {
				if ( 1 !== preg_match( '#^\s*\.section(?![\w-])[^<@;]*$#', $selector ) ) {
					return self::at( $css, (int) strpos( $css, trim( $selector ) ) ) . 'the selector "' . substr( trim( $selector ), 0, 60 ) . '" must start with .section, which stands for this section. A rule cannot reach the rest of the page.';
				}
			}
		}
		if ( '' !== trim( (string) preg_replace( '#([^{}]+)\{([^{}]*)\}#', '', $flat ) ) ) {
			return 'CSS: a rule is not closed. Every rule is "selector { property: value; }".';
		}

		return '';
	}

	/**
	 * "CSS line 4: ".
	 *
	 * @param string $css    The stylesheet.
	 * @param int    $offset Where the fault starts.
	 * @return string
	 */
	private static function at( string $css, int $offset ): string {
		return 'CSS line ' . ( 1 + substr_count( substr( $css, 0, $offset ), "\n" ) ) . ': ';
	}

	/**
	 * Where the media library's files are served from.
	 *
	 * @return string
	 */
	public static function uploads(): string {
		$dir = function_exists( 'wp_get_upload_dir' ) ? wp_get_upload_dir() : array();

		return is_string( $dir['baseurl'] ?? null ) ? rtrim( $dir['baseurl'], '/' ) . '/' : '';
	}

	/**
	 * In front of every selector on the page. The design writes its rules with the weight of one id
	 * (`:not(#wpbun)`); two make a plain rule of a custom section win over any of them, so nobody needs !important.
	 */
	const WEIGHT = 'body:not(#wpbun):not(#wpbun-c) ';

	/**
	 * The stylesheet with `.section` as the section's own class, heavier than the design's rules. A section with
	 * "align":"full" is given the window's width: WordPress pulls such a block outwards by the root padding, which
	 * the design does not have, and the page would scroll sideways.
	 *
	 * @param string $css   A stylesheet that passed why().
	 * @param string $class The class, without the dot.
	 * @return string
	 */
	public static function scoped( string $css, string $class ): string {
		$own = self::WEIGHT . '.' . $class;

		$frames = '';
		if ( preg_match_all( '#' . self::KEYFRAMES . '#i', $css, $found ) ) {
			// Animations first, under the section's own name, so two sections can both have a "section-fade".
			$frames = (string) preg_replace( '#@keyframes\s+section-#i', '@keyframes ' . $class . '-', implode( '', $found[0] ) );
			$css    = (string) preg_replace( '#' . self::KEYFRAMES . '#i', '', $css );
			$css    = (string) preg_replace( '#(animation(?:-name)?\s*:[^;{}]*?)\bsection-#i', '$1' . $class . '-', $css );
		}
		$calm = 1 === preg_match( '#animation|transition#i', $css )
			? '@media (prefers-reduced-motion:reduce){' . $own . ',' . $own . ' *{animation:none!important;transition:none!important}}'
			: '';

		return $frames . $own . '.alignfull{margin-left:0;margin-right:0;max-width:none}'
			. (string) preg_replace( '#(^|[{},])(\s*)\.section(?![\w-])#', '$1$2' . $own, $css ) . $calm;
	}
}
