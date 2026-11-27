<?php
/**
 * Volt: the newest entry large, the next ones as a grid of cards under it. For blog posts or the entries of a
 * content type; optionally one category only.
 *
 * Content: {eyebrow?, title, intro?, type?: "post", count?: 3, order?: "newest", terms?: {taxonomy: [id]}, card?: {date?, terms?, fields?: [{key, label, kind}]}, empty?, all?: {label, href}}
 * Astro counterpart: none. A section of the library.
 *
 * Styling: the heading block of post-list. Two Query Loops of core: the first shows one entry as a wide row, the
 * second skips it and shows `count` more as cards (`parts/card.php`).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$card   = include dirname( __DIR__ ) . '/parts/card.php';
$type   = '' === $h->str( 'type' ) ? 'post' : $h->str( 'type' );
$count  = (int) $h->get( 'count', 3 );
$orders = array(
	'newest' => array( 'desc', 'date' ),
	'oldest' => array( 'asc', 'date' ),
	'title'  => array( 'asc', 'title' ),
	'menu'   => array( 'asc', 'menu_order' ),
);
$order  = $orders[ $h->str( 'order' ) ] ?? $orders['newest'];
$query  = array(
	'type'     => $type,
	'order'    => $order[0],
	'order_by' => $order[1],
	'terms'    => $h->get( 'terms', array() ),
);
$parts  = array(
	'date'   => (bool) $h->get( 'card.date', 'post' === $type ),
	'terms'  => $h->str( 'card.terms' ),
	'fields' => $h->items( 'card.fields' ),
);

return $h->section(
	'wrap section',
	'Featured and more',
	array(
		$h->group(
			'flex flex-wrap items-end justify-between gap-[var(--space-3)]',
			array(
				$h->group(
					'max-w-[720px]',
					array(
						$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-2)]', 'title' ),
						$h->text( $h->str( 'intro' ), 'prose-muted mt-[var(--space-3)] max-w-[560px] text-lg', 'intro' ),
					)
				),
				'' === $h->str( 'all.label' ) ? '' : $h->html( $h->link( $h->str( 'all.label' ), $h->str( 'all.href' ) ), 'wpbun-volt-more font-semibold text-brand-dark', 'all.label' ),
			)
		),
		$h->query(
			$query + array(
				'count' => 1,
				'id'    => $h->query_id( 'first' ),
			),
			array(
				$h->post_template( array( $card( $h, $parts + array( 'layout' => 'row', 'excerpt' => 40 ) ) ), 'wpbun-posts wpbun-volt-lead grid gap-3' ),
				$h->no_results( array( $h->text( $h->str( 'empty' ), 'max-w-[600px] rounded-lg bg-soft p-[var(--space-4)] text-lg text-muted', 'empty' ) ) ),
			),
			'mt-[var(--space-5)]'
		),
		$h->query(
			$query + array(
				'count'  => $count < 1 ? 3 : $count,
				'offset' => 1,
				'id'     => $h->query_id( 'rest' ),
			),
			array(
				$h->post_template( array( $card( $h, $parts + array( 'ratio' => 'post' === $type ? '3/2' : '4/3' ) ) ), 'wpbun-posts grid gap-3 md:grid-cols-2 lg:grid-cols-3' ),
			),
			'mt-3'
		),
	)
);
