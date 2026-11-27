<?php
/**
 * Volt: customer quotes in a row that slides, one card at a time, with previous and next buttons and dots.
 *
 * Content: {eyebrow?, title, items: [{quote, name?, detail?}], autoplay?: false}
 * Astro counterpart: none. A section of the library: the cards of testimonial-grid in a slider.
 *
 * Styling: the cards of testimonial-grid. The row is a plain group (`wpbun-carousel-track`): it scrolls with the
 * finger and snaps to a card by itself; the plugin's view.js adds the buttons, the dots and the arrow keys. In
 * the editor the cards wrap onto rows, so each one can be edited. `autoplay` moves it every few seconds, with a
 * pause button; leave it off unless the owner asks.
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
	'Quotes slider',
	array(
		$h->group(
			'max-w-[720px]',
			array(
				$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-2)]', 'title' ),
			)
		),
		$h->group(
			'wpbun-carousel mt-[var(--space-5)]' . ( true === $h->get( 'autoplay', false ) ? ' wpbun-carousel-auto' : '' ),
			array(
				$h->group( 'wpbun-carousel-track gap-3 wpbun-volt-slides-quote', $cards ),
			)
		),
	)
);
