<?php
/**
 * Volt: blog posts or the entries of a content type as cards in a row that slides. WordPress fills in the cards.
 *
 * Content: {eyebrow?, title, intro?, type?: "post", count?: 8, order?: "newest", terms?: {taxonomy: [id]}, card?: {date?, terms?, fields?: [{key, label, kind}]}, empty?, all?: {label, href}, autoplay?: false}
 * Astro counterpart: none. A section of the library: the cards of post-list in a slider.
 *
 * Styling: the heading block and the cards of post-list (`parts/card.php`). The row is the list of core's Query
 * Loop itself (`wpbun-carousel-track` on the post template), so it stays a Query Loop in the editor, where the
 * cards wrap onto rows. The plugin's view.js adds the buttons, the dots and the arrow keys.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$card   = include dirname( __DIR__ ) . '/parts/card.php';
$type   = '' === $h->str( 'type' ) ? 'post' : $h->str( 'type' );
$count  = (int) $h->get( 'count', 8 );
$orders = array(
	'newest' => array( 'desc', 'date' ),
	'oldest' => array( 'asc', 'date' ),
	'title'  => array( 'asc', 'title' ),
	'menu'   => array( 'asc', 'menu_order' ),
);
$order  = $orders[ $h->str( 'order' ) ] ?? $orders['newest'];

return $h->section(
	'wrap section',
	'Card slider',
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
			array(
				'type'     => $type,
				'count'    => $count < 1 ? 8 : min( 12, $count ),
				'order'    => $order[0],
				'order_by' => $order[1],
				'terms'    => $h->get( 'terms', array() ),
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
					'wpbun-carousel-track wpbun-posts gap-3 wpbun-volt-slides-card'
				),
				$h->no_results( array( $h->text( $h->str( 'empty' ), 'max-w-[600px] rounded-lg bg-soft p-[var(--space-4)] text-lg text-muted', 'empty' ) ) ),
			),
			'wpbun-carousel mt-[var(--space-5)]' . ( true === $h->get( 'autoplay', false ) ? ' wpbun-carousel-auto' : '' )
		),
	)
);
