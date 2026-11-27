<?php
/**
 * A custom section: block markup written by the caller, with a stylesheet of its own, for what the design's
 * sections cannot show. The same form is the whole header or footer (set_part).
 *
 * Checked before it is kept: only blocks of the list (the clone's, WPBun_AI_Builder_Clone_Check, and a few more),
 * no script, form field, frame or event attribute, links and pictures with plain addresses, pictures only from this
 * site's media library, and the blocks must read back as WordPress writes them. No PHP and no JavaScript reaches
 * the site through this. The stylesheet is checked by WPBun_AI_Builder_Protocol2_Custom_Css and kept in the root
 * block's metadata, so the history takes it back with the section.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Checks and builds a custom section.
 */
final class WPBun_AI_Builder_Protocol2_Custom {

	/**
	 * The section name that means: the content is markup.
	 */
	const PATTERN = 'custom';

	/**
	 * Most bytes of one section's markup.
	 */
	const BYTES = 60000;

	/**
	 * Blocks allowed besides the clone's.
	 */
	const MORE = array( 'site-title', 'site-tagline', 'gallery', 'media-text', 'pullquote', 'embed' );

	/**
	 * The blocks a custom section may hold besides the builder's own: MORE, and the blocks of the add-ons that are
	 * on (the add-on host adds them through the filter, as this folder cannot name it).
	 *
	 * @return string[]
	 */
	public static function more(): array {
		/**
		 * Blocks a custom section may hold besides the builder's own.
		 *
		 * @param string[] $blocks Block names (core blocks without "core/").
		 */
		$more = apply_filters( 'wpbun_ai_builder_custom_blocks', self::MORE );

		return array_values( array_unique( array_filter( (array) $more, 'is_string' ) ) );
	}

	/**
	 * Hosts a video block (embed) may show.
	 */
	const VIDEO = array( 'www.youtube.com', 'youtube.com', 'youtu.be', 'vimeo.com', 'www.vimeo.com' );

	/**
	 * What is refused by name, with the line: pattern => reason (%s: what was found).
	 */
	const BANNED = array(
		'#<\s*/?\s*(script|iframe|object|embed|style|link|meta|base|form|input|textarea|select|svg|math|frame|applet|template|noscript|audio|video|source|portal)\b#i' => 'the element <%s> is not allowed. No script, frame, form field or stylesheet link: a form is the block wpbun/contact-form, a video the block embed, CSS goes in "css"',
		'#<[^>]*\s(on[a-z]+)\s*=#i' => 'the event attribute %s is not allowed. No JavaScript runs through this server',
		'#(?:href|src|action|poster|srcset)\s*=\s*["\']?\s*((?:javascript|vbscript|data|file|blob)\s*:)#i' => 'an address that starts with %s is not allowed',
		'#<[^>]*\sstyle\s*=\s*"[^"]*(url\s*\(|expression|behavior|@import|position\s*:\s*fixed)#i' => 'an inline style with %s is not allowed',
	);

	/**
	 * The section as it is kept: one group block with the key and the stylesheet in its metadata.
	 *
	 * @param mixed  $content `markup`, `css` (optional), `name` (optional).
	 * @param string $key     The section's key; '' for a header or footer.
	 * @return string|WP_Error
	 */
	public static function build( $content, string $key ) {
		$markup = is_array( $content ) && is_string( $content['markup'] ?? null ) ? trim( $content['markup'] ) : '';
		$css    = is_array( $content ) && is_string( $content['css'] ?? null ) ? trim( $content['css'] ) : '';
		if ( '' === $markup ) {
			return new WP_Error( 'wpbun_bad_custom', 'A custom section needs content.markup: block markup with one group block around everything. get_design_guide part "custom" has the rules and two examples.' );
		}
		$why = self::why( $markup );
		$why = '' !== $why ? $why : WPBun_AI_Builder_Protocol2_Custom_Css::why( $css );
		if ( '' !== $why ) {
			return new WP_Error( 'wpbun_bad_custom', $why );
		}
		$blocks = array_values( array_filter( parse_blocks( $markup ), array( __CLASS__, 'real' ) ) );
		if ( 1 !== count( $blocks ) || 'core/group' !== $blocks[0]['blockName'] ) {
			return new WP_Error( 'wpbun_bad_custom', 'Put one group block around everything: the markup starts with <!-- wp:group … --> and ends with <!-- /wp:group -->, with nothing outside it.' );
		}
		$blocks = WPBun_AI_Builder_Protocol2_Custom_Media::known( $blocks );
		$meta   = is_array( $blocks[0]['attrs']['metadata'] ?? null ) ? $blocks[0]['attrs']['metadata'] : array();
		unset( $meta['wpbun'], $meta['wpbunCss'] );
		$name  = is_array( $content ) && is_string( $content['name'] ?? null ) ? trim( wp_strip_all_tags( $content['name'] ) ) : '';
		$meta += '' !== $name ? array( 'name' => substr( $name, 0, 60 ) ) : array();
		$meta += '' !== $key ? array( 'wpbun' => $key ) : array();
		$meta += '' !== $css ? array( 'wpbunCss' => $css ) : array();
		$blocks[0]['attrs']['metadata'] = $meta;
		if ( array() === $meta ) {
			unset( $blocks[0]['attrs']['metadata'] );
		}

		return serialize_block( $blocks[0] );
	}

	/**
	 * Whether a parsed block is a block (not the white space between two).
	 *
	 * @param array $block A parsed block.
	 * @return bool
	 */
	public static function real( array $block ): bool {
		return null !== $block['blockName'];
	}

	/**
	 * Why markup is refused; '' when it may be kept.
	 *
	 * @param string $markup The markup.
	 * @return string
	 */
	public static function why( string $markup ): string {
		if ( strlen( $markup ) > self::BYTES ) {
			return 'The markup is ' . strlen( $markup ) . ' bytes, the limit is ' . self::BYTES . '. Split it into two sections.';
		}
		foreach ( self::BANNED as $pattern => $reason ) {
			if ( 1 === preg_match( $pattern, $markup, $m, PREG_OFFSET_CAPTURE ) ) {
				return self::at( $markup, (int) $m[0][1] ) . sprintf( $reason, strtolower( $m[1][0] ) ) . '.';
			}
		}
		$why = self::addresses( $markup );
		if ( '' !== $why ) {
			return $why;
		}
		// What WordPress would write for these blocks: the form that is checked and kept.
		$more = self::more();
		$why  = WPBun_AI_Builder_Clone_Check::markup( serialize_blocks( parse_blocks( $markup ) ), $more );
		if ( '' !== $why ) {
			return $why . ' Allowed blocks: ' . implode( ', ', array_merge( WPBun_AI_Builder_Clone_Check::BLOCKS, $more ) ) . '.';
		}

		return self::videos( parse_blocks( $markup ) );
	}

	/**
	 * Links with plain addresses; pictures from this site's media library.
	 *
	 * @param string $markup The markup.
	 * @return string
	 */
	private static function addresses( string $markup ): string {
		$uploads = WPBun_AI_Builder_Protocol2_Custom_Css::uploads();
		preg_match_all( '#<(a|img)\b[^>]*?\s(href|src)\s*=\s*"([^"]*)"#i', $markup, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
		foreach ( $found as $m ) {
			$url = trim( html_entity_decode( $m[3][0], ENT_QUOTES ) );
			if ( 'a' === strtolower( $m[1][0] ) ) {
				if ( 1 !== preg_match( '#^(https?://|mailto:|tel:|\#|/(?!/)|$)#i', $url ) ) {
					return self::at( $markup, (int) $m[0][1] ) . 'a link goes to an http(s) address, a page of this site ("/about/"), "#place", "tel:" or "mailto:". Found: "' . substr( $url, 0, 80 ) . '".';
				}
			} elseif ( '' === $uploads || 0 !== strpos( $url, $uploads ) ) {
				return self::at( $markup, (int) $m[0][1] ) . 'a picture must be in this site\'s media library. Bring it in with import_image, then use the address list_media gives. Found: "' . substr( $url, 0, 80 ) . '".';
			}
		}

		return '';
	}

	/**
	 * A video block shows a video of a known host only.
	 *
	 * @param array $blocks Parsed blocks.
	 * @return string
	 */
	private static function videos( array $blocks ): string {
		foreach ( $blocks as $block ) {
			if ( 'core/embed' === $block['blockName'] ) {
				$host = strtolower( (string) wp_parse_url( (string) ( $block['attrs']['url'] ?? '' ), PHP_URL_HOST ) );
				if ( ! in_array( $host, self::VIDEO, true ) ) {
					return 'The embed block shows a YouTube or Vimeo video only. Found the host "' . $host . '".';
				}
			}
			$inner = self::videos( (array) $block['innerBlocks'] );
			if ( '' !== $inner ) {
				return $inner;
			}
		}

		return '';
	}

	/**
	 * "Line 12: ".
	 *
	 * @param string $markup The markup.
	 * @param int    $offset Where the fault starts.
	 * @return string
	 */
	private static function at( string $markup, int $offset ): string {
		return 'Line ' . ( 1 + substr_count( substr( $markup, 0, $offset ), "\n" ) ) . ': ';
	}

	/**
	 * A kept section or part as the caller wrote it: the markup without the stylesheet, and the stylesheet.
	 *
	 * @param string $markup What is stored.
	 * @return array `markup`, `css`
	 */
	public static function read( string $markup ): array {
		$blocks = parse_blocks( $markup );
		$css    = '';
		foreach ( $blocks as $i => $block ) {
			if ( is_string( $block['attrs']['metadata']['wpbunCss'] ?? null ) ) {
				$css .= $block['attrs']['metadata']['wpbunCss'];
				unset( $blocks[ $i ]['attrs']['metadata']['wpbunCss'] );
			}
		}

		return array(
			'markup' => trim( serialize_blocks( $blocks ) ),
			'css'    => $css,
		);
	}
}
