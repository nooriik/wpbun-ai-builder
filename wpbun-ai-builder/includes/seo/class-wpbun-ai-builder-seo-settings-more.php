<?php
/**
 * The site-wide SEO settings added in round 12, so that a small business site needs no SEO plugin. They are kept in
 * the same option as the others (WPBun_AI_Builder_Seo_Settings), so set_site_seo writes them, get_seo reads them
 * and undo_change takes them back.
 *
 *   home_title, home_description   the home page's title and description (empty: the home pattern, the page's own)
 *   kind_titles                    a title pattern per kind of page: post type => pattern with %title%
 *   noindex                        kept out of search results: search, tags, categories, dates, authors, attachments
 *   attachments                    redirect (a picture's own page goes to the page it is on, or to the file) or keep
 *   sitemap                        on, skip (kinds left out), exclude (page ids left out)
 *   robots                         extra (lines added to robots.txt), ai (crawler => allow or block)
 *   social                         twitter (@handle), facebook (the page's address)
 *   rating                         value, count and source of the business's rating, only as the owner gave them
 *   llms                           on (/llms.txt), full (/llms-full.txt), intro (a few words of the owner's), exclude
 *                                  (page ids left out of both; apart from sitemap.exclude). true or false sets `on`.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * More site-wide SEO settings.
 */
final class WPBun_AI_Builder_Seo_Settings_More {

	/**
	 * The AI crawlers robots.txt can name, each with what it is.
	 */
	const AI_BOTS = array(
		'GPTBot'          => 'OpenAI, training',
		'OAI-SearchBot'   => 'ChatGPT search',
		'ClaudeBot'       => 'Anthropic, training',
		'Claude-SearchBot' => 'Claude search',
		'Google-Extended' => 'Google Gemini, training (not Google Search)',
		'Applebot-Extended' => 'Apple, training (not Siri or Spotlight)',
		'PerplexityBot'   => 'Perplexity search',
		'CCBot'           => 'Common Crawl, used for training',
		'Bytespider'      => 'ByteDance, training',
		'meta-externalagent' => 'Meta, training',
	);

	/**
	 * The kinds of page `noindex` names, with what it keeps out of search results by default.
	 */
	const NOINDEX = array(
		'search'      => true,
		'tags'        => false,
		'categories'  => false,
		'dates'       => true,
		'authors'     => true,
		'attachments' => true,
	);

	/**
	 * The settings of a site that stored none.
	 */
	public static function defaults(): array {
		return array(
			'home_title'       => '',
			'home_description' => '',
			'kind_titles'      => array(),
			'noindex'          => self::NOINDEX,
			'attachments'      => 'redirect',
			'sitemap'          => array(
				'on'      => true,
				'skip'    => array(),
				'exclude' => array(),
			),
			'robots'           => array(
				'extra' => '',
				'ai'    => array(),
			),
			'social'           => array(
				'twitter'  => '',
				'facebook' => '',
			),
			'rating'           => array(),
			// Round 10: /llms.txt, the list of pages for AI assistants (WPBun_AI_Builder_Seo_Llms). On unless switched off.
			'llms'             => array(
				'on'      => true,
				'full'    => true,
				'intro'   => '',
				'exclude' => array(),
			),
		);
	}

	/**
	 * One setting checked, or null when it is not one of these.
	 *
	 * @param string $key   The setting.
	 * @param mixed  $value What was sent.
	 * @param array  $out   The settings so far.
	 * @return mixed|WP_Error|null
	 */
	public static function clean( string $key, $value, array $out ) {
		switch ( $key ) {
			case 'home_title':
				return self::line( $value, 70, 'home_title is a line of at most 70 characters; "" uses the home pattern.' );
			case 'home_description':
				return self::line( $value, WPBun_AI_Builder_Seo_Text::DESCRIPTION_CHARS, 'home_description is one or two sentences, at most ' . WPBun_AI_Builder_Seo_Text::DESCRIPTION_CHARS . ' characters; "" uses the page\'s own.' );
			case 'kind_titles':
				return self::kind_titles( $value );
			case 'noindex':
				return self::switches( $value, (array) ( $out['noindex'] ?? self::NOINDEX ) );
			case 'attachments':
				return in_array( $value, array( 'redirect', 'keep' ), true ) ? $value : self::bad( 'attachments is redirect (a picture\'s own page goes to the page it is on) or keep.' );
			case 'sitemap':
				return self::sitemap( $value, (array) ( $out['sitemap'] ?? array() ) );
			case 'robots':
				return WPBun_AI_Builder_Seo_Robots_Rules::clean( $value, (array) ( $out['robots'] ?? array() ) );
			case 'social':
				return self::social( $value, (array) ( $out['social'] ?? array() ) );
			case 'rating':
				return self::rating( $value );
			case 'llms':
				return self::llms( $value, (array) ( $out['llms'] ?? array() ) );
		}

		return null;
	}

	/**
	 * A refusal.
	 *
	 * @param string $message What to do instead.
	 */
	public static function bad( string $message ): WP_Error {
		return new WP_Error( 'wpbun_bad_seo', $message, array( 'status' => 400 ) );
	}

	/**
	 * A line of plain text.
	 *
	 * @param mixed  $value What was sent.
	 * @param int    $most  Most characters.
	 * @param string $why   The refusal.
	 * @return string|WP_Error
	 */
	private static function line( $value, int $most, string $why ) {
		$text = is_string( $value ) ? trim( sanitize_text_field( $value ) ) : null;

		return null === $text || WPBun_AI_Builder_Text::length( $text ) > $most ? self::bad( $why ) : $text;
	}

	/**
	 * A title pattern per kind of page.
	 *
	 * @param mixed $value post type => pattern ("" drops it).
	 * @return array|WP_Error
	 */
	private static function kind_titles( $value ) {
		if ( ! is_array( $value ) ) {
			return self::bad( 'kind_titles is an object: kind of page (page, post, or a content type) => pattern with %title%.' );
		}
		$out = array();
		foreach ( $value as $type => $pattern ) {
			if ( ! in_array( $type, WPBun_AI_Builder_Seo_Fields::post_types(), true ) ) {
				return self::bad( 'kind_titles: there is no kind of page "' . $type . '". The kinds: ' . implode( ', ', WPBun_AI_Builder_Seo_Fields::post_types() ) . '.' );
			}
			if ( '' === $pattern ) {
				continue;
			}
			$clean = is_string( $pattern ) ? trim( sanitize_text_field( $pattern ) ) : '';
			if ( false === strpos( $clean, '%title%' ) || false !== strpos( str_replace( array( '%title%', '%site%', '%tagline%', '%sep%' ), '', $clean ), '%' ) || strlen( $clean ) > 120 ) {
				return self::bad( 'kind_titles: a pattern holds %title% and may hold %site%, %tagline% and %sep%, like "%title% in Leeds %sep% %site%".' );
			}
			$out[ $type ] = $clean;
		}

		return $out;
	}

	/**
	 * Switches laid over the ones kept.
	 *
	 * @param mixed $value name => true or false.
	 * @param array $now   The switches kept.
	 * @return array|WP_Error
	 */
	private static function switches( $value, array $now ) {
		if ( ! is_array( $value ) ) {
			return self::bad( 'noindex is an object of ' . implode( ', ', array_keys( self::NOINDEX ) ) . ', each true (kept out of search results) or false.' );
		}
		foreach ( $value as $name => $on ) {
			if ( ! array_key_exists( $name, self::NOINDEX ) || ! is_bool( $on ) ) {
				return self::bad( 'noindex takes ' . implode( ', ', array_keys( self::NOINDEX ) ) . ', each true or false.' );
			}
			$now[ $name ] = $on;
		}

		return $now + self::NOINDEX;
	}

	/**
	 * The sitemap's settings.
	 *
	 * @param mixed $value on, skip, exclude.
	 * @param array $now   The ones kept.
	 * @return array|WP_Error
	 */
	private static function sitemap( $value, array $now ) {
		$now += self::defaults()['sitemap'];
		if ( ! is_array( $value ) || array() !== array_diff( array_keys( $value ), array( 'on', 'skip', 'exclude' ) ) ) {
			return self::bad( 'sitemap is an object: on (true or false), skip (kinds of page left out), exclude (ids of pages left out).' );
		}
		if ( isset( $value['on'] ) ) {
			if ( ! is_bool( $value['on'] ) ) {
				return self::bad( 'sitemap.on is true or false.' );
			}
			$now['on'] = $value['on'];
		}
		if ( isset( $value['skip'] ) ) {
			if ( ! is_array( $value['skip'] ) || array() !== array_diff( $value['skip'], WPBun_AI_Builder_Seo_Fields::post_types() ) ) {
				return self::bad( 'sitemap.skip is a list of kinds of page: ' . implode( ', ', WPBun_AI_Builder_Seo_Fields::post_types() ) . '.' );
			}
			$now['skip'] = array_values( array_unique( $value['skip'] ) );
		}
		if ( isset( $value['exclude'] ) ) {
			if ( ! is_array( $value['exclude'] ) || count( $value['exclude'] ) > 200 || array() !== array_filter( $value['exclude'], static fn( $id ) => ! is_int( $id ) || $id <= 0 ) ) {
				return self::bad( 'sitemap.exclude is a list of page ids (at most 200).' );
			}
			$now['exclude'] = array_values( array_unique( $value['exclude'] ) );
		}

		return $now;
	}

	/**
	 * The settings of llms.txt and llms-full.txt. A plain true or false (as kept before) switches llms.txt.
	 *
	 * @param mixed $value on, full, intro, exclude; or true / false.
	 * @param array $now   The ones kept.
	 * @return array|WP_Error
	 */
	private static function llms( $value, array $now ) {
		$now = array_intersect_key( $now, self::defaults()['llms'] ) + self::defaults()['llms'];
		if ( is_bool( $value ) || 'false' === $value || 'true' === $value ) {
			$now['on'] = true === $value || 'true' === $value;

			return $now;
		}
		if ( ! is_array( $value ) || array() !== array_diff( array_keys( $value ), array( 'on', 'full', 'intro', 'exclude' ) ) ) {
			return self::bad( 'llms is an object: on (serve /llms.txt), full (serve /llms-full.txt, the text of each page), intro (a few sentences of your own, at most 500 characters), exclude (ids of pages left out of both).' );
		}
		foreach ( array( 'on', 'full' ) as $switch ) {
			if ( isset( $value[ $switch ] ) ) {
				if ( ! is_bool( $value[ $switch ] ) ) {
					return self::bad( 'llms.' . $switch . ' is true or false.' );
				}
				$now[ $switch ] = $value[ $switch ];
			}
		}
		if ( isset( $value['intro'] ) ) {
			$intro = is_string( $value['intro'] ) ? trim( sanitize_text_field( $value['intro'] ) ) : null;
			if ( null === $intro || WPBun_AI_Builder_Text::length( $intro ) > 500 ) {
				return self::bad( 'llms.intro is a few plain sentences, at most 500 characters; "" leaves it out.' );
			}
			$now['intro'] = $intro;
		}
		if ( isset( $value['exclude'] ) ) {
			if ( ! is_array( $value['exclude'] ) || count( $value['exclude'] ) > 200 || array() !== array_filter( $value['exclude'], static fn( $id ) => ! is_int( $id ) || $id <= 0 ) ) {
				return self::bad( 'llms.exclude is a list of page ids (at most 200).' );
			}
			$now['exclude'] = array_values( array_unique( $value['exclude'] ) );
		}

		return $now;
	}

	/**
	 * The business's profiles for social cards.
	 *
	 * @param mixed $value twitter, facebook.
	 * @param array $now   The ones kept.
	 * @return array|WP_Error
	 */
	private static function social( $value, array $now ) {
		$now += self::defaults()['social'];
		if ( ! is_array( $value ) || array() !== array_diff( array_keys( $value ), array( 'twitter', 'facebook' ) ) ) {
			return self::bad( 'social is an object: twitter (the handle, like @smithroofing), facebook (the page\'s https address).' );
		}
		if ( isset( $value['twitter'] ) ) {
			$handle = is_string( $value['twitter'] ) ? ltrim( trim( $value['twitter'] ), '@' ) : '!';
			if ( '' !== $handle && 1 !== preg_match( '/^[A-Za-z0-9_]{1,15}$/', $handle ) ) {
				return self::bad( 'social.twitter is a handle of up to 15 letters, digits or _, like @smithroofing.' );
			}
			$now['twitter'] = '' === $handle ? '' : '@' . $handle;
		}
		if ( isset( $value['facebook'] ) ) {
			$url = is_string( $value['facebook'] ) ? trim( $value['facebook'] ) : '!';
			if ( '' !== $url && 1 !== preg_match( '#^https://(www\.|m\.)?(facebook|fb)\.com/[^\s]+$#i', $url ) ) {
				return self::bad( 'social.facebook is the address of the business\'s Facebook page, starting with https://www.facebook.com/.' );
			}
			$now['facebook'] = esc_url_raw( $url );
		}

		return $now;
	}

	/**
	 * The business's rating, only with where it comes from. Never made up: the guide says so.
	 *
	 * @param mixed $value value (1 to 5), count (reviews), source (where the owner has them); {} takes it away.
	 * @return array|WP_Error
	 */
	private static function rating( $value ) {
		if ( is_array( $value ) && array() === $value ) {
			return array();
		}
		$ok = is_array( $value ) && is_numeric( $value['value'] ?? null ) && is_int( $value['count'] ?? null ) && is_string( $value['source'] ?? null );
		if ( ! $ok || (float) $value['value'] < 1 || (float) $value['value'] > 5 || $value['count'] < 1 || '' === trim( $value['source'] ) || count( $value ) > 3 ) {
			return self::bad( 'rating is {"value": 4.8, "count": 37, "source": "Google reviews, as the owner gave them"} from the owner\'s real reviews, or {} for none. Never a made-up rating.' );
		}

		return array(
			'value'  => round( (float) $value['value'], 1 ),
			'count'  => $value['count'],
			'source' => substr( sanitize_text_field( $value['source'] ), 0, 120 ),
		);
	}
}
