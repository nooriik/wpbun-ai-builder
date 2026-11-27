<?php
/**
 * Base: a menu or a price list, items in groups, each with a short description and a price when the owner gave one.
 *
 * Content: {eyebrow?, title, intro?, groups: [{title, items: [{name, text?, price?}]}], note?}
 *
 * A price is only shown when it is in the content; a model never invents one (the plan step leaves `price` out
 * unless the owner wrote it). Without prices the list reads as a menu of what is on offer.
 *
 * Styling: the groups in two columns from 1024px (one group alone: its items in two columns, so no half of the
 * section stays empty), each item a name, a dotted leader and the price
 * (`wpbun-base-price`), the description under it in the muted colour.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$top    = include dirname( __DIR__ ) . '/parts/heading-block.php';
$groups = array();
foreach ( $h->items( 'groups' ) as $g => $group ) {
	$rows = array();
	foreach ( isset( $group['items'] ) && is_array( $group['items'] ) ? array_values( $group['items'] ) : array() as $i => $item ) {
		$name = is_array( $item ) && isset( $item['name'] ) && is_scalar( $item['name'] ) ? trim( (string) $item['name'] ) : '';
		if ( '' === $name ) {
			continue;
		}
		$price  = isset( $item['price'] ) && is_scalar( $item['price'] ) ? trim( (string) $item['price'] ) : '';
		$text   = isset( $item['text'] ) && is_scalar( $item['text'] ) ? trim( (string) $item['text'] ) : '';
		$rows[] = $h->group(
			'border-b border-line py-[var(--space-3)]',
			array(
				$h->html( '<span class="font-semibold">' . $h->esc( $name ) . '</span>' . ( '' === $price ? '' : '<span class="font-semibold text-brand-dark">' . $h->esc( $price ) . '</span>' ), 'wpbun-base-price text-lg', 'groups.' . $g . '.items.' . $i . '.name' ),
				$h->text( $text, 'prose-muted mt-1 text-[0.9375rem]', 'groups.' . $g . '.items.' . $i . '.text' ),
			)
		);
	}
	if ( array() === $rows ) {
		continue;
	}
	$groups[] = $h->group(
		'',
		array(
			$h->heading( isset( $group['title'] ) && is_scalar( $group['title'] ) ? (string) $group['title'] : '', 3, 'h-sub', 'groups.' . $g . '.title' ),
			$h->group( 'wpbun-base-price-rows mt-[var(--space-3)] border-t border-ink', $rows ),
		)
	);
}

return $h->section(
	'wrap section',
	'Menu or price list',
	array(
		$top( $h, 'two' ),
		$h->group( 'mt-[var(--space-5)] grid gap-x-[var(--space-6)] gap-y-[var(--space-5)]' . ( 1 === count( $groups ) ? '' : ' lg:grid-cols-2' ), $groups ),
		$h->text( $h->str( 'note' ), 'prose-muted mt-[var(--space-5)] text-sm', 'note' ),
	)
);
