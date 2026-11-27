<?php
/**
 * Volt: the header of every page, the logo, the site name, the menu, the phone button and the main button. Written into the theme's header part.
 *
 * Content: none; it reads the site facts (phone, headerCta)
 * Astro counterpart: src/components/Header.astro
 *
 * Styling: the blocks carry the classes of Header.astro (its dark bar; on a page that starts with the photo
 * hero design.css lays it over the photo). The menu is WordPress's navigation block with its own phone menu, so
 * Header.astro's script is not carried; `wpbun-volt-nav` gives its list, links and button the Astro look. The menu
 * button is part of that block, a third item in the row: `max-xl:ml-auto` and `max-xl:-ml-2` (safelist) keep the
 * phone pill and the main button beside it, where Astro has all three in one group. The menu row never wraps:
 * the name gives way instead (`wpbun-volt-brand`: it may break onto a second line), and the buttons keep their size
 * (`wpbun-volt-actions`).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

// PhonePill.astro: the paragraph is the pill, its link the two lines of words. Left out without a phone number.
$phone = '' === $h->tel() ? '' : $h->html(
	'<a href="' . esc_url( $h->tel() ) . '"><span class="text-xs leading-none font-medium text-muted">' . $h->esc( $h->site( 'phoneLabel' ) ) . '</span><span class="mt-1 text-sm font-bold tracking-tight">' . $h->esc( $h->site( 'phone' ) ) . '</span></a>',
	'wpbun-volt-phone inline-flex h-11 items-center gap-2.5 rounded-pill bg-surface py-1 pl-1.5 pr-4 text-ink transition-colors hover:bg-soft'
);

return $h->group(
	'wpbun-section wpbun-volt-header text-surface bleed relative z-20 mt-[var(--space-2)] bg-night',
	array(
		$h->group(
			'flex items-center justify-between gap-[var(--space-3)] px-5 py-4 lg:px-8 lg:py-6',
			array(
				$h->group(
					'wpbun-volt-brand inline-flex items-center gap-2.5 text-surface',
					array(
						$h->site_block( 'site-logo', array( 'width' => 38 ) ),
						$h->site_block( 'site-title', array( 'level' => 0, 'className' => 'text-[17px] font-bold uppercase leading-none tracking-[0.16em]' ) ),
					)
				),
				$h->site_block( 'navigation', array( 'overlayMenu' => 'mobile', 'className' => 'wpbun-volt-nav max-xl:-ml-2' ) ),
				$h->group(
					'wpbun-volt-actions flex items-center gap-2 max-xl:ml-auto',
					array(
						'' === $phone ? '' : $h->group( 'hidden sm:block', array( $phone ) ),
						$h->buttons( array( array( (string) $h->site( 'headerCta.label' ), (string) $h->site( 'headerCta.href' ), 'btn', '' ) ), 'hidden sm:flex' ),
					)
				),
			)
		),
	)
);
