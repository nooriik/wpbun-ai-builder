<?php
/**
 * Volt: a grid of cards WordPress fills in: blog posts, pages, or the entries of a content type. Two, three or four
 * columns, optionally one category only, a row of categories to filter by, and page links.
 *
 * Content: {eyebrow?, title, intro?, type?: "post", count?: 6, columns?: 3, order?: "newest", terms?: {taxonomy: [id]}, parents?: [id], filter?, pagination?: false, card?: {date?, terms?, fields?: [{key, label, kind}]}, empty?, all?: {label, href}}
 * Astro counterpart: src/components/PostList.astro, here for any kind of content and any number of columns.
 *
 * Styling: the heading block and the cards of post-list (`parts/card.php`). The list is core's Query Loop, so the
 * number, the order and the parts of a card are changed in the editor. `filter` names a taxonomy: its terms are
 * shown as a row of links (`wpbun-volt-filter`), each to the list of that term, so filtering needs no script.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$card    = include dirname( __DIR__ ) . '/parts/card.php';
$type    = '' === $h->str( 'type' ) ? 'post' : $h->str( 'type' );
$count   = (int) $h->get( 'count', 6 );
$columns = array(
	2 => 'md:grid-cols-2',
	3 => 'md:grid-cols-2 lg:grid-cols-3',
	4 => 'sm:grid-cols-2 lg:grid-cols-4',
);
$grid    = $columns[ (int) $h->get( 'columns', 3 ) ] ?? $columns[3];
$orders  = array(
	'newest' => array( 'desc', 'date' ),
	'oldest' => array( 'asc', 'date' ),
	'title'  => array( 'asc', 'title' ),
	'menu'   => array( 'asc', 'menu_order' ),
);
$order   = $orders[ $h->str( 'order' ) ] ?? $orders['newest'];
$filter  = $h->str( 'filter' );

return $h->section(
	'wrap section',
	'List',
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
				'count'    => $count < 1 ? 6 : $count,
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
								'date'   => (bool) $h->get( 'card.date', 'post' === $type ),
								'terms'  => $h->str( 'card.terms' ),
								'fields' => $h->items( 'card.fields' ),
								'ratio'  => 'post' === $type ? '3/2' : '4/3',
							)
						),
					),
					'wpbun-posts grid gap-3 ' . $grid
				),
				true === $h->get( 'pagination', false ) ? $h->pagination( 'wpbun-volt-pages mt-[var(--space-5)]' ) : '',
				$h->no_results( array( $h->text( $h->str( 'empty' ), 'max-w-[600px] rounded-lg bg-soft p-[var(--space-4)] text-lg text-muted', 'empty' ) ) ),
			),
			'mt-[var(--space-5)]'
		),
	)
);
