<?php
/**
 * Volt: tabs for the kinds of customer the business serves. Without the script every tab is shown, one under the other.
 *
 * Content: {tabs: [{label, title, paragraphs: [text], photo}]}
 * Astro counterpart: src/components/sections/TabsPanel.astro
 *
 * Styling: the blocks carry the classes of TabsPanel.astro, in the same order: the row of tab names (each a
 * paragraph with `tab-btn`), one group per tab's words, and the box with one photo per tab. The design's view.js
 * turns the names into tabs. Without it every tab's words are shown one under the other, as in Astro without
 * JavaScript; in the editor the photos sit side by side so each can be picked. `wpbun-volt-tab-list`, `-tab-panel`
 * and `-tab-photos` are the script's hooks (data attributes in Astro).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$labels = array();
$panels = array();
$photos = array();
foreach ( $h->items( 'tabs' ) as $index => $tab ) {
	$labels[] = $h->text( isset( $tab['label'] ) && is_scalar( $tab['label'] ) ? (string) $tab['label'] : '', 'tab-btn', 'tabs.' . $index . '.label' );
	$words    = array();
	foreach ( is_array( $tab['paragraphs'] ?? null ) ? array_values( $tab['paragraphs'] ) : array() as $n => $paragraph ) {
		$words[] = $h->text( is_scalar( $paragraph ) ? (string) $paragraph : '', '', 'tabs.' . $index . '.paragraphs.' . $n );
	}
	$panels[] = $h->group(
		'wpbun-volt-tab-panel mt-[var(--space-4)]',
		array(
			$h->heading( isset( $tab['title'] ) && is_scalar( $tab['title'] ) ? (string) $tab['title'] : '', 2, 'h-sub max-w-[9.5em]', 'tabs.' . $index . '.title' ),
			$h->group( 'prose-muted mt-[var(--space-4)] max-w-[500px] space-y-[var(--space-3)]', $words ),
		)
	);
	$photos[] = $h->image( $tab['photo'] ?? null, 'absolute inset-0 h-full w-full object-cover' );
}

return $h->section(
	'wpbun-volt-tabs wrap section',
	'Who we serve',
	array(
		$h->group(
			'grid items-center gap-[var(--space-5)] lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:gap-[var(--space-7)]',
			array(
				$h->group(
					'',
					array_merge(
						array( $h->group( 'wpbun-volt-tab-list flex flex-wrap gap-x-[var(--space-4)] gap-y-2', $labels ) ),
						$panels
					)
				),
				$h->group( 'wpbun-volt-tab-photos relative aspect-[253/260] w-full overflow-hidden rounded-xl bg-soft', $photos ),
			)
		),
	)
);
