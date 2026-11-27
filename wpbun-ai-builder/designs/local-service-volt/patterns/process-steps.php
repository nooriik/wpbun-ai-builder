<?php
/**
 * Volt: how the work goes, numbered steps beside a heading, on the light grey block.
 *
 * Content: {eyebrow?, title, intro?, button?, items: [{title, text}]}
 * Astro counterpart: none. A section of the library.
 *
 * Styling: the rounded block of the Astro design (`bleed`) in the light grey of SplitCard.astro, the two columns
 * of WhyUs.astro, and a blue round number in front of each step (the number badge of MoreServices.astro).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$steps = array();
foreach ( $h->items( 'items' ) as $index => $item ) {
	$steps[] = $h->group(
		'flex gap-[var(--space-4)] border-t border-ink/10 py-[var(--space-4)]',
		array(
			$h->text( str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT ), 'flex h-12 w-12 flex-none items-center justify-center rounded-pill bg-brand-dark text-sm font-semibold text-surface' ),
			$h->group(
				'min-w-0 flex-1',
				array(
					$h->heading( isset( $item['title'] ) && is_scalar( $item['title'] ) ? (string) $item['title'] : '', 3, 'text-2xl leading-tight', 'items.' . $index . '.title' ),
					$h->text( isset( $item['text'] ) && is_scalar( $item['text'] ) ? (string) $item['text'] : '', 'prose-muted mt-[var(--space-2)] max-w-[560px]', 'items.' . $index . '.text' ),
				)
			),
		)
	);
}

return $h->section(
	'bleed bg-soft',
	'Steps',
	array(
		$h->group(
			'wrap section grid gap-[var(--space-5)] lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:gap-[var(--space-7)]',
			array(
				$h->group(
					'lg:sticky lg:top-[var(--space-4)] lg:self-start',
					array(
						$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-3)]', 'title' ),
						$h->text( $h->str( 'intro' ), 'prose-muted mt-[var(--space-3)] max-w-[480px] text-lg', 'intro' ),
						$h->buttons( array( $h->cta( 'button', 'btn-pair' ) ), 'mt-[var(--space-4)]' ),
					)
				),
				$h->group( 'border-b border-ink/10', $steps ),
			)
		),
	)
);
