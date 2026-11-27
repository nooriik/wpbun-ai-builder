<?php
/**
 * The SEO tags of a page, once each: the document title and its separator, the canonical address, and in the head
 * the meta description, the one rel=canonical, the Open Graph and Twitter tags, the verification codes and the
 * JSON-LD script. Also the two hints for a fast first screen: one eager picture, the text font asked for early.
 *
 * Nothing of this is printed while a real SEO plugin is active.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Title and head tags.
 */
final class WPBun_AI_Builder_Seo_Head_Tags {

	/**
	 * The document title.
	 *
	 * @param mixed $title What an earlier filter decided ('' for none).
	 * @return mixed
	 */
	public static function title( $title ) {
		if ( ! WPBun_AI_Builder_Seo::active() || is_feed() || is_admin() ) {
			return $title;
		}
		$own = WPBun_AI_Builder_Seo_Head_Context::context()['title'];

		return '' === $own ? $title : $own;
	}

	/**
	 * The separator WordPress puts between the parts of a title it makes itself.
	 *
	 * @param mixed $separator WordPress's separator.
	 * @return mixed
	 */
	public static function separator( $separator ) {
		return WPBun_AI_Builder_Seo::active() ? WPBun_AI_Builder_Seo_Settings::separator() : $separator;
	}

	/**
	 * The canonical address of a post: the field when it is filled in.
	 *
	 * @param mixed $url  WordPress's own.
	 * @param mixed $post The post.
	 * @return mixed
	 */
	public static function canonical_of( $url, $post ) {
		if ( ! $post instanceof WP_Post || ! WPBun_AI_Builder_Seo::active() ) {
			return $url;
		}
		$own = (string) get_post_meta( $post->ID, WPBun_AI_Builder_Seo_Fields::FIELDS['canonical'][0], true );

		return '' === $own ? $url : $own;
	}

	/**
	 * Print the description, the canonical address, the social tags, the verification codes and the JSON-LD.
	 */
	public static function head(): void {
		if ( ! WPBun_AI_Builder_Seo::active() || is_feed() ) {
			return;
		}
		// The only canonical tag on the page is the one printed below.
		remove_action( 'wp_head', 'rel_canonical' );

		$context = WPBun_AI_Builder_Seo_Head_Context::context();
		$lines   = array();
		if ( '' !== $context['description'] ) {
			$lines[] = '<meta name="description" content="' . esc_attr( $context['description'] ) . '" />';
		}
		if ( '' !== $context['canonical'] ) {
			$lines[] = '<link rel="canonical" href="' . esc_url( $context['canonical'] ) . '" />';
			$lines = array_merge( $lines, self::alternates( $context ) );
		}
		if ( ! in_array( $context['kind'], array( '404', 'search' ), true ) && '' !== $context['social_title'] ) {
			$lines = array_merge( $lines, self::social( $context ) );
		}
		if ( is_front_page() ) {
			$verify = WPBun_AI_Builder_Seo_Settings::settings()['verify'];
			$names  = array(
				'google'    => 'google-site-verification',
				'bing'      => 'msvalidate.01',
				'pinterest' => 'p:domain_verify',
				'yandex'    => 'yandex-verification',
			);
			foreach ( $names as $engine => $name ) {
				if ( '' !== (string) ( $verify[ $engine ] ?? '' ) ) {
					$lines[] = '<meta name="' . $name . '" content="' . esc_attr( $verify[ $engine ] ) . '" />';
				}
			}
		}
		$graph = WPBun_AI_Builder_Seo_Schema_Graph::graph( $context );
		if ( array() !== $graph ) {
			$json = wp_json_encode(
				array(
					'@context' => 'https://schema.org',
					'@graph'   => $graph,
				),
				JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
			);
			if ( is_string( $json ) && '' !== $json ) {
				$lines[] = '<script type="application/ld+json" class="wpbun-seo-schema">' . $json . '</script>';
			}
		}
		if ( array() !== $lines ) {
			echo "\n<!-- SEO: WPBun AI Builder -->\n" . implode( "\n", $lines ) . "\n<!-- /SEO -->\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- Every value is escaped where its line is made.
		}
	}

	/**
	 * The Open Graph and Twitter tags of a page: title, description, address, picture with its size.
	 *
	 * @param array $context The page in view.
	 * @return string[] The tags, each escaped.
	 */
	private static function social( array $context ): array {
		$lines = array();
		$og    = array(
			'og:locale'    => str_replace( '-', '_', (string) get_bloginfo( 'language' ) ),
			'og:type'      => $context['type'],
			'og:title'     => $context['social_title'],
			'og:url'       => '' !== $context['canonical'] ? $context['canonical'] : '',
			'og:site_name' => wp_specialchars_decode( (string) get_option( 'blogname', '' ), ENT_QUOTES ),
		);
		if ( '' !== $context['social_description'] ) {
			$og['og:description'] = $context['social_description'];
		}
		$image = $context['image'];
		if ( is_array( $image ) ) {
			$og['og:image'] = $image['url'];
			if ( $image['width'] > 0 && $image['height'] > 0 ) {
				$og['og:image:width']  = (string) $image['width'];
				$og['og:image:height'] = (string) $image['height'];
			}
			if ( '' !== $image['alt'] ) {
				$og['og:image:alt'] = $image['alt'];
			}
		}
		if ( 'article' === $context['type'] && $context['post'] instanceof WP_Post ) {
			$og['article:published_time'] = (string) get_post_time( 'c', true, $context['post'] );
			$og['article:modified_time']  = (string) get_post_modified_time( 'c', true, $context['post'] );
			$og['article:publisher']      = (string) ( WPBun_AI_Builder_Seo_Settings::settings()['social']['facebook'] ?? '' );
		}
		foreach ( $og as $property => $value ) {
			if ( '' !== $value ) {
				$lines[] = '<meta property="' . esc_attr( $property ) . '" content="' . esc_attr( $value ) . '" />';
			}
		}
		$twitter = array(
			'twitter:card'        => is_array( $image ) && $image['width'] >= 600 ? 'summary_large_image' : 'summary',
			'twitter:title'       => $context['social_title'],
			'twitter:description' => $context['social_description'],
			'twitter:image'       => is_array( $image ) ? $image['url'] : '',
			'twitter:site'        => (string) ( WPBun_AI_Builder_Seo_Settings::settings()['social']['twitter'] ?? '' ),
		);
		foreach ( $twitter as $name => $value ) {
			if ( '' !== $value ) {
				$lines[] = '<meta name="' . esc_attr( $name ) . '" content="' . esc_attr( $value ) . '" />';
			}
		}

		return $lines;
	}

	/**
	 * How many pictures of a page load at once: the first one.
	 *
	 * @param mixed $count What WordPress would do.
	 * @return int
	 */
	public static function eager_pictures( $count ) {
		return is_admin() ? (int) $count : 1;
	}

	/**
	 * Ask the browser for the design's text font early, so the first words show in it. The file is the plugin's
	 * own; `font-display: swap` in the design's stylesheet shows the words at once either way.
	 */
	public static function preload_font(): void {
		$design = WPBun_AI_Builder_Plugin::active_design();
		$fonts  = null === $design ? array() : (array) ( $design->manifest()['fonts'] ?? array() );
		foreach ( $fonts as $font ) {
			foreach ( is_array( $font['faces'] ?? null ) ? $font['faces'] : array() as $face ) {
				$file = is_array( $face ) && is_string( $face['file'] ?? null ) ? $face['file'] : '';
				if ( 'latin' === ( $face['subset'] ?? '' ) && 'normal' === ( $face['style'] ?? 'normal' ) && 1 === preg_match( '#^fonts/[A-Za-z0-9._-]+\.woff2$#', $file ) && is_file( $design->dir() . '/' . $file ) ) {
					echo '<link rel="preload" as="font" type="font/woff2" href="' . esc_url( $design->file_url( $file ) ) . '" crossorigin />' . "\n";

					return;
				}
			}
		}
	}

	/**
	 * The same page in other languages, for hreflang: language code ("en-GB", "x-default") => address. A translation
	 * plugin, or a site that keeps a page per language, fills the filter; nothing is printed by default.
	 *
	 * @param array $context The page in view.
	 * @return string[] Link tags.
	 */
	private static function alternates( array $context ): array {
		/**
		 * The page in other languages: code => address.
		 *
		 * @param array $alternates Code => address. Empty by default.
		 * @param array $context    The page in view.
		 */
		$alternates = (array) apply_filters( 'wpbun_ai_builder_seo_alternates', array(), $context );
		$lines      = array();
		foreach ( $alternates as $code => $url ) {
			if ( is_string( $code ) && 1 === preg_match( '/^([a-z]{2,3}(-[A-Za-z]{2,4})?|x-default)$/', $code ) && is_string( $url ) && '' !== $url ) {
				$lines[] = '<link rel="alternate" hreflang="' . esc_attr( $code ) . '" href="' . esc_url( $url ) . '" />';
			}
		}

		return $lines;
	}
}
