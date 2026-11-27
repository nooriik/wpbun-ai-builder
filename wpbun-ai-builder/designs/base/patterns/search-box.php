<?php
/**
 * Base: a search field for any page, on the soft block. It opens the search results of the site.
 *
 * Content: {eyebrow?, title, text?, label, placeholder?, button}
 * Astro counterpart: none. A section of the library.
 *
 * Styling: the soft rounded block of the design with the words centred. The field is core's Search block
 * (`wpbun-base-search`: a pill-shaped field and the design's button), so WordPress writes the form and its
 * label, and the results use the design's search template.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

return $h->section(
	'wrap section',
	'Search',
	array(
		$h->group(
			'mx-auto flex max-w-[920px] flex-col items-center rounded-xl bg-soft px-[var(--space-4)] py-[var(--space-5)] text-center lg:py-[var(--space-6)]',
			array(
				$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 2, 'h-sub mt-[var(--space-2)]', 'title' ),
				$h->text( $h->str( 'text' ), 'prose-muted mt-[var(--space-3)] max-w-[560px] text-lg', 'text' ),
				$h->dynamic(
					'search',
					array(
						'label'       => '' === $h->str( 'label' ) ? 'Search' : $h->str( 'label' ),
						'showLabel'   => false,
						'placeholder' => $h->str( 'placeholder' ),
						'buttonText'  => '' === $h->str( 'button' ) ? 'Search' : $h->str( 'button' ),
					),
					'wpbun-base-search mt-[var(--space-4)] w-full max-w-[560px]'
				),
			)
		),
	)
);
