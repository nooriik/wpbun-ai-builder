<?php
/**
 * Base: photos of the place, the work or the products in a grid, with a heading. Only for photos the owner has.
 *
 * Content: {eyebrow?, title, intro?, photos: [{src, alt}]}
 *
 * Styling: the first photo spans two rows from 1024px; the others fill a three-column grid. Every photo is
 * cropped to its cell.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$top    = include dirname( __DIR__ ) . '/parts/heading-block.php';
$photos = array();
foreach ( $h->items( 'photos' ) as $index => $photo ) {
	$photos[] = $h->image( $photo, 0 === $index ? 'object-cover aspect-[4/3] overflow-hidden rounded-lg bg-soft lg:row-span-2 lg:aspect-auto lg:h-full' : 'object-cover aspect-[4/3] overflow-hidden rounded-lg bg-soft' );
}

return $h->section(
	'wrap section',
	'Photo gallery',
	array(
		$top( $h, 'two' ),
		$h->group( 'mt-[var(--space-5)] grid gap-[var(--space-2)] sm:grid-cols-2 lg:grid-cols-3', $photos ),
	)
);
