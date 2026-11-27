<?php
/**
 * Base: the closing call to action, a short heading, one sentence and a button on a panel in the brand colour.
 *
 * Content: {title, text?, primary: {label, href}, secondary?: {label, href}}
 *
 * Styling: a rounded panel (`bleed`) in the brand colour (`wpbun-base-band`: the look's gradient on a site that
 * follows a screenshot); heading and buttons side by side from 1024px.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

return $h->section(
	'bleed mb-[var(--space-2)] wpbun-base-band',
	'Call to action',
	array(
		$h->group(
			'wrap grid gap-[var(--space-4)] py-[clamp(56px,8vw,112px)] lg:grid-cols-12 lg:items-end',
			array(
				$h->group(
					'lg:col-span-8',
					array(
						$h->heading( $h->str( 'title' ), 2, 'h-section max-w-[760px]', 'title' ),
						$h->text( $h->str( 'text' ), 'wpbun-base-band-text mt-[var(--space-3)] max-w-[560px] text-lg leading-relaxed', 'text' ),
					)
				),
				$h->buttons(
					array(
						$h->cta( 'primary', 'btn btn-main' ),
						$h->cta( 'secondary', 'btn btn-second' ),
					),
					'flex flex-wrap gap-3 lg:col-span-4 lg:justify-end'
				),
			)
		),
	)
);
