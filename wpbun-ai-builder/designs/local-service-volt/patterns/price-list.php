<?php
/**
 * Volt: a price list, a heading beside a light grey card with one row per service: its name, a short note and the price.
 *
 * Content: {eyebrow?, title, intro?, items: [{name, note?, price}], small?}
 * Astro counterpart: none. A section of the library.
 *
 * Styling: the two columns of WhyUs.astro and the light grey card of SplitCard.astro; a row is divided from the
 * next by the thin line of ServiceInfo.astro's questions.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$rows = array();
foreach ( $h->items( 'items' ) as $index => $item ) {
	$rows[] = $h->group(
		'flex items-baseline justify-between gap-[var(--space-4)] border-b border-ink/10 py-[var(--space-3)]',
		array(
			$h->group(
				'min-w-0',
				array(
					$h->text( isset( $item['name'] ) && is_scalar( $item['name'] ) ? (string) $item['name'] : '', 'text-lg font-semibold leading-tight', 'items.' . $index . '.name' ),
					$h->text( isset( $item['note'] ) && is_scalar( $item['note'] ) ? (string) $item['note'] : '', 'mt-[var(--space-1)] text-sm text-muted', 'items.' . $index . '.note' ),
				)
			),
			$h->text( isset( $item['price'] ) && is_scalar( $item['price'] ) ? (string) $item['price'] : '', 'flex-none text-lg font-semibold', 'items.' . $index . '.price' ),
		)
	);
}

return $h->section(
	'wrap section',
	'Price list',
	array(
		$h->group(
			'grid gap-[var(--space-5)] lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:gap-[var(--space-7)]',
			array(
				$h->group(
					'',
					array(
						$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-3)]', 'title' ),
						$h->text( $h->str( 'intro' ), 'prose-muted mt-[var(--space-3)] max-w-[480px] text-lg', 'intro' ),
					)
				),
				$h->group(
					'rounded-xl bg-soft px-[var(--space-4)] py-[var(--space-3)] lg:px-[var(--space-5)] lg:py-[var(--space-4)]',
					array(
						$h->group( '', $rows ),
						$h->text( $h->str( 'small' ), 'py-[var(--space-3)] text-sm text-muted', 'small' ),
					)
				),
			)
		),
	)
);
