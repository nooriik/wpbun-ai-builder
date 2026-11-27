<?php
/**
 * Round 11, the site clone: the small pieces of a snapshot, each checked: a plain line, an address, the pieces of a
 * run of words, the fields of a form, the entries of a menu, the font faces, and the list of every file a snapshot
 * names. Used by WPBun_AI_Builder_Clone_Snapshot. No WordPress function is called.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The checked pieces of a snapshot.
 */
final class WPBun_AI_Builder_Clone_Snapshot_Parts {

	const FIELD_TYPES = array( 'text', 'email', 'tel', 'url', 'number', 'date', 'time', 'textarea', 'select', 'radio', 'checkbox', 'file', 'captcha' );

	/**
	 * One plain line, cut to a length.
	 *
	 * @param mixed $value What arrived.
	 * @param int   $max   The most characters.
	 */
	public static function line( $value, int $max ): string {
		$text = is_string( $value ) ? trim( (string) preg_replace( '/\s+/u', ' ', strip_tags( self::scrub( $value ) ) ) ) : '';

		return self::cut( (string) preg_replace( '/[\x00-\x1F\x7F]/', '', $text ), $max );
	}

	/**
	 * Text as valid UTF-8.
	 *
	 * @param string $text The text.
	 */
	public static function scrub( string $text ): string {
		if ( function_exists( 'mb_scrub' ) ) {
			return mb_scrub( $text, 'UTF-8' );
		}

		return 1 === preg_match( '//u', $text ) ? $text : (string) preg_replace( '/[\x80-\xFF]/', '', $text );
	}

	/**
	 * The first characters of a text.
	 *
	 * @param string $text The text.
	 * @param int    $max  How many.
	 */
	public static function cut( string $text, int $max ): string {
		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max, 'UTF-8' ) : substr( $text, 0, $max );
	}

	/**
	 * An address as it may be kept: http(s), and where asked mailto, tel or an anchor of the page. Else ''.
	 *
	 * @param mixed $value   What arrived.
	 * @param bool  $contact Whether mail and phone addresses pass.
	 * @param bool  $anchor  Whether a place on the page passes.
	 */
	public static function address( $value, bool $contact = true, bool $anchor = false ): string {
		$url = is_string( $value ) ? trim( $value ) : '';
		if ( '' === $url || strlen( $url ) > 1500 || 1 === preg_match( '/[\x00-\x20"\'<>\\\\`{}]/', $url ) ) {
			return '';
		}
		if ( $anchor && 1 === preg_match( '/^#[A-Za-z][\w-]{0,60}$/', $url ) ) {
			return $url;
		}
		if ( $contact && 1 === preg_match( '/^(mailto:[^@\s]{1,80}@[A-Za-z0-9.-]{3,120}|tel:\+?[0-9().-]{4,24})$/', $url ) ) {
			return $url;
		}

		return 1 === preg_match( '#^https?://[A-Za-z0-9.-]+(:\d+)?(/[^\s]*)?$#', $url ) ? $url : '';
	}

	/**
	 * The words of a text node in pieces.
	 *
	 * @param mixed $raw What arrived.
	 * @return array[]
	 */
	public static function runs( $raw ): array {
		$out    = array();
		$length = 0;
		foreach ( array_slice( is_array( $raw ) ? array_values( $raw ) : array(), 0, 400 ) as $run ) {
			if ( ! is_array( $run ) ) {
				continue;
			}
			$size = array(
				'w' => max( 1, min( 200, (int) ( $run['w'] ?? 16 ) ) ),
				'h' => max( 1, min( 200, (int) ( $run['h'] ?? 16 ) ) ),
			);
			if ( ! empty( $run['br'] ) ) {
				$out[] = array( 'br' => true );
			} elseif ( is_string( $run['svg'] ?? null ) && strlen( $run['svg'] ) <= 30000 ) {
				$out[] = array( 'svg' => $run['svg'] ) + $size;
			} elseif ( is_string( $run['img'] ?? null ) && '' !== self::address( $run['img'], false ) ) {
				$out[] = array(
					'img' => self::address( $run['img'], false ),
					'alt' => self::line( $run['alt'] ?? '', 200 ),
				) + $size;
			} elseif ( is_string( $run['t'] ?? null ) && '' !== $run['t'] && $length < 20000 ) {
				$item    = self::words( $run );
				$length += strlen( $item['t'] );
				$out[]   = $item;
			}
		}

		return $out;
	}

	/**
	 * One piece of words with its bold, italic, underline, colour, size and link.
	 *
	 * @param array $run The piece as it arrived.
	 */
	private static function words( array $run ): array {
		$item = array( 't' => self::cut( (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', self::scrub( $run['t'] ) ), 6000 ) );
		foreach ( array( 'b', 'i', 'u' ) as $flag ) {
			if ( ! empty( $run[ $flag ] ) ) {
				$item[ $flag ] = true;
			}
		}
		$colour = is_string( $run['c'] ?? null ) ? WPBun_AI_Builder_Clone_Css::value( 'color', $run['c'] ) : null;
		if ( null !== $colour ) {
			$item['c'] = $colour;
		}
		if ( is_numeric( $run['z'] ?? null ) && $run['z'] >= 6 && $run['z'] <= 200 ) {
			$item['z'] = round( (float) $run['z'], 1 );
		}
		$href = self::address( $run['href'] ?? '', true, true );
		if ( '' !== $href ) {
			$item['href'] = $href;
		}

		return $item;
	}

	/**
	 * The fields of a form and the words on its button.
	 *
	 * @param mixed $raw What arrived.
	 */
	public static function form( $raw ): array {
		$fields = array();
		foreach ( array_slice( is_array( $raw ) && is_array( $raw['fields'] ?? null ) ? array_values( $raw['fields'] ) : array(), 0, 20 ) as $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}
			$options = array();
			foreach ( array_slice( (array) ( $field['options'] ?? array() ), 0, 30 ) as $option ) {
				$option = self::line( $option, 80 );
				if ( '' !== $option ) {
					$options[] = $option;
				}
			}
			$fields[] = array(
				'type'        => in_array( $field['type'] ?? '', self::FIELD_TYPES, true ) ? (string) $field['type'] : 'text',
				'label'       => self::line( $field['label'] ?? '', 80 ),
				'placeholder' => self::line( $field['placeholder'] ?? '', 80 ),
				'required'    => ! empty( $field['required'] ),
				'half'        => ! empty( $field['half'] ),
				'options'     => $options,
			);
		}

		return array(
			'fields' => $fields,
			'submit' => self::line( is_array( $raw ) ? ( $raw['submit'] ?? '' ) : '', 60 ),
		);
	}

	/**
	 * The entries of a header's menu.
	 *
	 * @param mixed $raw What arrived.
	 * @return array[] label, href, and children (label, href) for a dropdown.
	 */
	public static function items( $raw ): array {
		$out = array();
		foreach ( array_slice( is_array( $raw ) ? array_values( $raw ) : array(), 0, 14 ) as $item ) {
			$label = self::line( is_array( $item ) ? ( $item['label'] ?? '' ) : '', 80 );
			if ( '' === $label ) {
				continue;
			}
			$entry = array(
				'label' => $label,
				'href'  => self::address( $item['href'] ?? '', true, true ),
			);
			foreach ( array_slice( is_array( $item['children'] ?? null ) ? array_values( $item['children'] ) : array(), 0, 40 ) as $child ) {
				$name = self::line( is_array( $child ) ? ( $child['label'] ?? '' ) : '', 80 );
				$to   = self::address( is_array( $child ) ? ( $child['href'] ?? '' ) : '', true, true );
				if ( '' !== $name && '' !== $to ) {
					$entry['children'][] = array(
						'label' => $name,
						'href'  => $to,
					);
				}
			}
			$out[] = $entry;
		}

		return $out;
	}

	/**
	 * The font faces of a page and the stylesheets that could not be read.
	 *
	 * @param mixed $raw What arrived.
	 */
	public static function fonts( $raw ): array {
		$faces = array();
		foreach ( array_slice( is_array( $raw ) && is_array( $raw['faces'] ?? null ) ? array_values( $raw['faces'] ) : array(), 0, 120 ) as $face ) {
			$family = self::line( is_array( $face ) ? ( $face['family'] ?? '' ) : '', 80 );
			$src    = array();
			foreach ( array_slice( is_array( $face ) && is_array( $face['src'] ?? null ) ? array_values( $face['src'] ) : array(), 0, 4 ) as $source ) {
				$url = self::address( is_array( $source ) ? ( $source[0] ?? '' ) : '', false );
				if ( '' !== $url ) {
					$src[] = array( $url, 1 === preg_match( '/^[a-z0-9-]{0,20}$/', (string) ( $source[1] ?? '' ) ) ? (string) ( $source[1] ?? '' ) : '' );
				}
			}
			if ( '' !== $family && array() !== $src ) {
				$faces[] = array(
					'family' => $family,
					'weight' => self::token( $face['weight'] ?? '', '/^[0-9a-z ]{0,20}$/' ),
					'style'  => self::token( $face['style'] ?? '', '/^[a-z0-9 -]{0,24}$/' ),
					'range'  => self::token( $face['range'] ?? '', '/^[Uu0-9A-Fa-f+?, -]{0,400}$/' ),
					'src'    => $src,
				);
			}
		}
		$sheets = array();
		foreach ( array_slice( is_array( $raw ) ? (array) ( $raw['sheets'] ?? array() ) : array(), 0, 10 ) as $sheet ) {
			$sheet = self::address( $sheet, false );
			if ( '' !== $sheet ) {
				$sheets[] = $sheet;
			}
		}

		return array(
			'faces'  => $faces,
			'sheets' => $sheets,
		);
	}

	/**
	 * A short value that matches a pattern, or ''.
	 *
	 * @param mixed  $value   What arrived.
	 * @param string $pattern The pattern.
	 */
	private static function token( $value, string $pattern ): string {
		return is_string( $value ) && 1 === preg_match( $pattern, $value ) ? trim( $value ) : '';
	}

	/**
	 * Every address of a file the clone will want: pictures, background pictures, the icon.
	 *
	 * @param array $snapshot A cleaned snapshot.
	 * @return string[]
	 */
	public static function addresses( array $snapshot ): array {
		$found = array();
		$walk  = static function ( $node ) use ( &$walk, &$found ): void {
			if ( ! is_array( $node ) ) {
				return;
			}
			if ( is_string( $node['src'] ?? null ) && 'embed' !== ( $node['k'] ?? '' ) ) {
				$found[ $node['src'] ] = true;
			}
			if ( is_string( $node['poster'] ?? null ) ) {
				$found[ $node['poster'] ] = true;
			}
			foreach ( (array) ( $node['runs'] ?? array() ) as $run ) {
				if ( is_string( $run['img'] ?? null ) ) {
					$found[ $run['img'] ] = true;
				}
			}
			foreach ( array( 's', 'pb', 'pa' ) as $key ) {
				foreach ( (array) ( $node[ $key ] ?? array() ) as $map ) {
					if ( is_string( $map['background-image'] ?? null ) && preg_match_all( '#url\(\s*["\']?(https?://[^"\')\s]+)["\']?\s*\)#', $map['background-image'], $m ) ) {
						foreach ( $m[1] as $url ) {
							$found[ $url ] = true;
						}
					}
				}
			}
			foreach ( (array) ( $node['c'] ?? array() ) as $child ) {
				$walk( $child );
			}
		};
		foreach ( array( 'header', 'sections', 'footer' ) as $zone ) {
			foreach ( (array) ( $snapshot[ $zone ] ?? array() ) as $node ) {
				$walk( $node );
			}
		}
		if ( is_string( $snapshot['page']['icon'] ?? null ) && '' !== $snapshot['page']['icon'] ) {
			$found[ $snapshot['page']['icon'] ] = true;
		}
		$out = array();
		foreach ( array_keys( $found ) as $url ) {
			if ( 1 === preg_match( '#^https?://#', (string) $url ) ) {
				$out[] = (string) $url;
			}
		}

		return $out;
	}
}
