<?php
/**
 * Round 11, the site clone: reading the owner's website from this site, with no WPBun server in between. The home
 * page is fetched (guarded), then `sitemap.xml` and the sitemaps it names; the pages are the addresses of the
 * sitemap and the links of the home page, the menu's first. What is answered: the plan (the pages by kind,
 * WPBun_AI_Builder_Clone_Plan) and the few facts the wizard's Business step starts from (the name, the search
 * description, the first phone number and mail address on the page). Nothing is sent anywhere else.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads the source of a clone.
 */
final class WPBun_AI_Builder_Clone_Site {

	const SITEMAPS      = 6;
	const SITEMAP_BYTES = 3000000;
	const ADDRESSES     = 3000;
	const SECONDS       = 30;

	/**
	 * Read a website.
	 *
	 * @param string $url The address the owner pasted.
	 * @return array|WP_Error `url` (the root), `plan` (ready, note, pages, left), `found` (name, description, phone, email).
	 */
	public static function read( string $url ) {
		$url = trim( $url );
		$url = 1 === preg_match( '#^https?://#i', $url ) ? $url : 'https://' . ltrim( $url, '/' );
		$got = WPBun_AI_Builder_Clone_Fetch::get( $url, WPBun_AI_Builder_Clone_Html::PAGE_BYTES, 20 );
		if ( is_wp_error( $got ) ) {
			return $got;
		}
		$at   = wp_parse_url( $got['url'] );
		$root = strtolower( (string) $at['scheme'] ) . '://' . strtolower( (string) $at['host'] ) . ( isset( $at['port'] ) ? ':' . (int) $at['port'] : '' );
		if ( WPBun_AI_Builder_Clone_Link_Map::host( $root ) === WPBun_AI_Builder_Clone_Link_Map::host( home_url() ) ) {
			return new WP_Error( 'wpbun_clone_self', __( 'That is this website’s own address. Paste the address of the website you want to copy.', 'wpbun-ai-builder' ) );
		}
		if ( ! class_exists( 'DOMDocument' ) ) {
			return new WP_Error( 'wpbun_clone_no_dom', __( 'This server cannot read web pages (PHP’s DOM extension is off). Ask your host to switch it on, then try again.', 'wpbun-ai-builder' ) );
		}
		$dom = new DOMDocument();
		$old = libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="UTF-8">' . (string) preg_replace( '#<script\b[^>]*>.*?</script\s*>#is', '', $got['body'], -1, $scripts ), LIBXML_NONET | LIBXML_COMPACT );
		libxml_clear_errors();
		libxml_use_internal_errors( $old );
		$body   = $dom->getElementsByTagName( 'body' )->item( 0 );
		$shell  = ! $body instanceof DOMElement || WPBun_AI_Builder_Clone_Html_Static::is_shell( $body, $scripts > 0 );
		$links  = self::links( $dom, $root );
		$until  = microtime( true ) + self::SECONDS;
		$mapped = self::sitemap( $root, $until );
		// The menu's pages first, in the menu's order; then the sitemap's; then what else the home page links.
		$plan           = WPBun_AI_Builder_Clone_Plan::from( array_merge( array_keys( $links['menu'] ), $mapped, array_keys( $links['all'] ) ), $links['menu'] );
		$plan['ready']  = ! $shell;
		$plan['note']   = $shell ? __( 'This website draws its pages with scripts, so there is nothing to read without them. It cannot be copied in the browser.', 'wpbun-ai-builder' ) : '';
		$plan['polish'] = false;

		return array(
			'url'   => $root,
			'plan'  => $plan,
			'found' => array( 'kind' => self::kind( $got['body'] ) ) + self::facts( $dom, $root ),
		);
	}

	/**
	 * The links of the home page to pages of the same website: the menu's (inside a `header` or a `nav`) with their
	 * names, and all of them.
	 *
	 * @param DOMDocument $dom  The home page.
	 * @param string      $root The website's root address.
	 * @return array `menu` (path => name), `all` (path => true).
	 */
	private static function links( DOMDocument $dom, string $root ): array {
		$host = WPBun_AI_Builder_Clone_Link_Map::host( $root );
		$out  = array(
			'menu' => array(),
			'all'  => array(),
		);
		foreach ( $dom->getElementsByTagName( 'a' ) as $a ) {
			$to = WPBun_AI_Builder_Clone_Fetch::join( $root . '/', $a->getAttribute( 'href' ) );
			if ( '' === $to || WPBun_AI_Builder_Clone_Link_Map::host( $to ) !== $host ) {
				continue;
			}
			$path = trim( WPBun_AI_Builder_Clone_Link_Map::key( (string) wp_parse_url( $to, PHP_URL_PATH ) ), '/' );
			if ( '' === $path ) {
				continue;
			}
			$out['all'][ $path ] = true;
			$name                = WPBun_AI_Builder_Clone_Snapshot_Parts::line( $a->textContent, 60 );
			for ( $up = $a->parentNode; $up instanceof DOMElement && '' !== $name && ! isset( $out['menu'][ $path ] ); $up = $up->parentNode ) {
				if ( in_array( strtolower( $up->nodeName ), array( 'header', 'nav' ), true ) ) {
					$out['menu'][ $path ] = $name;
				} elseif ( 'footer' === strtolower( $up->nodeName ) ) {
					break;
				}
			}
		}

		return $out;
	}

	/**
	 * The paths the website's sitemap names.
	 *
	 * @param string $root  The website's root address.
	 * @param float  $until When the reading has to be over.
	 * @return string[]
	 */
	private static function sitemap( string $root, float $until ): array {
		$host  = WPBun_AI_Builder_Clone_Link_Map::host( $root );
		$queue = array( $root . '/sitemap.xml', $root . '/sitemap_index.xml', $root . '/wp-sitemap.xml' );
		$paths = array();
		$read  = 0;
		while ( array() !== $queue && $read < self::SITEMAPS && count( $paths ) < self::ADDRESSES && microtime( true ) < $until - 1 ) {
			$got = WPBun_AI_Builder_Clone_Fetch::get( (string) array_shift( $queue ), self::SITEMAP_BYTES, (int) max( 1, min( 10, $until - microtime( true ) ) ) );
			if ( is_wp_error( $got ) || false === stripos( $got['body'], '<loc' ) ) {
				continue;
			}
			++$read;
			$index = false !== stripos( $got['body'], '<sitemapindex' );
			// The first sitemap that answers is the website's: the other usual names are not asked.
			$queue = 1 === $read ? array() : $queue;
			preg_match_all( '#<loc>\s*(?:<!\[CDATA\[)?\s*([^<\]\s]+)#i', $got['body'], $found );
			foreach ( $found[1] as $loc ) {
				$loc = html_entity_decode( $loc, ENT_QUOTES | ENT_XML1, 'UTF-8' );
				if ( WPBun_AI_Builder_Clone_Link_Map::host( $loc ) !== $host || 1 !== preg_match( '#^https?://#i', $loc ) ) {
					continue;
				}
				if ( $index ) {
					$queue[] = $loc;
				} elseif ( count( $paths ) < self::ADDRESSES ) {
					$paths[] = trim( WPBun_AI_Builder_Clone_Link_Map::key( (string) wp_parse_url( $loc, PHP_URL_PATH ) ), '/' );
				}
			}
		}

		return $paths;
	}

	/**
	 * The kind of business the page's structured data names ("HousePainter" becomes "House painter"), or ''.
	 *
	 * @param string $html The home page.
	 */
	public static function kind( string $html ): string {
		preg_match_all( '#<script\b[^>]*type=["\']application/ld\+json["\'][^>]*>(.*?)</script\s*>#is', substr( $html, 0, 2000000 ), $blocks );
		$plain = array( 'Organization', 'LocalBusiness', 'WebSite', 'WebPage', 'Corporation', 'Thing', 'Place', 'Service', 'Person', 'ImageObject', 'BreadcrumbList', 'ListItem', 'PostalAddress', 'FAQPage', 'Question', 'Answer', 'AggregateRating', 'Review', 'Rating', 'Offer', 'SearchAction', 'GeoCoordinates', 'OpeningHoursSpecification', 'City', 'State', 'Country', 'AdministrativeArea', 'ContactPoint', 'OfferCatalog', 'ItemList', 'HomeAndConstructionBusiness', 'ProfessionalService', 'Brand', 'CollectionPage', 'Article', 'BlogPosting', 'Product', 'GeoCircle', 'EntryPoint', 'ReadAction', 'VideoObject', 'HowTo', 'HowToStep' );
		foreach ( array_slice( $blocks[1], 0, 12 ) as $block ) {
			if ( preg_match_all( '/"@type"\s*:\s*(?:\[\s*)?"([A-Za-z]{3,40})"/', $block, $types ) ) {
				foreach ( $types[1] as $type ) {
					if ( ! in_array( $type, $plain, true ) ) {
						return ucfirst( strtolower( trim( (string) preg_replace( '/(?<=[a-z])(?=[A-Z])/', ' ', $type ) ) ) );
					}
				}
			}
		}

		return '';
	}

	/**
	 * The few facts the Business step starts from.
	 *
	 * @param DOMDocument $dom  The home page.
	 * @param string      $root The website's root address.
	 */
	private static function facts( DOMDocument $dom, string $root ): array {
		$line  = array( 'WPBun_AI_Builder_Clone_Snapshot_Parts', 'line' );
		$meta  = array();
		foreach ( $dom->getElementsByTagName( 'meta' ) as $tag ) {
			$name = strtolower( $tag->getAttribute( 'property' ) . $tag->getAttribute( 'name' ) );
			if ( '' !== $name && ! isset( $meta[ $name ] ) ) {
				$meta[ $name ] = $tag->getAttribute( 'content' );
			}
		}
		$title = $dom->getElementsByTagName( 'title' )->item( 0 );
		$parts = preg_split( '/\s+[|\x{2013}\x{2014}\x{00B7}-]\s+/u', $title ? (string) $title->textContent : '' );
		$name  = $line( $meta['og:site_name'] ?? '', 80 );
		$found = array(
			// The shortest part of the title is, nearly always, the name ("Painting in Town | Name").
			'name'        => '' !== $name ? $name : $line( is_array( $parts ) && array() !== $parts ? min( array_map( 'strlen', $parts ) ) === strlen( end( $parts ) ) ? end( $parts ) : $parts[0] : '', 80 ),
			'description' => $line( $meta['description'] ?? ( $meta['og:description'] ?? '' ), 1200 ),
			'phone'       => '',
			'email'       => '',
			'url'         => $root,
		);
		foreach ( $dom->getElementsByTagName( 'a' ) as $a ) {
			$href = trim( $a->getAttribute( 'href' ) );
			if ( '' === $found['phone'] && 0 === stripos( $href, 'tel:' ) ) {
				$found['phone'] = $line( (string) preg_replace( '/[^0-9+() .-]/', '', rawurldecode( substr( $href, 4 ) ) ), 30 );
			} elseif ( '' === $found['email'] && 0 === stripos( $href, 'mailto:' ) ) {
				$mail           = sanitize_email( (string) strtok( rawurldecode( substr( $href, 7 ) ), '?' ) );
				$found['email'] = is_email( $mail ) ? $mail : '';
			}
		}

		return $found;
	}
}
