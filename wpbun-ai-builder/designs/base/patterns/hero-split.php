<?php
/**
 * Base: a headline, a sentence and buttons beside a large photo. For a home page when the owner has a good photo of the place or the work.
 *
 * Content: {eyebrow?, title, text?, points?: [text], primary?: {label, href}, secondary?: {label, href}, photo: {src, alt}}
 *
 * Styling: two halves from 1024px; the photo is cropped to a tall rectangle with rounded corners. Without a photo,
 * `art` draws the panel in the site's colours in its place (parts/picture.php).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$picture = include dirname( __DIR__ ) . '/parts/picture.php';
$points  = array();
foreach ( $h->strings( 'points' ) as $point ) {
	$points[] = $h->esc( $point );
}

return $h->section(
	'wrap py-[clamp(48px,7vw,104px)]',
	'Hero with photo',
	array(
		$h->group(
			'grid items-center gap-[var(--space-5)] lg:grid-cols-2 lg:gap-[var(--space-6)]',
			array(
				$h->group(
					'',
					array(
						$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 1, 'h-display mt-[var(--space-3)]', 'title' ),
						$h->text( $h->str( 'text' ), 'mt-[var(--space-4)] max-w-[560px] text-lg leading-relaxed text-muted', 'text' ),
						$h->bullets( $points, 'wpbun-base-ticks mt-[var(--space-4)] space-y-2' ),
						$h->buttons(
							array(
								$h->cta( 'primary', 'btn' ),
								$h->cta( 'secondary', 'btn btn-ghost' ),
							),
							'mt-[var(--space-5)] flex flex-wrap gap-3'
						),
					)
				),
				$picture( $h, $h->get( 'photo' ), 'aspect-[4/5] rounded-xl max-lg:aspect-[4/3]' ),
			)
		),
	)
);
