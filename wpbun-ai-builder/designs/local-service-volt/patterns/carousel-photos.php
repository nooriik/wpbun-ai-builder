<?php
/**
 * Volt: photos of the work in a row that slides, one photo at a time, with previous and next buttons and dots.
 *
 * Content: {eyebrow?, title, intro?, photos: [{src, alt}], autoplay?: false}
 * Astro counterpart: none. A section of the library: the photos of gallery-grid in a slider.
 *
 * Styling: the heading block of gallery-grid; each photo is cropped to 4:3 with the design's large corners. The
 * row is a plain group (`wpbun-carousel-track`): it scrolls with the finger and snaps to a photo; the plugin's
 * view.js adds the buttons, the dots and the arrow keys. In the editor the photos wrap onto rows.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$photos = array();
foreach ( $h->items( 'photos' ) as $photo ) {
	$photos[] = $h->image( $photo, 'aspect-[4/3] overflow-hidden rounded-xl object-cover' );
}

return $h->section(
	'wrap section',
	'Photo slider',
	array(
		$h->group(
			'max-w-[720px]',
			array(
				$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-2)]', 'title' ),
				$h->text( $h->str( 'intro' ), 'prose-muted mt-[var(--space-3)] max-w-[560px] text-lg', 'intro' ),
			)
		),
		$h->group(
			'wpbun-carousel mt-[var(--space-5)]' . ( true === $h->get( 'autoplay', false ) ? ' wpbun-carousel-auto' : '' ),
			array(
				$h->group( 'wpbun-carousel-track gap-3 wpbun-volt-slides-photo', $photos ),
			)
		),
	)
);
