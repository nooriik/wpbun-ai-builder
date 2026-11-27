<?php
/**
 * Round 11, the site clone: a page of the owner's website made safe to draw in a frame of the wizard, where it is
 * measured (docs/wordpress-builder/round-11-clone.md, "The capture in the owner's browser"). The page is hostile.
 * What is taken out here: every script, every event attribute, every address that runs code, `meta` refresh and
 * every other `http-equiv`, the page's own `base`, frames, objects, sounds, and where a form posts to. What is put
 * in: one `base` (the page's own address, so its pictures and links resolve to the source), the stylesheets as text
 * (WPBun_AI_Builder_Clone_Sheets), and what the page's scripts would have done for a visitor
 * (WPBun_AI_Builder_Clone_Html_Static: late pictures, content that waits for an animation).
 *
 * This is the first of three walls. The frame's document is served with a Content-Security-Policy that allows no
 * script at all, and the frame itself is sandboxed without `allow-scripts` (WPBun_AI_Builder_Clone_Frame).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Prepares a page for the capture frame.
 */
final class WPBun_AI_Builder_Clone_Html {

	const PAGE_BYTES = 3000000;

	const REMOVED = array( 'script', 'noscript', 'object', 'embed', 'applet', 'frame', 'frameset', 'portal', 'audio', 'track', 'base', 'template', 'dialog' );

	const ADDRESS_ATTRIBUTES = array( 'href', 'src', 'action', 'formaction', 'poster', 'background', 'xlink:href', 'data', 'srcset', 'ping', 'manifest' );

	/**
	 * Prepare a page.
	 *
	 * @param string                        $html   The page as it was fetched.
	 * @param string                        $url    The address it came from (after redirects).
	 * @param WPBun_AI_Builder_Clone_Sheets $sheets Where its stylesheets are fetched and kept.
	 * @return array|WP_Error `html` (the document for the frame), `shell` (the page has no content of its own),
	 *                        `addresses` (every picture address the page names), `removed` (counts by kind).
	 */
	public static function prepare( string $html, string $url, WPBun_AI_Builder_Clone_Sheets $sheets ) {
		if ( ! class_exists( 'DOMDocument' ) ) {
			return new WP_Error( 'wpbun_clone_no_dom', __( 'This server cannot read web pages (PHP’s DOM extension is off). Ask your host to switch it on, then try again.', 'wpbun-ai-builder' ) );
		}
		$removed = array(
			'scripts'  => 0,
			'handlers' => 0,
			'links'    => 0,
			'other'    => 0,
		);
		// Scripts go before the page is parsed: what is inside one must not be read as markup.
		$html = (string) preg_replace( '#<script\b[^>]*>.*?</script\s*>#is', '', $html, -1, $removed['scripts'] );
		$html = (string) preg_replace( '#<script\b[^>]*>#i', '', $html );
		$dom  = new DOMDocument();
		$old  = libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="UTF-8">' . mb_encode_numericentity( self::utf8( $html ), array( 0x80, 0x10FFFF, 0, 0x1FFFFF ), 'UTF-8' ), LIBXML_NONET | LIBXML_COMPACT );
		libxml_clear_errors();
		libxml_use_internal_errors( $old );
		foreach ( iterator_to_array( $dom->childNodes ) as $node ) {
			if ( XML_PI_NODE === $node->nodeType ) {
				$dom->removeChild( $node );
			}
		}
		$root = $dom->documentElement;
		$body = $dom->getElementsByTagName( 'body' )->item( 0 );
		if ( ! $root instanceof DOMElement || ! $body instanceof DOMElement ) {
			return new WP_Error( 'wpbun_clone_no_page', __( 'That address did not answer with a web page.', 'wpbun-ai-builder' ) );
		}
		$head = $dom->getElementsByTagName( 'head' )->item( 0 );
		if ( ! $head instanceof DOMElement ) {
			$head = $root->insertBefore( $dom->createElement( 'head' ), $root->firstChild );
		}
		$base = self::base( $dom, $url );
		WPBun_AI_Builder_Clone_Html_Static::pictures( $dom, $base );
		self::strip( $dom, $removed );
		$addresses = self::styles( $dom, $base, $sheets ) + self::clean( $dom, $base, $removed );
		WPBun_AI_Builder_Clone_Html_Static::reveal( $dom, $head );
		$first = $dom->createElement( 'base' );
		$first->setAttribute( 'href', $base );
		$head->insertBefore( $first, $head->firstChild );
		$charset = $dom->createElement( 'meta' );
		$charset->setAttribute( 'charset', 'utf-8' );
		$head->insertBefore( $charset, $head->firstChild );

		return array(
			'html'      => "<!DOCTYPE html>\n" . $dom->saveHTML( $root ),
			'shell'     => WPBun_AI_Builder_Clone_Html_Static::is_shell( $body, $removed['scripts'] > 0 ),
			'addresses' => array_keys( $addresses + $sheets->addresses ),
			'removed'   => $removed,
		);
	}

	/**
	 * The page as UTF-8, whatever it says it is written in.
	 *
	 * @param string $html The page.
	 */
	private static function utf8( string $html ): string {
		if ( 1 === preg_match( '/<meta[^>]+charset\s*=\s*["\']?\s*([A-Za-z0-9_-]+)/i', substr( $html, 0, 4000 ), $m ) && ! in_array( strtolower( $m[1] ), array( 'utf-8', 'utf8' ), true ) ) {
			$converted = @mb_convert_encoding( $html, 'UTF-8', $m[1] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- An unknown name warns.
			$html      = is_string( $converted ) && '' !== $converted ? $converted : $html;
		}

		return function_exists( 'mb_scrub' ) ? mb_scrub( $html, 'UTF-8' ) : $html;
	}

	/**
	 * The address the page's own addresses are relative to: its `base`, when it has one, else its own.
	 *
	 * @param DOMDocument $dom The page.
	 * @param string      $url Its address.
	 */
	private static function base( DOMDocument $dom, string $url ): string {
		$own = $dom->getElementsByTagName( 'base' )->item( 0 );
		$to  = $own instanceof DOMElement ? WPBun_AI_Builder_Clone_Fetch::join( $url, $own->getAttribute( 'href' ) ) : '';

		return '' !== $to && WPBun_AI_Builder_Clone_Guard::allowed( $to ) ? $to : $url;
	}

	/**
	 * Take out the elements a measured page does not need and must not have.
	 *
	 * @param DOMDocument $dom     The page.
	 * @param array       $removed Counts, by kind.
	 */
	private static function strip( DOMDocument $dom, array &$removed ): void {
		foreach ( self::REMOVED as $tag ) {
			foreach ( iterator_to_array( $dom->getElementsByTagName( $tag ) ) as $node ) {
				if ( $node->parentNode ) {
					$node->parentNode->removeChild( $node );
					++$removed[ 'script' === $tag ? 'scripts' : 'other' ];
				}
			}
		}
		foreach ( iterator_to_array( $dom->getElementsByTagName( 'meta' ) ) as $meta ) {
			if ( $meta->hasAttribute( 'http-equiv' ) && $meta->parentNode ) {
				$meta->parentNode->removeChild( $meta );
				++$removed['other'];
			}
		}
		foreach ( iterator_to_array( $dom->getElementsByTagName( 'source' ) ) as $source ) {
			if ( $source->parentNode instanceof DOMElement && 'picture' !== strtolower( $source->parentNode->nodeName ) ) {
				$source->parentNode->removeChild( $source );
			}
		}
	}

	/**
	 * The stylesheets of the page as text in the page: a linked one is fetched, a style element is rewritten. Every
	 * other `link` goes, but the page's icon.
	 *
	 * @param DOMDocument                   $dom    The page.
	 * @param string                        $base   What its addresses are relative to.
	 * @param WPBun_AI_Builder_Clone_Sheets $sheets The stylesheets.
	 * @return array<string, bool> The addresses of the icons.
	 */
	private static function styles( DOMDocument $dom, string $base, WPBun_AI_Builder_Clone_Sheets $sheets ): array {
		$found = array();
		foreach ( iterator_to_array( $dom->getElementsByTagName( 'link' ) ) as $link ) {
			$rel  = ' ' . strtolower( $link->getAttribute( 'rel' ) ) . ' ';
			$href = WPBun_AI_Builder_Clone_Fetch::join( $base, $link->getAttribute( 'href' ) );
			if ( false !== strpos( $rel, ' icon ' ) || false !== strpos( $rel, ' apple-touch-icon ' ) ) {
				$link->setAttribute( 'href', $href );
				$found[ $href ] = true;
				continue;
			}
			$media = strtolower( trim( $link->getAttribute( 'media' ) ) );
			$style = null;
			if ( false !== strpos( $rel, ' stylesheet ' ) && false === strpos( $rel, ' alternate ' ) && '' !== $href && 'print' !== $media ) {
				$css = $sheets->linked( $href );
				if ( '' !== $css ) {
					$style = $dom->createElement( 'style' );
					$style->appendChild( $dom->createTextNode( $css ) );
					$style->setAttribute( 'data-wpc-href', $href );
					if ( '' !== $media && 1 === preg_match( '/^[a-z0-9 ():,.-]+$/', $media ) ) {
						$style->setAttribute( 'media', $media );
					}
				}
			}
			if ( $link->parentNode ) {
				null === $style ? $link->parentNode->removeChild( $link ) : $link->parentNode->replaceChild( $style, $link );
			}
		}
		foreach ( iterator_to_array( $dom->getElementsByTagName( 'style' ) ) as $style ) {
			if ( ! $style->hasAttribute( 'data-wpc-href' ) ) {
				$css = $sheets->text( $style->textContent, $base );
				while ( $style->firstChild ) {
					$style->removeChild( $style->firstChild );
				}
				$style->appendChild( $dom->createTextNode( $css ) );
			}
		}

		return $found;
	}

	/**
	 * Every element's attributes: no event attribute, no address that runs code, no form that posts anywhere, no
	 * frame that loads. Answers the picture addresses the page names.
	 *
	 * @param DOMDocument $dom     The page.
	 * @param string      $base    What its addresses are relative to.
	 * @param array       $removed Counts, by kind.
	 * @return array<string, bool>
	 */
	private static function clean( DOMDocument $dom, string $base, array &$removed ): array {
		$found = array();
		foreach ( $dom->getElementsByTagName( '*' ) as $el ) {
			$tag = strtolower( $el->nodeName );
			foreach ( iterator_to_array( $el->attributes ) as $attribute ) {
				$name  = strtolower( $attribute->nodeName );
				$value = (string) $attribute->nodeValue;
				if ( 0 === strpos( $name, 'on' ) || 'srcdoc' === $name || 'target' === $name || 'ping' === $name || 'autofocus' === $name ) {
					$el->removeAttribute( $attribute->nodeName );
					$removed['handlers'] += 0 === strpos( $name, 'on' ) ? 1 : 0;
				} elseif ( in_array( $name, self::ADDRESS_ATTRIBUTES, true ) && 1 === preg_match( '/^[\s\x00-\x1f]*(javascript|vbscript|livescript|data\s*:\s*text\/html|data\s*:\s*application)/i', (string) preg_replace( '/[\s\x00-\x1f]+/', '', $value ) ) ) {
					$el->removeAttribute( $attribute->nodeName );
					++$removed['links'];
				} elseif ( 'style' === $name ) {
					$el->setAttribute( 'style', (string) preg_replace( '/expression\s*\(|-moz-binding|behavior\s*:|javascript:|@import/i', 'x', $value ) );
				}
			}
			if ( 'form' === $tag || 'button' === $tag || 'input' === $tag ) {
				$el->removeAttribute( 'action' );
				$el->removeAttribute( 'formaction' );
				$el->removeAttribute( 'method' );
			}
			if ( 'iframe' === $tag || 'video' === $tag ) {
				$el->setAttribute( 'data-wpc-src', WPBun_AI_Builder_Clone_Fetch::join( $base, $el->getAttribute( 'src' ) ) );
				$el->removeAttribute( 'src' );
				$el->removeAttribute( 'autoplay' );
			}
			if ( 'img' === $tag || 'source' === $tag || 'video' === $tag ) {
				foreach ( array( 'src', 'poster' ) as $name ) {
					$to = WPBun_AI_Builder_Clone_Fetch::join( $base, $el->getAttribute( $name ) );
					if ( '' !== $to ) {
						$found[ $to ] = true;
					}
				}
				foreach ( explode( ',', $el->getAttribute( 'srcset' ) ) as $candidate ) {
					$to = WPBun_AI_Builder_Clone_Fetch::join( $base, (string) strtok( trim( $candidate ), ' ' ) );
					if ( '' !== $to ) {
						$found[ $to ] = true;
					}
				}
			}
		}

		return $found;
	}
}
