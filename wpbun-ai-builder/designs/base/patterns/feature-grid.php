<?php
/**
 * Base: three to six short points as cards in a grid, each a title and a sentence. For what makes the business different, what a service includes, or features.
 *
 * Content: {eyebrow?, title, intro?, items: [{title, text, href?}]}
 *
 * Styling: white cards with a hairline on the soft page colour, a number at the top of each (`wpbun-base-num`).
 * Three a row from 1024px (two when there are two or four).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$top   = include dirname( __DIR__ ) . '/parts/heading-block.php';
$cards = array();
foreach ( $h->items( 'items' ) as $index => $item ) {
	$title = isset( $item['title'] ) && is_scalar( $item['title'] ) ? trim( (string) $item['title'] ) : '';
	if ( '' === $title ) {
		continue;
	}
	$href    = isset( $item['href'] ) && is_string( $item['href'] ) ? $item['href'] : '';
	$cards[] = $h->group(
		( '' === $href ? '' : 'wpbun-base-linked ' ) . 'card flex flex-col p-[var(--space-4)] lg:p-[var(--space-5)]',
		array(
			$h->heading( $title, 3, 'wpbun-base-num text-xl leading-snug', 'items.' . $index . '.title', $href ),
			$h->text( isset( $item['text'] ) && is_scalar( $item['text'] ) ? (string) $item['text'] : '', 'prose-muted mt-[var(--space-2)]', 'items.' . $index . '.text' ),
		)
	);
}
$columns = in_array( count( $cards ), array( 2, 4 ), true ) ? 'md:grid-cols-2' : 'md:grid-cols-2 lg:grid-cols-3';

return $h->section(
	'bleed bg-soft',
	'Feature cards',
	array(
		$h->group(
			'wrap section',
			array(
				$top( $h, 'two' ),
				$h->group( 'wpbun-base-rows mt-[var(--space-5)] grid gap-[var(--space-3)] ' . $columns, $cards ),
			)
		),
	)
);
