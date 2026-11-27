<?php
/**
 * Base: services or offers as numbered rows, each a title and a sentence, the whole row a link to its own page when it has one.
 *
 * Content: {eyebrow?, title, intro?, items: [{title, text, href?}], all?: {label, href}}
 *
 * Styling: rows divided by hairlines, a number from a counter above the title (`wpbun-base-rows`, `wpbun-base-num`),
 * the sentence beside it from 768px, and an arrow at the end of a row that links (`wpbun-base-linked`,
 * `wpbun-base-arrow`).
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
	$href   = isset( $item['href'] ) && is_string( $item['href'] ) ? $item['href'] : '';
	$rows[] = $h->group(
		( '' === $href ? '' : 'wpbun-base-linked wpbun-base-arrow ' ) . 'grid gap-[var(--space-2)] border-b border-line py-[var(--space-4)] md:grid-cols-12 md:gap-[var(--space-4)] md:pr-[var(--space-6)]',
		array(
			$h->heading( $title, 3, 'wpbun-base-num h-sub md:col-span-6', 'items.' . $index . '.title', $href ),
			$h->text( isset( $item['text'] ) && is_scalar( $item['text'] ) ? (string) $item['text'] : '', 'prose-muted md:col-span-6 md:pt-7', 'items.' . $index . '.text' ),
		)
	);
}

return $h->section(
	'wrap section',
	'Services as rows',
	array(
		$top( $h, 'two' ),
		$h->group( 'wpbun-base-rows mt-[var(--space-5)] border-t border-line', $rows ),
	)
);
