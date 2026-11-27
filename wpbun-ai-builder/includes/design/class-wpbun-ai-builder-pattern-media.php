<?php
/**
 * The pictures a pattern file writes, and the blocks of the site WordPress draws itself (logo, name, tagline, menu).
 * One of the classes WPBun_AI_Builder_Pattern hands on to.
 *
 * Uses esc_attr and esc_url from WordPress (stubbed in WPBun's tests).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pictures and site blocks of a pattern.
 */
final class WPBun_AI_Builder_Pattern_Media {

	/**
	 * Turns a photo of the content into an address and, when it is in the media library, an id.
	 *
	 * @var callable
	 */
	private $photos;

	/**
	 * Set up for one section.
	 *
	 * @param callable $photos fn( array $photo ): array with `url` and `id` (0 when not in the media library).
	 */
	public function __construct( callable $photos ) {
		$this->photos = $photos;
	}

	/**
	 * A picture. Returns '' when the photo has no address.
	 *
	 * @param mixed  $photo {src, alt} from the content, or {id, alt} for a picture of the media library.
	 * @param string $class Class names.
	 */
	public function image( $photo, string $class = '' ): string {
		if ( ! is_array( $photo ) ) {
			return '';
		}
		$found = call_user_func( $this->photos, $photo );
		$url   = is_array( $found ) && isset( $found['url'] ) ? (string) $found['url'] : '';
		$id    = is_array( $found ) && isset( $found['id'] ) ? (int) $found['id'] : 0;
		if ( '' === $url ) {
			return '';
		}
		$alt   = ! empty( $photo['decorative'] ) || ! isset( $photo['alt'] ) || ! is_scalar( $photo['alt'] ) ? '' : (string) $photo['alt'];
		$attrs = array();
		if ( $id > 0 ) {
			$attrs['id'] = $id;
		}
		$attrs['sizeSlug']        = 'full';
		$attrs['linkDestination'] = 'none';
		if ( '' !== $class ) {
			$attrs['className'] = $class;
		}

		return WPBun_AI_Builder_Blocks::open( 'image', $attrs ) . "\n"
			. '<figure class="' . esc_attr( trim( 'wp-block-image size-full ' . $class ) ) . '"><img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '"' . ( $id > 0 ? ' class="wp-image-' . $id . '"' : '' ) . '/></figure>' . "\n"
			. WPBun_AI_Builder_Blocks::close( 'image' );
	}

	/**
	 * A block WordPress fills in itself (site-logo, site-title, navigation).
	 *
	 * @param string $name  Block name.
	 * @param array  $attrs Block attributes.
	 */
	public function site_block( string $name, array $attrs = array() ): string {
		return in_array( $name, array( 'site-logo', 'site-title', 'site-tagline', 'navigation' ), true ) ? WPBun_AI_Builder_Blocks::open( $name, $attrs, true ) : '';
	}
}
