<?php
/**
 * Base: the owner's contact details as rows (phone, email, address with a map link, hours, areas), read from the
 * site facts. Not a pattern: it returns a function, used by hero-statement, contact-details and visit.
 *
 *   $rows = include dirname( __DIR__ ) . '/parts/fact-rows.php';
 *   $rows( $h, array( 'phone', 'email', 'address', 'hours', 'area' ), $map_label )   a list of block markup, one a row
 *   $rows( $h, array( 'area' ), '', $areas )   the area row says `$areas` (HTML made by the caller: a short line
 *                                              and a link to the page that lists the areas) in place of the list
 *
 * A detail the owner did not give is left out. The map link opens the address in a map search (no key, no
 * script, nothing loaded from another host until the visitor presses it).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

return static function ( WPBun_AI_Builder_Pattern $h, array $which, string $map = '', string $areas = '' ): array {
	$label = static function ( string $key, string $fallback ) use ( $h ): string {
		$own = $h->site( 'labels.' . $key );

		return is_string( $own ) && '' !== trim( $own ) ? $own : $fallback;
	};
	$rows    = array();
	$email   = (string) $h->site( 'email' );
	$address = (string) $h->site( 'address' );
	$hours   = (string) $h->site( 'hours' );
	$area    = is_array( $h->site( 'serviceArea' ) ) ? implode( ', ', array_filter( $h->site( 'serviceArea' ), 'is_string' ) ) : '';
	foreach ( $which as $what ) {
		if ( 'phone' === $what && '' !== $h->tel() ) {
			$rows[] = $h->html( '<strong>' . $h->esc( $label( 'phone', 'Phone' ) ) . '</strong>' . $h->link( (string) $h->site( 'phone' ), $h->tel() ), 'wpbun-base-fact wpbun-base-fact-phone py-[var(--space-3)]' );
		}
		if ( 'email' === $what && '' !== $email ) {
			$rows[] = $h->html( '<strong>' . $h->esc( $label( 'email', 'Email' ) ) . '</strong>' . $h->link( $email, 'mailto:' . $email ), 'wpbun-base-fact wpbun-base-fact-mail break-all py-[var(--space-3)]' );
		}
		if ( 'address' === $what && '' !== $address ) {
			$link   = '' === $map ? '' : '<br>' . $h->link( $map, 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $address ) );
			$rows[] = $h->html( '<strong>' . $h->esc( $label( 'address', 'Address' ) ) . '</strong>' . $h->esc( $address ) . $link, 'wpbun-base-fact wpbun-base-fact-pin py-[var(--space-3)]' );
		}
		if ( 'hours' === $what && '' !== $hours ) {
			$rows[] = $h->html( '<strong>' . $h->esc( $label( 'hours', 'Opening hours' ) ) . '</strong>' . $h->esc( $hours ), 'wpbun-base-fact wpbun-base-fact-clock py-[var(--space-3)]' );
		}
		if ( 'area' === $what && ( '' !== $area || '' !== $areas ) ) {
			$rows[] = $h->html( '<strong>' . $h->esc( $label( 'serviceArea', 'Areas we serve' ) ) . '</strong>' . ( '' !== $areas ? $areas : $h->esc( $area ) ), 'wpbun-base-fact wpbun-base-fact-pin py-[var(--space-3)]' );
		}
	}

	return $rows;
};
