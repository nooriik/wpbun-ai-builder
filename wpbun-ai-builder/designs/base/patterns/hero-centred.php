<?php
/**
 * Base: the top of the home page on a panel in the brand colour: headline, a sentence and one or two buttons, centred; with a picture, the words on the left and the picture on the right.
 *
 * Content: {eyebrow?, title, text?, primary?: {label, href}, secondary?: {label, href}, photo?: {src, alt}}
 * `photo` may carry `art` (1 to 3) beside or instead of a photo: the panel drawn when there is no photo.
 *
 * Styling: a rounded panel in the brand colour with light text. `photo` (parts/picture.php) makes it two halves
 * from 1024px, the picture cropped to 4:5 (4:3 under the words on a phone).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$picture = include dirname( __DIR__ ) . '/parts/picture.php';
$photo   = $picture( $h, $h->get( 'photo' ), 'wpbun-base-art-light aspect-[4/5] rounded-xl max-lg:aspect-[4/3]' );
$split   = '' !== $photo;

$words = array(
	$h->text( $h->str( 'eyebrow' ), 'eyebrow text-surface/85', 'eyebrow' ),
	$h->heading( $h->str( 'title' ), 1, 'h-display mt-[var(--space-3)] max-w-[920px]', 'title' ),
	$h->text( $h->str( 'text' ), 'mt-[var(--space-4)] max-w-[620px] text-lg leading-relaxed text-surface/85 lg:text-xl', 'text' ),
	$h->buttons(
		array(
			$h->cta( 'primary', 'btn btn-light' ),
			$h->cta( 'secondary', 'btn btn-ghost' ),
		),
		'mt-[var(--space-5)] flex flex-wrap gap-3' . ( $split ? '' : ' justify-center' )
	),
);

return $h->section(
	'bleed mt-[var(--space-2)] bg-brand text-surface',
	'Centred hero',
	array(
		$split
			? $h->group(
				'wrap grid items-center gap-[var(--space-5)] py-[clamp(48px,7vw,96px)] lg:grid-cols-2 lg:gap-[var(--space-6)]',
				array(
					$h->group( '', $words ),
					$photo,
				)
			)
			: $h->group( 'wrap flex flex-col items-center py-[clamp(72px,11vw,160px)] text-center', $words ),
	)
);
