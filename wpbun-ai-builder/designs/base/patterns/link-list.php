<?php
/**
 * Base: places as links beside a heading and a sentence. For the service-area pages: the regions on the hub, the towns of a region, the towns near a town.
 *
 * Content: {eyebrow?, title, text?, note?, columns?, groups: [{title?, links: [{label, href?}]}]}
 * The links are made by code from the pages that are built, never written by a model. A place without `href` has
 * no page of its own yet and stands as a plain name. `note` is a line under the list.
 * With `columns` (true) the section is the link block of a home page: the heading centred on top and each group a
 * card of its own, side by side (the services, the areas, the main pages).
 *
 * Styling: a 5/7 grid from 1024px; the places in a white card with a hairline, two a row from 640px and three from
 * 1280px, each with a pin in the brand colour (`wpbun-base-places`), a place that links underlined on hover. As
 * columns: up to four cards a row from 1024px, the links a plain list (`wpbun-base-linkcol`).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$wide  = true === $h->get( 'columns' );
$cards = array();
foreach ( $h->items( 'groups' ) as $group ) {
	$places = array();
	foreach ( isset( $group['links'] ) && is_array( $group['links'] ) ? $group['links'] : array() as $place ) {
		$label = is_array( $place ) && isset( $place['label'] ) && is_scalar( $place['label'] ) ? trim( (string) $place['label'] ) : '';
		if ( '' === $label ) {
			continue;
		}
		$places[] = isset( $place['href'] ) && is_string( $place['href'] ) && '' !== $place['href'] ? $h->link( $label, $place['href'] ) : $h->esc( $label );
	}
	if ( array() === $places ) {
		continue;
	}
	$name    = isset( $group['title'] ) && is_scalar( $group['title'] ) ? trim( (string) $group['title'] ) : '';
	$cards[] = $h->group(
		'card p-[var(--space-4)] lg:p-[var(--space-5)]',
		array(
			'' === $name ? '' : $h->heading( $name, 3, $wide ? 'text-lg leading-snug' : 'h-sub mb-[var(--space-2)]' ),
			$wide ? $h->bullets( $places, 'wpbun-base-linkcol wpbun-base-links mt-[var(--space-3)] grid gap-3' ) : $h->bullets( $places, 'wpbun-base-places wpbun-base-links grid gap-x-[var(--space-4)] text-lg font-medium sm:grid-cols-2 xl:grid-cols-3' ),
		)
	);
}
if ( $wide ) {
	return $h->section(
		'wrap section',
		'Places as links',
		array(
			$h->group(
				'mx-auto max-w-[760px] text-center',
				array(
					$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
					$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-3)]', 'title' ),
					$h->text( $h->str( 'text' ), 'prose-muted mt-[var(--space-3)] text-lg', 'text' ),
				)
			),
			$h->group( 'mt-[var(--space-5)] grid gap-[var(--space-3)] sm:grid-cols-2 ' . ( array( 1 => 'lg:grid-cols-1', 2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3' )[ count( $cards ) ] ?? 'lg:grid-cols-4' ), $cards ),
			$h->text( $h->str( 'note' ), 'prose-muted mt-[var(--space-3)] text-center', 'note' ),
		)
	);
}

return $h->section(
	// Half the bottom padding: the list is short, and a full padding above the next section's own read as a hole.
	'wrap section pb-[clamp(32px,4.5vw,64px)]',
	'Places as links',
	array(
		$h->group(
			'grid gap-[var(--space-4)] lg:grid-cols-12 lg:gap-[var(--space-6)]',
			array(
				$h->group(
					'lg:col-span-5',
					array(
						$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-3)]', 'title' ),
						$h->text( $h->str( 'text' ), 'prose-muted mt-[var(--space-3)] text-lg', 'text' ),
					)
				),
				$h->group(
					'lg:col-span-7',
					array(
						$h->group( 'grid gap-[var(--space-3)]', $cards ),
						$h->text( $h->str( 'note' ), 'prose-muted mt-[var(--space-3)]', 'note' ),
					)
				),
			)
		),
	)
);
