<?php
/**
 * Base: the footer of every page, the name and what the business does, the pages, the contact details and the legal links. Written into the theme's footer part.
 *
 * Content: none; it reads the site facts (linkGroups or links, legal, phone, email, address, hours, serviceArea, social, labels).
 *
 * Styling: a dark band (`bg-night`) the width of the page. Three columns from 1024px, one under the other on a
 * phone. A detail the owner did not give is left out, and so is a column with nothing in it. The pages under a
 * link (the towns of a region) are a list inside its list item, a step in and lighter (`wpbun-base-sublinks`).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

// The column headings are site facts (`labels.*`), so a site in another language gets its own words.
$label = static function ( string $key, string $fallback ) use ( $h ): string {
	$own = $h->site( 'labels.' . $key );

	return is_string( $own ) && '' !== trim( $own ) ? $own : $fallback;
};
$heading = 'text-xs font-semibold uppercase tracking-[0.12em] text-surface/60';

$links = array();
foreach ( is_array( $h->site( 'links' ) ) ? $h->site( 'links' ) : array() as $item ) {
	if ( is_array( $item ) && isset( $item['label'], $item['href'] ) && is_scalar( $item['label'] ) ) {
		$links[] = $h->link( (string) $item['label'], $item['href'] );
	}
}
$legal = array();
foreach ( is_array( $h->site( 'legal' ) ) ? $h->site( 'legal' ) : array() as $item ) {
	if ( is_array( $item ) && isset( $item['label'], $item['href'] ) && is_scalar( $item['label'] ) ) {
		$legal[] = $h->link( (string) $item['label'], $item['href'] );
	}
}
$social = array();
foreach ( is_array( $h->site( 'social' ) ) ? array_values( array_filter( $h->site( 'social' ), 'is_string' ) ) : array() as $profile ) {
	if ( 1 === preg_match( '~^https://(?:www\.)?([^/?#]+)~i', $profile, $found ) ) {
		$network  = class_exists( 'WPBun_AI_Builder_Admin_Brief' ) ? WPBun_AI_Builder_Admin_Brief::find( 'networks', 'key', WPBun_AI_Builder_Admin_Brief::detect_network( $profile ) ) : null;
		$social[] = $h->link( is_array( $network ) && is_string( $network['label'] ?? null ) ? $network['label'] : strtolower( $found[1] ), $profile );
	}
}

$email   = (string) $h->site( 'email' );
$area    = is_array( $h->site( 'serviceArea' ) ) ? implode( ', ', array_filter( $h->site( 'serviceArea' ), 'is_string' ) ) : '';
$contact = array();
if ( '' !== (string) $h->site( 'address' ) ) {
	$contact[] = $h->html( '<strong>' . $h->esc( $label( 'address', 'Address' ) ) . '</strong>' . $h->esc( $h->site( 'address' ) ) );
}
if ( '' !== $h->tel() ) {
	$contact[] = $h->html( '<strong>' . $h->esc( $label( 'phone', 'Phone' ) ) . '</strong>' . $h->link( (string) $h->site( 'phone' ), $h->tel() ) );
}
if ( '' !== $email ) {
	$contact[] = $h->html( '<strong>' . $h->esc( $label( 'email', 'Email' ) ) . '</strong>' . $h->link( $email, 'mailto:' . $email ), 'break-all' );
}
if ( '' !== (string) $h->site( 'hours' ) ) {
	$contact[] = $h->html( '<strong>' . $h->esc( $label( 'hours', 'Hours' ) ) . '</strong>' . $h->esc( $h->site( 'hours' ) ) );
}
// The regions the business serves are the footer's own group of links when the site has area pages: the same
// names are not listed a second time under Contact.
$area_group = false;
foreach ( is_array( $h->site( 'linkGroups' ) ) ? $h->site( 'linkGroups' ) : array() as $group ) {
	$area_group = $area_group || ( is_array( $group ) && true === ( $group['areas'] ?? false ) && ! empty( $group['links'] ) );
}
if ( '' !== $area && ! $area_group ) {
	$contact[] = $h->html( '<strong>' . $h->esc( $label( 'serviceArea', 'Areas we serve' ) ) . '</strong>' . $h->esc( $area ) );
}

// The footer carries the sitemap: the live pages as link groups (the site fact `linkGroups`, made by the plugin
// when the footer is written: the main pages, the services, the areas, and a link to the Sitemap page). Each group
// is a column. A site without the fact keeps the one list of `links`.
$groups = array();
foreach ( is_array( $h->site( 'linkGroups' ) ) ? $h->site( 'linkGroups' ) : array() as $group ) {
	$items = array();
	foreach ( is_array( $group ) && is_array( $group['links'] ?? null ) ? $group['links'] : array() as $item ) {
		if ( ! is_array( $item ) || ! isset( $item['label'], $item['href'] ) || ! is_scalar( $item['label'] ) ) {
			continue;
		}
		$inside = array();
		foreach ( is_array( $item['children'] ?? null ) ? $item['children'] : array() as $inner ) {
			if ( is_array( $inner ) && isset( $inner['label'], $inner['href'] ) && is_scalar( $inner['label'] ) ) {
				$inside[] = $h->link( (string) $inner['label'], $inner['href'] );
			}
		}
		// The pages under a page stay under it: a list inside the list item.
		$items[] = $h->link( (string) $item['label'], $item['href'] ) . ( array() === $inside ? '' : $h->bullets( $inside, 'wpbun-base-sublinks' ) );
	}
	if ( array() !== $items && is_scalar( $group['title'] ?? null ) ) {
		$groups[] = array( (string) $group['title'], $items );
	}
}
// The first group is the main pages: its heading is the site's own word for them.
if ( array() !== $groups ) {
	$groups[0][0] = $label( 'links', $groups[0][0] );
}
$many = count( $groups ) > 1;

$about   = is_string( $h->site( 'about' ) ) ? trim( $h->site( 'about' ) ) : '';
$columns = array(
	$h->group(
		$many ? 'lg:col-span-3 lg:pr-[var(--space-4)]' : 'lg:col-span-5 lg:pr-[var(--space-6)]',
		array(
			$h->group(
				'wpbun-base-brand inline-flex items-center gap-3 text-surface',
				array(
					$h->site_block( 'site-logo', array( 'width' => 36 ) ),
					$h->site_block( 'site-title', array( 'level' => 0, 'className' => 'text-lg font-semibold leading-tight tracking-tight' ) ),
				)
			),
			$h->site_block( 'site-tagline', array( 'className' => 'mt-[var(--space-3)] max-w-[380px] leading-relaxed text-surface/75' ) ),
			'' === $about ? '' : $h->text( $about, 'mt-[var(--space-3)] max-w-[380px] text-sm leading-relaxed text-surface/60' ),
			array() === $social ? '' : $h->html( implode( '<span aria-hidden="true"> · </span>', $social ), 'wpbun-base-links mt-[var(--space-4)] flex flex-wrap gap-x-2 gap-y-1 text-sm text-surface/80' ),
		)
	),
);
foreach ( $groups as $group ) {
	$columns[] = $h->group(
		$many ? ( count( $groups ) > 2 ? 'lg:col-span-2' : 'lg:col-span-3' ) : 'lg:col-span-3',
		array(
			$h->heading( $group[0], 2, $heading ),
			$h->bullets( $group[1], 'wpbun-base-links mt-[var(--space-3)] space-y-2.5 text-surface/85' ),
		)
	);
}
if ( array() === $groups && array() !== $links ) {
	$columns[] = $h->group(
		'lg:col-span-3',
		array(
			$h->heading( $label( 'links', 'Pages' ), 2, $heading ),
			$h->bullets( $links, 'wpbun-base-links mt-[var(--space-3)] space-y-2.5 text-surface/85' ),
		)
	);
}
if ( array() !== $contact ) {
	$columns[] = $h->group(
		$many ? 'lg:col-span-3' : 'lg:col-span-4',
		array(
			$h->heading( $label( 'contact', 'Contact' ), 2, $heading ),
			$h->group( 'wpbun-base-terms wpbun-base-links mt-[var(--space-3)] space-y-[var(--space-3)] text-surface/85', $contact ),
		)
	);
}

// A site started from a design whose footer is centred (the look's `footer`, passed as the site fact `footerStyle`):
// the name in the middle, the links in columns, and a block of the look's colours under them.
if ( 'centred' === $h->site( 'footerStyle' ) ) {
	$small = 'text-xs font-semibold uppercase tracking-[0.1em] text-ink';
	$cols  = array();
	foreach ( $groups as $group ) {
		$cols[] = $h->group(
			'',
			array(
				$h->heading( $group[0], 2, $small ),
				$h->bullets( $group[1], 'wpbun-base-links mt-[var(--space-3)] space-y-2.5 text-muted' ),
			)
		);
	}
	if ( array() === $groups && array() !== $links ) {
		$cols[] = $h->group(
			'',
			array(
				$h->heading( $label( 'links', 'Pages' ), 2, $small ),
				$h->bullets( $links, 'wpbun-base-links mt-[var(--space-3)] space-y-2.5 text-muted' ),
			)
		);
	}
	if ( array() !== $contact ) {
		$cols[] = $h->group(
			'',
			array(
				$h->heading( $label( 'contact', 'Contact' ), 2, $small ),
				$h->group( 'wpbun-base-terms wpbun-base-links mt-[var(--space-3)] space-y-[var(--space-3)] text-muted', $contact ),
			)
		);
	}
	if ( array() !== $social ) {
		$cols[] = $h->group(
			'',
			array(
				$h->heading( $label( 'social', 'Follow' ), 2, $small ),
				$h->bullets( $social, 'wpbun-base-links mt-[var(--space-3)] space-y-2.5 text-muted' ),
			)
		);
	}
	if ( array() !== $legal ) {
		$cols[] = $h->group(
			'',
			array(
				$h->heading( $label( 'legal', 'Legal' ), 2, $small ),
				$h->bullets( $legal, 'wpbun-base-links mt-[var(--space-3)] space-y-2.5 text-muted' ),
			)
		);
	}
	$grid = array( 1 => 'max-w-[320px]', 2 => 'sm:grid-cols-2 max-w-[640px]', 3 => 'sm:grid-cols-3 max-w-[960px]' )[ count( $cols ) ] ?? 'sm:grid-cols-2 lg:grid-cols-4';

	return $h->group(
		'wpbun-section wpbun-base-footer-centred bg-cream text-ink',
		array(
			$h->group(
				'wrap pb-[var(--space-3)] pt-[var(--space-6)]',
				array(
					$h->group(
						'flex flex-col items-center text-center',
						array(
							$h->group(
								'wpbun-base-brand flex flex-col items-center gap-3 text-ink',
								array(
									$h->site_block( 'site-logo', array( 'width' => 56 ) ),
									$h->site_block( 'site-title', array( 'level' => 0, 'className' => 'text-3xl font-semibold leading-tight tracking-tight' ) ),
								)
							),
							$h->site_block( 'site-tagline', array( 'className' => 'mt-[var(--space-2)] max-w-[320px] leading-relaxed text-muted' ) ),
						)
					),
					array() === $cols ? '' : $h->group( 'mx-auto mt-[var(--space-5)] grid gap-[var(--space-4)] text-[0.9375rem] ' . $grid, $cols ),
					$h->group( 'wpbun-base-footer-block mt-[var(--space-5)]', array() ),
					$h->group(
						'mt-[var(--space-3)] flex flex-col gap-[var(--space-2)] text-xs text-muted sm:flex-row sm:items-center sm:justify-between',
						array(
							$h->bound( '©', 'wpbun-ai-builder/copyright', 'leading-relaxed' ),
							'' === $about ? '' : $h->text( $about, 'leading-relaxed sm:max-w-[50%] sm:text-right' ),
						)
					),
				)
			),
		)
	);
}

return $h->group(
	'wpbun-section wpbun-base-footer bg-night text-surface',
	array(
		$h->group(
			'wrap pb-[var(--space-4)] pt-[var(--space-6)]',
			array(
				$h->group( 'grid gap-[var(--space-5)] text-[0.9375rem] lg:grid-cols-12 lg:gap-[var(--space-4)]', $columns ),
				$h->group(
					'mt-[var(--space-6)] flex flex-col gap-[var(--space-2)] border-t border-surface/15 pt-[var(--space-4)] text-xs text-surface/60 sm:flex-row sm:items-center sm:justify-between',
					array(
						$h->bound( '©', 'wpbun-ai-builder/copyright', 'leading-relaxed' ),
						array() === $legal ? '' : $h->html( implode( '<span aria-hidden="true"> · </span>', $legal ), 'wpbun-base-links flex flex-wrap gap-x-2 leading-relaxed' ),
					)
				),
			)
		),
	)
);
