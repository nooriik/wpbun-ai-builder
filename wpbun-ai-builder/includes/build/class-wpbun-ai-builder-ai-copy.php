<?php
/**
 * The copy step of a build on a site connected to WPBun: one signed request with the brief, the words of every page
 * back, kept here until the pages are built (docs/wordpress-builder/round-6-ai-build.md).
 *
 * Why one request for the whole site and not one per page: the copy writer's rules and the design's slot map are two
 * cached system blocks, and the brief is the only part that changes. One request reads the brief once and the cached
 * blocks once; a request per page would send the brief again for every page, and the services row, the service
 * pages and the menu have to agree on the same service names, which one answer guarantees. A twelve-page site costs
 * WPBun under one US cent with Haiku. The cost of waiting (30 to 40 seconds) is shown as its own build step.
 *
 * What goes out: the business name, the kind of business, the description, the language, the services, the contact
 * details, the hours and the areas served, and the design's slug. No page, no markup, nothing of the site's
 * content. What comes back is checked here (addresses, pattern names, lengths) and again by the instruction
 * handler when each page is built.
 *
 * The answer is kept in one option, keyed by the brief it was written for. A step that is tried again, a page
 * built again from the overview, and a second build with the same answers reuse it: no second request, no
 * second charge. A changed brief asks again.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The copy WPBun wrote for this site.
 */
final class WPBun_AI_Builder_Ai_Copy {

	const OPTION = WPBun_AI_Builder_Options::AI_COPY;

	/**
	 * The class of a folder above that a build calls (WPBun_AI_Builder_Build_Above): the owner's settings. A name
	 * leaves this table when its folder hands the class over itself, as edit/ does for the signed requests to WPBun
	 * and settings/ now does: the table is empty.
	 */
	const ABOVE = array();

	/**
	 * Whether a build can ask WPBun for its words: a WPBun account's connection, or the owner's own Claude key.
	 */
	public static function available(): bool {
		$client = WPBun_AI_Builder_Build_Above::client();

		return $client::ready();
	}

	/**
	 * What is sent for a brief.
	 *
	 * @param array $brief The checked brief.
	 */
	public static function payload( array $brief ): array {
		$contact = is_array( $brief['contact'] ?? null ) ? $brief['contact'] : array();
		$out     = array();
		foreach ( array( 'phone', 'email', 'street', 'city', 'postcode', 'country', 'hours', 'area' ) as $field ) {
			$out[ $field ] = (string) ( $contact[ $field ] ?? '' );
		}

		$settings = WPBun_AI_Builder_Build_Above::settings();
		$payload  = array(
			'v'      => 1,
			// Round 8: a site started from scratch asks for its plan (pages, sections and words) instead.
			'mode'   => WPBun_AI_Builder_Scratch::is_scratch( WPBun_AI_Builder_Designs::get( (string) ( $brief['design'] ?? '' ) ) ) ? 'plan' : 'build',
			'design' => (string) ( $brief['design'] ?? '' ),
			// Round 9: the quality picked in Settings, as a token (`fast`, `balanced`, `best`), never a model id.
			// It is part of the key of the kept copy: another quality asks WPBun again.
			'model'  => class_exists( $settings ) ? $settings::build_model() : 'balanced',
			'brief'  => array(
				'name'        => (string) ( $brief['name'] ?? '' ),
				'kind'        => (string) ( $brief['business']['label'] ?? '' ),
				'description' => (string) ( $brief['description'] ?? '' ),
				'language'    => (string) ( $brief['language'] ?? '' ),
				'services'    => WPBun_AI_Builder_Own_Content::services( $brief ),
				'contact'     => $out,
			),
		);
		// Round 8: "Anything customers should know?" travels only when the owner wrote something, so the key of a brief
		// without it (and the copy kept for it) stays the same.
		if ( is_string( $brief['notes'] ?? null ) && '' !== trim( $brief['notes'] ) ) {
			$payload['brief']['notes'] = trim( $brief['notes'] );
		}
		// Round 10, Start from a website: the regions and towns WPBun read, and the fingerprints of the source's words.
		$website = 'plan' === $payload['mode'] ? WPBun_AI_Builder_Website::payload( $brief ) : null;
		if ( null !== $website ) {
			$payload['website'] = $website;
		}
		// Round 9, Start from a design: the owner's screenshot travels with the plan request, once.
		// Round 10: for a site started from a website it is the picture of that website, unless the owner chose the plain look.
		$reference = 'plan' === $payload['mode'] && self::pictured( $brief ) ? WPBun_AI_Builder_Reference::payload() : null;
		if ( null !== $reference ) {
			$payload['reference'] = $reference;
		}

		return $payload;
	}

	/**
	 * Whether the kept screenshot belongs to this brief: always, except for a site started from a website whose owner
	 * chose the plain look.
	 *
	 * @param array $brief The checked brief.
	 */
	private static function pictured( array $brief ): bool {
		return class_exists( 'WPBun_AI_Builder_Reference' ) && ( ! is_array( $brief['website'] ?? null ) || WPBun_AI_Builder_Website_Design::follows( $brief ) );
	}

	/**
	 * The key of a brief: the same answers give the same key.
	 *
	 * @param array $brief The checked brief.
	 */
	public static function key( array $brief ): string {
		$payload = self::payload( $brief );
		// Round 9: the screenshot counts by its fingerprint, which stays after the picture itself was sent and dropped.
		unset( $payload['reference'] );
		$hash = 'plan' === $payload['mode'] && self::pictured( $brief ) ? WPBun_AI_Builder_Reference::hash() : '';
		if ( '' !== $hash ) {
			$payload['reference'] = $hash;
		}

		return md5( (string) wp_json_encode( $payload ) );
	}

	/**
	 * The kept copy for this brief, or null.
	 *
	 * @param array $brief The checked brief.
	 * @return array|null `pages`, `menu`, `tagline`, `seo`, `usage`, `at`.
	 */
	public static function stored( array $brief ) {
		$kept = get_option( self::OPTION, array() );

		return is_array( $kept ) && ( $kept['key'] ?? '' ) === self::key( $brief ) && is_array( $kept['pages'] ?? null ) ? $kept : null;
	}

	/**
	 * Ask WPBun for the words, check them and keep them.
	 *
	 * @param array $brief The checked brief.
	 * @return array|WP_Error The kept copy.
	 */
	public static function fetch( array $brief ) {
		$design = WPBun_AI_Builder_Designs::get( (string) ( $brief['design'] ?? '' ) );
		if ( null === $design ) {
			return new WP_Error( 'wpbun_failed', 'No design.' );
		}
		$payload = self::payload( $brief );
		$client  = WPBun_AI_Builder_Build_Above::client();
		$answer  = $client::copy( $payload );
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}
		$clean = WPBun_AI_Builder_Scratch::is_scratch( $design ) ? self::clean_plan( $answer, $design, $brief ) : self::clean( $answer, $design, $brief );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$clean['key'] = self::key( $brief );
		$clean['at']  = time();
		update_option( self::OPTION, $clean, false );
		// Round 9: WPBun has read the screenshot, so the picture is dropped here (its fingerprint stays in the key).
		if ( isset( $payload['reference'] ) ) {
			WPBun_AI_Builder_Reference::spent();
		}

		return $clean;
	}

	/**
	 * WPBun's answer, checked: only pages with a plain address and the design's own patterns, short plain titles,
	 * links that lead somewhere on this site. Anything else is dropped; no page at all is an error.
	 *
	 * @param array                   $answer WPBun's answer.
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 * @return array|WP_Error
	 */
	public static function clean( array $answer, WPBun_AI_Builder_Design $design, array $brief ) {
		return WPBun_AI_Builder_Ai_Copy_Cleaner::clean( $answer, $design, $brief );
	}

	/**
	 * The site's own words WPBun wrote besides the tagline (WPBun's WordPressDesign::SITE_TEXTS): the few words
	 * beside the phone number and the header's button. Only these two are taken from the answer's facts; every
	 * other fact stays the owner's own.
	 *
	 * @param array $answer WPBun's answer.
	 * @return array `phoneLabel` and `headerCta`, each only when WPBun wrote it.
	 */
	public static function labels( array $answer ): array {
		return WPBun_AI_Builder_Ai_Copy_Cleaner::labels( $answer );
	}

	/**
	 * Round 8: WPBun's plan for a site started from scratch, checked (WPBun_AI_Builder_Scratch::clean_plan) and kept
	 * with the pages assembled from it, so the SEO step finds its descriptions as for any kept copy.
	 *
	 * @param array                   $answer WPBun's answer.
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 * @return array|WP_Error
	 */
	public static function clean_plan( array $answer, WPBun_AI_Builder_Design $design, array $brief ) {
		return WPBun_AI_Builder_Ai_Copy_Cleaner::clean_plan( $answer, $design, $brief );
	}

	/**
	 * Whether this site's AI runs on the owner's own key without a WPBun account (no credits to switch to).
	 */
	private static function free(): bool {
		$client = WPBun_AI_Builder_Build_Above::client();

		return $client::free();
	}

	/**
	 * What the build screen says when the copy could not be written, and what to do next.
	 *
	 * @param WP_Error $error What copy() or clean() returned.
	 */
	public static function message( WP_Error $error ): string {
		$data = $error->get_error_data();
		$said = is_array( $data ) && is_string( $data['message'] ?? null ) ? $data['message'] : '';
		switch ( $error->get_error_code() ) {
			case 'wpbun_no_credits':
				return __( 'Your WPBun account has no AI credits left, so the pages were not written. Add credits in WPBun and try again, or build with the sample text now.', 'wpbun-ai-builder' );
			case 'wpbun_over_cap':
				return '' !== $said ? $said : __( 'Writing these pages could cost more than the limit for one build, so nothing was written. Build with the sample text, or ask WPBun support.', 'wpbun-ai-builder' );
			case 'wpbun_not_connected':
				return __( 'WPBun did not accept this site’s key, so the pages were not written. Check the connection under WPBun, Settings, or build with the sample text now.', 'wpbun-ai-builder' );
			case 'wpbun_needs_key':
				return __( 'Add your Claude API key in WPBun AI Builder > Settings > AI, then try again. You can also build with the sample text now.', 'wpbun-ai-builder' );
			case 'wpbun_timeout':
				return __( 'WPBun took too long to answer, so the pages were not written. Try again, or build with the sample text now.', 'wpbun-ai-builder' );
			case 'wpbun_unreachable':
				return __( 'WPBun could not be reached, so the pages were not written. Try again in a minute, or build with the sample text now.', 'wpbun-ai-builder' );
			case 'wpbun_disabled':
				return __( 'Writing pages with AI is not switched on for your WPBun account yet. Build with the sample text now.', 'wpbun-ai-builder' );
			case 'wpbun_own_key':
				// Round 7: the site's own Claude key was refused. Never a silent switch to WPBun credits.
				if ( self::free() ) {
					return __( 'Anthropic did not accept your Claude API key, or it has no credit left, so the pages were not written. Check the key and its credit, then try again. You can also build with the sample text now.', 'wpbun-ai-builder' );
				}
				return 'own_key_no_credit' === ( is_array( $data ) ? ( $data['code'] ?? '' ) : '' )
					? __( 'Your Claude API key has no credit left at Anthropic, so the pages were not written. Add credit in your Anthropic account, or remove the key under WPBun AI Builder > Settings to use WPBun credits, then try again. You can also build with the sample text now.', 'wpbun-ai-builder' )
					: __( 'Anthropic did not accept your Claude API key, so the pages were not written. Check the key under WPBun AI Builder > Settings, or remove it there to use WPBun credits, then try again. You can also build with the sample text now.', 'wpbun-ai-builder' );
		}

		return __( 'WPBun could not write the pages this time. Nothing was changed on your site. Try again, or build with the sample text now.', 'wpbun-ai-builder' );
	}

	/**
	 * The search description WPBun's AI wrote for a built page during the build, or ''. Only while the build that
	 * asked for it is the stored one.
	 *
	 * @param WP_Post $post The page.
	 */
	public static function seo_description( WP_Post $post ): string {
		$brief = WPBun_AI_Builder_Brief_Store::stored();
		$copy  = 'ai' === ( $brief['copy'] ?? '' ) ? self::stored( $brief ) : null;
		if ( null === $copy ) {
			return '';
		}
		// The page visitors see first is kept as `home`, whatever its address.
		$front = 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front', 0 ) === (int) $post->ID;
		$slug  = $front ? 'home' : trim( (string) get_page_uri( $post ), '/' );

		return (string) ( $copy['seo'][ $slug ]['description'] ?? '' );
	}

	/**
	 * Forget the kept copy (a new build with other answers asks again anyway).
	 */
	public static function forget(): void {
		delete_option( self::OPTION );
	}
}
