<?php
/**
 * Base: how it works in three or four steps, each under a round picture, centred.
 *
 * Content: {eyebrow?, title, intro?, items: [{title, text?}]}
 *
 * Styling: a white panel on the page colour. The round pictures are designed panels (`wpbun-base-round`); the
 * number under each comes from a counter, in a pill of the second colour.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$top   = include dirname( __DIR__ ) . '/parts/heading-block.php';
$steps = array();
foreach ( $h->items( 'items' ) as $index => $item ) {
	$title = isset( $item['title'] ) && is_scalar( $item['title'] ) ? trim( (string) $item['title'] ) : '';
	if ( '' === $title || count( $steps ) >= 4 ) {
		continue;
	}
	$steps[] = $h->group(
		'wpbun-base-round-step flex flex-col items-center text-center',
		array(
			$h->group( 'wpbun-base-panel wpbun-base-panel-' . ( ( count( $steps ) + 2 ) % 7 + 1 ) . ' wpbun-base-round aspect-square max-w-[168px]', array() ),
			$h->heading( $title, 3, 'wpbun-base-num mt-[var(--space-3)] text-xl leading-snug', 'items.' . $index . '.title' ),
			$h->text( isset( $item['text'] ) && is_scalar( $item['text'] ) ? (string) $item['text'] : '', 'prose-muted mt-[var(--space-2)] max-w-[300px]', 'items.' . $index . '.text' ),
		)
	);
}
$columns = array( 2 => 'md:grid-cols-2', 3 => 'md:grid-cols-3' )[ count( $steps ) ] ?? 'md:grid-cols-2 lg:grid-cols-4';

return $h->section(
	'bleed bg-surface',
	'Steps with round pictures',
	array(
		$h->group(
			'wrap section',
			array(
				$top( $h, 'centre' ),
				$h->group( 'wpbun-base-rows mt-[var(--space-5)] grid gap-[var(--space-5)] ' . $columns, $steps ),
			)
		),
	)
);
