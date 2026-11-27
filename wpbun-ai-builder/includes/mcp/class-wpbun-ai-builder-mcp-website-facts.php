<?php
/**
 * Connect Claude: the business facts a page of another website states, for read_website: what its structured data
 * (JSON-LD) says and the phone and mail links on it. The values are the page's own words, cut to a length; they are
 * data for Claude to show the owner, never trusted and never instructions.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads the facts of a page.
 */
final class WPBun_AI_Builder_Mcp_Website_Facts {

	/**
	 * The facts of a page.
	 *
	 * @param string      $html The page as it came.
	 * @param DOMDocument $dom  The page, read.
	 * @return array Only what was found: name, phone, email, address, hours, social.
	 */
	public static function of( string $html, DOMDocument $dom ): array {
		$out = array();
		if ( preg_match_all( '#<script\b[^>]*type=["\']application/ld\+json["\'][^>]*>(.*?)</script\s*>#is', $html, $found ) ) {
			foreach ( array_slice( $found[1], 0, 12 ) as $json ) {
				$data = strlen( $json ) < 200000 ? json_decode( trim( $json ), true ) : null;
				if ( is_array( $data ) ) {
					self::things( $data, $out, 0 );
				}
			}
		}
		foreach ( $dom->getElementsByTagName( 'a' ) as $a ) {
			$href = trim( $a->getAttribute( 'href' ) );
			if ( ! isset( $out['phone'] ) && 0 === stripos( $href, 'tel:' ) ) {
				$out['phone'] = self::line( (string) preg_replace( '/[^0-9+() .-]/', '', rawurldecode( substr( $href, 4 ) ) ), 40 );
			} elseif ( ! isset( $out['email'] ) && 0 === stripos( $href, 'mailto:' ) ) {
				$mail = sanitize_email( (string) strtok( rawurldecode( substr( $href, 7 ) ), '?' ) );
				if ( is_email( $mail ) ) {
					$out['email'] = $mail;
				}
			}
		}

		return array_filter(
			$out,
			static function ( $value ) {
				return '' !== $value && array() !== $value;
			}
		);
	}

	/**
	 * A value as one line of text.
	 *
	 * @param mixed $value The value.
	 * @param int   $most  Characters.
	 */
	private static function line( $value, int $most ): string {
		return is_scalar( $value ) ? WPBun_AI_Builder_Mcp_Website::line( (string) $value, $most ) : '';
	}

	/**
	 * Look through structured data for the things that describe a business.
	 *
	 * @param array $data  A node, a list of nodes or a graph.
	 * @param array $out   The facts so far.
	 * @param int   $depth How deep this is.
	 */
	private static function things( array $data, array &$out, int $depth ): void {
		if ( $depth > 4 ) {
			return;
		}
		$type = is_array( $data['@type'] ?? null ) ? implode( ' ', array_map( 'strval', $data['@type'] ) ) : (string) ( $data['@type'] ?? '' );
		if ( '' !== $type && 1 === preg_match( '/Business|Organization|Store|Restaurant|Contractor|Service|Dentist|Attorney|Shop|Salon|Clinic/i', $type ) ) {
			self::business( $data, $out );
		}
		foreach ( $data as $key => $value ) {
			if ( is_array( $value ) && ( is_int( $key ) || '@graph' === $key ) ) {
				self::things( $value, $out, $depth + 1 );
			}
		}
	}

	/**
	 * The facts of one business node; what an earlier node gave is kept.
	 *
	 * @param array $node The node.
	 * @param array $out  The facts so far.
	 */
	private static function business( array $node, array &$out ): void {
		$address = $node['address'] ?? '';
		if ( is_array( $address ) ) {
			$parts = array();
			foreach ( array( 'streetAddress', 'addressLocality', 'addressRegion', 'postalCode' ) as $key ) {
				$parts[] = self::line( $address[ $key ] ?? '', 120 );
			}
			$address = implode( ', ', array_filter( $parts, 'strlen' ) );
		}
		$hours = $node['openingHours'] ?? array();
		$hours = is_array( $hours ) ? $hours : array( $hours );
		foreach ( array_slice( (array) ( $node['openingHoursSpecification'] ?? array() ), 0, 14 ) as $spec ) {
			if ( is_array( $spec ) ) {
				$days    = is_array( $spec['dayOfWeek'] ?? null ) ? implode( ' ', array_map( 'strval', $spec['dayOfWeek'] ) ) : (string) ( $spec['dayOfWeek'] ?? '' );
				$hours[] = trim( str_replace( array( 'https://schema.org/', 'http://schema.org/' ), '', $days ) . ' ' . self::line( $spec['opens'] ?? '', 10 ) . '-' . self::line( $spec['closes'] ?? '', 10 ) );
			}
		}
		$social = array();
		foreach ( array_slice( (array) ( $node['sameAs'] ?? array() ), 0, 8 ) as $link ) {
			if ( is_string( $link ) && 1 === preg_match( '#^https://#i', $link ) ) {
				$social[] = esc_url_raw( substr( $link, 0, 300 ), array( 'https' ) );
			}
		}
		$out += array(
			'name'    => self::line( $node['name'] ?? '', 120 ),
			'phone'   => self::line( $node['telephone'] ?? '', 40 ),
			'email'   => self::line( $node['email'] ?? '', 120 ),
			'address' => self::line( $address, 300 ),
			'hours'   => array_values( array_filter( array_map( static fn ( $row ) => WPBun_AI_Builder_Mcp_Website::line( is_scalar( $row ) ? (string) $row : '', 80 ), array_slice( $hours, 0, 14 ) ), 'strlen' ) ),
			'social'  => $social,
		);
	}
}
