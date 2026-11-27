<?php
/**
 * The words of a post as blocks: written from rows (heading, paragraph, list, image, quote) or from plain text, and
 * read back into the same rows for get_post. Headings, paragraphs and lists are built by protocol 2's create_post
 * (WPBun_AI_Builder_Protocol2_Post_Ops::block), so a post written here holds the same markup.
 *
 * Plain text: a blank line ends a paragraph, a line that starts with "## " or "### " is a heading, lines that start
 * with "- " or "* " are a list.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Post bodies.
 */
final class WPBun_AI_Builder_Blog_Body {

	/**
	 * At most this many rows.
	 */
	const MOST = 120;

	/**
	 * Rows from plain text.
	 *
	 * @param string $text The text.
	 * @return array[]
	 */
	public static function rows_from_text( string $text ): array {
		$rows = array();
		foreach ( preg_split( "/\n\s*\n/", str_replace( "\r", '', trim( $text ) ) ) as $chunk ) {
			$lines = array_values( array_filter( array_map( 'trim', explode( "\n", $chunk ) ), 'strlen' ) );
			if ( array() === $lines ) {
				continue;
			}
			if ( 1 === preg_match( '/^(#{2,3})\s+(.+)$/', $lines[0], $m ) ) {
				$rows[] = array( 'kind' => 'heading', 'text' => $m[2], 'level' => strlen( $m[1] ) );
				$lines  = array_slice( $lines, 1 );
				if ( array() === $lines ) {
					continue;
				}
			}
			$items = array();
			foreach ( $lines as $line ) {
				if ( 1 === preg_match( '/^[-*]\s+(.+)$/', $line, $m ) ) {
					$items[] = $m[1];
				}
			}
			$rows[] = count( $items ) === count( $lines )
				? array( 'kind' => 'list', 'items' => $items )
				: array( 'kind' => 'paragraph', 'text' => implode( ' ', $lines ) );
		}

		return $rows;
	}

	/**
	 * The markup of rows, checked.
	 *
	 * @param array $rows Each { kind, text, items, level, image }.
	 * @return string|WP_Error
	 */
	public static function markup( array $rows ) {
		if ( array() === $rows || count( $rows ) > self::MOST ) {
			return new WP_Error( 'wpbun_bad_post', 'A post has 1 to ' . self::MOST . ' parts.' );
		}
		$out = array();
		foreach ( array_values( $rows ) as $n => $row ) {
			$kind = is_array( $row ) ? (string) ( $row['kind'] ?? '' ) : '';
			if ( 'image' === $kind || 'quote' === $kind ) {
				$markup = 'image' === $kind ? self::image( $row ) : self::quote( $row );
			} else {
				$markup = WPBun_AI_Builder_Protocol2_Post_Ops::block(
					array(
						'type'  => $kind,
						'text'  => $row['text'] ?? null,
						'items' => $row['items'] ?? null,
						'level' => (int) ( $row['level'] ?? 2 ),
					)
				);
			}
			if ( is_wp_error( $markup ) ) {
				return $markup;
			}
			if ( null === $markup || '' === $markup ) {
				return new WP_Error( 'wpbun_bad_post', 'body[' . ( $n + 1 ) . '] is empty or not a part of a post: a heading or paragraph needs "text", a list "items", an image "image".' );
			}
			$out[] = $markup;
		}
		$content = implode( "\n\n", $out );
		if ( array() !== WPBun_AI_Builder_Blocks::check( $content )['errors'] ) {
			return new WP_Error( 'wpbun_bad_markup', 'The post could not be built from these parts.' );
		}

		return $content;
	}

	/**
	 * An image block of a picture of the media library.
	 *
	 * @param array $row { image, text (the alt text; empty: the library's), caption }.
	 * @return string|WP_Error
	 */
	private static function image( array $row ) {
		$id = (int) ( $row['image'] ?? 0 );
		if ( $id <= 0 || ! wp_attachment_is_image( $id ) ) {
			return new WP_Error( 'wpbun_no_picture', 'image ' . $id . ' is not a picture of the media library. list_media gives the ids, upload_image adds one.' );
		}
		$src     = (string) wp_get_attachment_image_url( $id, 'large' );
		$alt     = trim( sanitize_text_field( (string) ( $row['text'] ?? '' ) ) );
		$alt     = '' === $alt ? (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) : $alt;
		$caption = trim( sanitize_text_field( (string) ( $row['caption'] ?? '' ) ) );

		return WPBun_AI_Builder_Blocks::open( 'image', array( 'id' => $id, 'sizeSlug' => 'large' ) ) . "\n"
			. '<figure class="wp-block-image size-large"><img src="' . esc_url( $src ) . '" alt="' . esc_attr( $alt ) . '" class="wp-image-' . $id . '"/>'
			. ( '' === $caption ? '' : '<figcaption class="wp-element-caption">' . esc_html( $caption ) . '</figcaption>' ) . '</figure>' . "\n"
			. WPBun_AI_Builder_Blocks::close( 'image' );
	}

	/**
	 * A quote block.
	 *
	 * @param array $row { text }.
	 */
	private static function quote( array $row ): string {
		$text = trim( sanitize_text_field( (string) ( $row['text'] ?? '' ) ) );
		if ( '' === $text ) {
			return '';
		}

		return WPBun_AI_Builder_Blocks::open( 'quote' ) . "\n" . '<blockquote class="wp-block-quote">'
			. WPBun_AI_Builder_Blocks::open( 'paragraph' ) . "\n" . '<p>' . esc_html( $text ) . '</p>' . "\n" . WPBun_AI_Builder_Blocks::close( 'paragraph' )
			. '</blockquote>' . "\n" . WPBun_AI_Builder_Blocks::close( 'quote' );
	}

	/**
	 * The words of a post as rows, for reading: each top-level block with its kind and its text.
	 *
	 * @param string $content The post's content.
	 * @return array[]
	 */
	public static function read( string $content ): array {
		$rows = array();
		foreach ( parse_blocks( $content ) as $block ) {
			$name = (string) ( $block['blockName'] ?? '' );
			if ( '' === $name ) {
				continue;
			}
			$html = (string) ( $block['innerHTML'] ?? '' );
			$kind = str_replace( 'core/', '', $name );
			if ( 'list' === $kind ) {
				$items = array();
				foreach ( (array) ( $block['innerBlocks'] ?? array() ) as $item ) {
					$items[] = trim( wp_strip_all_tags( (string) ( $item['innerHTML'] ?? '' ) ) );
				}
				$rows[] = array( 'kind' => 'list', 'items' => $items );
				continue;
			}
			$row = array( 'kind' => $kind );
			if ( 'image' === $kind ) {
				$row['image'] = (int) ( $block['attrs']['id'] ?? 0 );
				$row['text']  = 1 === preg_match( '/alt="([^"]*)"/', $html, $m ) ? html_entity_decode( $m[1], ENT_QUOTES ) : '';
			} else {
				$row['text'] = trim( wp_strip_all_tags( '' === trim( $html ) ? (string) serialize_blocks( (array) ( $block['innerBlocks'] ?? array() ) ) : $html ) );
			}
			if ( 'heading' === $kind ) {
				$row['level'] = (int) ( $block['attrs']['level'] ?? 2 );
			}
			$rows[] = $row;
		}

		return $rows;
	}
}
