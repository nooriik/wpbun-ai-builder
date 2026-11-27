<?php
/**
 * Connect Claude: pictures from public addresses into the media library, for import_image. One picture, or several
 * in one call inside a time budget. Every fetch goes through the clone's guarded fetch (public addresses only, each
 * redirect checked again, 6 MB) and the file is kept only when it really is a JPEG, PNG, WebP, GIF or AVIF.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Imports pictures.
 */
final class WPBun_AI_Builder_Mcp_Media {

	/**
	 * Most pictures of one call, and the seconds one call may spend fetching before it hands the rest back.
	 */
	const MOST    = 12;
	const SECONDS = 22;

	/**
	 * The longest side a picture imported through a connection is kept at. WordPress keeps the original beside it.
	 */
	const LONGEST = 1920;

	/**
	 * WordPress's limit for a large picture ("big_image_size_threshold"), lower while a connection imports one:
	 * a photo of a website is seldom needed wider than a large screen.
	 *
	 * @param mixed $pixels WordPress's own limit, or false for none.
	 * @return mixed
	 */
	public static function threshold( $pixels ) {
		return WPBun_AI_Builder_Mcp_Memory::now()->importing ? self::LONGEST : $pixels;
	}

	/**
	 * Fetch one picture and add it to the media library.
	 *
	 * @param string $url Its address.
	 * @param string $alt What it shows.
	 * @param bool   $dry Check only.
	 * @return array|WP_Error
	 */
	public static function one( string $url, string $alt, bool $dry ) {
		$about = array(
			'kind'   => 'picture',
			'alt'    => $alt,
			'source' => $url,
		);
		$kept  = WPBun_AI_Builder_Clone_Media::have( $about );
		if ( null !== $kept && ! empty( $kept['id'] ) ) {
			return array(
				'id'  => (int) $kept['id'],
				'url' => (string) $kept['url'],
				'new' => false,
			);
		}
		if ( $dry ) {
			return array(
				'id'  => 0,
				'url' => '',
				'new' => true,
			);
		}
		$got = WPBun_AI_Builder_Clone_Fetch::get( $url, WPBun_AI_Builder_Clone_Media::PICTURE_BYTES, 20 );
		if ( is_wp_error( $got ) && 'wpbun_clone_unreachable' === $got->get_error_code() ) {
			// A website that drops one request in many: once more, and only once.
			$got = WPBun_AI_Builder_Clone_Fetch::get( $url, WPBun_AI_Builder_Clone_Media::PICTURE_BYTES, 20 );
		}
		if ( is_wp_error( $got ) ) {
			return new WP_Error( 'wpbun_picture_not_read', 'The picture could not be fetched: ' . $got->get_error_message() );
		}
		if ( 1 === preg_match( '/^\s*(<\?xml|<svg|<!doctype|<html)/i', substr( (string) $got['body'], 0, 300 ) ) ) {
			return new WP_Error( 'wpbun_not_a_picture', 'That address is not a JPEG, PNG, WebP, GIF or AVIF picture. Drawings (SVG) and web pages are not imported.' );
		}
		WPBun_AI_Builder_Mcp_Memory::now()->importing = true;
		$kept = WPBun_AI_Builder_Clone_Media::keep( sha1( $url ), (string) $got['body'], $about );
		WPBun_AI_Builder_Mcp_Memory::now()->importing = false;
		if ( null === $kept || empty( $kept['id'] ) ) {
			return new WP_Error( 'wpbun_not_a_picture', 'That file is not a JPEG, PNG, WebP, GIF or AVIF picture of at most 6 MB, so it was not added.' );
		}

		return array(
			'id'  => (int) $kept['id'],
			'url' => (string) $kept['url'],
			'new' => true,
		);
	}

	/**
	 * Several pictures, one after the other, until the time is used up.
	 *
	 * @param array[]  $images `url`, maybe `alt`.
	 * @param bool     $dry    True to check only.
	 * @param callable $check  Checks an address: fn( $url ): string|WP_Error.
	 * @return array `imported` (url, id, new), `failed` (url, why), `left` (addresses not tried: call again).
	 */
	public static function many( array $images, bool $dry, callable $check ): array {
		$until = microtime( true ) + self::SECONDS;
		$out   = array(
			'imported' => array(),
			'failed'   => array(),
			'left'     => array(),
		);
		foreach ( array_slice( array_values( $images ), 0, self::MOST ) as $image ) {
			$given = (string) ( $image['url'] ?? '' );
			if ( microtime( true ) > $until ) {
				$out['left'][] = $given;
				continue;
			}
			$url = $check( $given );
			$got = is_wp_error( $url ) ? $url : self::one( $url, sanitize_text_field( (string) ( $image['alt'] ?? '' ) ), $dry );
			if ( is_wp_error( $got ) ) {
				$out['failed'][] = array(
					'url' => $given,
					'why' => $got->get_error_message(),
				);
				continue;
			}
			$out['imported'][] = array( 'from' => $given ) + $got;
		}

		return $out;
	}
}
