<?php
/**
 * Base: on a page that belongs to a guide: a link back to the guide, and the other pages of the same guide.
 *
 * Content: {eyebrow?, title, hub: {label, href}, parents?: [id], empty?}
 * Astro counterpart: none. A section of the library, for the child pages of a pillar page.
 *
 * Styling: a soft rounded card. The other pages are core's Query Loop of the pages under the same parent
 * (`parents`), each a link in a pill (`wpbun-base-siblings`); the page in view is left out. Without `parents`
 * only the link back shows.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$parents = array_values( array_filter( array_map( 'intval', (array) $h->get( 'parents', array() ) ) ) );

return $h->section(
	'wrap section',
	'Part of a guide',
	array(
		$h->group(
			'rounded-xl bg-soft p-[var(--space-4)] lg:p-[var(--space-5)]',
			array(
				$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 2, 'text-2xl leading-tight mt-[var(--space-2)]', 'title' ),
				'' === $h->str( 'hub.label' ) ? '' : $h->html( $h->link( $h->str( 'hub.label' ), $h->str( 'hub.href' ) ), 'wpbun-base-back mt-[var(--space-3)] font-semibold text-brand-dark', 'hub.label' ),
				array() === $parents ? '' : $h->query(
					array(
						'type'            => 'page',
						'count'           => 12,
						'order'           => 'asc',
						'order_by'        => 'menu_order',
						'parents'         => $parents,
						'exclude_current' => true,
					),
					array(
						$h->post_template( array( $h->dynamic( 'post-title', array( 'level' => 3, 'isLink' => true ), 'text-base font-semibold' ) ), 'wpbun-base-siblings flex flex-wrap gap-2' ),
						$h->no_results( array( $h->text( $h->str( 'empty' ), 'text-muted', 'empty' ) ) ),
					),
					'mt-[var(--space-4)]'
				),
			)
		),
	)
);
