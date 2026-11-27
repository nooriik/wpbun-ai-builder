<?php
/**
 * Volt: a heading over questions that open on click.
 *
 * Content: {title, items: [{question, answer}]}
 * Astro counterpart: the starter's src/components/sections/Faq.astro
 *
 * Styling: the blocks carry the classes of the starter's Faq.astro. A question is a details block: its summary
 * cannot carry classes, so `wpbun-volt-questions` gives the card, the summary row, the round plus and the answer
 * the look of the Astro classes.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$questions = array();
foreach ( $h->items( 'items' ) as $item ) {
	$questions[] = $h->details(
		isset( $item['question'] ) && is_scalar( $item['question'] ) ? (string) $item['question'] : '',
		isset( $item['answer'] ) && is_scalar( $item['answer'] ) ? (string) $item['answer'] : ''
	);
}

return $h->section(
	'wpbun-volt-plain py-[clamp(64px,9vw,var(--space-7))]',
	'Questions',
	array(
		$h->group(
			'mx-auto grid w-full max-w-[1320px] gap-[var(--space-5)] px-[clamp(20px,4vw,48px)] md:grid-cols-[minmax(0,0.85fr)_minmax(0,1.15fr)] md:gap-[var(--space-6)]',
			array(
				$h->group(
					'md:sticky md:top-[var(--space-5)] md:self-start',
					array(
						$h->text( $h->str( 'eyebrow' ), 'mb-[var(--space-3)] text-[0.8125rem] font-semibold uppercase tracking-[0.14em] text-brand-dark', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 2, 'text-[length:var(--text-title,clamp(2rem,1.45rem_+_2.4vw,3.5rem))] leading-[1.06] tracking-[-0.03em]', 'title' ),
						$h->text( $h->str( 'intro' ), 'mt-[var(--space-3)] max-w-[28rem] text-[length:var(--text-lede,1.125rem)] leading-relaxed text-muted', 'intro' ),
					)
				),
				$h->group( 'wpbun-volt-questions space-y-[12px]', $questions ),
			)
		),
	)
);
