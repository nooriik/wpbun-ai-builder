<?php
/**
 * Volt: three customer quotes as light grey cards, each with the customer's name and one line about them.
 *
 * Content: {eyebrow?, title, items: [{quote, name, detail?}]}
 * Astro counterpart: the starter's src/components/sections/Testimonials.astro, redrawn in Volt's own classes. The
 * sample holds no invented review: each card says what to put there.
 *
 * Styling: the heading block of MoreServices.astro and the light grey card of SplitCard.astro. The opening quote
 * mark is drawn (`wpbun-volt-quote`, a span in the starter's Testimonials.astro).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$cards = array();
foreach ( $h->items( 'items' ) as $index => $item ) {
	$cards[] = $h->group(
		'wpbun-volt-quote flex flex-col rounded-xl bg-soft p-[var(--space-4)] lg:p-[var(--space-5)]',
		array(
			$h->text( isset( $item['quote'] ) && is_scalar( $item['quote'] ) ? (string) $item['quote'] : '', 'flex-1 text-lg leading-relaxed', 'items.' . $index . '.quote' ),
			$h->text( isset( $item['name'] ) && is_scalar( $item['name'] ) ? (string) $item['name'] : '', 'mt-[var(--space-4)] border-t border-ink/10 pt-[var(--space-3)] font-semibold', 'items.' . $index . '.name' ),
			$h->text( isset( $item['detail'] ) && is_scalar( $item['detail'] ) ? (string) $item['detail'] : '', 'text-sm text-muted', 'items.' . $index . '.detail' ),
		)
	);
}

return $h->section(
	'wrap section',
	'Customer quotes',
	array(
		$h->group(
			'max-w-[720px]',
			array(
				$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-2)]', 'title' ),
			)
		),
		$h->group( 'pair-grid mt-[var(--space-5)] grid gap-3 [--gap:12px] sm:grid-cols-2 lg:grid-cols-3', $cards ),
	)
);
