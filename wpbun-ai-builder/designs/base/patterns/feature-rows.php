<?php
/**
 * Base: what the business does, as numbered points beside wide picture panels, the picture on the right, then on
 * the left, and so on.
 *
 * Content: {eyebrow?, title, intro?, items: [{title, text?}]}
 *
 * Styling: a white panel on the page colour. Each row is two columns from 768px; the number comes from a counter
 * (`wpbun-base-rows`), so a row added in the editor is numbered too. The pictures are designed panels.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$top  = include dirname( __DIR__ ) . '/parts/heading-block.php';
$rows = array();
foreach ( $h->items( 'items' ) as $index => $item ) {
	$title = isset( $item['title'] ) && is_scalar( $item['title'] ) ? trim( (string) $item['title'] ) : '';
	if ( '' === $title ) {
		continue;
	}
	$odd    = 1 === count( $rows ) % 2;
	$rows[] = $h->group(
		'wpbun-base-feature grid items-center gap-[var(--space-3)] md:grid-cols-2 md:gap-[var(--space-4)]',
		array(
			$h->group(
				$odd ? 'md:order-2' : 'md:text-right',
				array(
					$h->heading( $title, 3, 'wpbun-base-num text-xl leading-snug', 'items.' . $index . '.title' ),
					$h->text( isset( $item['text'] ) && is_scalar( $item['text'] ) ? (string) $item['text'] : '', 'prose-muted mt-[var(--space-2)]' . ( $odd ? '' : ' md:ml-auto' ) . ' max-w-[440px]', 'items.' . $index . '.text' ),
				)
			),
			$h->group( 'wpbun-base-panel wpbun-base-panel-' . ( count( $rows ) % 7 + 1 ) . ' aspect-[16/7]' . ( $odd ? ' md:order-1' : '' ), array() ),
		)
	);
}

return $h->section(
	'bleed bg-surface',
	'Numbered features with pictures',
	array(
		$h->group(
			'wrap section',
			array(
				$top( $h, 'two' ),
				$h->group( 'wpbun-base-rows mt-[var(--space-5)] grid gap-[var(--space-4)]', $rows ),
			)
		),
	)
);
