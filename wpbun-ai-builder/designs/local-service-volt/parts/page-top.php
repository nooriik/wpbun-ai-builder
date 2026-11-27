<?php
/**
 * Volt: the top of a page WordPress fills in (blog, archive, search, a list of entries): the rounded blue block of
 * the page-header section, with the address's own title as the page's h1. Not a pattern: it returns a function.
 *
 *   $top = include dirname( __DIR__ ) . '/parts/page-top.php';
 *   $top( $h, array( $eyebrow, $title, $more... ) )   every item is block markup
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

return static function ( WPBun_AI_Builder_Pattern $h, array $children ): string {
	return $h->group(
		'wpbun-volt-reviews bleed relative mt-[var(--space-2)] bg-brand-dark text-surface',
		array(
			$h->group( 'relative px-5 py-[var(--space-5)] lg:px-14 lg:py-[var(--space-6)]', $children ),
		)
	);
};
