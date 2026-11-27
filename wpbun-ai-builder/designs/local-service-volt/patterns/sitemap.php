<?php
/**
 * Volt: the list of every page of the site, grouped: the main pages, the services, the areas by region. For the Sitemap page.
 *
 * Content: {text?}
 * The list itself is not stored: the plugin draws it from the pages that are live each time the page is shown
 * (inside the group with the class `wpbun-sitemap-auto`, WPBun_AI_Builder_Seo_Sitemap_Page), so a page added or
 * removed later is never missing or left behind. Without the plugin the sentence stands alone.
 * Astro counterpart: none. A section of the library (round 10).
 *
 * Styling: Volt's own. Each group is a white card with the design's corners; its name is the small accent line of
 * the footer's headings over a rule, its pages under it; the pages of a page (the towns of a region) stand a step
 * in behind a thin accent line. The areas group takes the whole row, its regions side by side.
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
				$h->text( '' !== $h->str( 'text' ) ? $h->str( 'text' ) : 'Every page of this website.', 'max-w-[640px] text-lg leading-relaxed text-muted', 'text' ),
			)
		),
	)
);
