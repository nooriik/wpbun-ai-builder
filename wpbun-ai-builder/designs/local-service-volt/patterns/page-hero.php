<?php
/**
 * Volt: the top of an inner page, a small line, the page title, a sentence and one or two buttons.
 *
 * Content: {eyebrow?, title, text, primary, secondary?}
 * Astro counterpart: the starter's src/components/sections/Hero.astro
 *
 * Styling: the blocks carry the classes of the starter's Hero.astro in its plain look (no photo), which is what
 * Volt's About page uses. The main button is the starter's PillLink (`wpbun-volt-pill`). The thin line under the
 * words is the bottom border of the words' group (an empty div in Astro), so it is as wide as the words.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

return $h->section(
	'pb-[var(--space-5)] pt-[var(--space-5)] md:pb-[var(--space-6)] md:pt-[var(--space-6)]',
	'Page title',
	array(
		$h->group(
			'mx-auto w-full max-w-[1320px] px-[clamp(20px,4vw,48px)]',
			array(
				$h->group(
					'max-w-[60rem] border-b border-ink/10 pb-[var(--space-6)]',
					array(
						$h->text( $h->str( 'eyebrow' ), 'mb-[var(--space-3)] text-[0.8125rem] font-semibold uppercase tracking-[0.14em] text-brand-dark', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 1, 'text-[length:var(--text-display,clamp(2.5rem,1.55rem_+_4.4vw,5.25rem))] leading-[1.02] tracking-[-0.03em]', 'title' ),
						$h->text( $h->str( 'text' ), 'text-[length:var(--text-lede,1.125rem)] leading-relaxed mt-[var(--space-4)] max-w-[40rem] text-muted', 'text' ),
						$h->buttons(
							array(
								$h->cta( 'primary', 'wpbun-volt-pill group inline-flex items-center gap-1 rounded-pill font-medium' ),
								$h->cta( 'secondary', 'inline-flex min-h-12 items-center rounded-pill border border-current/30 px-[22px] text-[0.9375rem] font-medium' ),
							),
							'mt-[var(--space-5)] flex flex-wrap items-center gap-[var(--space-3)]'
						),
					)
				),
			)
		),
	)
);
