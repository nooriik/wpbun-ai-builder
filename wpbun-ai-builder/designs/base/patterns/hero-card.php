<?php
/**
 * Base: the top of a home page as one rounded card of colour, everything centred: a small label, a large headline,
 * a sentence, two buttons and up to three short points.
 *
 * Content: {eyebrow?, title, text?, primary?: {label, href}, secondary?: {label, href}, chips?: [string]}
 *
 * Styling: `wpbun-base-glow` is the look's gradient with its own ink (a site without a look: the brand colour).
 * The points are a list with a tick before each (`wpbun-base-chips`).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$chips = array();
foreach ( array_slice( $h->strings( 'chips' ), 0, 3 ) as $chip ) {
	$chips[] = $h->esc( $chip );
}

return $h->section(
	'bleed mt-[var(--space-2)] wpbun-base-glow',
	'Hero on a card of colour',
	array(
		$h->group(
			'wrap flex flex-col items-center py-[clamp(64px,9vw,136px)] text-center',
			array(
				$h->text( $h->str( 'eyebrow' ), 'wpbun-base-tag', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 1, 'h-display mt-[var(--space-3)] max-w-[900px]', 'title' ),
				$h->text( $h->str( 'text' ), 'prose-glow mt-[var(--space-3)] max-w-[560px] text-lg leading-relaxed', 'text' ),
				$h->buttons(
					array(
						$h->cta( 'primary', 'btn btn-main' ),
						$h->cta( 'secondary', 'btn btn-second' ),
					),
					'mt-[var(--space-4)] flex flex-wrap justify-center gap-3'
				),
				$h->bullets( $chips, 'wpbun-base-chips mt-[var(--space-5)]' ),
			)
		),
	)
);
