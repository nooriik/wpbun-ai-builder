<?php
/**
 * Base: the plans or packages of a business side by side as cards: a name, a price when the owner gave one, a
 * sentence, what the plan includes and a button.
 *
 * Content: {eyebrow?, title, intro?, plans: [{name, price?, text?, points?: [text], button?: {label, href}}], note?}
 *
 * A price is only shown when it is in the content; a model never invents one (the plan step leaves `price` out
 * unless the owner wrote it). The same holds for the points.
 *
 * Styling: cards across the full width (`wpbun-base-plans`): one plan stands alone in the middle, two to four share
 * the row from 768px. The name sits in a pill, the price is the large line, the button closes the card.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$top   = include dirname( __DIR__ ) . '/parts/heading-block.php';
$cards = array();
foreach ( $h->items( 'plans' ) as $index => $plan ) {
	$name = isset( $plan['name'] ) && is_scalar( $plan['name'] ) ? trim( (string) $plan['name'] ) : '';
	if ( '' === $name || count( $cards ) >= 4 ) {
		continue;
	}
	$at     = 'plans.' . $index;
	$points = array();
	foreach ( $h->strings( $at . '.points' ) as $point ) {
		$points[] = $h->esc( $point );
	}
	$cards[] = $h->group(
		'wpbun-base-plan card flex flex-col p-[var(--space-4)] lg:p-[var(--space-5)]',
		array(
			$h->heading( $name, 3, 'wpbun-base-tag', $at . '.name' ),
			$h->text( $h->str( $at . '.price' ), 'h-section mt-[var(--space-3)]', $at . '.price' ),
			$h->text( $h->str( $at . '.text' ), 'prose-muted mt-[var(--space-2)]', $at . '.text' ),
			$h->bullets( $points, 'wpbun-base-ticks mt-[var(--space-3)] grid gap-3' ),
			$h->buttons( array( $h->cta( $at . '.button', 'btn' ) ), 'wpbun-base-plan-button mt-auto flex pt-[var(--space-4)]' ),
		)
	);
}
$columns = array( 1 => 'mx-auto max-w-[560px]', 2 => 'md:grid-cols-2', 3 => 'md:grid-cols-3' )[ count( $cards ) ] ?? 'md:grid-cols-2 lg:grid-cols-4';

return $h->section(
	'wrap section',
	'Plans side by side',
	array(
		$top( $h, 'centre' ),
		$h->group( 'wpbun-base-plans mt-[var(--space-5)] grid gap-[var(--space-3)] ' . $columns, $cards ),
		$h->text( $h->str( 'note' ), 'prose-muted mt-[var(--space-4)] text-center text-sm', 'note' ),
	)
);
