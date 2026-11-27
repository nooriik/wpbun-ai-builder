<?php
/**
 * Base: the top of a page WordPress fills in (blog, archive, search, a list of entries): the soft panel of the
 * page-header section, with the address's own title as the page's h1. Not a pattern: it returns a function.
 *
 *   $top = include dirname( __DIR__ ) . '/parts/page-top.php';
 *   $top( $h, array( $eyebrow, $title, $more... ) )   every item is block markup
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

return static function ( WPBun_AI_Builder_Pattern $h, array $children ): string {
	return $h->group(
		'bleed mt-[var(--space-2)] wpbun-base-top text-ink',
		array(
			$h->group( 'wrap py-[clamp(56px,8vw,112px)]', $children ),
		)
	);
};
