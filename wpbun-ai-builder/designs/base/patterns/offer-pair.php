<?php
/**
 * Base: two offers or two kinds of customer side by side, each a dark card with a small line, a heading, a sentence and a button.
 *
 * Content: {eyebrow?, title?, intro?, items: [{label?, title, text?, button?: {label, href}, photo?: {src, alt}}]}
 * A card's `photo` fills it behind the words; a card without one is the site's dark colour with a soft light.
 *
 * Styling: two cards a row from 768px, one under the other below. `wpbun-base-over` lays the picture behind the
 * words and darkens it with the site's dark colour (`--color-night`) from the foot up (`wpbun-base-over-up`); the
 * words stand at the foot of the card in the light colour.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$top     = include dirname( __DIR__ ) . '/parts/heading-block.php';
$heading = '' === $h->str( 'title' ) ? '' : $top( $h, 'centre' );
$cards   = array();
foreach ( $h->items( 'items' ) as $index => $item ) {
	$title = isset( $item['title'] ) && is_scalar( $item['title'] ) ? trim( (string) $item['title'] ) : '';
	if ( '' === $title || count( $cards ) >= 2 ) {
		continue;
	}
	$at      = 'items.' . $index;
	$cards[] = $h->group(
		'wpbun-base-over wpbun-base-over-up wpbun-base-pair-card bg-night text-surface',
		array(
			$h->image( isset( $item['photo'] ) ? $item['photo'] : null, 'wpbun-base-over-back' ),
			$h->group(
				'wpbun-base-over-front p-[var(--space-4)] lg:p-[var(--space-5)]',
				array(
					$h->text( $h->str( $at . '.label' ), 'text-sm font-semibold text-brand-soft', $at . '.label' ),
					$h->heading( $title, '' === $heading ? 2 : 3, 'h-sub mt-[var(--space-2)] max-w-[420px]', $at . '.title' ),
					$h->text( $h->str( $at . '.text' ), 'mt-[var(--space-2)] max-w-[420px] leading-relaxed text-surface/85', $at . '.text' ),
					$h->buttons( array( $h->cta( $at . '.button', 'btn' ) ), 'mt-[var(--space-4)] flex' ),
				)
			),
		)
	);
}

return $h->section(
	'wrap section',
	'Two offers side by side',
	array(
		$heading,
		$h->group( ( '' === $heading ? '' : 'mt-[var(--space-5)] ' ) . 'grid gap-[var(--space-3)] md:grid-cols-2 lg:gap-[var(--space-4)]', $cards ),
	)
);
