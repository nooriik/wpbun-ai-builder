<?php
/**
 * Base: the top of the home page, a large headline and one or two sentences on the left, a picture and the business's quick facts in a card on the right.
 *
 * Content: {eyebrow?, title, text?, primary?: {label, href}, secondary?: {label, href}, card?, photo?: {src, alt}}
 * `card` is the small heading of the card ("Visit us", "Get in touch"). The rows of the card are the owner's own
 * details (phone, opening hours, address or areas), read from the site facts, never written by a model; without
 * any, and without a picture, the headline takes the whole width.
 * `photo` (parts/picture.php) sits above the card: a photo, or, with `art` (1 to 3) beside or instead of it, the
 * panel in the site's colours where there is no photo.
 *
 * Styling: a 7/5 grid from 1024px. The card is white with a hairline and the brand colour on its top edge; the
 * picture is cropped to 4:3 with rounded corners (5:4 when it stands alone).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$rows    = include dirname( __DIR__ ) . '/parts/fact-rows.php';
$picture = include dirname( __DIR__ ) . '/parts/picture.php';
$facts   = $rows( $h, array( 'phone', 'hours', 'address', 'area', 'email' ) );
$facts   = array_slice( $facts, 0, 3 );
$photo   = $picture( $h, $h->get( 'photo' ), array() === $facts ? 'aspect-[5/4] rounded-xl' : 'aspect-[4/3] rounded-xl' );
$alone   = array() === $facts && '' === $photo;

$words = $h->group(
	$alone ? 'max-w-[900px]' : 'lg:col-span-7',
	array(
		$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
		$h->heading( $h->str( 'title' ), 1, 'h-display mt-[var(--space-3)]', 'title' ),
		$h->text( $h->str( 'text' ), 'mt-[var(--space-4)] max-w-[600px] text-lg leading-relaxed text-muted lg:text-xl', 'text' ),
		$h->buttons(
			array(
				$h->cta( 'primary', 'btn' ),
				$h->cta( 'secondary', 'btn btn-ghost' ),
			),
			'mt-[var(--space-5)] flex flex-wrap gap-3'
		),
	)
);
$card  = array() === $facts ? '' : $h->group(
	'card border-t-4 border-t-brand p-[var(--space-4)] lg:p-[var(--space-5)]' . ( '' === $photo ? '' : ' mt-[var(--space-3)]' ),
	array(
		$h->heading( $h->str( 'card' ), 2, 'text-xl', 'card' ),
		$h->group( 'wpbun-base-facts mt-[var(--space-2)] text-[0.9375rem] leading-relaxed', $facts ),
	)
);

return $h->section(
	'wrap pb-[clamp(56px,8vw,112px)] pt-[clamp(48px,7vw,104px)]',
	'Hero with quick facts',
	array(
		$h->group(
			'grid gap-[var(--space-5)] lg:grid-cols-12 lg:gap-[var(--space-6)] ' . ( '' === $photo ? 'items-end' : 'items-center' ),
			array(
				$words,
				$alone ? '' : $h->group( 'lg:col-span-5', array( $photo, $card ) ),
			)
		),
	)
);
