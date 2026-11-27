<?php
/**
 * Volt: the blue banner, a short headline with highlighted words, the main button, the phone button and three round photos.
 *
 * Content: {title: [{text, highlight?, break?}], primary, photos: [photo, photo, photo]}
 * Astro counterpart: src/components/sections/PhotoCta.astro
 *
 * Styling: the blocks carry the classes of PhotoCta.astro. Highlighted words are `em` (`wpbun-volt-highlight`
 * gives them the look of the Astro `em`'s classes, so a word the customer sets in italics is highlighted too). The
 * three round photos are placed by `wpbun-volt-spot-1` to `-3`, where Astro writes inline left, top and width.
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

$title = '';
foreach ( $h->items( 'title' ) as $part ) {
	$word   = $h->esc( $part['text'] ?? '' );
	$title .= ( empty( $part['highlight'] ) ? $word : '<em>' . $word . '</em>' ) . ( empty( $part['break'] ) ? ' ' : '<br>' );
}
// A title sent as one plain text works too.
if ( '' === $title ) {
	$title = $h->esc( $h->str( 'title' ) );
}

$photos = array();
foreach ( array_slice( $h->items( 'photos' ), 0, 3 ) as $index => $photo ) {
	$photo['decorative'] = true;
	$photos[]            = $h->image( $photo, 'cta-spot wpbun-volt-spot-' . ( $index + 1 ) . ' rounded-pill object-cover' );
}

return $h->section(
	'bleed relative mt-[var(--space-5)] bg-brand text-surface',
	'Call to action',
	array(
		$h->group(
			'relative z-10 px-6 pb-2 pt-10 md:max-w-[46%] md:px-10 md:py-16 lg:px-[clamp(40px,6.2vw,90px)] lg:py-[clamp(72px,8vw,116px)]',
			array(
				$h->heading_html( trim( $title ), 2, 'h-section wpbun-volt-highlight', 'title' ),
				$h->group(
					'mt-[var(--space-4)] flex flex-wrap items-center gap-2',
					array(
						$h->buttons( array( $h->cta( 'primary', 'btn' ) ) ),
						$phone,
					)
				),
			)
		),
		$h->group( 'relative mt-[var(--space-4)] h-48 md:absolute md:inset-y-0 md:right-0 md:mt-0 md:h-auto md:w-[58%]', $photos ),
	)
);
