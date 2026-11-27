<?php
/**
 * Volt: a hero in two halves on the light grey card, the words and three short points on one side and a photo on the other.
 *
 * Content: {eyebrow?, title, text?, points?: [text], primary, photo}
 * Astro counterpart: none. A section of the library, in the look of SplitCard.astro with the words first and
 * the page's h1.
 *
 * Styling: the card and its halves carry the classes of SplitCard.astro; the points are the ticked list of
 * WhyUs.astro (`wpbun-volt-ticks`).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

// PhonePill.astro: the paragraph is the pill, its link the two lines of words. Left out without a phone number.
$phone = '' === $h->tel() ? '' : $h->html(
	'<a href="' . esc_url( $h->tel() ) . '"><span class="text-xs leading-none font-medium text-muted">' . $h->esc( $h->site( 'phoneLabel' ) ) . '</span><span class="mt-1 text-sm font-bold tracking-tight">' . $h->esc( $h->site( 'phone' ) ) . '</span></a>',
	'wpbun-volt-phone inline-flex h-11 items-center gap-2.5 rounded-pill bg-surface py-1 pl-1.5 pr-4 text-ink transition-colors hover:bg-soft'
);

$points = array();
foreach ( $h->strings( 'points' ) as $point ) {
	$points[] = $h->esc( $point );
}

return $h->section(
	'wrap pb-[var(--space-5)] pt-[var(--space-4)]',
	'Hero with photo',
	array(
		$h->group(
			'grid overflow-hidden rounded-xl bg-soft lg:grid-cols-[minmax(0,1fr)_minmax(0,49%)]',
			array(
				$h->group(
					'flex flex-col justify-center px-6 py-10 lg:px-[var(--space-5)] lg:py-[var(--space-6)]',
					array(
						$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 1, 'h-display mt-[var(--space-3)]', 'title' ),
						$h->text( $h->str( 'text' ), 'prose-muted mt-[var(--space-3)] max-w-[480px] text-lg', 'text' ),
						$h->bullets( $points, 'wpbun-volt-ticks mt-[var(--space-4)] max-w-[480px] space-y-[var(--space-2)] font-medium' ),
						$h->group(
							'mt-[var(--space-4)] flex flex-wrap items-center gap-2',
							array(
								$h->buttons( array( $h->cta( 'primary', 'btn-pair' ) ) ),
								$phone,
							)
						),
					)
				),
				$h->group(
					'relative min-h-[300px] lg:min-h-[568px]',
					array(
						$h->image( $h->get( 'photo' ), 'absolute inset-0 h-full w-full object-cover' ),
					)
				),
			)
		),
	)
);
