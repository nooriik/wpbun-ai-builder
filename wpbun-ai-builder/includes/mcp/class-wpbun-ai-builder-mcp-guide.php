<?php
/**
 * The design guide: what Claude needs to build a page well. Claude writes no blocks and no HTML. It picks sections
 * of the design in use and fills their content; the plugin renders and checks them. So the guide is what
 * design.json holds for each section (what it is for, the shape of its content, the limits, the pictures) with one
 * filled example, the page kinds with their recommended sections, and the rules of writing.
 *
 * Pure PHP over WPBun_AI_Builder_Design: no WordPress function is used here.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The design guide.
 */
final class WPBun_AI_Builder_Mcp_Guide {

	/**
	 * Most sections described in one answer.
	 */
	const MAX_NAMES = 12;

	/**
	 * The rules of writing, as Claude gets them.
	 *
	 * @return string[]
	 */
	public static function rules(): array {
		return array(
			'Write for the customer of the business, in the language of the site. Short sentences, plain words.',
			'Use only facts from get_site or from the owner. Never invent a phone number, an address, a price, a review, a rating, a number of customers or years, a name, a licence or an award. Ask the owner, or leave the section out.',
			'Do not use a section that needs facts you do not have: no testimonials without real quotes, no price list without real prices, no team without real people.',
			'Stay inside each field\'s character limit (limits.texts) and each list\'s size (limits.lists). A headline says one thing.',
			'No filler ("seamlessly", "high-quality solutions", "we pride ourselves", "look no further").',
			'One main heading per page: the first section of a page comes from the page kind\'s "first" list, or is page-header.',
			'A page has three to six sections, in the order the page kind recommends, and ends with a call to action.',
			'Every picture has an "alt" that says what is in it.',
			'Pages are drafts until the owner says to publish.',
		);
	}

	/**
	 * How content is written, field by field.
	 *
	 * @return string[]
	 */
	public static function content_rules(): array {
		return array(
			'text'    => 'A text field is plain text. Only these tags are kept: em, strong, br, a.',
			'link'    => 'A link ({label, href}) leads to a page of this site ("/contact/"), a place on the page ("#prices"), "tel:+441134960000", "mailto:name@example.com", or an https address.',
			'picture' => 'A picture is {"src": "/images/name.jpg", "alt": "..."} with a src taken from an example (the design\'s own pictures), or {"id": <number from list_media>, "alt": "..."} for one of the media library. Leave an optional picture out to show none.',
			'shape'   => 'In "content", "name?" is an optional field, "[...]" a list, "{...}" an object. Send only the fields the shape lists.',
			'example' => 'Every example is valid as it stands and shows the shape. Its words are sample text: replace all of them.',
		);
	}

	/**
	 * The sections Claude may place on a page: not the header and footer, not the pages only the owner writes.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return array[] Name => its entry in design.json.
	 */
	public static function sections( WPBun_AI_Builder_Design $design ): array {
		$out = array();
		foreach ( $design->patterns() as $name ) {
			$info = $design->pattern_info( (string) $name );
			if ( isset( $info['part'] ) || ! empty( $info['placeholder'] ) ) {
				continue;
			}
			$out[ (string) $name ] = $info;
		}

		return $out;
	}

	/**
	 * One part of the guide.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $in     `part`, `names`, `category`.
	 * @return array|string The part, or a sentence that says what to correct.
	 */
	public static function part( WPBun_AI_Builder_Design $design, array $in ) {
		$part = (string) ( $in['part'] ?? 'overview' );
		$out  = array(
			'design' => array(
				'slug'    => $design->slug(),
				'name'    => $design->name(),
				'version' => $design->version(),
			),
			'part'   => $part,
		);
		if ( 'sections' === $part ) {
			$sections = self::described( $design, (array) ( $in['names'] ?? array() ), (string) ( $in['category'] ?? '' ) );

			return is_string( $sections ) ? $sections : $out + array( 'sections' => $sections );
		}
		if ( 'pages' === $part ) {
			return $out + array( 'pages' => self::pages( $design ) );
		}
		if ( 'custom' === $part ) {
			return $out + WPBun_AI_Builder_Mcp_Guide_Custom::part();
		}
		if ( 'popups' === $part ) {
			return $out + WPBun_AI_Builder_Mcp_Guide_Popups::part();
		}
		/**
		 * A part of the guide the plugin does not have itself (the add-ons, the shop and bookings of WPBun AI
		 * Builder Pro): an array to answer with, or null.
		 *
		 * @param array|null              $more   Null.
		 * @param string                  $part   The part asked for.
		 * @param WPBun_AI_Builder_Design $design The design.
		 */
		$more = function_exists( 'apply_filters' ) ? apply_filters( 'wpbun_ai_builder_mcp_guide_part', null, $part, $design ) : null;
		if ( is_array( $more ) ) {
			return $out + $more;
		}
		if ( 'blog' === $part ) {
			return $out + WPBun_AI_Builder_Mcp_Guide_Blog::part();
		}
		if ( 'seo' === $part ) {
			return $out + WPBun_AI_Builder_Mcp_Guide_Seo::part();
		}
		if ( 'matching' === $part ) {
			return $out + WPBun_AI_Builder_Mcp_Guide_Match::part( $design );
		}
		if ( 'writing' === $part ) {
			return $out + array(
				'rules'   => self::rules(),
				'content' => self::content_rules(),
			);
		}

		return $out + self::overview( $design );
	}

	/**
	 * The overview: the categories and every section in a line.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 */
	private static function overview( WPBun_AI_Builder_Design $design ): array {
		$sections = array();
		foreach ( self::sections( $design ) as $name => $info ) {
			$summary    = (string) ( $info['description'] ?? '' );
			$sections[] = array(
				'name'     => $name,
				'title'    => (string) ( $info['title'] ?? $name ),
				'category' => (string) ( $info['category'] ?? '' ),
				'suits'    => array_values( (array) ( $info['suits'] ?? array() ) ),
				'summary'  => strlen( $summary ) > 160 ? substr( $summary, 0, 157 ) . '...' : $summary,
			);
		}

		return array(
			'categories' => $design->pattern_categories(),
			'sections'   => $sections,
			'next'       => 'Call get_design_guide with part "pages" for the page kinds and their recommended sections, part "sections" with up to ' . self::MAX_NAMES . ' names (or one category) for the content shape, limits and an example of each, part "writing" for the rules, and part "matching" when you build from a screenshot or another website. Read "sections" for every section before you use it.',
		);
	}

	/**
	 * Sections in full: by name, or of one category.
	 *
	 * @param WPBun_AI_Builder_Design $design   The design.
	 * @param array                   $names    Section names.
	 * @param string                  $category A category, when no names are given.
	 * @return array[]|string
	 */
	private static function described( WPBun_AI_Builder_Design $design, array $names, string $category ) {
		$all = self::sections( $design );
		if ( array() === $names && '' !== $category ) {
			foreach ( $all as $name => $info ) {
				if ( $category === ( $info['category'] ?? '' ) ) {
					$names[] = $name;
				}
			}
			if ( array() === $names ) {
				return 'There is no category "' . substr( (string) preg_replace( '/[^a-z0-9-]/', '?', $category ), 0, 40 ) . '". The categories are: ' . implode( ', ', array_keys( $design->pattern_categories() ) ) . '.';
			}
		}
		if ( array() === $names ) {
			return 'Give "names" (up to ' . self::MAX_NAMES . ' section names from the overview) or one "category".';
		}
		$out = array();
		foreach ( array_slice( array_values( $names ), 0, self::MAX_NAMES ) as $name ) {
			if ( ! is_string( $name ) || ! isset( $all[ $name ] ) ) {
				return 'The design ' . $design->name() . ' has no section "' . substr( (string) preg_replace( '/[^a-z0-9-]/', '?', (string) ( is_string( $name ) ? $name : '' ) ), 0, 60 ) . '". Call get_design_guide with part "overview" for the names.';
			}
			$out[] = self::section( $design, $name, $all[ $name ] );
		}

		return $out;
	}

	/**
	 * One section in full.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param string                  $name   The section.
	 * @param array                   $info   Its entry in design.json.
	 */
	public static function section( WPBun_AI_Builder_Design $design, string $name, array $info ): array {
		return array(
			'name'        => $name,
			'title'       => (string) ( $info['title'] ?? $name ),
			'description' => (string) ( $info['description'] ?? '' ),
			'suits'       => array_values( (array) ( $info['suits'] ?? array() ) ),
			'content'     => (string) ( $info['content'] ?? '' ),
			'limits'      => array(
				'texts'  => (object) (array) ( $info['texts'] ?? array() ),
				'lists'  => (object) (array) ( $info['lists'] ?? array() ),
				'images' => (object) (array) ( $info['images'] ?? array() ),
			),
			// What the section shows by itself from the site's facts (start_site): not part of its content.
			'shows_facts' => array_values( (array) ( $info['site'] ?? array() ) ),
			'example'     => (object) (array) $design->sample( $name )['content'],
		) + ( isset( WPBun_AI_Builder_Mcp_Guide_Match::TIPS[ $design->slug() ][ $name ] ) ? array( 'tip' => WPBun_AI_Builder_Mcp_Guide_Match::TIPS[ $design->slug() ][ $name ] ) : array() );
	}

	/**
	 * The page kinds of the design with their recommended sections.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return array[]
	 */
	public static function pages( WPBun_AI_Builder_Design $design ): array {
		$manifest = $design->manifest();
		$known    = self::sections( $design );
		$out      = array();
		foreach ( (array) ( $manifest['scratch']['pages'] ?? array() ) as $kind => $page ) {
			$out[] = array(
				'kind'     => (string) $kind,
				'title'    => (string) ( $page['title'] ?? '' ),
				'path'     => (string) ( $page['slug'] ?? '' ),
				'home'     => ! empty( $page['front_page'] ),
				'optional' => ! empty( $page['optional'] ) || isset( $page['needs'] ),
				'first'    => array_values( (array) ( $page['first'] ?? array( (string) ( $page['default'][0] ?? '' ) ) ) ),
				'sections' => array_values( array_intersect( (array) ( $page['default'] ?? array() ), array_keys( $known ) ) ),
			);
		}
		if ( array() !== $out ) {
			return $out;
		}
		// A design without page kinds of its own: the pages of its sample site.
		foreach ( $design->plan() as $page ) {
			$sections = array_values( array_intersect( array_column( (array) $page['sections'], 'pattern' ), array_keys( $known ) ) );
			$out[]    = array(
				'kind'     => (string) $page['slug'],
				'title'    => (string) $page['title'],
				'path'     => (string) $page['slug'],
				'home'     => ! empty( $page['front_page'] ),
				'optional' => false,
				'first'    => array_slice( $sections, 0, 1 ),
				'sections' => $sections,
			);
		}

		return $out;
	}

	/**
	 * Check the sections of a page or one section against the design.
	 *
	 * @param WPBun_AI_Builder_Design $design   The design.
	 * @param array[]                 $sections Each `section`, `content`.
	 * @return string '' when they fit, else what to correct.
	 */
	public static function check( WPBun_AI_Builder_Design $design, array $sections ): string {
		$known    = self::sections( $design );
		$problems = array();
		foreach ( $sections as $section ) {
			$name = (string) ( $section['section'] ?? '' );
			if ( ! isset( $known[ $name ] ) ) {
				$problems[] = 'The design ' . $design->name() . ' has no section "' . substr( (string) preg_replace( '/[^a-z0-9-]/', '?', $name ), 0, 60 ) . '". Call get_design_guide with part "overview" for the names.';
				continue;
			}
			$problems = array_merge( $problems, WPBun_AI_Builder_Mcp_Content_Check::problems( $name, $known[ $name ], $section['content'] ?? array() ) );
		}

		return implode( ' ', array_slice( $problems, 0, WPBun_AI_Builder_Mcp_Content_Check::MAX_PROBLEMS ) );
	}
}
