<?php
/**
 * Volt: one job in two photos, before and after, each with a small label, and a line about the job.
 *
 * Content: {eyebrow?, title, intro?, before: {label, photo}, after: {label, photo}, caption?}
 * Astro counterpart: none. A section of the library.
 *
 * Styling: the heading block of MoreServices.astro; each photo is a rounded card with a label in the look of
 * the number badge of MoreServices.astro (`bg-night/55 … backdrop-blur-sm`).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$photos = array();
foreach ( array( 'before', 'after' ) as $side ) {
	$photo = $h->image( $h->get( $side . '.photo' ), 'aspect-[4/3] w-full object-cover' );
	if ( '' === $photo ) {
		continue;
	}
	$photos[] = $h->group(
		'relative overflow-hidden rounded-xl bg-night text-surface',
		array(
			$photo,
			$h->text( $h->str( $side . '.label' ), 'absolute left-4 top-4 flex h-12 items-center justify-center rounded-pill bg-night/80 px-5 text-sm font-semibold backdrop-blur-sm', $side . '.label' ),
		)
	);
}

return $h->section(
	'wrap section',
	'Before and after',
	array(
		$h->group(
			'max-w-[720px]',
			array(
				$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-2)]', 'title' ),
				$h->text( $h->str( 'intro' ), 'prose-muted mt-[var(--space-3)] max-w-[560px] text-lg', 'intro' ),
			)
		),
		$h->group( 'mt-[var(--space-5)] grid gap-3 md:grid-cols-2', $photos ),
		$h->text( $h->str( 'caption' ), 'prose-muted mt-[var(--space-3)] max-w-[640px]', 'caption' ),
	)
);
