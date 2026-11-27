<?php
/**
 * Base: how it works, two to six numbered steps from the first contact to the result.
 *
 * Content: {eyebrow?, title, intro?, items: [{title, text}]}
 *
 * Styling: numbered circles in the brand colour (`wpbun-base-big-num`). Up to three steps stand side by side from
 * 1024px, joined by a hairline. Four to six are a grid of cards, three a row from 1024px and two from 640px
 * (`wpbun-base-step-card`), so a long process is not one thin row. One under the other on a phone.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$top   = include dirname( __DIR__ ) . '/parts/heading-block.php';
$steps = array();
foreach ( $h->items( 'items' ) as $index => $item ) {
	$title = isset( $item['title'] ) && is_scalar( $item['title'] ) ? trim( (string) $item['title'] ) : '';
	if ( '' === $title || count( $steps ) >= 6 ) {
		continue;
	}
	$steps[] = $h->group(
		'wpbun-base-step',
		array(
			$h->heading( $title, 3, 'wpbun-base-big-num text-xl leading-snug', 'items.' . $index . '.title' ),
			$h->text( isset( $item['text'] ) && is_scalar( $item['text'] ) ? (string) $item['text'] : '', 'prose-muted mt-[var(--space-2)] max-w-[340px]', 'items.' . $index . '.text' ),
		)
	);
}
$cards   = count( $steps ) > 3;
$columns = array( 2 => 'lg:grid-cols-2', 4 => 'lg:grid-cols-2' )[ count( $steps ) ] ?? 'lg:grid-cols-3';

return $h->section(
	'wrap section',
	'Steps',
	array(
		$top( $h, 'one' ),
		$h->group( 'wpbun-base-rows mt-[var(--space-5)] grid sm:grid-cols-2 ' . ( $cards ? 'wpbun-base-step-cards gap-[var(--space-3)] ' : 'wpbun-base-steps gap-[var(--space-5)] lg:gap-[var(--space-4)] ' ) . $columns, $steps ),
	)
);
