<?php
/**
 * Base: a picture slot that is never an empty box. Not a pattern: it returns a function, used by the heroes, the
 * about section and the page header.
 *
 *   $picture = include dirname( __DIR__ ) . '/parts/picture.php';
 *   $picture( $h, $h->get( 'photo' ), 'aspect-[4/3] rounded-xl' )     block markup, or '' when nothing was asked for
 *
 * `photo` is {src, alt} (a photo of the design, or {id, alt} for one of the media library), {art: 1|2|3}, or both.
 * A photo that is there is shown. Without one, `art` draws a panel in the site's own colours (`wpbun-base-art`: the
 * brand colour, a glow of the accent and fine rings; three variants), so the slot looks meant, not missing. With
 * neither, nothing is drawn and the section lays itself out without the picture.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

return static function ( WPBun_AI_Builder_Pattern $h, $photo, string $class = '' ): string {
	$image = $h->image( $photo, trim( 'object-cover overflow-hidden bg-soft ' . $class ) );
	if ( '' !== $image ) {
		return $image;
	}
	$art = is_array( $photo ) && isset( $photo['art'] ) && is_numeric( $photo['art'] ) ? max( 1, min( 3, intval( $photo['art'] ) ) ) : 0;

	return 0 === $art ? '' : $h->group( trim( 'wpbun-base-art wpbun-base-art-' . $art . ' ' . $class ), array() );
};
