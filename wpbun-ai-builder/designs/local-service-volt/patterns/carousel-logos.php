<?php
/**
 * Volt: the names of customers, partners or brands in one row that slides when they do not all fit.
 *
 * Content: {title?, logos: [{name, mark?}], autoplay?: false}
 * Astro counterpart: src/components/sections/LogoRow.astro, here as a slider for a longer list.
 *
 * Styling: the lettering and the small marks of logo-row (`wpbun-volt-mark`), each name in a soft pill. The row
 * is a plain group (`wpbun-carousel-track`); the plugin's view.js adds the buttons and the arrow keys.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$styles = array( 'font-bold tracking-tight', 'font-medium italic', 'font-semibold lowercase tracking-wide', 'font-extrabold tracking-tighter', 'font-medium tracking-tight', 'font-bold lowercase', 'font-medium text-[13px] tracking-[0.28em]' );
$marks  = array( 'bars', 'ring', 'spark', 'leaf', 'grid', 'wave', 'peak' );
$names  = array();
foreach ( $h->items( 'logos' ) as $index => $logo ) {
	$name    = isset( $logo['name'] ) && is_scalar( $logo['name'] ) ? (string) $logo['name'] : '';
	$mark    = isset( $logo['mark'] ) && in_array( $logo['mark'], $marks, true ) ? $logo['mark'] : $marks[ $index % 7 ];
	$names[] = '' === $name ? '' : $h->group(
		'flex h-20 items-center justify-center rounded-xl bg-soft px-[var(--space-4)]',
		array(
			$h->text( $name, 'wpbun-volt-mark wpbun-volt-mark-' . $mark . ' flex items-center gap-2 whitespace-nowrap text-ink/75 text-xl ' . $styles[ $index % 7 ], 'logos.' . $index . '.name' ),
		)
	);
}

return $h->section(
	'wrap pb-[var(--space-5)] pt-[var(--space-5)]',
	'Logo slider',
	array(
		$h->text( $h->str( 'title' ), 'text-center text-lg font-medium tracking-tight lg:text-xl', 'title' ),
		$h->group(
			'wpbun-carousel mt-[var(--space-4)]' . ( true === $h->get( 'autoplay', false ) ? ' wpbun-carousel-auto' : '' ),
			array(
				$h->group( 'wpbun-carousel-track gap-3 wpbun-volt-slides-logo', $names ),
			)
		),
	)
);
