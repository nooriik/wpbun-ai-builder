<?php
/**
 * Volt: numbered service cards in a row that scrolls. Each title links to the page of its service.
 *
 * Content: {title, cta, more, services: [{title, photo, slug?, href?}]}
 * Astro counterpart: src/components/sections/ServiceSlider.astro
 *
 * Styling: the blocks carry the classes of ServiceSlider.astro, whose own `.svc*` styles are in design.css as
 * they are. The design's view.js opens one card at a time and adds the progress line and the two arrows under the
 * row. Without it, and in the editor, every card is open. The bar under a card (`svc-more`) is a paragraph with a
 * link; only the first card's carries the key `more.label`, because a key is unique on a page.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$cards = array();
foreach ( WPBun_AI_Builder_Content::with_slugs( $h->items( 'services' ) ) as $index => $service ) {
	$title   = isset( $service['title'] ) && is_scalar( $service['title'] ) ? (string) $service['title'] : '';
	$href    = isset( $service['href'] ) && is_string( $service['href'] ) && '' !== $service['href'] ? $service['href'] : '/services/' . $service['slug'] . '/';
	$more    = '' === $h->str( 'more.label' ) ? '' : $h->html( $h->link( $h->str( 'more.label' ), $h->str( 'more.href' ) ), 'svc-more', 0 === $index ? 'more.label' : '' );
	// A service without a photo of its own gets a card in the brand colour, not an empty dark one.
	$photo   = $h->image( $service['photo'] ?? null, 'absolute inset-0 h-full w-full object-cover bg-linear-to-t from-night/85 via-night/10 to-night/25' );
	$cards[] = $h->group(
		'svc-card' . ( '' === $photo ? ' wpbun-volt-card-plain' : '' ),
		array(
			$photo,
			$h->text( str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT ), 'absolute left-4 top-4 flex h-12 w-12 items-center justify-center rounded-pill bg-night/55 text-sm font-medium text-surface backdrop-blur-sm' ),
			$h->group(
				'svc-body',
				array(
					$h->heading( $title, 3, 'svc-title', 'services.' . $index . '.title', $href ),
					$h->buttons( array( array( $h->str( 'cta.label' ), $h->str( 'cta.href' ), 'btn-pair', '' ) ), 'svc-cta' ),
				)
			),
			$more,
		)
	);
}

return $h->section(
	'svc section pb-[var(--space-5)]',
	'Services',
	array(
		$h->heading( $h->str( 'title' ), 2, 'h-section wrap mx-auto max-w-[620px] text-center', 'title' ),
		$h->group( 'svc-row snap-row mt-[var(--space-5)]', $cards ),
	)
);
