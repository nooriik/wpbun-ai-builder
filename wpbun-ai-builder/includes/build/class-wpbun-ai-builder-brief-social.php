<?php
/**
 * The links to the business's profiles: which network an address belongs to, what was typed made into a full
 * address, why an address cannot be used, and the list a brief keeps.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The social profiles of a brief.
 */
final class WPBun_AI_Builder_Brief_Social {

	/**
	 * A link that is none of the known networks.
	 */
	const OTHER_NETWORK = 'website';

	/**
	 * The network an address belongs to: a key of the networks list, `website` for any other address, '' for none.
	 *
	 * @param string $url The address.
	 */
	public static function detect_network( string $url ): string {
		if ( 1 !== preg_match( '~^https?://([^/?#]+)~i', trim( $url ), $m ) ) {
			return '';
		}
		$host = (string) preg_replace( '/:\d+$/', '', strtolower( $m[1] ) );
		foreach ( WPBun_AI_Builder_Brief_Data::data()['networks'] as $network ) {
			if ( self::host_matches( $network, $host ) ) {
				return (string) $network['key'];
			}
		}

		return self::OTHER_NETWORK;
	}

	/**
	 * Whether a host name is one of a network's.
	 *
	 * @param array  $network A row of the networks list.
	 * @param string $host    A host name, lower case.
	 */
	private static function host_matches( array $network, string $host ): bool {
		$pattern = (string) ( $network['match'] ?? '' );

		return '' !== $pattern && 1 === preg_match( '~' . str_replace( '~', '\~', $pattern ) . '~', $host );
	}

	/**
	 * What the customer typed for one profile, made into a full address: "instagram.com/joes" gets https:// in
	 * front; with a network picked, a bare name ("joes" or "@joes") becomes that network's address; anything else
	 * stays as typed, for link_error() to explain.
	 *
	 * @param string $value   What was typed.
	 * @param string $network The picked network, or ''.
	 */
	public static function complete_link( string $value, string $network = '' ): string {
		$text = trim( $value );
		if ( '' === $text || 1 === preg_match( '/^[a-z][a-z0-9+.-]*:/i', $text ) ) {
			return $text;
		}
		$row  = '' === $network ? null : WPBun_AI_Builder_Brief_Data::find( 'networks', 'key', $network );
		$base = is_array( $row ) && is_string( $row['base'] ?? null ) ? $row['base'] : '';
		if ( '' !== $base && 1 === preg_match( '/^@?[A-Za-z0-9._-]+$/', $text ) ) {
			$is_host = false;
			foreach ( WPBun_AI_Builder_Brief_Data::data()['networks'] as $known ) {
				$is_host = $is_host || self::host_matches( $known, strtolower( $text ) );
			}
			if ( '@' === $text[0] || ! $is_host ) {
				return $base . ltrim( $text, '@' );
			}
		}
		if ( 1 === preg_match( '~^[a-z0-9.-]+\.[a-z]{2,}(/|$)~i', $text ) ) {
			return 'https://' . $text;
		}

		return $text;
	}

	/**
	 * The links of the posted rows: each completed, checked and kept once, at most `social_max` of them.
	 *
	 * @param array $raw    The posted fields (`social_network` and `social_url`, two lists of the same length).
	 * @param array $errors Errors so far; added to.
	 * @return string[] https addresses.
	 */
	public static function links( array $raw, array &$errors ): array {
		$networks = is_array( $raw['social_network'] ?? null ) ? array_values( $raw['social_network'] ) : array();
		$urls     = is_array( $raw['social_url'] ?? null ) ? array_values( $raw['social_url'] ) : array();
		$links    = array();
		// More rows than any form sends are not looked at.
		foreach ( array_slice( $urls, 0, 40 ) as $index => $url ) {
			$network = sanitize_key( is_string( $networks[ $index ] ?? null ) ? $networks[ $index ] : '' );
			$link    = self::complete_link( is_string( $url ) ? sanitize_text_field( $url ) : '', $network );
			$problem = self::link_error( $link );
			if ( null !== $problem ) {
				$errors[ 'social_' . $index ] = $problem;
				continue;
			}
			$link = esc_url_raw( $link, array( 'https' ) );
			if ( '' !== $link && ! in_array( $link, $links, true ) ) {
				$links[] = $link;
			}
		}
		if ( count( $links ) > WPBun_AI_Builder_Brief_Data::limit( 'social_max' ) ) {
			/* translators: %d: number of links. */
			$errors['social_count'] = sprintf( __( 'Add at most %d links.', 'wpbun-ai-builder' ), WPBun_AI_Builder_Brief_Data::limit( 'social_max' ) );
			$links                  = array_slice( $links, 0, WPBun_AI_Builder_Brief_Data::limit( 'social_max' ) );
		}

		return $links;
	}

	/**
	 * Why an address cannot be used, or null. An empty one is fine: the row is left out.
	 *
	 * @param string $url The completed address.
	 * @return string|null
	 */
	public static function link_error( string $url ) {
		$text = trim( $url );
		if ( '' === $text ) {
			return null;
		}
		if ( 1 === preg_match( '~^http://~i', $text ) ) {
			return __( 'Use the https address of the profile.', 'wpbun-ai-builder' );
		}
		if ( WPBun_AI_Builder_Text::length( $text ) > 200 ) {
			return __( 'That link is too long. Paste the address of the profile only.', 'wpbun-ai-builder' );
		}

		return 1 === preg_match( '~^https://[a-z0-9.-]+\.[a-z]{2,}(/[^\s"\'<>\\\\]*)?$~i', $text )
			? null
			: __( 'Paste the full address of the profile, starting with https://.', 'wpbun-ai-builder' );
	}
}
