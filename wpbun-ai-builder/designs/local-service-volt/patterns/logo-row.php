<?php
/**
 * Volt: the "trusted by" line with a row of customer names.
 *
 * Content: {title, logos: [{name}]}
 * Astro counterpart: src/components/sections/LogoRow.astro
 *
 * Styling: the blocks carry the classes of LogoRow.astro. Each name is a paragraph (a list item cannot carry
 * classes through the helper); the drawn mark in front of it is `wpbun-volt-mark-<name>`.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

// A different lettering for each name, so the row reads like separate brands (the same seven as LogoRow.astro).
$styles = array( 'font-bold tracking-tight', 'font-medium italic', 'font-semibold lowercase tracking-wide', 'font-extrabold tracking-tighter', 'font-medium tracking-tight', 'font-bold lowercase', 'font-medium text-[13px] tracking-[0.28em]' );
$marks  = array( 'bars', 'ring', 'spark', 'leaf', 'grid', 'wave', 'peak' );
$names  = array();
foreach ( $h->items( 'logos' ) as $index => $logo ) {
	$name    = isset( $logo['name'] ) && is_scalar( $logo['name'] ) ? (string) $logo['name'] : '';
	$mark    = isset( $logo['mark'] ) && in_array( $logo['mark'], $marks, true ) ? $logo['mark'] : $marks[ $index % 7 ];
	$names[] = $h->text( $name, 'wpbun-volt-mark wpbun-volt-mark-' . $mark . ' flex items-center gap-2 text-ink/75 text-xl ' . $styles[ $index % 7 ], 'logos.' . $index . '.name' );
}

return $h->section(
	'wrap pb-[var(--space-3)] pt-[var(--space-5)]',
	'Trusted by',
	array(
		$h->text( $h->str( 'title' ), 'text-center text-lg font-medium tracking-tight lg:text-xl', 'title' ),
		$h->group( 'mt-[var(--space-4)] flex flex-wrap items-center justify-center gap-x-[var(--space-5)] gap-y-[var(--space-4)] lg:justify-between lg:px-[var(--space-4)]', $names ),
	)
);
