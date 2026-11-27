<?php
/**
 * Base: three or four short points in a row, each a sign, a few words and a short line. For what a visitor should know at once, right under a hero.
 *
 * Content: {items: [{title, text?}]}
 *
 * Styling: a quiet band in the soft colour with little padding, so it reads as part of the section above it; the
 * points side by side from 1024px, two a row from 640px. Each point has a simple sign in the brand colour
 * (`wpbun-base-mark`, decoration only).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$marks = array( 'ring', 'spark', 'leaf', 'peak' );
$items = array();
foreach ( $h->items( 'items' ) as $index => $item ) {
	$title = isset( $item['title'] ) && is_scalar( $item['title'] ) ? trim( (string) $item['title'] ) : '';
	if ( '' === $title || count( $items ) >= 4 ) {
		continue;
	}
	$items[] = $h->group(
		'wpbun-base-point wpbun-base-mark wpbun-base-mark-' . $marks[ count( $items ) ] . ' flex items-start gap-[var(--space-3)]',
		array(
			$h->group(
				'min-w-0',
				array(
					$h->text( $title, 'font-semibold leading-snug text-ink', 'items.' . $index . '.title' ),
					$h->text( isset( $item['text'] ) && is_scalar( $item['text'] ) ? (string) $item['text'] : '', 'prose-muted mt-1 text-[0.9375rem]', 'items.' . $index . '.text' ),
				)
			),
		)
	);
}
$columns = array( 2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3' )[ count( $items ) ] ?? 'lg:grid-cols-4';

return $h->section(
	'bleed mt-[var(--space-2)] bg-soft',
	'Short points in a row',
	array(
		$h->group( 'wrap grid gap-[var(--space-4)] py-[var(--space-4)] sm:grid-cols-2 lg:py-[var(--space-5)] ' . $columns, $items ),
	)
);
