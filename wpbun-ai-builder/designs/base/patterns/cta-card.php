<?php
/**
 * Base: a large card in the middle of a page that asks for one thing: a small label, a heading, a sentence and
 * two buttons, centred.
 *
 * Content: {eyebrow?, title, text?, primary: {label, href}, secondary?: {label, href}}
 *
 * Styling: the look's colours made soft (`wpbun-base-glow-soft`), with the site's own buttons.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

return $h->section(
	'bleed wpbun-base-glow wpbun-base-glow-soft',
	'Call to action on a card',
	array(
		$h->group(
			'wrap flex flex-col items-center py-[clamp(56px,8vw,120px)] text-center',
			array(
				$h->text( $h->str( 'eyebrow' ), 'wpbun-base-tag', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-3)] max-w-[720px]', 'title' ),
				$h->text( $h->str( 'text' ), 'prose-glow mt-[var(--space-3)] max-w-[520px] text-lg leading-relaxed', 'text' ),
				$h->buttons(
					array(
						$h->cta( 'primary', 'btn' ),
						$h->cta( 'secondary', 'btn btn-second' ),
					),
					'mt-[var(--space-4)] flex flex-wrap justify-center gap-3'
				),
			)
		),
	)
);
