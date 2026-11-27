<?php
/**
 * Volt: a yellow strip for urgent jobs, a bolt, one line that says who to call and a dark button with the phone number.
 *
 * Content: {title, text?, call?: "Call", button?: {label, href}}. The number is the site's phone; without one the
 * strip shows `button` instead.
 * Astro counterpart: none. A section of the library.
 *
 * Styling: a rounded card in the yellow of the design's buttons with near-black words. The bolt is drawn in a
 * dark circle (`wpbun-volt-icon-side`, `wpbun-volt-icon-dark`); the button is the pill of the header's phone
 * button turned dark.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$pill = 'inline-flex h-12 items-center justify-center rounded-pill bg-night px-5 text-sm font-semibold text-surface';
$call = '' === $h->tel()
	? $h->cta( 'button', $pill )
	: array( trim( ( '' === $h->str( 'call' ) ? 'Call' : $h->str( 'call' ) ) . ' ' . $h->site( 'phone' ) ), $h->tel(), $pill, '' );

return $h->section(
	'wrap py-[var(--space-3)]',
	'Emergency strip',
	array(
		$h->group(
			'flex flex-col gap-[var(--space-4)] rounded-xl bg-accent p-[var(--space-4)] text-ink md:flex-row md:items-center md:justify-between',
			array(
				$h->group(
					'wpbun-volt-icon wpbun-volt-icon-side wpbun-volt-icon-dark wpbun-volt-icon-bolt min-w-0',
					array(
						$h->heading( $h->str( 'title' ), 2, 'text-2xl leading-tight', 'title' ),
						$h->text( $h->str( 'text' ), 'mt-[var(--space-1)] font-medium', 'text' ),
					)
				),
				$h->buttons( array( $call ), 'flex-none' ),
			)
		),
	)
);
