<?php
/**
 * Base: three or four short promises on a dark band, each a few words and a sentence. For why people choose the business.
 *
 * Content: {eyebrow?, title?, items: [{title, text}]}
 *
 * Styling: the dark colour of the footer (`bg-night`) in a rounded panel; the items side by side from 1024px,
 * each with a tick in the brand's light colour.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$items = array();
foreach ( $h->items( 'items' ) as $index => $item ) {
	$title = isset( $item['title'] ) && is_scalar( $item['title'] ) ? trim( (string) $item['title'] ) : '';
	if ( '' === $title ) {
		continue;
	}
	$items[] = $h->group(
		'border-t border-surface/20 pt-[var(--space-3)]',
		array(
			$h->heading( $title, 3, 'wpbun-base-tick text-lg leading-snug', 'items.' . $index . '.title' ),
			$h->text( isset( $item['text'] ) && is_scalar( $item['text'] ) ? (string) $item['text'] : '', 'mt-[var(--space-2)] leading-relaxed text-surface/75', 'items.' . $index . '.text' ),
		)
	);
}
$columns = array( 2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3' )[ count( $items ) ] ?? 'lg:grid-cols-4';

return $h->section(
	'bleed bg-night text-surface',
	'Highlights on a dark band',
	array(
		$h->group(
			'wrap py-[clamp(56px,8vw,104px)]',
			array(
				$h->text( $h->str( 'eyebrow' ), 'eyebrow text-brand-soft', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 2, 'h-sub mt-[var(--space-3)] max-w-[760px]', 'title' ),
				$h->group( ( '' === $h->str( 'title' ) && '' === $h->str( 'eyebrow' ) ? '' : 'mt-[var(--space-5)] ' ) . 'grid gap-[var(--space-4)] sm:grid-cols-2 ' . $columns, $items ),
			)
		),
	)
);
