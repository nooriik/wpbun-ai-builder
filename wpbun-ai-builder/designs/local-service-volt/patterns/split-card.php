<?php
/**
 * Volt: a light grey card split in two, a photo with a small promise on it and the text beside it.
 *
 * Content: {eyebrow, title, paragraphs: [text], button, photo, badge?: {line1, line2}}
 * Astro counterpart: src/components/sections/SplitCard.astro
 *
 * Styling: the blocks carry the classes of SplitCard.astro. The yellow square with a shield in the promise
 * badge is drawn (`wpbun-volt-promise`).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$paragraphs = array();
foreach ( $h->strings( 'paragraphs' ) as $index => $paragraph ) {
	$paragraphs[] = $h->text( $paragraph, '', 'paragraphs.' . $index );
}

$badge = '' === $h->str( 'badge.line1' ) ? '' : $h->html(
	$h->esc( $h->str( 'badge.line1' ) ) . '<br>' . $h->esc( $h->str( 'badge.line2' ) ),
	'wpbun-volt-promise absolute bottom-4 right-4 flex items-center gap-3 rounded-md bg-night/80 py-2 pl-2 pr-4 text-[13px] font-medium leading-tight text-surface backdrop-blur-sm'
);

return $h->section(
	'wrap pb-[var(--space-5)]',
	'Split card',
	array(
		$h->group(
			'grid overflow-hidden rounded-xl bg-soft lg:grid-cols-[minmax(0,49%)_minmax(0,1fr)]',
			array(
				$h->group(
					'relative min-h-[300px] lg:min-h-[568px]',
					array(
						$h->image( $h->get( 'photo' ), 'absolute inset-0 h-full w-full object-cover' ),
						$badge,
					)
				),
				$h->group(
					'flex flex-col justify-center px-6 py-10 lg:px-[var(--space-5)] lg:py-[var(--space-6)]',
					array(
						$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-3)] max-w-[7em]', 'title' ),
						$h->group( 'prose-muted mt-[var(--space-4)] max-w-[480px] space-y-[var(--space-3)]', $paragraphs ),
						$h->buttons( array( $h->cta( 'button', 'btn-pair' ) ), 'mt-[var(--space-4)] self-start' ),
					)
				),
			)
		),
	)
);
