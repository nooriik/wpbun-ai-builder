<?php
/**
 * Volt: one large customer quote, centred on the deep blue block.
 *
 * Content: {quote, name, detail?}
 * Astro counterpart: none. A section of the library. The sample holds no invented review.
 *
 * Styling: the blue block of ReviewCards.astro with its line drawing (`wpbun-volt-reviews`); the quote is set in
 * the size of the starter's Testimonials.astro, under a drawn quote mark (`wpbun-volt-quote`).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

return $h->section(
	'wpbun-volt-reviews bleed relative bg-brand-dark text-surface',
	'Large quote',
	array(
		$h->group(
			'wpbun-volt-quote wrap relative flex flex-col items-center py-[clamp(56px,7vw,96px)] text-center',
			array(
				$h->text( $h->str( 'quote' ), 'h-sub max-w-[920px] font-medium leading-snug', 'quote' ),
				$h->text( $h->str( 'name' ), 'mt-[var(--space-4)] font-semibold', 'name' ),
				$h->text( $h->str( 'detail' ), 'text-sm text-surface/90', 'detail' ),
			)
		),
	)
);
