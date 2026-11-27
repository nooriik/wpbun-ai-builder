<?php
/**
 * Volt: a grid of service cards, each a link to the page of its service. On the services page it shows them all with a line each; on a service page it shows three others.
 *
 * Content: {title, eyebrow?, intro?, level?: 1, services: [{title, photo, slug?, href?}], details?: {slug: {intro}}, exclude?: slug, all?: {label, href}}
 * Astro counterpart: src/components/sections/MoreServices.astro
 *
 * Styling: the blocks carry the classes of MoreServices.astro. The whole card is the title's link and the round
 * arrow under the words is drawn (`wpbun-card-title`, `wpbun-volt-card-body`); the link to all services gets
 * its arrow from `wpbun-volt-more`.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$top     = 1 === (int) $h->get( 'level', 2 );
$exclude = $h->str( 'exclude' );
$details = $h->get( 'details', array() );
$services = WPBun_AI_Builder_Content::with_slugs( $h->items( 'services' ) );
// On a service's own page: the three services after it, going round (as `others()` in the Astro design's detail.ts).
$order = array_keys( $services );
if ( '' !== $exclude ) {
	$at    = array_search( $exclude, array_column( $services, 'slug' ), true );
	$order = array();
	for ( $i = 1; false !== $at && $i < count( $services ) && count( $order ) < 3; $i++ ) {
		$order[] = ( $at + $i ) % count( $services );
	}
}
$cards = array();
foreach ( $order as $index ) {
	$service = $services[ $index ];
	$title   = isset( $service['title'] ) && is_scalar( $service['title'] ) ? (string) $service['title'] : '';
	$href    = isset( $service['href'] ) && is_string( $service['href'] ) && '' !== $service['href'] ? $service['href'] : '/services/' . $service['slug'] . '/';
	$intro   = is_array( $details ) && isset( $details[ $service['slug'] ]['intro'] ) && is_scalar( $details[ $service['slug'] ]['intro'] ) ? (string) $details[ $service['slug'] ]['intro'] : '';
	// A service without a photo of its own gets a card in the brand colour, not an empty dark one.
	$photo   = $h->image( $service['photo'] ?? null, 'absolute inset-0 h-full w-full object-cover transition-transform duration-300 motion-safe:group-hover:scale-[1.03] bg-linear-to-t from-night/90 via-night/20 to-night/30' );
	$cards[] = $h->group(
		'group relative flex min-h-[340px] flex-col justify-end overflow-hidden rounded-xl bg-night text-surface lg:min-h-[400px]' . ( '' === $photo ? ' wpbun-volt-card-plain' : '' ),
		array(
			$photo,
			$h->text( str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT ), 'absolute left-4 top-4 flex h-12 w-12 items-center justify-center rounded-pill bg-night/55 text-sm font-medium backdrop-blur-sm' ),
			$h->group(
				'wpbun-volt-card-body relative p-5',
				array(
					$h->heading( $title, $top ? 2 : 3, 'wpbun-card-title text-2xl leading-tight', '', $href ),
					$h->text( $intro, 'mt-2 text-sm leading-relaxed text-surface/85' ),
				)
			),
		)
	);
}

return $h->section(
	'wrap section',
	'Services',
	array(
		$h->group(
			'flex flex-wrap items-end justify-between gap-[var(--space-3)]',
			array(
				$h->group(
					'max-w-[720px]',
					array(
						$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), $top ? 1 : 2, ( $top ? 'h-display' : 'h-section' ) . ( '' === $h->str( 'eyebrow' ) ? '' : ' mt-[var(--space-2)]' ), 'title' ),
						$h->text( $h->str( 'intro' ), 'prose-muted mt-[var(--space-3)] max-w-[560px] text-lg', 'intro' ),
					)
				),
				'' === $h->str( 'all.label' ) ? '' : $h->html( $h->link( $h->str( 'all.label' ), $h->str( 'all.href' ) ), 'wpbun-volt-more font-semibold text-brand-dark', 'all.label' ),
			)
		),
		$h->group( 'mt-[var(--space-5)] grid gap-3 sm:grid-cols-2 lg:grid-cols-3', $cards ),
	)
);
