<?php
/**
 * Base: the closing call to action on a rounded card of colour: a small label, a heading, a sentence and two
 * buttons, centred. The last section of a page that opens with the card hero.
 *
 * Content: {eyebrow?, title, text?, primary: {label, href}, secondary?: {label, href}}
 *
 * Styling: `wpbun-base-glow`, the look's gradient with its own ink (a site without a look: the brand colour).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

return $h->section(
	'bleed mb-[var(--space-2)] wpbun-base-glow',
	'Closing call to action on a card of colour',
	array(
		$h->group(
			'wrap flex flex-col items-center py-[clamp(64px,9vw,128px)] text-center',
			array(
				$h->text( $h->str( 'eyebrow' ), 'wpbun-base-tag', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 2, 'h-display mt-[var(--space-3)] max-w-[820px]', 'title' ),
				$h->text( $h->str( 'text' ), 'prose-glow mt-[var(--space-3)] max-w-[520px] text-lg leading-relaxed', 'text' ),
				$h->buttons(
					array(
						$h->cta( 'primary', 'btn btn-main' ),
						$h->cta( 'secondary', 'btn btn-second' ),
					),
					'mt-[var(--space-4)] flex flex-wrap justify-center gap-3'
				),
			)
		),
	)
);
