<?php
/**
 * The sections a page made by create_seo_page of protocol 2 is built from: its top with the breadcrumb trail, then
 * what its kind needs (a service's details, an area's places, a list of questions), the owner's trust entries and
 * a closing call. Each role has a pattern (PATTERNS of WPBun_AI_Builder_Protocol2_Seo, or `dynamic.seo.<role>` of
 * design.json); a role the design has no pattern for is left out unless the kind of page needs it.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The sections of a page made to be found.
 */
final class WPBun_AI_Builder_Protocol2_Seo_Page_Sections {

	/**
	 * The pattern for one role of the page, or an error.
	 *
	 * @param WPBun_AI_Builder_Design $design The design in use.
	 * @param string                  $role   A key of PATTERNS.
	 * @return string|WP_Error
	 */
	private static function pattern_for( $design, string $role ) {
		$name = $design->dynamic( 'seo.' . $role );
		$name = is_string( $name ) ? $name : WPBun_AI_Builder_Protocol2_Seo::PATTERNS[ $role ];
		if ( null === $design->pattern_file( $name ) ) {
			/* translators: 1: design name, 2: pattern name. */
			return new WP_Error( 'wpbun_not_in_design', sprintf( __( 'The design %1$s has no section %2$s for this kind of page.', 'wpbun-ai-builder' ), $design->name(), $name ) );
		}

		return $name;
	}

	/**
	 * The patterns of the design in use, by role. A role the page's kind needs and the design does not have is an
	 * error; another one the design does not have stays in the list as its error, and its section is left out.
	 *
	 * @param string $kind service, area or faq.
	 * @return array|WP_Error Role => pattern, or the error of that role.
	 */
	public static function patterns( string $kind ) {
		$design = WPBun_AI_Builder_Plugin::active_design();
		if ( null === $design ) {
			return new WP_Error( 'wpbun_no_design', __( 'This site has no design from the AI builder yet. Build the website first.', 'wpbun-ai-builder' ) );
		}
		$patterns = array();
		foreach ( array_keys( WPBun_AI_Builder_Protocol2_Seo::PATTERNS ) as $role ) {
			$patterns[ $role ] = self::pattern_for( $design, $role );
		}
		$need = array( 'header' );
		$need = array_merge( $need, 'service' === $kind ? array( 'service' ) : ( 'area' === $kind ? array( 'text', 'area' ) : array( 'questions' ) ) );
		foreach ( $need as $role ) {
			if ( is_wp_error( $patterns[ $role ] ) ) {
				return $patterns[ $role ];
			}
		}

		return $patterns;
	}

	/**
	 * The sections of the page, in order, for create_page.
	 *
	 * @param array $page     The checked input (WPBun_AI_Builder_Protocol2_Seo_Page_Input::check()).
	 * @param array $patterns What patterns() gave.
	 * @param array $in       The instruction (`eyebrow`, `intro`).
	 * @return array[]
	 */
	public static function of( array $page, array $patterns, array $in ): array {
		$kind = $page['kind'];
		$key  = str_replace( '-', '', $page['slug'] );
		$key  = is_numeric( $key[0] ?? '0' ) ? 'p' . $key : $key;
		$has  = static function ( string $role ) use ( $patterns ): bool {
			return ! is_wp_error( $patterns[ $role ] );
		};
		$all  = array(
			'top'       => self::top( $page, $in ),
			'about'     => array() !== $page['paragraphs'] && $has( 'text' ) ? self::about( $page ) : null,
			'info'      => 'service' === $kind ? self::service( $page ) : null,
			'where'     => 'area' === $kind ? self::area( $page ) : null,
			'questions' => 'service' !== $kind && array() !== $page['questions'] ? self::questions( $page ) : null,
			'trust'     => array() !== $page['trust'] && $has( 'trust' ) ? array( 'trust', array( 'items' => $page['trust'] ) ) : null,
			'close'     => 'service' !== $kind && null !== $page['button'] && $has( 'close' ) ? self::close( $page ) : null,
		);
		$out  = array();
		foreach ( array_filter( $all ) as $name => $section ) {
			$out[] = array(
				'pattern' => $patterns[ $section[0] ],
				'key'     => $key . '.' . $name,
				'content' => $section[1],
			);
		}

		return $out;
	}

	/**
	 * The top of the page: its heading and the trail Home › parent › this page.
	 *
	 * @param array $page The checked input.
	 * @param array $in   The instruction.
	 * @return array The role and the content.
	 */
	private static function top( array $page, array $in ): array {
		$eyebrows = array(
			'service' => __( 'Our services', 'wpbun-ai-builder' ),
			'area'    => __( 'Areas we serve', 'wpbun-ai-builder' ),
			'faq'     => __( 'Questions', 'wpbun-ai-builder' ),
		);
		$eyebrow  = WPBun_AI_Builder_Protocol2_Seo_Page_Input::words_of( $in['eyebrow'] ?? '', 40 );
		$hub      = $page['hub'];

		return array(
			'header',
			array_filter(
				array(
					'eyebrow' => '' !== $eyebrow ? $eyebrow : $eyebrows[ $page['kind'] ],
					'title'   => $page['title'],
					'text'    => WPBun_AI_Builder_Protocol2_Seo_Page_Input::words_of( $in['intro'] ?? '', 240 ),
				),
				'strlen'
			) + array(
				// The trail Home › parent › this page; the binding follows the real parents when it is shown.
				'crumbs' => $hub instanceof WP_Post ? array(
					array(
						'label' => wp_specialchars_decode( wp_strip_all_tags( (string) $hub->post_title ), ENT_QUOTES ),
						'href'  => '/' . $page['parent'] . '/',
					),
				) : true,
			),
		);
	}

	/**
	 * The paragraphs that were sent, as one long text.
	 *
	 * @param array $page The checked input.
	 * @return array The role and the content.
	 */
	private static function about( array $page ): array {
		return array(
			'text',
			array(
				/* translators: %s: a place. */
				'title'    => 'area' === $page['kind'] ? sprintf( __( 'Our work in %s', 'wpbun-ai-builder' ), $page['place'] ) : __( 'How it works', 'wpbun-ai-builder' ),
				'sections' => array( array( 'paragraphs' => $page['paragraphs'] ) ),
			),
		);
	}

	/**
	 * A service's details: what is included, its questions, and the way to get in touch.
	 *
	 * @param array $page The checked input.
	 * @return array The role and the content.
	 */
	private static function service( array $page ): array {
		return array(
			'service',
			array(
				'includedTitle' => __( 'What is included', 'wpbun-ai-builder' ),
				'included'      => $page['included'],
				'faqTitle'      => __( 'Questions', 'wpbun-ai-builder' ),
				'faq'           => $page['questions'],
				/* translators: %s: the service. */
				'asideTitle'    => sprintf( __( 'Talk to us about %s', 'wpbun-ai-builder' ), $page['title'] ),
				'asideText'     => __( 'Call us, or send a few lines about the job.', 'wpbun-ai-builder' ),
			) + ( null === $page['button'] ? array() : array( 'button' => $page['button'] ) ),
		);
	}

	/**
	 * The places an area page is about.
	 *
	 * @param array $page The checked input.
	 * @return array The role and the content.
	 */
	private static function area( array $page ): array {
		return array(
			'area',
			array(
				'title'  => __( 'Where we work', 'wpbun-ai-builder' ),
				'places' => array() !== $page['places'] ? $page['places'] : array( $page['place'] ),
			),
		);
	}

	/**
	 * The list of questions of an area page or a page of questions.
	 *
	 * @param array $page The checked input.
	 * @return array The role and the content.
	 */
	private static function questions( array $page ): array {
		return array(
			'questions',
			array(
				'title' => 'faq' === $page['kind'] ? __( 'Common questions', 'wpbun-ai-builder' ) : __( 'Questions', 'wpbun-ai-builder' ),
				'items' => $page['questions'],
			),
		);
	}

	/**
	 * The closing call of an area page or a page of questions.
	 *
	 * @param array $page The checked input.
	 * @return array The role and the content.
	 */
	private static function close( array $page ): array {
		return array(
			'close',
			array(
				/* translators: %s: a place. */
				'title'  => 'area' === $page['kind'] ? sprintf( __( 'Work in %s', 'wpbun-ai-builder' ), $page['place'] ) : __( 'Not answered here?', 'wpbun-ai-builder' ),
				'text'   => __( 'Call us, or send a few lines about the job.', 'wpbun-ai-builder' ),
				'button' => $page['button'],
			),
		);
	}
}
