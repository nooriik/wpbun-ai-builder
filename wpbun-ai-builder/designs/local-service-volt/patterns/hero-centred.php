<?php
/**
 * Volt: a hero without a photo, the words centred on the dark panel with the main button and the phone.
 *
 * Content: {eyebrow?, title, text?, primary, secondary?}
 * Astro counterpart: none. A section of the library (docs/wordpress-builder/round-4-section-library.md), in the
 * look of ServiceHero.astro without its photo.
 *
 * Styling: the panel is the rounded dark block of ServiceHero.astro (`bleed … bg-night text-surface`) with the
 * glow of the starter's Cta.astro (`wpbun-volt-glow`). Buttons are ArrowButton.astro and PhonePill.astro.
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
	'wpbun-volt-glow bleed relative isolate mt-[var(--space-2)] bg-night text-surface',
	'Centred hero',
	array(
		$h->group(
			'wrap flex flex-col items-center py-[clamp(72px,10vw,144px)] text-center',
			array(
				$h->text( $h->str( 'eyebrow' ), 'eyebrow text-accent', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 1, 'h-display mt-[var(--space-3)] max-w-[760px]', 'title' ),
				$h->text( $h->str( 'text' ), 'mt-[var(--space-3)] max-w-[620px] text-lg leading-snug text-surface/90 lg:text-xl', 'text' ),
				$h->group(
					'mt-[var(--space-4)] flex flex-wrap items-center justify-center gap-2',
					array(
						$h->buttons(
							array(
								$h->cta( 'primary', 'btn-pair' ),
								$h->cta( 'secondary', 'inline-flex min-h-11 items-center rounded-pill border border-surface/30 px-5 text-sm font-semibold transition-colors hover:border-surface' ),
							),
							'flex flex-wrap items-center justify-center gap-2'
						),
						$phone,
					)
				),
			)
		),
	)
);
