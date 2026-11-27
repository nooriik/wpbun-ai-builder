<?php
/**
 * Base: where to find the business and when it is open, on a soft band: a heading and a sentence beside the address, the hours and the phone number.
 *
 * Content: {eyebrow?, title, text?, map?, primary?: {label, href}}
 * The rows come from the site facts (address, hours, phone, areas); the plan only uses this section when the
 * owner gave an address or opening hours. `map` is the words of the map link under the address.
 *
 * Styling: a rounded panel in the soft tint of the brand colour, the rows in three columns from 1024px.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$rows  = include dirname( __DIR__ ) . '/parts/fact-rows.php';
$facts = $rows( $h, array( 'address', 'hours', 'phone', 'area' ), $h->str( 'map' ) );
$facts = array_slice( $facts, 0, 3 );

return $h->section(
	'bleed bg-brand-soft',
	'Visit us',
	array(
		$h->group(
			'wrap py-[clamp(56px,8vw,104px)]',
			array(
				$h->group(
					'grid gap-[var(--space-4)] lg:grid-cols-12 lg:items-end',
					array(
						$h->group(
							'lg:col-span-7',
							array(
								$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
								$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-3)]', 'title' ),
							)
						),
						$h->group(
							'lg:col-span-5',
							array(
								$h->text( $h->str( 'text' ), 'prose-muted text-lg', 'text' ),
								// Without a sentence, the button closes the heading's row on the right instead of floating mid-row.
								$h->buttons( array( $h->cta( 'primary', 'btn' ) ), '' === $h->str( 'text' ) ? 'flex lg:justify-end' : 'mt-[var(--space-4)] flex' ),
							)
						),
					)
				),
				array() === $facts ? '' : $h->group( 'mt-[var(--space-5)] grid gap-x-[var(--space-4)] border-t border-ink/15 pt-[var(--space-2)] leading-relaxed md:grid-cols-3', $facts ),
			)
		),
	)
);
