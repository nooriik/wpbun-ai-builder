<?php
/**
 * Base: the people or roles behind the business, a card for each with the role and what they do for the customer.
 *
 * Content: {eyebrow?, title, intro?, items: [{name?, role, text, photo?: {src, alt}}]}
 *
 * A model writes roles only ("Your dentist", "The kitchen"), never a name it was not given; the owner adds names
 * and photos in the editor. A card without a photo shows the first letter of the role on a soft tile.
 *
 * Styling: three cards a row from 1024px.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$top   = include dirname( __DIR__ ) . '/parts/heading-block.php';
$cards = array();
foreach ( $h->items( 'items' ) as $index => $item ) {
	$role = isset( $item['role'] ) && is_scalar( $item['role'] ) ? trim( (string) $item['role'] ) : '';
	$name = isset( $item['name'] ) && is_scalar( $item['name'] ) ? trim( (string) $item['name'] ) : '';
	if ( '' === $role && '' === $name ) {
		continue;
	}
	$photo   = $h->image( $item['photo'] ?? null, 'object-cover aspect-[4/3] overflow-hidden rounded-md bg-soft' );
	$first   = '' !== $name ? $name : $role;
	$cards[] = $h->group(
		'card p-[var(--space-3)]',
		array(
			'' !== $photo ? $photo : $h->html( '<span aria-hidden="true">' . $h->esc( mb_strtoupper( mb_substr( $first, 0, 1 ) ) ) . '</span>', 'flex aspect-[4/3] items-center justify-center rounded-md bg-brand-soft font-heading text-6xl text-brand' ),
			$h->group(
				'p-[var(--space-2)] pt-[var(--space-3)]',
				array(
					$h->heading( '' !== $name ? $name : $role, 3, 'text-xl', '' !== $name ? 'items.' . $index . '.name' : 'items.' . $index . '.role' ),
					'' !== $name ? $h->text( $role, 'mt-1 text-sm font-semibold uppercase tracking-[0.08em] text-brand', 'items.' . $index . '.role' ) : '',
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
		$top( $h, 'two' ),
		$h->group( 'mt-[var(--space-5)] grid gap-[var(--space-3)] sm:grid-cols-2 lg:grid-cols-3', $cards ),
	)
);
