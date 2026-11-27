<?php
/**
 * Volt: a heading over a row of short points.
 *
 * Content: {title, intro?, items: [{title, text}]}
 * Astro counterpart: the starter's src/components/sections/Features.astro
 *
 * Styling: the blocks carry the classes of the starter's Features.astro (cards without photos or icons, as
 * Volt's About page has them).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$items = $h->items( 'items' );
// The grid by number of cards, as Features.astro picks it.
$grid  = 4 === count( $items ) ? 'lg:grid-cols-4 md:grid-cols-2' : ( 2 === count( $items ) ? 'md:grid-cols-2' : 'pair-grid [--gap:var(--space-3)] sm:grid-cols-2 md:[--gap:var(--space-4)] lg:grid-cols-3' );
$tints = array( 'bg-[color:var(--color-tint-wheat,var(--color-surface))]', 'bg-[color:var(--color-tint-sage,var(--color-surface))]', 'bg-[color:var(--color-tint-rose,var(--color-surface))]' );
$cards = array();
foreach ( $items as $index => $item ) {
	$cards[] = $h->group(
		'flex flex-col rounded-lg p-[var(--space-2)] ring-1 ring-ink/5 ' . $tints[ $index % 3 ],
		array(
			$h->group(
				'flex flex-1 flex-col p-[var(--space-3)] pb-[var(--space-4)] sm:p-[var(--space-4)]',
				array(
					$h->text( str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT ), 'flex size-12 items-center justify-center rounded-pill bg-surface text-brand-dark shadow-sm font-heading text-[1.125rem] font-semibold' ),
					$h->heading( isset( $item['title'] ) && is_scalar( $item['title'] ) ? (string) $item['title'] : '', 3, 'mt-[var(--space-4)] text-[length:var(--text-subtitle,1.5rem)] leading-tight', 'items.' . $index . '.title' ),
					$h->text( isset( $item['text'] ) && is_scalar( $item['text'] ) ? (string) $item['text'] : '', 'mt-[var(--space-2)] leading-relaxed text-muted', 'items.' . $index . '.text' ),
				)
			),
		)
	);
}

return $h->section(
	'wpbun-volt-plain py-[clamp(64px,9vw,var(--space-7))]',
	'Features',
	array(
		$h->group(
			'mx-auto w-full max-w-[1320px] px-[clamp(20px,4vw,48px)]',
			array(
				$h->group(
					'grid items-end gap-[var(--space-4)] md:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] md:gap-[var(--space-6)]',
					array(
						$h->group(
							'',
							array(
								$h->text( $h->str( 'eyebrow' ), 'mb-[var(--space-3)] text-[0.8125rem] font-semibold uppercase tracking-[0.14em] text-brand-dark', 'eyebrow' ),
								$h->heading( $h->str( 'title' ), 2, 'text-[length:var(--text-title,clamp(2rem,1.45rem_+_2.4vw,3.5rem))] leading-[1.06] tracking-[-0.03em]', 'title' ),
							)
						),
						$h->text( $h->str( 'intro' ), 'max-w-[30rem] text-[length:var(--text-lede,1.125rem)] leading-relaxed text-muted md:justify-self-end md:pb-[6px]', 'intro' ),
					)
				),
				$h->group( 'mt-[clamp(32px,5vw,var(--space-6))] grid gap-[var(--space-3)] md:gap-[var(--space-4)] ' . $grid, $cards ),
			)
		),
	)
);
