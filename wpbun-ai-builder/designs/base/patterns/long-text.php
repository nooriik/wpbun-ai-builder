<?php
/**
 * Base: a long text in one narrow column, for an article, a policy or a guide: a title, an opening line, then headings with their paragraphs and lists.
 *
 * Content: {eyebrow?, title, intro?, level?: 2, sections: [{title?, paragraphs: [text], points?: [text]}]}. The
 * title is an h2 unless level is 1 (a page that has no other title).
 * Astro counterpart: the starter's src/components/LegalDoc.astro and DetailBody.astro stand for the same need; the
 * markup is this section's own.
 *
 * Styling: one column of 720px. `wpbun-base-prose` spaces whatever is in the column (also what the customer adds
 * by hand), gives lists their bullets back and underlines links.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$top   = 1 === (int) $h->get( 'level', 2 );
$parts = array(
	$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
	$h->heading( $h->str( 'title' ), $top ? 1 : 2, $top ? 'h-display' : 'h-section', 'title' ),
	$h->text( $h->str( 'intro' ), 'text-lg text-muted', 'intro' ),
);
foreach ( $h->items( 'sections' ) as $index => $item ) {
	$parts[] = $h->heading( isset( $item['title'] ) && is_scalar( $item['title'] ) ? (string) $item['title'] : '', $top ? 2 : 3, 'text-2xl leading-tight', 'sections.' . $index . '.title' );
	$number  = 0;
	foreach ( isset( $item['paragraphs'] ) && is_array( $item['paragraphs'] ) ? $item['paragraphs'] : array() as $paragraph ) {
		if ( is_scalar( $paragraph ) && '' !== trim( (string) $paragraph ) ) {
			$parts[] = $h->text( trim( (string) $paragraph ), '', 'sections.' . $index . '.paragraphs.' . $number );
			++$number;
		}
	}
	$points = array();
	foreach ( isset( $item['points'] ) && is_array( $item['points'] ) ? $item['points'] : array() as $point ) {
		if ( is_scalar( $point ) && '' !== trim( (string) $point ) ) {
			$points[] = $h->esc( trim( (string) $point ) );
		}
	}
	$parts[] = $h->bullets( $points );
}

return $h->section(
	'wrap section',
	'Long text',
	array(
		$h->group( 'wpbun-base-prose mx-auto max-w-[720px]', $parts ),
	)
);
