<?php
/**
 * Volt: reasons to pick this business, three ticked points beside a large photo.
 *
 * Content: {eyebrow, title, points: [{lead, text}], button, photo}
 * Astro counterpart: src/components/sections/WhyUs.astro
 *
 * Styling: the blocks carry the classes of WhyUs.astro. The check in front of each point and the look of its
 * lead words come from `wpbun-volt-ticks` (an icon and a classed `strong` in Astro).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$points = array();
foreach ( $h->items( 'points' ) as $point ) {
	$points[] = '<strong>' . $h->esc( $point['lead'] ?? '' ) . '</strong> ' . $h->esc( $point['text'] ?? '' );
}

return $h->section(
	'wrap section',
	'Why choose us',
	array(
		$h->group(
			'grid items-center gap-[var(--space-5)] lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:gap-[var(--space-7)]',
			array(
				$h->group(
					'lg:pl-[var(--space-4)]',
					array(
						$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-3)]', 'title' ),
						$h->bullets( $points, 'wpbun-volt-ticks prose-muted mt-[var(--space-4)] max-w-[500px] space-y-[var(--space-3)]' ),
						$h->buttons( array( $h->cta( 'button', 'btn-pair' ) ), 'mt-[var(--space-4)]' ),
					)
				),
				$h->image( $h->get( 'photo' ), 'aspect-[11/10] w-full rounded-xl object-cover md:max-lg:aspect-[16/10]' ),
			)
		),
	)
);
