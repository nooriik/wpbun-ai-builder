<?php
/**
 * Volt: the people of the business, a card each with a photo, a name, a role and a line about them.
 *
 * Content: {eyebrow?, title, intro?, items: [{photo, name, role?, text?}]}
 * Astro counterpart: none. A section of the library. The sample names nobody: each card says what to put there.
 *
 * Styling: the heading block of MoreServices.astro; a card is the light grey card of SplitCard.astro with the
 * photo on top.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$people = $h->items( 'items' );
$cards  = array();
foreach ( $people as $index => $item ) {
	$cards[] = $h->group(
		'overflow-hidden rounded-xl bg-soft',
		array(
			$h->image( $item['photo'] ?? null, 'aspect-[4/3] w-full object-cover' ),
			$h->group(
				'p-[var(--space-4)]',
				array(
					$h->heading( isset( $item['name'] ) && is_scalar( $item['name'] ) ? (string) $item['name'] : '', 3, 'text-2xl leading-tight', 'items.' . $index . '.name' ),
					$h->text( isset( $item['role'] ) && is_scalar( $item['role'] ) ? (string) $item['role'] : '', 'eyebrow mt-[var(--space-2)]', 'items.' . $index . '.role' ),
					$h->text( isset( $item['text'] ) && is_scalar( $item['text'] ) ? (string) $item['text'] : '', 'prose-muted mt-[var(--space-2)]', 'items.' . $index . '.text' ),
				)
			),
		)
	);
}

return $h->section(
	'wrap section',
	'Team',
	array(
		$h->group(
			'max-w-[720px]',
			array(
				$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-2)]', 'title' ),
				$h->text( $h->str( 'intro' ), 'prose-muted mt-[var(--space-3)] max-w-[560px] text-lg', 'intro' ),
			)
		),
		$h->group( 'mt-[var(--space-5)] grid gap-3 sm:grid-cols-2 ' . ( 4 === count( $people ) ? 'lg:grid-cols-4' : 'lg:grid-cols-3' ), $cards ),
	)
);
