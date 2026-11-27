<?php
/**
 * Volt: a block for a page with nothing to show, such as "page not found": a large code or word, a heading, a sentence and one or two buttons.
 *
 * Content: {code?, title, text?, level?: 2, primary, secondary?}. The title is an h2 unless level is 1 (the 404
 * template, where it is the page's only title).
 * Astro counterpart: src/pages/404.astro, centred, without its list of pages.
 *
 * Styling: the words carry the classes of 404.astro; the second button is the outlined pill of PostList.astro's
 * page links.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

return $h->section(
	'wrap section',
	'Nothing here',
	array(
		$h->group(
			'mx-auto flex max-w-[640px] flex-col items-center text-center',
			array(
				$h->text( $h->str( 'code' ), 'eyebrow', 'code' ),
				$h->heading( $h->str( 'title' ), 1 === (int) $h->get( 'level', 2 ) ? 1 : 2, 'h-section mt-[var(--space-2)]', 'title' ),
				$h->text( $h->str( 'text' ), 'prose-muted mt-[var(--space-3)] max-w-[480px] text-lg', 'text' ),
				$h->buttons(
					array(
						$h->cta( 'primary', 'btn-pair' ),
						$h->cta( 'secondary', 'inline-flex min-h-11 items-center rounded-pill border border-ink/15 px-5 text-sm font-semibold transition-colors hover:border-ink' ),
					),
					'mt-[var(--space-4)] flex flex-wrap items-center justify-center gap-2'
				),
			)
		),
	)
);
