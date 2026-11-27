<?php
/**
 * Volt: the top of one service page, the service's photo with the path back, the title, a short intro and the buttons.
 *
 * Content: {eyebrow, title, text, photo, primary, back: {label, href}}
 * Astro counterpart: src/components/sections/ServiceHero.astro
 *
 * Styling: the blocks carry the classes of ServiceHero.astro. The breadcrumb (a list in Astro) is one paragraph
 * bound to the page's own trail: Home, Services, this page. See WPBun_AI_Builder_Seo_Blocks::crumbs.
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

// The breadcrumb trail: ONE paragraph, bound to `wpbun-ai-builder/breadcrumbs`. Shown, it becomes
// `<nav aria-label="Breadcrumb"><ol>` with Home, the page's real parents and the page itself last, not a link
// (WPBun_AI_Builder_Seo_Blocks::crumbs). The words stored here are what shows without the plugin.
$crumb_class = 'wpbun-volt-links flex flex-wrap items-center gap-2 text-sm text-surface/80';
$crumb_words = $h->link( is_string( $h->site( 'labels.home' ) ) && '' !== trim( $h->site( 'labels.home' ) ) ? $h->site( 'labels.home' ) : 'Home', '/' )
	. ( '' === $h->str( 'back.label' ) ? '' : ' / ' . $h->link( $h->str( 'back.label' ), $h->str( 'back.href' ) ) )
	. ( '' === $h->str( 'title' ) ? '' : ' / ' . $h->esc( $h->str( 'title' ) ) );
$crumbs      = WPBun_AI_Builder_Blocks::open(
	'paragraph',
	array(
		'className' => $crumb_class,
		'metadata'  => array( 'bindings' => array( 'content' => array( 'source' => 'wpbun-ai-builder/breadcrumbs' ) ) ),
	)
) . "\n" . '<p class="' . esc_attr( $crumb_class ) . '">' . $crumb_words . '</p>' . "\n" . WPBun_AI_Builder_Blocks::close( 'paragraph' );

return $h->section(
	'bleed relative mt-[var(--space-2)] flex min-h-[460px] flex-col justify-end bg-night text-surface lg:min-h-[560px]',
	'Service title',
	array(
		$h->image( $h->get( 'photo' ), 'absolute inset-0 h-full w-full object-cover bg-linear-to-t from-night/90 via-night/50 to-night/30' ),
		$h->group(
			'relative z-10 px-5 pb-8 pt-24 lg:px-14 lg:pb-14',
			array(
				$crumbs,
				$h->text( $h->str( 'eyebrow' ), 'eyebrow mt-[var(--space-4)] text-accent', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 1, 'h-display mt-[var(--space-2)] max-w-[760px]', 'title' ),
				$h->text( $h->str( 'text' ), 'mt-[var(--space-3)] max-w-[620px] text-lg leading-snug text-surface/90 lg:text-xl', 'text' ),
				$h->group(
					'mt-[var(--space-4)] flex flex-wrap items-center gap-2',
					array(
						$h->buttons( array( $h->cta( 'primary', 'btn-pair' ) ) ),
						$phone,
					)
				),
			)
		),
	)
);
