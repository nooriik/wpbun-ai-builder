<?php
/**
 * Where a link or a button may lead: the check of an address, a link written from scratch, the link of a button
 * with another address, and the links a text has.
 *
 * The rules are written out in WPBun_AI_Builder_Edit_Inline, the door to this class.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Links and addresses of the inline edits.
 */
final class WPBun_AI_Builder_Inline_Links {

	/**
	 * An address a link or a button may lead to, or null. Allowed: http, https, mailto, tel, a path of this site
	 * (`/contact`, `?p=2`) and an anchor (`#prices`). Anything else is refused: `javascript:`, `data:`, `vbscript:`,
	 * an address without a protocol, one with spaces, quotes or angle brackets in it.
	 *
	 * @param mixed $href The address, as typed (entities already read back).
	 * @return string|null
	 */
	public static function address( $href ) {
		if ( ! is_string( $href ) ) {
			return null;
		}
		$href = trim( $href );
		if ( '' === $href || strlen( $href ) > WPBun_AI_Builder_Edit_Inline::MAX_HREF || 1 === preg_match( '/[\x00-\x20\x7F"<>\\\\`]/', $href ) ) {
			return null;
		}
		$local = '#' === $href[0] || '?' === $href[0] || ( '/' === $href[0] && '/' !== ( $href[1] ?? '' ) );
		if ( ! $local
			&& 1 !== preg_match( '#^https?://[^/?\#@:]+(?::\d+)?(?:[/?\#]|$)#i', $href )
			&& 1 !== preg_match( '/^mailto:[^@?]+@[^@?]+(?:\?.*)?$/i', $href )
			&& 1 !== preg_match( '/^tel:\+?[0-9().\-]+$/i', $href )
		) {
			return null;
		}
		if ( function_exists( 'esc_url_raw' ) ) {
			$href = (string) esc_url_raw( $href, WPBun_AI_Builder_Edit_Inline::PROTOCOLS );
		}

		return '' === $href ? null : $href;
	}

	/**
	 * An address as it is written into an attribute of block markup.
	 *
	 * @param string $href An address address() let through.
	 */
	public static function attr( string $href ): string {
		return str_replace( array( '&', '"', '<', '>' ), array( '&amp;', '&quot;', '&lt;', '&gt;' ), $href );
	}

	/**
	 * A link written from scratch: `href`, then `target`, then `rel`, nothing else. Null when its address is not
	 * allowed.
	 *
	 * @param array $attrs The attributes the browser sent.
	 * @return string|null
	 */
	public static function link( array $attrs ) {
		$href = self::address( $attrs['href'] ?? null );
		if ( null === $href ) {
			return null;
		}
		$blank = '_blank' === strtolower( trim( (string) ( $attrs['target'] ?? '' ) ) );
		$rel   = array();
		foreach ( (array) preg_split( '/\s+/', strtolower( (string) ( $attrs['rel'] ?? '' ) ), -1, PREG_SPLIT_NO_EMPTY ) as $word ) {
			if ( in_array( $word, WPBun_AI_Builder_Edit_Inline::REL, true ) && ! in_array( $word, $rel, true ) ) {
				$rel[] = $word;
			}
		}
		if ( $blank && ! in_array( 'noopener', $rel, true ) ) {
			$rel[] = 'noopener';
		}

		return '<a href="' . self::attr( $href ) . '"' . ( $blank ? ' target="_blank"' : '' ) . ( array() !== $rel ? ' rel="' . implode( ' ', $rel ) . '"' : '' ) . '>';
	}

	/**
	 * The opening tag of a button's own link with another address. The address is replaced where it stands; a link
	 * that had none gets it right after its class, where the block editor writes it.
	 *
	 * @param array  $block A parsed button block.
	 * @param string $href  An address address() let through.
	 * @return array|null The changed block, or null when the block has no link of its own.
	 */
	public static function with_href( array $block, string $href ) {
		$value = str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), self::attr( $href ) );
		foreach ( $block['innerContent'] as $i => $piece ) {
			if ( ! is_string( $piece ) || 1 !== preg_match( '/<a\b[^>]*>/', $piece, $m ) ) {
				continue;
			}
			$tag = $m[0];
			if ( 1 === preg_match( '/\shref="[^"]*"/', $tag ) ) {
				$new = (string) preg_replace( '/(\shref=")[^"]*(")/', '${1}' . $value . '${2}', $tag, 1 );
			} elseif ( 1 === preg_match( '/\sclass="[^"]*"/', $tag ) ) {
				$new = (string) preg_replace( '/(\sclass="[^"]*")/', '${1} href="' . $value . '"', $tag, 1 );
			} else {
				$new = (string) preg_replace( '/^<a\b/', '<a href="' . $value . '"', $tag, 1 );
			}
			$at                          = (int) strpos( $piece, $tag );
			$block['innerContent'][ $i ] = substr( $piece, 0, $at ) . $new . substr( $piece, $at + strlen( $tag ) );
			$block['innerHTML']          = implode( '', array_filter( $block['innerContent'], 'is_string' ) );

			return $block;
		}

		return null;
	}

	/**
	 * The addresses of the links in a text, in order.
	 *
	 * @param string $html A text.
	 * @return string[]
	 */
	public static function links( string $html ): array {
		preg_match_all( '/<a\b[^>]*>/', $html, $found );

		return $found[0];
	}
}
