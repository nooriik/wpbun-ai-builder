<?php
/**
 * Volt: a page the owner has to write (privacy policy, terms). A title, a note that says the page is a placeholder, and a list of headings, each with a line that says what to put there.
 *
 * Content: {title, notice, sections: [{title, text}]}
 * Astro counterpart: none. The Astro design ships finished sample legal pages; here nothing that reads like
 * finished legal text is written for the owner. The page is built as a draft and stays one until its text was
 * changed (design.json marks this pattern `placeholder`, see publish_site).
 *
 * Styling: the classes of the starter's page title (Hero.astro) and of the cards of Features.astro.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$parts = array();
foreach ( $h->items( 'sections' ) as $index => $item ) {
	$parts[] = $h->heading( isset( $item['title'] ) && is_scalar( $item['title'] ) ? (string) $item['title'] : '', 2, 'mt-[var(--space-5)] text-[length:var(--text-subtitle,1.5rem)] leading-tight', 'sections.' . $index . '.title' );
	$parts[] = $h->text( isset( $item['text'] ) && is_scalar( $item['text'] ) ? (string) $item['text'] : '', 'mt-[var(--space-2)] leading-relaxed text-muted', 'sections.' . $index . '.text' );
}

return $h->section(
	'pb-[clamp(48px,7vw,var(--space-6))] pt-[var(--space-5)] md:pt-[var(--space-6)]',
	'Page to write yourself',
	array(
		$h->group(
			'mx-auto w-full max-w-[1320px] px-[clamp(20px,4vw,48px)]',
			array(
				$h->group(
					'max-w-[40rem]',
					array_merge(
						array(
							$h->heading( $h->str( 'title' ), 1, 'text-[length:var(--text-title,clamp(2rem,1.45rem_+_2.4vw,3.5rem))] leading-[1.06] tracking-[-0.03em]', 'title' ),
							$h->text( $h->str( 'notice' ), 'mt-[var(--space-4)] rounded-lg p-[var(--space-3)] ring-1 ring-ink/5 font-medium bg-[color:var(--color-tint-wheat,var(--color-surface))]', 'notice' ),
						),
						$parts
					)
				),
			)
		),
	)
);
