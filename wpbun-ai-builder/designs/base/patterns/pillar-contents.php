<?php
/**
 * Base: "On this page", the table of contents of a long page or a guide: a numbered list of links to its parts.
 *
 * Content: {eyebrow?, title, links: [{label, href}]}
 * Astro counterpart: none. A section of the library, for a pillar page.
 *
 * Styling: a soft rounded card, the links in two columns on a wide screen, numbered by the stylesheet
 * (`wpbun-base-contents`). Each link points at the anchor of a section of the same page (`#pricing`) or at a page.
 * With `auto: true` in the content, the list is filled from the page's own h2 headings when the page is shown.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$links = array();
foreach ( $h->items( 'links' ) as $link ) {
	$label = isset( $link['label'] ) && is_scalar( $link['label'] ) ? trim( (string) $link['label'] ) : '';
	$href  = isset( $link['href'] ) && is_string( $link['href'] ) ? $link['href'] : '';
	if ( '' !== $label && '' !== $href ) {
		$links[] = $h->link( $label, $href );
	}
}

return $h->section(
	'wrap pt-[var(--space-5)]',
	'On this page',
	array(
		$h->group(
			'rounded-xl bg-soft p-[var(--space-4)] lg:p-[var(--space-5)]',
			array(
				$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 2, 'text-2xl leading-tight mt-[var(--space-2)]', 'title' ),
				// `auto: true`: the list is filled from the page's own h2 headings when the page is shown, and each
				// heading gets the anchor it links to (WPBun_AI_Builder_Seo_Blocks). The links stored here stay as
				// what shows without the plugin.
				$h->bullets( $links, 'wpbun-base-contents mt-[var(--space-4)] grid gap-x-[var(--space-5)] gap-y-2 md:grid-cols-2' . ( true === $h->get( 'auto' ) ? ' wpbun-toc-auto' : '' ) ),
			)
		),
	)
);
