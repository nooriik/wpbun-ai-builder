<?php
/**
 * Alt texts of pictures, many at once (set_alt_texts): the text of the picture in the media library, and the image
 * blocks on pages and posts that show that picture. A block keeps its own alt in its markup, so the library's
 * alone would change nothing on a built page. By default only an empty alt of a block is filled; `replace` writes
 * over the ones a block already has.
 *
 * The library's text is one thing of the history (`alt:<id>`); the pages are their own things, so one call is one
 * version that undo_change takes back whole.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Alt texts.
 */
final class WPBun_AI_Builder_Seo_Alt {

	const META = '_wp_attachment_image_alt';

	/**
	 * At most this many pictures in one call, and this many characters in one text.
	 */
	const MOST = 100;

	const CHARS = 250;

	/**
	 * Hand the history its kind of thing.
	 */
	public static function hand(): void {
		WPBun_AI_Builder_History_Above::kind_with( 'alt', array( __CLASS__, 'state' ), array( __CLASS__, 'put' ), array( __CLASS__, 'label' ) );
	}

	/**
	 * The history's state of a picture's alt text.
	 *
	 * @param string $name The picture's id.
	 */
	public static function state( string $name ): array {
		$alt = (string) get_post_meta( (int) $name, self::META, true );

		return array(
			'value' => $alt,
			'hash'  => md5( $alt ),
		);
	}

	/**
	 * Put a state back.
	 *
	 * @param string $name  The picture's id.
	 * @param array  $state What state() gave.
	 */
	public static function put( string $name, array $state ): void {
		$alt = (string) ( $state['value'] ?? '' );
		if ( '' === $alt ) {
			delete_post_meta( (int) $name, self::META );
		} else {
			update_post_meta( (int) $name, self::META, $alt );
		}
	}

	/**
	 * What a person calls it.
	 *
	 * @param string $name The picture's id.
	 */
	public static function label( string $name ): string {
		/* translators: %d: id of a picture. */
		return sprintf( __( 'the alt text of picture %d', 'wpbun-ai-builder' ), (int) $name );
	}

	/**
	 * The list sent, checked: each a picture of the media library and a text.
	 *
	 * @param mixed $images Each `id`, `alt`.
	 * @return array|WP_Error id => alt.
	 */
	public static function clean( $images ) {
		if ( ! is_array( $images ) || array() === $images || count( $images ) > self::MOST ) {
			return new WP_Error( 'wpbun_bad_alt', 'images is a list of 1 to ' . self::MOST . ' pictures, each {"id": picture id, "alt": "what the picture shows"}.' );
		}
		$out = array();
		foreach ( $images as $n => $image ) {
			$id  = (int) ( $image['id'] ?? 0 );
			$alt = is_string( $image['alt'] ?? null ) ? trim( sanitize_text_field( $image['alt'] ) ) : null;
			if ( $id <= 0 || ! wp_attachment_is_image( $id ) ) {
				return new WP_Error( 'wpbun_no_picture', 'images[' . ( (int) $n + 1 ) . ']: ' . $id . ' is not a picture of the media library. list_media gives the ids.' );
			}
			if ( null === $alt || WPBun_AI_Builder_Text::length( $alt ) > self::CHARS ) {
				return new WP_Error( 'wpbun_bad_alt', 'images[' . ( (int) $n + 1 ) . ']: alt is what the picture shows, in at most ' . self::CHARS . ' characters ("" for a picture that is only decoration).' );
			}
			$out[ $id ] = $alt;
		}

		return $out;
	}

	/**
	 * The pages and posts whose image blocks show one of these pictures.
	 *
	 * @param int[] $ids Picture ids.
	 * @return WP_Post[]
	 */
	public static function pages_with( array $ids ): array {
		$out = array();
		foreach ( get_posts( array( 'post_type' => WPBun_AI_Builder_Seo_Fields::post_types(), 'post_status' => array( 'publish', 'draft', 'future', 'pending', 'private' ), 'numberposts' => 500 ) ) as $post ) {
			foreach ( $ids as $id ) {
				if ( false !== strpos( (string) $post->post_content, 'wp-image-' . (int) $id . '"' ) || false !== strpos( (string) $post->post_content, 'wp-image-' . (int) $id . ' ' ) ) {
					$out[ (int) $post->ID ] = $post;
					break;
				}
			}
		}

		return array_values( $out );
	}

	/**
	 * Block markup with the alt of each of these pictures written into its <img> tags.
	 *
	 * @param string $content Block markup.
	 * @param array  $alts    id => alt.
	 * @param bool   $replace True to write over an alt a block already has.
	 * @return array The markup, and how many pictures changed.
	 */
	public static function in_content( string $content, array $alts, bool $replace ): array {
		$count = 0;
		$out   = (string) preg_replace_callback(
			'/<img\b[^>]*\bwp-image-(\d+)\b[^>]*>/i',
			static function ( array $m ) use ( $alts, $replace, &$count ): string {
				$id = (int) $m[1];
				if ( ! array_key_exists( $id, $alts ) ) {
					return $m[0];
				}
				$has = 1 === preg_match( '/\salt="([^"]*)"/i', $m[0], $now );
				if ( $has && '' !== $now[1] && ! $replace ) {
					return $m[0];
				}
				$alt = esc_attr( $alts[ $id ] );
				$tag = $has ? (string) preg_replace( '/\salt="[^"]*"/i', ' alt="' . $alt . '"', $m[0], 1 ) : (string) preg_replace( '/^<img\b/i', '<img alt="' . $alt . '"', $m[0], 1 );
				$count += $tag !== $m[0] ? 1 : 0;

				return $tag;
			},
			$content
		);

		return array( $out, $count );
	}

	/**
	 * Write the texts: the library's, and the blocks that show the pictures.
	 *
	 * @param array $alts    id => alt.
	 * @param bool  $replace True to write over a block's own alt.
	 * @return array `changes` (sentences), `pages` (ids changed).
	 */
	public static function write( array $alts, bool $replace ): array {
		$changes = array();
		foreach ( $alts as $id => $alt ) {
			if ( (string) get_post_meta( $id, self::META, true ) !== $alt ) {
				self::put( (string) $id, array( 'value' => $alt ) );
				/* translators: 1: picture id, 2: alt text. */
				$changes[] = sprintf( __( 'Picture %1$d: alt text "%2$s"', 'wpbun-ai-builder' ), $id, $alt );
			}
		}
		$pages = array();
		foreach ( self::pages_with( array_keys( $alts ) ) as $post ) {
			list( $content, $count ) = self::in_content( (string) $post->post_content, $alts, $replace );
			if ( $count > 0 ) {
				wp_update_post( wp_slash( array( 'ID' => $post->ID, 'post_content' => $content ) ) );
				$pages[] = (int) $post->ID;
				/* translators: 1: number of pictures, 2: page title. */
				$changes[] = sprintf( _n( '%1$d picture on "%2$s" has its alt text', '%1$d pictures on "%2$s" have their alt text', $count, 'wpbun-ai-builder' ), $count, wp_strip_all_tags( $post->post_title ) );
			}
		}

		return array(
			'changes' => $changes,
			'pages'   => $pages,
		);
	}
}
