<?php
/**
 * Base: the list of every page of the site, grouped: the main pages, the services, the areas by region. For the Sitemap page.
 *
 * Content: {text?}
 * The list itself is not stored: the plugin draws it from the pages that are live each time the page is shown
 * (inside the group with the class `wpbun-sitemap-auto`), so a page added or removed later is never missing or
 * left behind. Without the plugin the sentence stands alone.
 *
 * Styling: the groups in columns of 260px or more (`wpbun-sitemap`); a group's name as a small heading, its pages
 * under it, the pages of a page (the towns of a region) a step in and smaller.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

return $h->section(
	'wrap section',
	'Sitemap',
	array(
		$h->group(
			'wpbun-sitemap-auto',
			array(
				$h->text( '' !== $h->str( 'text' ) ? $h->str( 'text' ) : 'Every page of this website.', 'prose-muted max-w-[640px] text-lg', 'text' ),
			)
		),
	)
);
