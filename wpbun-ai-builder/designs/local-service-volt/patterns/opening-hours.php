<?php
/**
 * Volt: the opening hours as a list of rows (days on the left, times on the right) beside a heading, with a line for exceptions.
 *
 * Content: {eyebrow?, title, text?, rows: [{days, times}], note?, button?}
 * Astro counterpart: the hours of the starter's src/components/LocationPanel.astro, as a section of their own.
 *
 * Styling: the two columns of WhyUs.astro and the light grey card of SplitCard.astro; a row carries the look of
 * LocationPanel.astro's `.lp-row` in the design's own classes (a thin line above, the times in bold on the right).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$rows = array();
foreach ( $h->items( 'rows' ) as $index => $row ) {
	$rows[] = $h->group(
		'flex flex-wrap items-baseline justify-between gap-x-[var(--space-4)] gap-y-[var(--space-1)] border-b border-ink/10 py-[var(--space-3)]',
		array(
			$h->text( isset( $row['days'] ) && is_scalar( $row['days'] ) ? (string) $row['days'] : '', 'font-medium', 'rows.' . $index . '.days' ),
			$h->text( isset( $row['times'] ) && is_scalar( $row['times'] ) ? (string) $row['times'] : '', 'font-semibold', 'rows.' . $index . '.times' ),
		)
	);
}

return $h->section(
	'wrap section',
	'Opening hours',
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
						$h->buttons( array( $h->cta( 'button', 'btn-pair' ) ), 'mt-[var(--space-4)]' ),
					)
				),
				$h->group(
					'self-start rounded-xl bg-soft px-[var(--space-4)] py-[var(--space-3)] lg:px-[var(--space-5)] lg:py-[var(--space-4)]',
					array(
						$h->group( '', $rows ),
						$h->text( $h->str( 'note' ), 'py-[var(--space-3)] text-sm text-muted', 'note' ),
					)
				),
			)
		),
	)
);
