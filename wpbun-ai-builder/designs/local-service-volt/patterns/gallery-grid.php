<?php
/**
 * Volt: photos of the work in an even grid, three across on a wide screen and two on a phone.
 *
 * Content: {eyebrow?, title?, intro?, photos: [photo]}
 * Astro counterpart: none. A section of the library.
 *
 * Styling: the heading block of MoreServices.astro and its grid (`grid gap-3 … lg:grid-cols-3`); each photo has
 * the rounded corners of the design's cards.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$photos = array();
foreach ( $h->items( 'photos' ) as $photo ) {
	$photos[] = $h->image( $photo, 'aspect-[4/3] w-full overflow-hidden rounded-xl object-cover' );
}

return $h->section(
	'wrap section',
	'Photo grid',
	array(
		$h->group(
			'max-w-[720px]',
			array(
				$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-2)]', 'title' ),
				$h->text( $h->str( 'intro' ), 'prose-muted mt-[var(--space-3)] max-w-[560px] text-lg', 'intro' ),
			)
		),
		$h->group( 'mt-[var(--space-5)] grid grid-cols-2 gap-3 lg:grid-cols-3', $photos ),
	)
);
