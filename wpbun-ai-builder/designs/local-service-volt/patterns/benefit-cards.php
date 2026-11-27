<?php
/**
 * Volt: three reasons or benefits as light grey cards, each with a round icon, a title and a sentence.
 *
 * Content: {eyebrow?, title, intro?, items: [{icon?: bolt|shield|check|clock|pin|phone|mail|star, title, text}]}
 * Astro counterpart: none. A section of the library.
 *
 * Styling: the heading block of MoreServices.astro and the light grey card of SplitCard.astro (`rounded-xl
 * bg-soft`). The icon is drawn above each card's title (`wpbun-volt-icon-<name>`), in the yellow circle of the
 * design's buttons.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$icons = array( 'bolt', 'shield', 'check', 'clock', 'pin', 'phone', 'mail', 'star' );
$cards = array();
foreach ( $h->items( 'items' ) as $index => $item ) {
	$icon    = isset( $item['icon'] ) && in_array( $item['icon'], $icons, true ) ? $item['icon'] : $icons[ $index % 3 ];
	$cards[] = $h->group(
		'rounded-xl bg-soft p-[var(--space-4)] lg:p-[var(--space-5)]',
		array(
			$h->heading( isset( $item['title'] ) && is_scalar( $item['title'] ) ? (string) $item['title'] : '', 3, 'wpbun-volt-icon wpbun-volt-icon-' . $icon . ' text-2xl leading-tight', 'items.' . $index . '.title' ),
			$h->text( isset( $item['text'] ) && is_scalar( $item['text'] ) ? (string) $item['text'] : '', 'prose-muted mt-[var(--space-2)]', 'items.' . $index . '.text' ),
		)
	);
}

return $h->section(
	'wrap section',
	'Benefits',
	array(
		$h->group(
			'max-w-[720px]',
			array(
				$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-2)]', 'title' ),
				$h->text( $h->str( 'intro' ), 'prose-muted mt-[var(--space-3)] max-w-[560px] text-lg', 'intro' ),
			)
		),
		$h->group( 'pair-grid mt-[var(--space-5)] grid gap-3 [--gap:12px] sm:grid-cols-2 lg:grid-cols-3', $cards ),
	)
);
