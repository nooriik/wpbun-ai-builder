<?php
/**
 * Base: a row of tall cards, one for each kind of customer or use: a label, a picture panel and a line.
 *
 * Content: {eyebrow?, title?, intro?, items: [{title, text?}]}
 *
 * Styling: each card is a designed panel (`wpbun-base-panel`: soft colour and a simple mark, never an empty box)
 * with the label in a pill on top. Two a row on a phone, all in one row from 1024px, every other one a step lower.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$top   = include dirname( __DIR__ ) . '/parts/heading-block.php';
$cards = array();
foreach ( $h->items( 'items' ) as $index => $item ) {
	$title = isset( $item['title'] ) && is_scalar( $item['title'] ) ? trim( (string) $item['title'] ) : '';
	if ( '' === $title || count( $cards ) >= 5 ) {
		continue;
	}
	$cards[] = $h->group(
		'wpbun-base-panel wpbun-base-panel-' . ( count( $cards ) % 7 + 1 ) . ' wpbun-base-portrait',
		array(
			$h->heading( $title, 3, '', 'items.' . $index . '.title' ),
			$h->text( isset( $item['text'] ) && is_scalar( $item['text'] ) ? (string) $item['text'] : '', '', 'items.' . $index . '.text' ),
		)
	);
}
$columns = array( 2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3', 4 => 'lg:grid-cols-4' )[ count( $cards ) ] ?? 'lg:grid-cols-5';
$heading = '' === $h->str( 'title' ) && '' === $h->str( 'eyebrow' ) ? '' : $top( $h, 'centre' );

return $h->section(
	'wrap section',
	'Tall cards in a row',
	array(
		$heading,
		$h->group( ( '' === $heading ? '' : 'mt-[var(--space-5)] ' ) . 'wpbun-base-portraits grid grid-cols-2 gap-[var(--space-3)] ' . $columns, $cards ),
	)
);
