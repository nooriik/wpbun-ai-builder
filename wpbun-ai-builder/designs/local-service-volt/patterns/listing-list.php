<?php
/**
 * Volt: a list WordPress fills in, one entry a row: the picture on the left, the title and summary beside it. For
 * blog posts, pages, or the entries of a content type; optionally one category only, with page links.
 *
 * Content: {eyebrow?, title, intro?, type?: "post", count?: 5, order?: "newest", terms?: {taxonomy: [id]}, parents?: [id], filter?, pagination?: false, card?: {date?, terms?, fields?: [{key, label, kind}]}, empty?, all?: {label, href}}
 * Astro counterpart: none. A section of the library: the rows of the search results, for any page.
 *
 * Styling: the heading block of post-list; a row is the card of `parts/card.php` laid on its side. The list is
 * core's Query Loop.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$card   = include dirname( __DIR__ ) . '/parts/card.php';
$type   = '' === $h->str( 'type' ) ? 'post' : $h->str( 'type' );
$count  = (int) $h->get( 'count', 5 );
$orders = array(
	'newest' => array( 'desc', 'date' ),
	'oldest' => array( 'asc', 'date' ),
	'title'  => array( 'asc', 'title' ),
	'menu'   => array( 'asc', 'menu_order' ),
);
$order  = $orders[ $h->str( 'order' ) ] ?? $orders['newest'];
$filter = $h->str( 'filter' );

return $h->section(
	'wrap section',
	'List in rows',
	array(
		$h->group(
			'mx-auto max-w-[920px]',
			array(
				$h->group(
					'flex flex-wrap items-end justify-between gap-[var(--space-3)]',
					array(
						$h->group(
							'max-w-[640px]',
							array(
								$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
								$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-2)]', 'title' ),
								$h->text( $h->str( 'intro' ), 'prose-muted mt-[var(--space-3)] max-w-[560px] text-lg', 'intro' ),
							)
						),
						'' === $h->str( 'all.label' ) ? '' : $h->html( $h->link( $h->str( 'all.label' ), $h->str( 'all.href' ) ), 'wpbun-volt-more font-semibold text-brand-dark', 'all.label' ),
					)
				),
				'' === $filter ? '' : $h->dynamic(
					'categories',
					array(
						'taxonomy'  => $filter,
						'showEmpty' => false,
					),
					'wpbun-volt-filter mt-[var(--space-4)]'
				),
				$h->query(
					array(
						'type'     => $type,
						'count'    => $count < 1 ? 5 : $count,
						'order'    => $order[0],
						'order_by' => $order[1],
						'terms'    => $h->get( 'terms', array() ),
						'parents'  => $h->get( 'parents', array() ),
					),
					array(
						$h->post_template(
							array(
								$card(
									$h,
									array(
										'layout' => 'row',
										'date'   => (bool) $h->get( 'card.date', 'post' === $type ),
										'terms'  => $h->str( 'card.terms' ),
										'fields' => $h->items( 'card.fields' ),
									)
								),
							),
							'wpbun-posts grid gap-3'
						),
						true === $h->get( 'pagination', false ) ? $h->pagination( 'wpbun-volt-pages mt-[var(--space-5)]' ) : '',
						$h->no_results( array( $h->text( $h->str( 'empty' ), 'rounded-lg bg-soft p-[var(--space-4)] text-lg text-muted', 'empty' ) ) ),
					),
					'mt-[var(--space-5)]'
				),
			)
		),
	)
);
