<?php
/**
 * Round 11, the site clone: the page of the owner's website as the wizard draws it to measure it, in a hidden
 * frame in the owner's own browser (docs/wordpress-builder/round-11-clone.md, "The capture in the owner's
 * browser"). open() fetches the page (guarded), prepares it (WPBun_AI_Builder_Clone_Html) and keeps the result for
 * a quarter of an hour under a random ticket that belongs to the person who asked. headers() is what the frame's
 * document is served with; the document itself and the font files are handed out by ticket.
 *
 * The three walls between the source's page and this site's wp-admin:
 * 1. The document holds no script, no event attribute and no address that runs code (taken out when prepared).
 * 2. It is served with a Content-Security-Policy that allows no script from anywhere, no frame, no form, no
 *    request but pictures from the hosts the page names (each checked to be public, never this site's own host)
 *    and fonts from this site's file door; and the same policy sandboxes the document wherever it is opened.
 * 3. The wizard's frame carries `sandbox="allow-same-origin"`: no script, no form, no popup, no navigation of the
 *    wizard. `allow-same-origin` is what lets the wizard's own script read the frame's elements; since nothing in
 *    the frame can run, nothing in it can use that.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The capture frame's document.
 */
final class WPBun_AI_Builder_Clone_Frame {

	const TICKET = 'wpbun_ai_builder_clone_frame_';

	const SECONDS = 25;

	const HOSTS = 40;

	const FONT_BYTES = 600000;

	/**
	 * Fetch and prepare a page, and keep it under a ticket.
	 *
	 * @param string $url  The page's address.
	 * @param string $door The address of the file door, without its ticket: `...&nonce=...`.
	 * @return array|WP_Error `ticket`, `url` (after redirects), `shell`, `removed`, `seconds`, `bytes`.
	 */
	public static function open( string $url, string $door ) {
		$clock = microtime( true );
		$page  = WPBun_AI_Builder_Clone_Fetch::get( $url, WPBun_AI_Builder_Clone_Html::PAGE_BYTES, 20 );
		if ( is_wp_error( $page ) ) {
			return $page;
		}
		if ( '' !== $page['type'] && ! in_array( $page['type'], array( 'text/html', 'application/xhtml+xml' ), true ) ) {
			return new WP_Error( 'wpbun_clone_no_page', __( 'That address did not answer with a web page.', 'wpbun-ai-builder' ) );
		}
		if ( WPBun_AI_Builder_Clone_Link_Map::host( $page['url'] ) === WPBun_AI_Builder_Clone_Link_Map::host( home_url() ) ) {
			return new WP_Error( 'wpbun_clone_self', __( 'That is this website’s own address. Paste the address of the website you want to copy.', 'wpbun-ai-builder' ) );
		}
		$ticket = wp_generate_password( 32, false );
		$sheets = new WPBun_AI_Builder_Clone_Sheets( $door . '&t=' . $ticket . '&k=', self::SECONDS );
		$made   = WPBun_AI_Builder_Clone_Html::prepare( $page['body'], $page['url'], $sheets );
		if ( is_wp_error( $made ) ) {
			return $made;
		}
		$kept = array(
			'user'  => get_current_user_id(),
			'url'   => $page['url'],
			'html'  => $made['html'],
			'hosts' => self::hosts( $made['addresses'], $page['url'] ),
			'fonts' => $sheets->fonts,
			'door'  => $door,
		);
		set_transient( self::TICKET . $ticket, $kept, 15 * MINUTE_IN_SECONDS );

		return array(
			'ticket'  => $ticket,
			'url'     => $page['url'],
			'shell'   => $made['shell'],
			'removed' => $made['removed'],
			'sheets'  => $sheets->stats,
			'seconds' => round( microtime( true ) - $clock, 2 ),
			'bytes'   => strlen( $made['html'] ),
		);
	}

	/**
	 * What is kept under a ticket, for the person it belongs to; null for anybody else or when it is over.
	 *
	 * @param string $ticket The ticket.
	 * @return array|null
	 */
	public static function kept( string $ticket ) {
		if ( 1 !== preg_match( '/^[A-Za-z0-9]{32}$/', $ticket ) ) {
			return null;
		}
		$kept = get_transient( self::TICKET . $ticket );

		return is_array( $kept ) && (int) ( $kept['user'] ?? 0 ) === get_current_user_id() && get_current_user_id() > 0 ? $kept : null;
	}

	/**
	 * Throw a ticket away.
	 *
	 * @param string $ticket The ticket.
	 */
	public static function close( string $ticket ): void {
		if ( 1 === preg_match( '/^[A-Za-z0-9]{32}$/', $ticket ) ) {
			delete_transient( self::TICKET . $ticket );
		}
	}

	/**
	 * The origins pictures may be loaded from: the hosts the page names, each public, and never this site's own.
	 *
	 * @param string[] $addresses The picture addresses of the page.
	 * @param string   $url       The page's address.
	 * @return string[] `https://host` each.
	 */
	public static function hosts( array $addresses, string $url ): array {
		$own   = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$seen  = array();
		$hosts = array();
		array_unshift( $addresses, $url );
		foreach ( $addresses as $address ) {
			$parts  = wp_parse_url( (string) $address );
			$host   = is_array( $parts ) ? strtolower( (string) ( $parts['host'] ?? '' ) ) : '';
			$origin = is_array( $parts ) ? strtolower( (string) ( $parts['scheme'] ?? '' ) ) . '://' . $host . ( isset( $parts['port'] ) ? ':' . (int) $parts['port'] : '' ) : '';
			if ( '' === $host || isset( $seen[ $origin ] ) || count( $seen ) >= self::HOSTS ) {
				continue;
			}
			$seen[ $origin ] = true;
			if ( $host !== $own && 1 === preg_match( '#^https?://[a-z0-9.-]+(:\d+)?$#', $origin ) && WPBun_AI_Builder_Clone_Guard::allowed( $origin . '/' ) ) {
				$hosts[] = $origin;
			}
		}

		return $hosts;
	}

	/**
	 * The headers the frame's document is served with.
	 *
	 * @param array $kept What is kept under the ticket.
	 * @return string[] Header lines.
	 */
	public static function headers( array $kept ): array {
		$door   = (string) strtok( (string) $kept['door'], '?' );
		$policy = array(
			"default-src 'none'",
			"script-src 'none'",
			"script-src-elem 'none'",
			"script-src-attr 'none'",
			"style-src 'unsafe-inline'",
			'img-src data: ' . implode( ' ', (array) $kept['hosts'] ),
			'font-src data: ' . $door,
			"connect-src 'none'",
			"frame-src 'none'",
			"child-src 'none'",
			"worker-src 'none'",
			"object-src 'none'",
			"media-src 'none'",
			"manifest-src 'none'",
			"form-action 'none'",
			'base-uri ' . ( array() !== (array) $kept['hosts'] ? (string) $kept['hosts'][0] : "'none'" ),
			"frame-ancestors 'self'",
			'sandbox allow-same-origin',
		);

		return array(
			'Content-Type: text/html; charset=utf-8',
			'Content-Security-Policy: ' . implode( '; ', $policy ),
			'X-Content-Type-Options: nosniff',
			'X-Frame-Options: SAMEORIGIN',
			'Referrer-Policy: no-referrer',
			'Cross-Origin-Resource-Policy: same-origin',
			'Cache-Control: no-store, private',
		);
	}

	/**
	 * A font file of the page, fetched for the frame: only an address the page's own stylesheets named, only a
	 * font by its first bytes, and capped.
	 *
	 * @param array  $kept What is kept under the ticket.
	 * @param string $key  The file's key.
	 * @return array|null `bytes`, `type`.
	 */
	public static function font( array $kept, string $key ) {
		$url = is_string( $kept['fonts'][ $key ] ?? null ) ? $kept['fonts'][ $key ] : '';
		if ( '' === $url ) {
			return null;
		}
		$cached = get_transient( 'wpbun_ai_builder_clone_font_' . $key );
		$bytes  = is_string( $cached ) ? base64_decode( $cached, true ) : false; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- A file kept in a transient.
		if ( ! is_string( $bytes ) || '' === $bytes ) {
			$got   = WPBun_AI_Builder_Clone_Fetch::get( $url, self::FONT_BYTES, 10 );
			$bytes = is_wp_error( $got ) ? '' : $got['body'];
		}
		$type = self::font_type( $bytes );
		if ( '' === $type ) {
			return null;
		}
		if ( ! is_string( $cached ) ) {
			set_transient( 'wpbun_ai_builder_clone_font_' . $key, base64_encode( $bytes ), HOUR_IN_SECONDS ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		}

		return array(
			'bytes' => $bytes,
			'type'  => $type,
		);
	}

	/**
	 * What kind of font file some bytes are, by how they start; '' when they are none.
	 *
	 * @param string $bytes The bytes.
	 */
	public static function font_type( string $bytes ): string {
		$start = substr( $bytes, 0, 4 );
		$types = array(
			'wOF2'             => 'font/woff2',
			'wOFF'             => 'font/woff',
			'OTTO'             => 'font/otf',
			"\x00\x01\x00\x00" => 'font/ttf',
			'true'             => 'font/ttf',
		);

		return $types[ $start ] ?? '';
	}
}
