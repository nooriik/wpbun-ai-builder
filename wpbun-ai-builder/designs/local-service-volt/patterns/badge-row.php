<?php
/**
 * Volt: a row of accreditations, memberships or guarantees, each a small card with a round icon, a label and a name.
 *
 * Content: {title?, items: [{icon?: shield|bolt|check|star, label, name}]}
 * Astro counterpart: none. A section of the library. The sample names no real scheme: each card says what to put there.
 *
 * Styling: the centred line of LogoRow.astro over cards in the look of the starter's ContactForm.astro contact
 * details (`wpbun-volt-fact`, a round icon in front of a small label and a value).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$icons = array( 'shield', 'check', 'bolt', 'star' );
$cards = array();
foreach ( $h->items( 'items' ) as $index => $item ) {
	$icon    = isset( $item['icon'] ) && in_array( $item['icon'], $icons, true ) ? $item['icon'] : $icons[ $index % 4 ];
	$cards[] = $h->group(
		'wpbun-volt-fact wpbun-volt-fact-' . $icon . ' rounded-lg bg-soft py-[var(--space-3)] pr-[var(--space-3)]',
		array(
			$h->text( isset( $item['label'] ) && is_scalar( $item['label'] ) ? (string) $item['label'] : '', 'text-sm text-muted', 'items.' . $index . '.label' ),
			$h->text( isset( $item['name'] ) && is_scalar( $item['name'] ) ? (string) $item['name'] : '', 'font-medium', 'items.' . $index . '.name' ),
		)
	);
}

return $h->section(
	'wrap py-[var(--space-5)]',
	'Accreditations',
	array(
		$h->text( $h->str( 'title' ), 'text-center text-lg font-medium tracking-tight lg:text-xl', 'title' ),
		$h->group( 'mt-[var(--space-4)] grid gap-3 sm:grid-cols-2 lg:grid-cols-4', $cards ),
	)
);
