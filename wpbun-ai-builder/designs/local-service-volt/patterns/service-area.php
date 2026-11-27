<?php
/**
 * Volt: where the business works: a heading and a sentence, the towns or districts as a row of pills, and a link that opens the address on a map.
 *
 * Content: {eyebrow?, title, text?, places?: [text], note?, map?: {label, href?}}. Without `places` the pills are
 * the site's own service area. Without `map.href` the link searches OpenStreetMap for the site's address, as the
 * Astro design's "Open in maps" does; without an address there is no link. (One query value, so the address has
 * no `&` for the editor to write differently.)
 * Astro counterpart: the footer's Service Area column of Footer.astro and the map link of the starter's
 * LocationPanel.astro, as a section of their own.
 *
 * Styling: the two columns of WhyUs.astro; a place is a pill on the light grey of SplitCard.astro, and the map
 * link is the outlined pill of PostList.astro's page links.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$places = $h->strings( 'places' );
$keyed  = array() !== $places;
if ( ! $keyed ) {
	$area = $h->site( 'serviceArea' );
	foreach ( is_array( $area ) ? $area : array() as $place ) {
		if ( is_scalar( $place ) && '' !== trim( (string) $place ) ) {
			$places[] = trim( (string) $place );
		}
	}
}
$pills = array();
foreach ( $places as $index => $place ) {
	$pills[] = $h->text( $place, 'inline-flex min-h-11 items-center rounded-pill bg-soft px-5 font-medium', $keyed ? 'places.' . $index : '' );
}

$address = trim( (string) $h->site( 'address' ) );
$map     = '' !== $h->str( 'map.href' ) ? $h->str( 'map.href' ) : ( '' === $address ? '' : 'https://www.openstreetmap.org/search?query=' . rawurlencode( $address ) );

return $h->section(
	'wrap section',
	'Service area',
	array(
		$h->group(
			'grid gap-[var(--space-5)] lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:gap-[var(--space-7)]',
			array(
				$h->group(
					'',
					array(
						$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-3)]', 'title' ),
						$h->text( $h->str( 'text' ), 'prose-muted mt-[var(--space-3)] max-w-[480px] text-lg', 'text' ),
						$h->buttons(
							array( array( $h->str( 'map.label' ), $map, 'inline-flex min-h-11 items-center rounded-pill border border-ink/15 px-5 text-sm font-semibold transition-colors hover:border-ink', 'map.label' ) ),
							'mt-[var(--space-4)]'
						),
					)
				),
				$h->group(
					'self-center',
					array(
						$h->group( 'flex flex-wrap gap-2', $pills ),
						$h->text( $h->str( 'note' ), 'mt-[var(--space-4)] text-sm text-muted', 'note' ),
					)
				),
			)
		),
	)
);
