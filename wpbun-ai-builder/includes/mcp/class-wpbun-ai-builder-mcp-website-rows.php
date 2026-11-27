<?php
/**
 * Connect Claude: one element of another website's page as a row of read_website's outline: a heading, a paragraph,
 * a list, a button, a picture. Only text and addresses leave here, never markup.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Turns an element into an outline row.
 */
final class WPBun_AI_Builder_Mcp_Website_Rows {

	/**
	 * The row of an element.
	 *
	 * @param DOMElement $node The element.
	 * @param string     $base The page's address.
	 * @return array|null The row; an empty array for an element that is used up and says nothing; null to look
	 *                    inside the element instead.
	 */
	public static function of( DOMElement $node, string $base ) {
		$tag  = strtolower( $node->tagName );
		$line = array( 'WPBun_AI_Builder_Mcp_Website', 'line' );
		if ( 1 === preg_match( '/^h[1-6]$/', $tag ) ) {
			$text = $line( (string) $node->textContent, 300 );

			return '' === $text ? array() : array(
				'kind' => $tag,
				'text' => $text,
			);
		}
		if ( 'img' === $tag ) {
			return self::picture( $node, $base );
		}
		if ( 'ul' === $tag || 'ol' === $tag ) {
			return self::rows_of_list( $node );
		}
		if ( 'a' === $tag || 'button' === $tag ) {
			return self::link( $node, $base );
		}
		if ( self::has_blocks( $node ) ) {
			return null;
		}
		$text = $line( (string) $node->textContent, WPBun_AI_Builder_Mcp_Website::TEXT );
		if ( strlen( $text ) < 2 ) {
			return array();
		}

		return array(
			'kind' => 'blockquote' === $tag ? 'quote' : 'text',
			'text' => $text,
		);
	}

	/**
	 * Whether an element holds headings, paragraphs, pictures, links or other blocks: then they are read one by one.
	 *
	 * @param DOMElement $node The element.
	 */
	private static function has_blocks( DOMElement $node ): bool {
		foreach ( $node->getElementsByTagName( '*' ) as $inner ) {
			$tag = strtolower( $inner->tagName );
			if ( in_array( $tag, WPBun_AI_Builder_Mcp_Website::BLOCKS, true ) || ( 'a' === $tag && 'p' !== strtolower( $node->tagName ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * A picture: its address and its description.
	 *
	 * @param DOMElement $node The img.
	 * @param string     $base The page's address.
	 */
	private static function picture( DOMElement $node, string $base ): array {
		$src = '';
		foreach ( array( 'data-src', 'data-lazy-src', 'data-original', 'src' ) as $name ) {
			$value = trim( $node->getAttribute( $name ) );
			if ( '' !== $value && 0 !== stripos( $value, 'data:' ) ) {
				$src = $value;
				break;
			}
		}
		if ( '' === $src ) {
			$src = trim( (string) strtok( trim( (string) strtok( $node->getAttribute( 'srcset' ) . $node->getAttribute( 'data-srcset' ), ',' ) ), ' ' ) );
		}
		$url = '' === $src ? '' : WPBun_AI_Builder_Clone_Fetch::join( $base, $src );
		if ( 1 !== preg_match( '#^https?://#i', $url ) || strlen( $url ) > 600 ) {
			return array();
		}

		return array(
			'kind' => 'picture',
			'src'  => esc_url_raw( $url, array( 'http', 'https' ) ),
			'alt'  => WPBun_AI_Builder_Mcp_Website::line( $node->getAttribute( 'alt' ), 200 ),
		) + ( (int) $node->getAttribute( 'width' ) > 0 ? array( 'width' => (int) $node->getAttribute( 'width' ) ) : array() )
			+ ( self::is_logo( $node, $url ) ? array( 'logo' => true ) : array() );
	}

	/**
	 * Whether a picture says it is the logo: in its own name, class, description or address, or in the link around it.
	 *
	 * @param DOMElement $node The img.
	 * @param string     $url  Its address.
	 */
	private static function is_logo( DOMElement $node, string $url ): bool {
		$said = $node->getAttribute( 'class' ) . ' ' . $node->getAttribute( 'id' ) . ' ' . $node->getAttribute( 'alt' ) . ' ' . basename( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		$up   = $node->parentNode;
		if ( $up instanceof DOMElement ) {
			$said .= ' ' . $up->getAttribute( 'class' ) . ' ' . $up->getAttribute( 'id' );
		}

		return false !== stripos( $said, 'logo' );
	}

	/**
	 * A list: its rows as texts. A list of pictures or cards is read row by row instead.
	 *
	 * @param DOMElement $node The ul or ol.
	 * @return array|null
	 */
	private static function rows_of_list( DOMElement $node ) {
		$items = array();
		foreach ( $node->childNodes as $item ) {
			if ( ! $item instanceof DOMElement || 'li' !== strtolower( $item->tagName ) ) {
				continue;
			}
			if ( $item->getElementsByTagName( 'img' )->length > 0 || $item->getElementsByTagName( 'h3' )->length > 0 || $item->getElementsByTagName( 'p' )->length > 0 ) {
				return null;
			}
			$text = WPBun_AI_Builder_Mcp_Website::line( (string) $item->textContent, 240 );
			if ( '' !== $text && count( $items ) < 30 ) {
				$items[] = $text;
			}
		}

		return array() === $items ? array() : array(
			'kind'  => 'list',
			'items' => $items,
		);
	}

	/**
	 * A link or a button with words on it; one around a picture or a block is read inside instead.
	 *
	 * @param DOMElement $node The a or button.
	 * @param string     $base The page's address.
	 * @return array|null
	 */
	private static function link( DOMElement $node, string $base ) {
		if ( $node->getElementsByTagName( 'img' )->length > 0 || self::has_blocks( $node ) ) {
			return null;
		}
		$text = WPBun_AI_Builder_Mcp_Website::line( (string) $node->textContent, 120 );
		$href = trim( $node->getAttribute( 'href' ) );
		if ( '' === $text ) {
			return array();
		}
		$to = '' === $href || '#' === $href[0] ? '' : ( 1 === preg_match( '#^(tel|mailto):#i', $href ) ? $href : WPBun_AI_Builder_Clone_Fetch::join( $base, $href ) );

		return array(
			'kind' => 'link',
			'text' => $text,
			'href' => 1 === preg_match( '#^(https?://|tel:|mailto:)#i', $to ) ? substr( $to, 0, 400 ) : '',
		);
	}
}
