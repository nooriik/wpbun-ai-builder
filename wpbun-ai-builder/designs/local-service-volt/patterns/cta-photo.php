<?php
/**
 * Volt: a call to action over a photo, a heading, a sentence, the main button and the phone on a darkened picture.
 *
 * Content: {eyebrow?, title, text?, primary, photo}
 * Astro counterpart: none. A section of the library, in the look of ServiceHero.astro with an h2.
 *
 * Styling: the blocks carry the classes of ServiceHero.astro (the rounded dark block, the photo under a
 * gradient); buttons are ArrowButton.astro and PhonePill.astro.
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

$photo = $h->get( 'photo' );
if ( is_array( $photo ) ) {
	// The words say everything; the picture is a background.
	$photo['decorative'] = true;
}

return $h->section(
	'bleed relative flex min-h-[460px] flex-col justify-end bg-night text-surface lg:min-h-[560px]',
	'Call to action with a photo',
	array(
		$h->image( $photo, 'absolute inset-0 h-full w-full object-cover bg-linear-to-t from-night/90 via-night/50 to-night/50' ),
		$h->group(
			'relative z-10 px-5 pb-8 pt-24 lg:px-14 lg:pb-14',
			array(
				$h->text( $h->str( 'eyebrow' ), 'eyebrow text-accent', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-2)] max-w-[760px]', 'title' ),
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
