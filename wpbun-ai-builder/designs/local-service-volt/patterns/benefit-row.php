<?php
/**
 * Volt: four short points in a row under a centred heading, each with a round icon and a line above it.
 *
 * Content: {eyebrow?, title, items: [{icon?: bolt|shield|check|clock|pin|phone|mail|star, title, text}]}
 * Astro counterpart: none. A section of the library.
 *
 * Styling: the centred heading of ReviewCards.astro on the page's own background; each point sits under a thin
 * line (`border-t border-ink/10`, as the questions of ServiceInfo.astro). The icon is drawn (`wpbun-volt-icon-<name>`).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$icons  = array( 'check', 'clock', 'shield', 'phone', 'bolt', 'pin', 'mail', 'star' );
$points = array();
foreach ( $h->items( 'items' ) as $index => $item ) {
	$icon     = isset( $item['icon'] ) && in_array( $item['icon'], $icons, true ) ? $item['icon'] : $icons[ $index % 4 ];
	$points[] = $h->group(
		'border-t border-ink/10 pt-[var(--space-4)]',
		array(
			$h->heading( isset( $item['title'] ) && is_scalar( $item['title'] ) ? (string) $item['title'] : '', 3, 'wpbun-volt-icon wpbun-volt-icon-' . $icon . ' text-xl leading-tight', 'items.' . $index . '.title' ),
			$h->text( isset( $item['text'] ) && is_scalar( $item['text'] ) ? (string) $item['text'] : '', 'prose-muted mt-[var(--space-2)]', 'items.' . $index . '.text' ),
		)
	);
}

return $h->section(
	'wrap section',
	'Short points',
	array(
		$h->group(
			'text-center',
			array(
				$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 2, 'h-sub mx-auto mt-[var(--space-3)] max-w-[720px]', 'title' ),
			)
		),
		$h->group( 'mt-[var(--space-5)] grid gap-x-[var(--space-4)] gap-y-[var(--space-5)] sm:grid-cols-2 lg:grid-cols-4', $points ),
	)
);
