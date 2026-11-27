<?php
/**
 * Volt: customer reviews on a deep blue block, a row of cards that scrolls.
 *
 * Content: {eyebrow, title, reviews: [{name, when, rating, text}]}
 * Astro counterpart: src/components/sections/ReviewCards.astro
 *
 * Styling: the blocks carry the classes of ReviewCards.astro, whose own `.rev-*` styles are in design.css as
 * they are. Drawn instead of written as markup: the line drawing behind the cards (`wpbun-volt-reviews`), the stars
 * above the date (`wpbun-volt-stars-<n>` on the date's paragraph) and the small round mark at the end of a card's
 * first row (`wpbun-volt-review-head`). The design's view.js adds the two arrows under the row.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$cards = array();
foreach ( $h->items( 'reviews' ) as $index => $review ) {
	// A review without a rating shows no stars: five must never be claimed for the customer.
	$rating   = isset( $review['rating'] ) && is_numeric( $review['rating'] ) ? max( 1, min( 5, (int) $review['rating'] ) ) : 0;
	$name     = isset( $review['name'] ) && is_scalar( $review['name'] ) ? (string) $review['name'] : '';
	$initials = '';
	foreach ( array_slice( preg_split( '/\s+/', trim( $name ) ), 0, 2 ) as $word ) {
		$initials .= strtoupper( substr( $word, 0, 1 ) );
	}
	$cards[] = $h->group(
		'rev-card',
		array(
			$h->group(
				'wpbun-volt-review-head flex items-start gap-2.5',
				array(
					$h->text( $initials, 'flex h-10 w-10 flex-none items-center justify-center rounded-pill bg-brand/15 text-xs font-semibold text-brand-dark' ),
					$h->group(
						'min-w-0 flex-1',
						array(
							$h->text( $name, 'truncate text-sm font-semibold leading-tight' ),
							$h->text( isset( $review['when'] ) && is_scalar( $review['when'] ) ? (string) $review['when'] : '', ( 0 === $rating ? '' : 'wpbun-volt-stars wpbun-volt-stars-' . $rating . ' ' ) . 'wpbun-volt-review-when text-xs text-muted' ),
						)
					),
				)
			),
			$h->text( isset( $review['text'] ) && is_scalar( $review['text'] ) ? (string) $review['text'] : '', 'mt-[var(--space-3)] text-sm leading-relaxed text-ink/80', 'reviews.' . $index . '.text' ),
		)
	);
}

return $h->section(
	'wpbun-volt-reviews bleed relative bg-brand-dark text-surface',
	'Reviews',
	array(
		$h->group(
			'relative py-[clamp(56px,7vw,96px)]',
			array(
				$h->group(
					'wrap text-center',
					array(
						$h->text( $h->str( 'eyebrow' ), 'eyebrow text-accent', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 2, 'h-sub mx-auto mt-[var(--space-3)] max-w-[8em]', 'title' ),
					)
				),
				$h->group( 'rev-row snap-row mt-[var(--space-5)]', $cards ),
			)
		),
	)
);
