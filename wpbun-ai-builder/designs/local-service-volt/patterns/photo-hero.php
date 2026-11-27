<?php
/**
 * Volt: the home page hero, a wide photo with the headline and the main button on it.
 *
 * Content: {title, text, photo, primary, badge?: {rating, label}}
 * Astro counterpart: src/components/sections/PhotoHero.astro
 *
 * Styling: the blocks carry the classes of PhotoHero.astro. The gradient over the photo sits on the image block (adapter
 * B2). The header is the template part above the page; design.css lays it over this hero. The rating badge's round
 * star and its row of stars are drawn (`wpbun-volt-rating`, `wpbun-volt-stars`).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$badge = '' === $h->str( 'badge.label' ) ? '' : $h->group(
	'wpbun-volt-rating flex items-center gap-3 self-start rounded-lg border border-surface/25 bg-surface/20 px-4 py-3 backdrop-blur-md lg:self-end',
	array(
		$h->group(
			'flex flex-col',
			array(
				$h->html( '<em>(' . $h->esc( $h->str( 'badge.rating' ) ) . ')</em> Rated', 'wpbun-volt-stars flex items-center gap-1.5 text-sm font-medium', 'badge.rating' ),
				$h->text( $h->str( 'badge.label' ), 'text-[15px] font-semibold tracking-wide', 'badge.label' ),
			)
		),
	)
);

return $h->section(
	'wpbun-volt-hero bleed relative mt-[var(--space-2)] flex min-h-[620px] flex-col justify-end bg-night text-surface lg:min-h-[min(864px,calc(100vh-16px))]',
	'Hero',
	array(
		$h->image( $h->get( 'photo' ), 'absolute inset-0 h-full w-full object-cover bg-linear-to-t from-night/85 via-night/30 to-night/50' ),
		$h->group(
			'relative z-10 flex flex-col gap-[var(--space-4)] px-5 pb-6 pt-36 lg:flex-row lg:items-end lg:justify-between lg:px-14 lg:pb-14',
			array(
				$h->group(
					'max-w-[660px]',
					array(
						$h->heading( $h->str( 'title' ), 1, 'h-display', 'title' ),
						$h->text( $h->str( 'text' ), 'mt-[var(--space-3)] max-w-[560px] text-lg leading-snug text-surface/90 lg:text-[22px]', 'text' ),
						$h->buttons( array( $h->cta( 'primary', 'btn-pair' ) ), 'mt-[var(--space-4)]' ),
					)
				),
				$badge,
			)
		),
	)
);
