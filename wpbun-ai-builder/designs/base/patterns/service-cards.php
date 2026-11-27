<?php
/**
 * Base: services or offers as a grid of cards beside a heading, a sentence and a picture. Each card is a name and one line, and the whole card is a link to its own page when it has one.
 *
 * Content: {eyebrow?, title, intro?, photo?: {src, alt}, items: [{title, text?, href?, photo?: {src, alt}}], all?: {label, href}}
 * `photo` (parts/picture.php) stands under the heading; without one the heading stands alone. A card with a
 * `photo` shows it as a small round picture; a card without shows a simple sign in the brand colour, so no card
 * is ever an empty panel.
 *
 * Styling: 5/7 columns from 1024px. The cards are white with a hairline, two a row from 640px
 * (`wpbun-base-offer-card`); the border takes the brand colour when the card is pointed at.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$picture = include dirname( __DIR__ ) . '/parts/picture.php';
$marks   = array( 'spark', 'bars', 'wave', 'leaf', 'ring', 'grid', 'peak' );
$cards   = array();
foreach ( $h->items( 'items' ) as $index => $item ) {
	$title = isset( $item['title'] ) && is_scalar( $item['title'] ) ? trim( (string) $item['title'] ) : '';
	if ( '' === $title || count( $cards ) >= 12 ) {
		continue;
	}
	$href    = isset( $item['href'] ) && is_string( $item['href'] ) ? $item['href'] : '';
	$thumb   = $h->image( isset( $item['photo'] ) ? $item['photo'] : null, 'wpbun-base-thumb' );
	$cards[] = $h->group(
		'card wpbun-base-offer-card ' . ( '' === $href ? '' : 'wpbun-base-linked ' ) . ( '' === $thumb ? 'wpbun-base-mark wpbun-base-mark-' . $marks[ count( $cards ) % 7 ] . ' ' : '' ) . 'flex items-start gap-[var(--space-3)] p-[var(--space-4)]',
		array(
			$thumb,
			$h->group(
				'min-w-0',
				array(
					$h->heading( $title, 3, 'text-lg leading-snug', 'items.' . $index . '.title', $href ),
					$h->text( isset( $item['text'] ) && is_scalar( $item['text'] ) ? (string) $item['text'] : '', 'prose-muted mt-1 text-[0.9375rem]', 'items.' . $index . '.text' ),
				)
			),
		)
	);
}
$all = '' === $h->str( 'all.label' ) || '' === $h->str( 'all.href' ) ? '' : $h->html( $h->link( $h->str( 'all.label' ), $h->str( 'all.href' ) ), 'text-link mt-[var(--space-3)]', 'all.label' );

return $h->section(
	'wrap section',
	'Services as cards',
	array(
		$h->group(
			'grid gap-[var(--space-5)] lg:grid-cols-12 lg:gap-[var(--space-6)]',
			array(
				$h->group(
					'lg:col-span-5',
					array(
						$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-3)]', 'title' ),
						$h->text( $h->str( 'intro' ), 'prose-muted mt-[var(--space-3)] text-lg', 'intro' ),
						$all,
						$picture( $h, $h->get( 'photo' ), 'mt-[var(--space-4)] aspect-[4/3] rounded-xl' ),
					)
				),
				$h->group( 'lg:col-span-7', array( $h->group( 'grid gap-[var(--space-3)] sm:grid-cols-2', $cards ) ) ),
			)
		),
	)
);
