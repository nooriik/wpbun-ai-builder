<?php
/**
 * Base: one large sentence that says what the business stands for, with an optional line under it. A pause between two busier sections.
 *
 * Content: {eyebrow?, text, note?}
 *
 * Styling: the sentence in the heading font at section size, up to 1000px wide, on the page colour.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

return $h->section(
	'wrap section',
	'Big statement',
	array(
		$h->group(
			'max-w-[1000px]',
			array(
				$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
				$h->heading( $h->str( 'text' ), 2, 'h-section mt-[var(--space-3)] leading-[1.15]', 'text' ),
				$h->text( $h->str( 'note' ), 'prose-muted mt-[var(--space-4)] max-w-[620px] text-lg', 'note' ),
			)
		),
	)
);
