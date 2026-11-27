<?php
/**
 * Volt: the site's latest blog posts as three cards (picture, date, title, summary). WordPress fills in the posts.
 *
 * Content: {eyebrow?, title, intro?, count?: 3, empty?, all?: {label, href}}
 * Astro counterpart: src/components/PostList.astro (the cards of the blog page), here as a section for any page.
 *
 * Styling: the heading block of MoreServices.astro with its "all" link (`wpbun-volt-more`); a card carries the
 * classes of PostList.astro's cards, and the whole card is the title's link (`wpbun-card-title`). The posts
 * are core's Query Loop, so the number, the order and the parts of a card are changed in the editor.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$count = (int) $h->get( 'count', 3 );

return $h->section(
	'wrap section',
	'Latest posts',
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
		$h->posts(
			array(
				'query'   => 'mt-[var(--space-5)]',
				'list'    => 'wpbun-posts grid gap-3 md:grid-cols-2 lg:grid-cols-3',
				'card'    => 'group relative flex h-full flex-col rounded-xl bg-soft p-[var(--space-4)] transition-colors hover:bg-ink/[0.06]',
				'image'   => 'mb-[var(--space-3)] w-full overflow-hidden rounded-lg',
				'date'    => 'text-sm text-muted',
				'title'   => 'wpbun-card-title mt-[var(--space-2)] text-2xl leading-tight',
				'excerpt' => 'mt-[var(--space-2)] flex-1 leading-relaxed text-muted',
				'empty'   => 'max-w-[600px] rounded-lg bg-soft p-[var(--space-4)] text-lg text-muted',
			),
			$count < 1 ? 3 : $count,
			$h->str( 'empty' )
		),
	)
);
