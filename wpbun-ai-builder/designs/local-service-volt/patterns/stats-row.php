<?php
/**
 * Volt: up to four figures in a row on the dark block, each a large number with a line that says what it counts.
 *
 * Content: {title?, items: [{value, label}]}
 * Astro counterpart: none. A section of the library. The sample shows "00" and says "your number": a figure is the
 * owner's to give, never made up.
 *
 * Styling: the rounded dark block of ServiceHero.astro; each figure sits under a thin line, the number in the
 * yellow of the design's highlighted words.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$figures = array();
foreach ( $h->items( 'items' ) as $index => $item ) {
	$figures[] = $h->group(
		'border-t border-surface/20 pt-[var(--space-3)]',
		array(
			$h->text( isset( $item['value'] ) && is_scalar( $item['value'] ) ? (string) $item['value'] : '', 'h-display font-semibold text-accent', 'items.' . $index . '.value' ),
			$h->text( isset( $item['label'] ) && is_scalar( $item['label'] ) ? (string) $item['label'] : '', 'mt-[var(--space-2)] text-surface/80', 'items.' . $index . '.label' ),
		)
	);
}

return $h->section(
	'bleed bg-night text-surface',
	'Figures',
	array(
		$h->group(
			'wrap py-[clamp(56px,7vw,96px)]',
			array(
				$h->heading( $h->str( 'title' ), 2, 'h-sub mb-[var(--space-5)] max-w-[720px]', 'title' ),
				$h->group( 'grid grid-cols-2 gap-x-[var(--space-4)] gap-y-[var(--space-5)] lg:grid-cols-4', $figures ),
			)
		),
	)
);
