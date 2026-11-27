<?php
/**
 * Volt: a closing block with a heading, a sentence and one button.
 *
 * Content: {title, text, button}
 * Astro counterpart: the starter's src/components/sections/Cta.astro
 *
 * Styling: the blocks carry the classes of the starter's Cta.astro without a photo. The soft blue glow
 * in the panel's corner is an empty blurred div in Astro; here it is the panel's `::before` (`wpbun-volt-glow`).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

return $h->section(
	'px-[var(--space-2)] py-[var(--space-5)] sm:px-[12px]',
	'Closing call to action',
	array(
		$h->group(
			'wpbun-volt-glow relative isolate overflow-hidden bg-night text-surface rounded-[var(--radius-panel,calc(var(--radius-lg)*1.5))]',
			array(
				$h->group(
					'flex flex-col justify-center px-[clamp(24px,6vw,96px)] py-[clamp(48px,7vw,104px)] mx-auto max-w-[52rem] items-center text-center',
					array(
						$h->text( $h->str( 'eyebrow' ), 'mb-[var(--space-3)] text-[0.8125rem] font-semibold uppercase tracking-[0.14em] text-accent', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 2, 'text-[length:var(--text-title,clamp(2rem,1.45rem_+_2.4vw,3.5rem))] leading-[1.06] tracking-[-0.03em] text-surface', 'title' ),
						$h->text( $h->str( 'text' ), 'mt-[var(--space-3)] max-w-[32rem] text-[length:var(--text-lede,1.125rem)] leading-relaxed text-surface/80', 'text' ),
						$h->buttons( array( $h->cta( 'button', 'wpbun-volt-pill group inline-flex items-center gap-1 rounded-pill font-medium' ) ), 'mt-[var(--space-5)] flex flex-wrap items-center gap-[var(--space-3)] justify-center' ),
					)
				),
			)
		),
	)
);
