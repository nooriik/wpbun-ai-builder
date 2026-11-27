<?php
/**
 * Volt: a call to action in one strip, a short heading and a sentence on the left, the main button and the phone on the right.
 *
 * Content: {title, text?, primary}
 * Astro counterpart: none. A section of the library: a quieter closing call than the blue banner (PhotoCta.astro)
 * and the dark panel (the starter's Cta.astro).
 *
 * Styling: the light grey card of SplitCard.astro; buttons are ArrowButton.astro and PhonePill.astro.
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

return $h->section(
	'wrap py-[var(--space-5)]',
	'Call to action strip',
	array(
		$h->group(
			'flex flex-col gap-[var(--space-4)] rounded-xl bg-soft px-6 py-10 lg:flex-row lg:items-center lg:justify-between lg:px-[var(--space-5)] lg:py-[var(--space-5)]',
			array(
				$h->group(
					'min-w-0',
					array(
						$h->heading( $h->str( 'title' ), 2, 'h-sub', 'title' ),
						$h->text( $h->str( 'text' ), 'prose-muted mt-[var(--space-2)] max-w-[560px] text-lg', 'text' ),
					)
				),
				$h->group(
					'flex flex-none flex-wrap items-center gap-2',
					array(
						$h->buttons( array( $h->cta( 'primary', 'btn-pair' ) ) ),
						$phone,
					)
				),
			)
		),
	)
);
