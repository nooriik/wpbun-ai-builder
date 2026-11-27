<?php
/**
 * Volt: five photos of the work as a mosaic, one large photo beside four smaller ones.
 *
 * Content: {eyebrow?, title?, intro?, photos: [photo] (five)}
 * Astro counterpart: none. A section of the library.
 *
 * Styling: the heading block of MoreServices.astro. On a wide screen the grid has four columns and two rows and
 * the first photo takes two of each; on a phone the first photo runs across and the others sit two a row.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$photos = array();
foreach ( array_slice( $h->items( 'photos' ), 0, 5 ) as $index => $photo ) {
	$photos[] = $h->image( $photo, ( 0 === $index ? 'col-span-2 aspect-[16/10] lg:row-span-2 ' : 'aspect-[4/3] ' ) . 'w-full overflow-hidden rounded-xl object-cover lg:aspect-auto lg:h-full' );
}

return $h->section(
	'wrap section',
	'Photo mosaic',
	array(
		$h->group(
			'max-w-[720px]',
			array(
				$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-2)]', 'title' ),
				$h->text( $h->str( 'intro' ), 'prose-muted mt-[var(--space-3)] max-w-[560px] text-lg', 'intro' ),
			)
		),
		$h->group( 'mt-[var(--space-5)] grid grid-cols-2 gap-3 lg:h-[560px] lg:grid-cols-4 lg:grid-rows-2', $photos ),
	)
);
