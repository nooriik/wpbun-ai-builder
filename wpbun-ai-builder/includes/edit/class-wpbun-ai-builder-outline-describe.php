<?php
/**
 * What the outline says: the sections of some content with their texts, pictures and site blocks, what one block
 * is, where its words are in its stored HTML, and the same content marked for the preview of "Edit with AI".
 *
 * The lists of blocks that carry words are constants of WPBun_AI_Builder_Page_Outline, the door to this class.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The outline of block content, read only.
 */
final class WPBun_AI_Builder_Outline_Describe {

	/**
	 * The outline of some content.
	 *
	 * @param string $markup Block markup.
	 * @return array `fingerprint`, `sections` (each: ref, key, name, texts, images, site), `unkeyed`.
	 */
	public static function of( string $markup ): array {
		$blocks   = parse_blocks( $markup );
		$index    = WPBun_AI_Builder_Outline_Index::index( $blocks );
		$sections = array();
		$unkeyed  = 0;
		foreach ( $index as $ref => $where ) {
			$block = WPBun_AI_Builder_Outline_Index::at( $blocks, $where['path'] );
			if ( null === $block ) {
				continue;
			}
			if ( $where['top'] ) {
				$key  = WPBun_AI_Builder_Outline_Index::key_of( $block );
				$name = $block['attrs']['metadata']['name'] ?? '';
				if ( '' === $key ) {
					++$unkeyed;
				}
				$sections[ $ref ] = array(
					'ref'    => $ref,
					'key'    => $key,
					'name'   => is_string( $name ) && '' !== $name ? $name : self::plain_name( (string) ( $block['blockName'] ?? 'core/freeform' ) ),
					'anchor' => is_string( $block['attrs']['anchor'] ?? null ) ? $block['attrs']['anchor'] : '',
					'texts'  => array(),
					'images' => array(),
					'site'   => array(),
				);
			}
			$item = self::describe( $block );
			if ( null === $item || ! isset( $sections[ $where['section'] ] ) ) {
				continue;
			}
			$item = array( 'ref' => $ref ) + $item;
			if ( 'image' === $item['kind'] ) {
				unset( $item['kind'] );
				$sections[ $where['section'] ]['images'][] = $item;
			} elseif ( isset( WPBun_AI_Builder_Page_Outline::SITE_BLOCKS[ $block['blockName'] ] ) ) {
				$sections[ $where['section'] ]['site'][] = $item;
			} else {
				$sections[ $where['section'] ]['texts'][] = $item;
			}
		}

		return array(
			'fingerprint' => WPBun_AI_Builder_Page_Outline::fingerprint( $markup ),
			'sections'    => array_values( $sections ),
			'unkeyed'     => $unkeyed,
		);
	}

	/**
	 * A block's name without `core/`, with spaces.
	 *
	 * @param string $name Block name.
	 */
	public static function plain_name( string $name ): string {
		return ucfirst( str_replace( '-', ' ', (string) preg_replace( '#^[a-z0-9-]+/#', '', $name ) ) );
	}

	/**
	 * What the outline says about one block, or null when it has nothing to name.
	 *
	 * @param array $block A parsed block.
	 * @return array|null
	 */
	public static function describe( array $block ) {
		$name = (string) ( $block['blockName'] ?? '' );
		if ( 'core/image' === $name ) {
			$html = (string) $block['innerHTML'];

			return array(
				'kind' => 'image',
				'id'   => (int) ( $block['attrs']['id'] ?? 0 ),
				'alt'  => 1 === preg_match( '/<img[^>]*\salt="([^"]*)"/', $html, $m ) ? html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) : '',
				'file' => 1 === preg_match( '/<img[^>]*\ssrc="([^"]*)"/', $html, $m ) ? basename( (string) wp_parse_url( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ), PHP_URL_PATH ) ) : '',
			);
		}
		if ( isset( WPBun_AI_Builder_Page_Outline::SITE_BLOCKS[ $name ] ) ) {
			return array( 'kind' => WPBun_AI_Builder_Page_Outline::SITE_BLOCKS[ $name ] );
		}
		if ( ! isset( WPBun_AI_Builder_Page_Outline::TEXT_BLOCKS[ $name ] ) ) {
			return null;
		}
		$parts = self::text_parts( $block );
		if ( null === $parts ) {
			return null;
		}
		$item = array(
			'kind' => 'core/heading' === $name ? 'heading ' . (int) ( $block['attrs']['level'] ?? 2 ) : WPBun_AI_Builder_Page_Outline::TEXT_BLOCKS[ $name ],
			'text' => self::show( $parts['text'] ),
		);
		if ( 'core/button' === $name && 1 === preg_match( '/<a[^>]*\shref="([^"]*)"/', $parts['open'], $m ) ) {
			$item['href'] = html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' );
		}

		return $item;
	}

	/**
	 * A stored text as the outline shows it: entities read back, formatting other than INLINE removed.
	 *
	 * @param string $html The stored words.
	 */
	private static function show( string $html ): string {
		return trim( html_entity_decode( wp_kses( $html, WPBun_AI_Builder_Page_Outline::INLINE ), ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * Where the words of a text block are in its stored HTML: the part before them, the words, the part after.
	 * For a button the words are inside its link; for a question (details) they are the summary.
	 *
	 * @param array $block A parsed block.
	 * @return array|null `piece` (which innerContent string), `open`, `text`, `close`.
	 */
	public static function text_parts( array $block ) {
		$name = (string) $block['blockName'];
		$tag  = 'core/button' === $name ? 'a' : ( 'core/details' === $name ? 'summary' : '[a-z0-9]+' );
		foreach ( $block['innerContent'] as $i => $piece ) {
			if ( ! is_string( $piece ) ) {
				continue;
			}
			if ( 'core/list-item' === $name || 'core/heading' === $name || 'core/paragraph' === $name ) {
				// The words run from the end of the first tag to the start of the last one in this piece. A list item
				// with a list inside it ends its first piece without a closing tag.
				if ( 1 === preg_match( '/^(\s*<' . $tag . '\b[^>]*>)(.*?)(<\/' . $tag . '>\s*)?$/s', $piece, $m ) ) {
					return array(
						'piece' => $i,
						'open'  => $m[1],
						'text'  => $m[2],
						'close' => $m[3] ?? '',
					);
				}

				return null;
			}
			if ( 1 === preg_match( '/^(.*?<' . $tag . '\b[^>]*>)(.*?)(<\/' . $tag . '>.*)$/s', $piece, $m ) ) {
				return array(
					'piece' => $i,
					'open'  => $m[1],
					'text'  => $m[2],
					'close' => $m[3],
				);
			}

			return null;
		}

		return null;
	}

	/**
	 * The stored words of a text block, as they are in its HTML, or null when the block has none.
	 *
	 * @param array $block A parsed block.
	 * @return string|null
	 */
	public static function words( array $block ) {
		if ( ! isset( WPBun_AI_Builder_Page_Outline::TEXT_BLOCKS[ (string) ( $block['blockName'] ?? '' ) ] ) ) {
			return null;
		}
		$parts = self::text_parts( $block );

		return null === $parts ? null : (string) $parts['text'];
	}

	/**
	 * The same content with every nameable block marked with its ref, for the preview of "Edit with AI": the
	 * marks become `data-wpbun-*` attributes on the page (WPBun_AI_Builder_Edit_Preview). Never stored.
	 *
	 * @param string $markup Block markup.
	 * @param string $target Which content this is: `page`, `header` or `footer`.
	 */
	public static function marked( string $markup, string $target ): string {
		$blocks = parse_blocks( $markup );
		$names  = array();
		foreach ( WPBun_AI_Builder_Outline_Index::index( $blocks ) as $ref => $where ) {
			$block = WPBun_AI_Builder_Outline_Index::at( $blocks, $where['path'] );
			if ( null === $block ) {
				continue;
			}
			if ( $where['top'] ) {
				$name                  = $block['attrs']['metadata']['name'] ?? '';
				$names[ $ref ]         = is_string( $name ) && '' !== $name ? $name : ( 'page' === $target ? self::plain_name( (string) $block['blockName'] ) : ucfirst( $target ) );
				$block['attrs']['wpbunMark'] = array(
					'target'  => $target,
					'ref'     => $ref,
					'section' => $ref,
					'label'   => $names[ $ref ],
					'kind'    => 'section',
				);
			} else {
				$about = self::describe( $block );
				if ( null === $about && 'wpbun/contact-form' === ( $block['blockName'] ?? '' ) ) {
					// Round 8: the contact form is marked, so its words can be typed over (WPBun_AI_Builder_Contact_Form).
					$about = array( 'kind' => 'contact form' );
				}
				if ( null === $about ) {
					continue;
				}
				$kind                        = 'image' === $about['kind'] ? 'picture' : (string) preg_replace( '/ \d$/', '', $about['kind'] );
				$block['attrs']['wpbunMark'] = array(
					'target'  => $target,
					'ref'     => $ref,
					'section' => $where['section'],
					'label'   => ( $names[ $where['section'] ] ?? ucfirst( $target ) ) . ': ' . $kind,
					'kind'    => $kind,
				);
			}
			// Whether the words can be typed over in the preview, and the stored words to type over.
			$block['attrs']['wpbunMark'] += WPBun_AI_Builder_Inline_Texts::about( $block, WPBun_AI_Builder_Inline_Texts::ancestors( $blocks, $where['path'] ) );
			$blocks = WPBun_AI_Builder_Outline_Index::put( $blocks, $where['path'], $block );
		}

		return serialize_blocks( $blocks );
	}
}
