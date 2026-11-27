<?php
/**
 * Volt: a few paragraphs beside a photo. The photo sits on the right, or on the left with `side: "left"`.
 *
 * Content: {eyebrow?, title, paragraphs: [text], button?, photo, side?: "right"|"left"}
 * Astro counterpart: none. A section of the library, in the look of WhyUs.astro with paragraphs for its ticked points.
 *
 * Styling: the blocks carry the classes of WhyUs.astro (the grid, the text column, the photo). With the photo on
 * the left it comes first in the markup, so it is also first on a phone.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$left       = 'left' === $h->str( 'side' );
$paragraphs = array();
foreach ( $h->strings( 'paragraphs' ) as $index => $paragraph ) {
	$paragraphs[] = $h->text( $paragraph, '', 'paragraphs.' . $index );
}

$words = $h->group(
	$left ? 'lg:pr-[var(--space-4)]' : 'lg:pl-[var(--space-4)]',
	array(
		$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
		$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-3)]', 'title' ),
		$h->group( 'prose-muted mt-[var(--space-4)] max-w-[500px] space-y-[var(--space-3)]', $paragraphs ),
		$h->buttons( array( $h->cta( 'button', 'btn-pair' ) ), 'mt-[var(--space-4)]' ),
	)
);
$photo = $h->image( $h->get( 'photo' ), 'aspect-[11/10] w-full rounded-xl object-cover md:max-lg:aspect-[16/10]' );

return $h->section(
	'wrap section',
	'Text and photo',
	array(
		$h->group(
			'grid items-center gap-[var(--space-5)] lg:gap-[var(--space-7)] ' . ( $left ? 'lg:grid-cols-[minmax(0,6fr)_minmax(0,5fr)]' : 'lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]' ),
			$left ? array( $photo, $words ) : array( $words, $photo )
		),
	)
);
