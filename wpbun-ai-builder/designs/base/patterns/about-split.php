<?php
/**
 * Base: the story of the business, a heading on the left and a few paragraphs on the right, with an optional list of points or a photo.
 *
 * Content: {eyebrow?, title, paragraphs: [text], points?: [text], photo?: {src, alt}}
 *
 * Styling: a 5/7 grid from 1024px; the heading stays in view while the text scrolls past it on a large screen.
 * A photo, when given, sits under the heading; `art` draws the panel in the site's colours there instead
 * (parts/picture.php).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$picture = include dirname( __DIR__ ) . '/parts/picture.php';
$text    = array();
foreach ( $h->strings( 'paragraphs' ) as $index => $paragraph ) {
	$text[] = $h->text( $paragraph, 0 === $index ? 'text-xl leading-relaxed text-ink lg:text-2xl lg:leading-snug' : 'prose-muted mt-[var(--space-3)] text-lg', 'paragraphs.' . $index );
}
$points = array();
foreach ( $h->strings( 'points' ) as $point ) {
	$points[] = $h->esc( $point );
}
$text[] = $h->bullets( $points, 'wpbun-base-ticks mt-[var(--space-4)] grid gap-3 sm:grid-cols-2' );

return $h->section(
	'wrap section',
	'About, in two columns',
	array(
		$h->group(
			'grid gap-[var(--space-4)] lg:grid-cols-12 lg:gap-[var(--space-6)]',
			array(
				$h->group(
					'lg:col-span-5 lg:self-start lg:sticky lg:top-[var(--space-5)]',
					array(
						$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-3)]', 'title' ),
						$picture( $h, $h->get( 'photo' ), 'mt-[var(--space-5)] aspect-[4/3] rounded-xl' ),
					)
				),
				$h->group( 'lg:col-span-7 lg:pt-[var(--space-5)]', $text ),
			)
		),
	)
);
