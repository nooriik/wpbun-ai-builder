<?php
/**
 * Round 11, the site clone: what the scripts of a page would have done for a visitor, done here, because no script
 * runs where the page is measured. Pictures that load late get their real address (`data-src`, `data-srcset`, a
 * `noscript` copy, `loading="lazy"`); content that waits for an animation to show it (an inline `opacity: 0` with a
 * shifted start, the classes of the common scroll-animation libraries) is shown. And the test for a page that has
 * no content without its scripts: an app's empty shell, which cannot be captured this way.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * A page as it stands without its scripts.
 */
final class WPBun_AI_Builder_Clone_Html_Static {

	const LAZY_SRC    = array( 'data-src', 'data-lazy-src', 'data-original', 'data-lazy', 'data-orig-src', 'data-ll-src', 'data-echo', 'data-url', 'nitro-lazy-src' );
	const LAZY_SRCSET = array( 'data-srcset', 'data-lazy-srcset', 'data-orig-srcset', 'nitro-lazy-srcset' );
	const LAZY_BG     = array( 'data-bg', 'data-background-image', 'data-bg-src', 'data-background', 'data-lazy-background' );

	/** What the scroll-animation libraries hide until a script shows it. */
	const REVEAL = '[data-aos],[data-sal],[data-scroll],[data-animate],[data-anim],[data-sr-id],.aos-init,.aos-animate,.wow,.reveal,.js-reveal,.scroll-reveal,.animate-on-scroll,.fade-in,.fade-up,.elementor-invisible,.lazyload,.lazyloading,.lazyloaded,.wp-block-jetpack-slideshow_container,.opacity-0[class*="transition"],[class*="animate__"]';

	/**
	 * Give every late picture its real address.
	 *
	 * @param DOMDocument $dom  The page.
	 * @param string      $base What its addresses are relative to.
	 */
	public static function pictures( DOMDocument $dom, string $base ): void {
		foreach ( $dom->getElementsByTagName( 'noscript' ) as $fallback ) {
			$copy = $fallback->getElementsByTagName( 'img' )->item( 0 );
			$prev = $fallback->previousSibling;
			while ( $prev && XML_ELEMENT_NODE !== $prev->nodeType ) {
				$prev = $prev->previousSibling;
			}
			if ( $copy instanceof DOMElement && $prev instanceof DOMElement && 'img' === strtolower( $prev->nodeName ) && ! self::real( $prev->getAttribute( 'src' ) ) && self::real( $copy->getAttribute( 'src' ) ) ) {
				$prev->setAttribute( 'src', $copy->getAttribute( 'src' ) );
				if ( $copy->hasAttribute( 'srcset' ) ) {
					$prev->setAttribute( 'srcset', $copy->getAttribute( 'srcset' ) );
				}
			}
		}
		foreach ( array( 'img', 'source' ) as $tag ) {
			foreach ( $dom->getElementsByTagName( $tag ) as $img ) {
				self::picture( $img );
			}
		}
		foreach ( $dom->getElementsByTagName( '*' ) as $el ) {
			foreach ( self::LAZY_BG as $name ) {
				$to = $el->hasAttribute( $name ) ? WPBun_AI_Builder_Clone_Fetch::join( $base, (string) preg_replace( '/^url\(\s*["\']?|["\']?\s*\)$/', '', trim( $el->getAttribute( $name ) ) ) ) : '';
				if ( '' !== $to && 1 !== preg_match( '/["\'()\\\\<>\s]/', $to ) ) {
					$el->setAttribute( 'style', rtrim( $el->getAttribute( 'style' ), '; ' ) . ';background-image:url("' . $to . '")' );
					break;
				}
			}
		}
	}

	/**
	 * One picture or one source of a `picture`.
	 *
	 * @param DOMElement $img The element.
	 */
	private static function picture( DOMElement $img ): void {
		foreach ( self::LAZY_SRC as $name ) {
			if ( self::real( $img->getAttribute( $name ) ) && 'source' !== strtolower( $img->nodeName ) ) {
				$img->setAttribute( 'src', $img->getAttribute( $name ) );
				break;
			}
		}
		foreach ( self::LAZY_SRCSET as $name ) {
			if ( '' !== trim( $img->getAttribute( $name ) ) ) {
				$img->setAttribute( 'srcset', $img->getAttribute( $name ) );
				break;
			}
		}
		if ( $img->hasAttribute( 'data-sizes' ) && 'auto' !== strtolower( trim( $img->getAttribute( 'data-sizes' ) ) ) ) {
			$img->setAttribute( 'sizes', $img->getAttribute( 'data-sizes' ) );
		}
		if ( 'auto' === strtolower( trim( $img->getAttribute( 'sizes' ) ) ) ) {
			$img->removeAttribute( 'sizes' );
		}
		// A frame that is not on the screen never loads a lazy picture.
		$img->removeAttribute( 'loading' );
		$img->removeAttribute( 'decoding' );
		$img->removeAttribute( 'fetchpriority' );
	}

	/**
	 * Whether an address is a picture's own and not a stand-in (nothing, a tiny inline picture, a blank file).
	 *
	 * @param string $src The address.
	 */
	private static function real( string $src ): bool {
		$src = trim( $src );

		return '' !== $src && 0 !== stripos( $src, 'data:' ) && 0 !== stripos( $src, 'about:' ) && 1 !== preg_match( '#(blank|spacer|placeholder|transparent|pixel|1x1)\.(gif|png|svg)(\?|$)#i', $src );
	}

	/**
	 * Show what waits for an animation: the inline start states go, and one rule shows what a library hides.
	 *
	 * @param DOMDocument $dom  The page.
	 * @param DOMElement  $head Its head.
	 */
	public static function reveal( DOMDocument $dom, DOMElement $head ): void {
		foreach ( $dom->getElementsByTagName( '*' ) as $el ) {
			$style = $el->getAttribute( 'style' );
			if ( '' === $style || 1 !== preg_match( '/(^|;)\s*(opacity\s*:\s*0(\.0+)?\s*(;|$|!)|visibility\s*:\s*hidden)/i', $style ) || ! self::waits( $el, $style ) ) {
				continue;
			}
			$kept = array();
			foreach ( explode( ';', $style ) as $declaration ) {
				if ( 1 !== preg_match( '/^\s*(opacity|visibility|transform|translate|scale|rotate|will-change|filter|clip-path)\s*:/i', $declaration ) && '' !== trim( $declaration ) ) {
					$kept[] = trim( $declaration );
				}
			}
			array() === $kept ? $el->removeAttribute( 'style' ) : $el->setAttribute( 'style', implode( ';', $kept ) );
		}
		$show = $dom->createElement( 'style' );
		$show->setAttribute( 'data-wpc-href', 'about:wpbun' );
		$show->appendChild( $dom->createTextNode( self::REVEAL . '{opacity:1!important;visibility:visible!important;transform:none!important;translate:none!important;animation:none!important}' ) );
		$head->appendChild( $show );
	}

	/**
	 * Whether an element hidden by its own style attribute is content that waits to be shown, and not a menu, a
	 * dialog or a tooltip that is hidden for good until somebody opens it.
	 *
	 * @param DOMElement $el    The element.
	 * @param string     $style Its style attribute.
	 */
	private static function waits( DOMElement $el, string $style ): bool {
		if ( 'true' === $el->getAttribute( 'aria-hidden' ) || $el->hasAttribute( 'hidden' ) || 1 === preg_match( '/pointer-events\s*:\s*none|display\s*:\s*none/i', $style ) ) {
			return false;
		}
		if ( 1 === preg_match( '/dialog|menu|tooltip|listbox|alert/i', $el->getAttribute( 'role' ) ) || 1 === preg_match( '/modal|popup|drawer|overlay|tooltip|dropdown|submenu|mobile-menu|offcanvas|lightbox|cookie/i', $el->getAttribute( 'class' ) . ' ' . $el->getAttribute( 'id' ) ) ) {
			return false;
		}
		for ( $up = $el->parentNode; $up instanceof DOMElement; $up = $up->parentNode ) {
			if ( in_array( strtolower( $up->nodeName ), array( 'nav', 'header', 'dialog' ), true ) ) {
				return 1 === preg_match( '/transform|translate/i', $style ) && '' !== trim( $el->textContent );
			}
		}

		return true;
	}

	/**
	 * Whether a page has no content of its own: an app that draws everything with its scripts. A page without a
	 * script is never one, however short it is; a page with scripts is one only when it has next to no words and
	 * few elements.
	 *
	 * @param DOMElement $body    The body, scripts already taken out.
	 * @param bool       $scripts Whether the page had scripts.
	 */
	public static function is_shell( DOMElement $body, bool $scripts = true ): bool {
		$words = 0;
		$count = 0;
		$walk  = static function ( DOMNode $node ) use ( &$walk, &$words, &$count ): void {
			foreach ( $node->childNodes as $kid ) {
				if ( XML_TEXT_NODE === $kid->nodeType ) {
					$words += strlen( trim( (string) preg_replace( '/\s+/', ' ', (string) $kid->nodeValue ) ) );
				} elseif ( XML_ELEMENT_NODE === $kid->nodeType && ! in_array( strtolower( $kid->nodeName ), array( 'style', 'svg', 'template' ), true ) ) {
					++$count;
					$walk( $kid );
				}
			}
		};
		$walk( $body );

		return $scripts && $words < 60 && $count < 40;
	}
}
