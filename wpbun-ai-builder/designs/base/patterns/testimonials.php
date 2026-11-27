<?php
/**
 * Base: what customers say, two or three quotes with the name of who said them. Only for real reviews the owner gives.
 *
 * Content: {eyebrow?, title, items: [{quote, name, detail?}]}
 *
 * Styling: white cards with a large quotation mark in the brand colour (`wpbun-base-quote`).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$top    = include dirname( __DIR__ ) . '/parts/heading-block.php';
$quotes = array();
foreach ( $h->items( 'items' ) as $index => $item ) {
	$quote = isset( $item['quote'] ) && is_scalar( $item['quote'] ) ? trim( (string) $item['quote'] ) : '';
	if ( '' === $quote ) {
		continue;
	}
	$quotes[] = $h->group(
		'wpbun-base-quote card flex flex-col justify-between p-[var(--space-4)] lg:p-[var(--space-5)]',
		array(
			$h->text( $quote, 'text-lg leading-relaxed', 'items.' . $index . '.quote' ),
			$h->group(
				'mt-[var(--space-4)] border-t border-line pt-[var(--space-3)]',
				array(
					$h->text( isset( $item['name'] ) && is_scalar( $item['name'] ) ? (string) $item['name'] : '', 'font-semibold', 'items.' . $index . '.name' ),
					$h->text( isset( $item['detail'] ) && is_scalar( $item['detail'] ) ? (string) $item['detail'] : '', 'text-sm text-muted', 'items.' . $index . '.detail' ),
				)
			),
		)
	);
}

return $h->section(
	'bleed bg-soft',
	'Testimonials',
	array(
		$h->group(
			'wrap section',
			array(
				$top( $h, 'two' ),
				$h->group( 'mt-[var(--space-5)] grid gap-[var(--space-3)] md:grid-cols-2 lg:grid-cols-3', $quotes ),
			)
		),
	)
);
