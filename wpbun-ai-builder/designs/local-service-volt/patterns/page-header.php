<?php
/**
 * Volt: a short page header, the page title and one sentence on the deep blue block.
 *
 * Content: {eyebrow?, title, text?, crumbs?: true}
 *
 * `crumbs` (true; the protocol may also pass the steps before this page as [{label, href}]) puts the breadcrumb trail of the SEO round above
 * the title: one paragraph bound to `wpbun-ai-builder/breadcrumbs` (WPBun_AI_Builder_Seo_Blocks::crumbs), which is
 * drawn from the page's real parents when shown. The words stored here are what shows without the plugin.
 * Astro counterpart: none. A section of the library: the top of a page that needs no photo and no buttons.
 *
 * Styling: the rounded block of the Astro design (`bleed`) in the blue of ReviewCards.astro, with its line
 * drawing behind the words (`wpbun-volt-reviews`).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$crumbs = '';
if ( true === $h->get( 'crumbs' ) || is_array( $h->get( 'crumbs' ) ) ) {
	$crumb_class = 'wpbun-volt-links flex flex-wrap items-center gap-2 text-sm text-surface/80';
	$crumb_words = $h->link( is_string( $h->site( 'labels.home' ) ) && '' !== trim( $h->site( 'labels.home' ) ) ? $h->site( 'labels.home' ) : 'Home', '/' );
	foreach ( is_array( $h->get( 'crumbs' ) ) ? $h->get( 'crumbs' ) : array() as $step ) {
		if ( is_array( $step ) && is_string( $step['label'] ?? null ) && '' !== trim( $step['label'] ) && is_string( $step['href'] ?? null ) ) {
			$crumb_words .= ' / ' . $h->link( $step['label'], $step['href'] );
		}
	}
	$crumb_words .= '' === $h->str( 'title' ) ? '' : ' / ' . $h->esc( $h->str( 'title' ) );
	$crumbs       = WPBun_AI_Builder_Blocks::open(
		'paragraph',
		array(
			'className' => $crumb_class,
			'metadata'  => array( 'bindings' => array( 'content' => array( 'source' => 'wpbun-ai-builder/breadcrumbs' ) ) ),
		)
	) . "\n" . '<p class="' . esc_attr( $crumb_class ) . '">' . $crumb_words . '</p>' . "\n" . WPBun_AI_Builder_Blocks::close( 'paragraph' );
}

return $h->section(
	'wpbun-volt-reviews bleed relative mt-[var(--space-2)] bg-brand-dark text-surface',
	'Page header',
	array(
		$h->group(
			'relative px-5 py-[var(--space-5)] lg:px-14 lg:py-[var(--space-6)]',
			array(
				$crumbs,
				$h->text( $h->str( 'eyebrow' ), '' === $crumbs ? 'eyebrow text-accent' : 'eyebrow mt-[var(--space-4)] text-accent', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 1, 'h-display mt-[var(--space-2)] max-w-[760px]', 'title' ),
				$h->text( $h->str( 'text' ), 'mt-[var(--space-3)] max-w-[620px] text-lg leading-snug text-surface/90 lg:text-xl', 'text' ),
			)
		),
	)
);
