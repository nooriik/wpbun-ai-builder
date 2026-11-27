<?php
/**
 * Volt: the footer of every page, four columns (links, service area, contact, certification) and the small print. Written into the theme's footer part.
 *
 * Content: none; it reads the site facts (links, serviceArea, address, phone, email, hours, credentials, legal)
 * Astro counterpart: src/components/sections/Footer.astro
 *
 * Styling: the blocks carry the classes of Footer.astro. A term and its value (`dt`, `dd` in Astro) are one
 * paragraph that starts with a `strong` (`wpbun-volt-terms`); a certification's icon is drawn (`wpbun-volt-cred-…`).
 * The copyright line is a paragraph bound to `wpbun-ai-builder/copyright`, so WordPress writes the current year and
 * the site's name when the page is shown. What is stored is the sign alone, so the stored footer does not change
 * with the year or the name (it would count as a new footer on every apply). The grid has as many columns as
 * there are (four with a certification, three without, as few as two), the contact column two parts of the row
 * (round 8), so no part of the row stands empty. The last line is the logo, the copyright and the legal pages on
 * one line (separated by a dot), and the round buttons; the Ask AI row sits above it, with the columns.
 * The round buttons (Footer.astro's `social`: the design's "Email us" and "Message us", then the owner's profiles)
 * are button blocks whose icon is drawn (`wpbun-volt-round-…`); "Email us" is left out without the site's own email
 * address. The Ask AI row is a paragraph of links that open an assistant with a question about the business; its
 * icons are drawn from the address of each link. Every icon is a file in assets/icons. The column headings are 12px
 * (Astro: 11px), the smallest size the design uses for words a visitor reads.
 *
 * Round 10 (1.0.5): once the site has a Sitemap page or area pages, the footer carries the sitemap. The plugin's
 * link groups (the site fact `linkGroups`, from WPBun_AI_Builder_Site_Map: the main pages with the Sitemap link,
 * the services, the areas) stand in a row of their own above the columns (`wpbun-volt-footmap`), each under its
 * heading; the towns of a region are a list inside its list item, a step in behind a thin accent line
 * (`wpbun-volt-sublinks`). The "Helpful Links" column is then left out (its links are the first group), and so is
 * the "Service Area" column when the areas have a group, so no place is named twice. A site with neither keeps the
 * footer it had.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$heading = 'text-xs font-semibold uppercase tracking-[0.12em] text-accent';
$column  = 'lg:border-l lg:border-surface/10 lg:pl-[var(--space-5)]';

$links = array();
foreach ( is_array( $h->site( 'links' ) ) ? $h->site( 'links' ) : array() as $item ) {
	if ( is_array( $item ) && isset( $item['label'], $item['href'] ) && is_scalar( $item['label'] ) ) {
		$links[] = $h->link( (string) $item['label'], $item['href'] );
	}
}

// The plugin's link groups, drawn only when they hold a sitemap: a link to the Sitemap page, or the areas.
$groups     = array();
$area_group = false;
$has_map    = false;
foreach ( is_array( $h->site( 'linkGroups' ) ) ? $h->site( 'linkGroups' ) : array() as $group ) {
	$items = array();
	foreach ( is_array( $group ) && is_array( $group['links'] ?? null ) ? $group['links'] : array() as $item ) {
		if ( ! is_array( $item ) || ! isset( $item['label'], $item['href'] ) || ! is_scalar( $item['label'] ) || ! is_string( $item['href'] ) ) {
			continue;
		}
		$inside = array();
		foreach ( is_array( $item['children'] ?? null ) ? $item['children'] : array() as $inner ) {
			if ( is_array( $inner ) && isset( $inner['label'], $inner['href'] ) && is_scalar( $inner['label'] ) ) {
				$inside[] = $h->link( (string) $inner['label'], $inner['href'] );
			}
		}
		$has_map = $has_map || 1 === preg_match( '#/sitemap/?$#', $item['href'] );
		$items[] = $h->link( (string) $item['label'], $item['href'] ) . ( array() === $inside ? '' : $h->bullets( $inside, 'wpbun-volt-sublinks' ) );
	}
	if ( array() !== $items && is_scalar( $group['title'] ?? null ) ) {
		$areas      = true === ( $group['areas'] ?? false );
		$area_group = $area_group || $areas;
		$groups[]   = array( (string) $group['title'], $items, $areas );
	}
}
$grouped = count( $groups ) > 1 && ( $area_group || $has_map );

$area = is_array( $h->site( 'serviceArea' ) ) ? implode( ', ', array_filter( $h->site( 'serviceArea' ), 'is_string' ) ) : '';

$email   = (string) $h->site( 'email' );
$contact = array();
if ( '' !== (string) $h->site( 'address' ) ) {
	$contact[] = $h->html( '<strong>Address</strong>' . $h->esc( $h->site( 'address' ) ), 'max-w-[220px]' );
}
if ( '' !== $h->tel() ) {
	$contact[] = $h->html( '<strong>Phone</strong>' . $h->link( (string) $h->site( 'phone' ), $h->tel() ) );
}
if ( '' !== $email ) {
	$contact[] = $h->html( '<strong>Email</strong>' . $h->link( $email, 'mailto:' . $email ), 'break-all' );
}
if ( '' !== (string) $h->site( 'hours' ) ) {
	$contact[] = $h->html( '<strong>Hours</strong>' . $h->esc( $h->site( 'hours' ) ), 'max-w-[220px]' );
}

$credentials = array();
foreach ( is_array( $h->site( 'credentials' ) ) ? array_values( $h->site( 'credentials' ) ) : array() as $index => $item ) {
	if ( is_array( $item ) && isset( $item['title'] ) && is_scalar( $item['title'] ) ) {
		$note          = isset( $item['note'] ) && is_scalar( $item['note'] ) && '' !== (string) $item['note'] ? '<em>' . $h->esc( $item['note'] ) . '</em>' : '';
		$credentials[] = $h->html( '<strong>' . $h->esc( $item['title'] ) . $note . '</strong>', 'wpbun-volt-cred wpbun-volt-cred-' . ( 0 === $index ? 'shield' : 'bolt' ) . ' flex items-center gap-2.5 text-surface' );
	}
}

$legal = array();
foreach ( is_array( $h->site( 'legal' ) ) ? $h->site( 'legal' ) : array() as $item ) {
	if ( is_array( $item ) && isset( $item['label'], $item['href'] ) && is_scalar( $item['label'] ) ) {
		$legal[] = $h->link( (string) $item['label'], $item['href'] );
	}
}

// The column headings are site facts (`labels.links`, `labels.serviceArea`, `labels.contact`,
// `labels.certification`), so a site in another language gets its own words. The English ones are the fallback.
$label = static function ( string $key, string $fallback ) use ( $h ): string {
	$own = $h->site( 'labels.' . $key );

	return is_string( $own ) && '' !== trim( $own ) ? $own : $fallback;
};

// The row of link groups (round 10). The first group is the main pages, under the site's own word for them.
$map = array();
foreach ( $grouped ? $groups : array() as $index => $group ) {
	$map[] = $h->group(
		$group[2] ? 'wpbun-volt-footmap-areas' : '',
		array(
			$h->heading( 0 === $index ? $label( 'links', 'Helpful Links' ) : $group[0], 2, $heading ),
			$h->bullets( $group[1], 'wpbun-volt-links mt-[var(--space-3)] space-y-2.5 text-surface/80' ),
		)
	);
}

$columns = $grouped ? array() : array(
	$h->group(
		'lg:pr-[var(--space-4)]',
		array(
			$h->heading( $label( 'links', 'Helpful Links' ), 2, $heading ),
			$h->bullets( $links, 'wpbun-volt-links mt-[var(--space-3)] space-y-2.5 text-surface/80' ),
		)
	),
);
if ( '' !== $area && ! ( $grouped && $area_group ) ) {
	$columns[] = $h->group(
		array() === $columns ? 'lg:pr-[var(--space-4)]' : $column,
		array(
			$h->heading( $label( 'serviceArea', 'Service Area' ), 2, $heading ),
			$h->text( $area, 'mt-[var(--space-3)] max-w-[220px] leading-relaxed text-surface/80' ),
		),
		// The menu's "Service Areas" links here (`/#service-area`), as in Footer.astro.
		'service-area'
	);
}
// Round 8: the contact column is the tallest, and the others stood half empty beside it. It takes two parts of
// the row on a wide window (its four facts two by two from 1280px), and on a tablet, where the columns go two by
// two, the whole row when it would start a row of its own; so does the certification column.
$contact_wide = 0 === count( $columns ) % 2;
$columns[]    = $h->group(
	( array() === $columns ? 'lg:pr-[var(--space-4)]' : $column ) . ' wpbun-volt-footwide' . ( $contact_wide ? ' wpbun-volt-footrow' : '' ),
	array(
		$h->heading( $label( 'contact', 'Contact Us' ), 2, $heading ),
		$h->group( 'wpbun-volt-terms wpbun-volt-links mt-[var(--space-3)] text-surface/80', $contact ),
	)
);
if ( array() !== $credentials ) {
	$columns[] = $h->group(
		// Whatever came before, it starts a row of its own on a tablet.
		$column . ' wpbun-volt-footrow',
		array(
			$h->heading( $label( 'certification', 'Certification' ), 2, $heading ),
			$h->group( 'mt-[var(--space-3)] flex flex-wrap gap-[var(--space-3)]', $credentials ),
		)
	);
}

// The round buttons: the design's own (Footer.astro `footer.social`, "Email us" and "Message us"), then the
// owner's profiles (a camera for photos, a play button for video, else the share mark). A mail link that is not to
// the site's own address (a sample one) is left out.
$round = array();
foreach ( is_array( $h->site( 'round' ) ) ? $h->site( 'round' ) : array() as $item ) {
	if ( ! is_array( $item ) || ! isset( $item['label'], $item['href'] ) || ! is_scalar( $item['label'] ) || ! is_string( $item['href'] ) || '' === $item['href'] ) {
		continue;
	}
	if ( 0 === stripos( $item['href'], 'mailto:' ) && ( '' === $email || 'mailto:' . $email !== $item['href'] ) ) {
		continue;
	}
	$icon    = in_array( $item['icon'] ?? '', array( 'mail', 'chat', 'camera', 'play', 'share' ), true ) ? $item['icon'] : 'share';
	$round[] = array( (string) $item['label'], $item['href'], 'wpbun-volt-round wpbun-volt-round-' . $icon . ( array() === $round ? ' wpbun-volt-round-accent' : '' ), '' );
}
foreach ( is_array( $h->site( 'social' ) ) ? array_values( array_filter( $h->site( 'social' ), 'is_string' ) ) : array() as $profile ) {
	if ( 1 !== preg_match( '~^https://([^/?#]+)~i', $profile, $found ) ) {
		continue;
	}
	$host    = strtolower( $found[1] );
	$network = class_exists( 'WPBun_AI_Builder_Admin_Brief' ) ? WPBun_AI_Builder_Admin_Brief::find( 'networks', 'key', WPBun_AI_Builder_Admin_Brief::detect_network( $profile ) ) : null;
	$name    = is_array( $network ) && is_string( $network['label'] ?? null ) ? $network['label'] : (string) preg_replace( '/^www\./', '', $host );
	$icon    = 1 === preg_match( '/(^|\.)(instagram|pinterest)\./', $host ) ? 'camera' : ( 1 === preg_match( '/(^|\.)(youtube|youtu|tiktok)\./', $host ) ? 'play' : 'share' );
	$round[] = array( $name . ' ' . $label( 'profile', '(our profile)' ), $profile, 'wpbun-volt-round wpbun-volt-round-' . $icon . ( array() === $round ? ' wpbun-volt-round-accent' : '' ), '' );
}

// Footer.astro's "Ask AI about us" (the starter's lib/links.ts): each link opens an assistant with a question about
// the business already typed in (Gemini takes none). `aiLinks.enabled: false` switches the row off.
$ai       = $h->site( 'aiLinks' );
$ai_links = array();
if ( is_array( $ai ) && false !== ( $ai['enabled'] ?? true ) ) {
	$business  = function_exists( 'get_bloginfo' ) ? (string) get_bloginfo( 'name' ) : '';
	$business  = '' !== $business ? $business : (string) $h->site( 'name' );
	$where     = function_exists( 'home_url' ) ? rtrim( (string) home_url( '/' ), '/' ) : (string) $h->site( 'address' );
	$question  = rawurlencode( str_replace( '{name}', $business . ( '' !== $where ? ' (' . $where . ')' : '' ), $label( 'aiQuestion', 'Tell me about {name}: what they do, the area they serve and how to contact them.' ) ) );
	$providers = array(
		'chatgpt'    => array( 'ChatGPT', 'https://chatgpt.com/?q=' . $question ),
		'claude'     => array( 'Claude', 'https://claude.ai/new?q=' . $question ),
		'gemini'     => array( 'Gemini', 'https://gemini.google.com/app' ),
		'perplexity' => array( 'Perplexity', 'https://www.perplexity.ai/search?q=' . $question ),
	);
	$wanted    = is_array( $ai['providers'] ?? null ) ? $ai['providers'] : array_keys( $providers );
	foreach ( array_unique( array_filter( $wanted, 'is_string' ) ) as $key ) {
		if ( isset( $providers[ $key ] ) && '' !== $business ) {
			$ai_links[] = '<a href="' . esc_url( $providers[ $key ][1] ) . '" target="_blank" rel="noopener nofollow">' . $h->esc( sprintf( $label( 'aiAsk', 'Ask %s about us (opens in a new tab)' ), $providers[ $key ][0] ) ) . '</a>';
		}
	}
}

return $h->group(
	'wpbun-section wpbun-volt-footer mt-[var(--space-2)] bg-night text-surface',
	array(
		$h->group(
			'wrap pb-[var(--space-4)] pt-[var(--space-6)]',
			array(
				array() === $map ? '' : $h->group( 'wpbun-volt-footmap text-sm', $map ),
				// The contact column has two parts of the row, every other column one (round 8): the tracks are the
				// columns plus one (`wpbun-volt-footcols-5` is the fifth, which Tailwind's design does not have).
				$h->group(
					'wpbun-volt-footcols grid gap-[var(--space-5)] text-sm sm:grid-cols-2 lg:gap-0 ' . ( array( 2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3', 4 => 'lg:grid-cols-4' )[ count( $columns ) + 1 ] ?? 'wpbun-volt-footcols-5' ),
					$columns
				),
				// Round 8: the Ask AI row sits with the columns, so the small print is the last line of the page.
				array() === $ai_links ? '' : $h->group(
					'mt-[var(--space-5)] flex flex-wrap items-center justify-center gap-[var(--space-2)] text-xs text-surface/70 md:justify-start',
					array(
						$h->text( $label( 'ai', 'Ask AI about us' ), 'font-semibold uppercase tracking-[0.12em] text-accent' ),
						$h->html( implode( '', $ai_links ), 'wpbun-volt-ai flex gap-1' ),
					)
				),
				// The bottom row: the logo, the copyright and the legal pages on one line, the round buttons. On a
				// tablet the small print goes under the logo, on a phone everything is stacked and centred.
				$h->group(
					'wpbun-volt-footbar',
					array(
						$h->group(
							'inline-flex items-center gap-2.5 text-surface',
							array(
								$h->site_block( 'site-logo', array( 'width' => 38 ) ),
								$h->site_block( 'site-title', array( 'level' => 0, 'className' => 'text-[17px] font-bold uppercase leading-none tracking-[0.16em]' ) ),
							)
						),
						$h->group(
							'wpbun-volt-small',
							array(
								$h->bound( '©', 'wpbun-ai-builder/copyright', 'whitespace-nowrap' ),
								$h->html( implode( '<span class="wpbun-volt-dot" aria-hidden="true"> · </span>', $legal ), 'wpbun-volt-links' ),
							)
						),
						$h->buttons( $round, 'flex gap-2' ),
					)
				),
			)
		),
	)
);
