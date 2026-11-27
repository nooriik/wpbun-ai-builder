<?php
/**
 * create_seo_page of protocol 2: a service page, a service-area page or a page of questions, made from the
 * design's own sections with only the facts sent, its SEO title, description and kind set, linked from the menu
 * when asked. The same instruction sent again changes nothing (create_page compares what it would store).
 *
 * The steps, in order:
 *   1. the input is checked (WPBun_AI_Builder_Protocol2_Seo_Page_Input);
 *   2. what search engines are told is checked like set_seo, against every other page;
 *   3. an area page is held against the other area pages (WPBun_AI_Builder_Protocol2_Seo_Similarity);
 *   4. the sections are put together (WPBun_AI_Builder_Protocol2_Seo_Page_Sections);
 *   5. the page is made by create_page, so checking, history and undo are the tested ones;
 *   6. its SEO fields and its summary are stored, the menu gets its link, and the answer says what is left to do.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Makes a page to be found.
 */
final class WPBun_AI_Builder_Protocol2_Seo_Create_Page {

	/**
	 * create_seo_page.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function create( array $in, string $id, bool $dry ) {
		if ( ! current_user_can( 'edit_pages' ) ) {
			return new WP_Error( 'wpbun_forbidden', __( 'Your WordPress account is not allowed to make pages.', 'wpbun-ai-builder' ) );
		}
		$page = WPBun_AI_Builder_Protocol2_Seo_Page_Input::check( $in );
		if ( is_wp_error( $page ) ) {
			return $page;
		}
		$existing = get_page_by_path( $page['path'], OBJECT, 'page' );
		$fields   = self::fields( $in['seo'] ?? array(), $page['kind'], $existing );
		if ( is_wp_error( $fields ) ) {
			return $fields;
		}
		// Two area pages that differ by the place name only help nobody: refused, or a warning when close.
		$warnings = array();
		if ( 'area' === $page['kind'] ) {
			$words    = implode( ' ', array_merge( array( $in['intro'] ?? '' ), $page['paragraphs'], array_column( $page['questions'], 'answer' ) ) );
			$warnings = WPBun_AI_Builder_Protocol2_Seo_Similarity::warnings( $words, $page['place'], $existing instanceof WP_Post ? (int) $existing->ID : 0 );
			if ( is_wp_error( $warnings ) ) {
				return $warnings;
			}
		}
		$patterns = WPBun_AI_Builder_Protocol2_Seo_Page_Sections::patterns( $page['kind'] );
		if ( is_wp_error( $patterns ) ) {
			return $patterns;
		}
		$made = WPBun_AI_Builder_Protocol2_Request::step(
			array(
				'do'       => 'create_page',
				'slug'     => $page['path'],
				'title'    => $page['title'],
				'sections' => WPBun_AI_Builder_Protocol2_Seo_Page_Sections::of( $page, $patterns, $in ),
				'status'   => $page['status'],
			),
			$id,
			$dry
		);
		if ( is_wp_error( $made ) ) {
			return $made;
		}
		if ( $dry ) {
			return array(
				'changed'  => false,
				'path'     => $page['path'],
				'warnings' => $warnings,
			);
		}

		return self::stored( $in, $page, $made, $fields, $warnings );
	}

	/**
	 * What search engines are told: the fields sent and the kind of page, checked like set_seo, against every other
	 * page.
	 *
	 * @param mixed  $seo      What was sent as `seo`.
	 * @param string $kind     service, area or faq.
	 * @param mixed  $existing The page at that address, when there is one.
	 * @return array|WP_Error Clean fields, with `schema`.
	 */
	private static function fields( $seo, string $kind, $existing ) {
		if ( ! is_array( $seo ) || array() !== array_diff( array_keys( $seo ), array( 'title', 'description', 'focus' ) ) ) {
			return WPBun_AI_Builder_Protocol2_Seo_Page_Input::bad( 'seo is { title?, description?, focus? }.' );
		}
		$fields = array();
		if ( array() !== $seo ) {
			$class  = WPBun_AI_Builder_Protocol2_Above::seo();
			$fields = $class::check_fields( $seo );
		}
		if ( is_wp_error( $fields ) ) {
			return new WP_Error( 'wpbun_bad_seo', $fields->get_error_message() );
		}
		$fields['schema'] = $kind;
		$broken           = WPBun_AI_Builder_Protocol2_Seo_Writes::rule_broken( $existing instanceof WP_Post ? $existing : new WP_Post( (object) array( 'ID' => 0 ) ), $fields );

		return '' !== $broken ? new WP_Error( 'wpbun_seo_rule', $broken ) : $fields;
	}

	/**
	 * Once the page is made: store its SEO fields and its summary, link it from the menu, and make the answer.
	 *
	 * @param array $in       The instruction.
	 * @param array $page     The checked input.
	 * @param array $made     What create_page answered.
	 * @param array $fields   The SEO fields to set.
	 * @param array $warnings What the comparison with the other area pages said.
	 * @return array
	 */
	private static function stored( array $in, array $page, array $made, array $fields, array $warnings ): array {
		$id   = (int) $made['page'];
		$path = $page['path'];
		$out  = array(
			'changed' => ! empty( $made['changed'] ),
			'page'    => $id,
			'kind'    => $page['kind'],
			'status'  => $page['status'],
			'path'    => $path,
			'view'    => (string) get_permalink( $id ),
		);
		$undo = isset( $made['handler_undo'] ) ? array( (string) $made['handler_undo'] ) : array();

		$things = self::store_fields( $id, $fields );
		if ( null !== $things ) {
			$out['things']  = $things;
			$out['changed'] = true;
		}
		if ( ! empty( $made['changed'] ) ) {
			self::store_summary( $id, $in, $page );
		}
		if ( true === ( $in['menu'] ?? false ) && 'publish' === $page['status'] ) {
			$link = WPBun_AI_Builder_Protocol2_Legacy_Bridge::menu_link( $page['title'], '/' . $path . '/', 'seo-menu-' );
			if ( '' !== $link ) {
				$undo[]         = $link;
				$out['changed'] = true;
			}
		}
		if ( array() !== $undo ) {
			$out['handler_undo']  = array_shift( $undo );
			$out['handler_undos'] = $undo;
		}
		$out            += self::parent_link( $page['hub'], $path );
		$seo             = WPBun_AI_Builder_Protocol2_Above::seo();
		$out['seo']      = array(
			'title'       => $seo::fields( $id )['title'],
			'description' => $seo::fields( $id )['description'],
		);
		$out['warnings'] = $warnings;
		$names           = array(
			/* translators: %s: page title. */
			'service' => __( 'Service page made: %s', 'wpbun-ai-builder' ),
			/* translators: %s: page title. */
			'area'    => __( 'Area page made: %s', 'wpbun-ai-builder' ),
			/* translators: %s: page title. */
			'faq'     => __( 'Questions page made: %s', 'wpbun-ai-builder' ),
		);
		$out['change']   = sprintf( $names[ $page['kind'] ], $page['title'] );

		return $out;
	}

	/**
	 * The page's SEO fields: those sent, and the kind. The title and description of the build are kept otherwise.
	 *
	 * @param int   $page   The page.
	 * @param array $fields The fields to set.
	 * @return array|null What the fields held before, as `things` of the answer; null when none of them changed.
	 */
	private static function store_fields( int $page, array $fields ): ?array {
		$seo     = WPBun_AI_Builder_Protocol2_Above::seo();
		$now     = $seo::fields( $page );
		$changed = array();
		foreach ( $fields as $field => $value ) {
			if ( $now[ $field ] !== $value ) {
				$changed[ $field ] = $value;
			}
		}
		if ( array() === $changed ) {
			return null;
		}
		$things = WPBun_AI_Builder_Protocol2_Seo_Writes::before( 'seo:' . $page );
		$seo::save( $page, $changed );
		WPBun_AI_Builder_Protocol2_Seo_Writes::checked_again();

		return $things;
	}

	/**
	 * What a search result and a list of pages say about the page: its own first sentence, not its markup.
	 *
	 * @param int   $id   The page.
	 * @param array $in   The instruction.
	 * @param array $page The checked input.
	 */
	private static function store_summary( int $id, array $in, array $page ): void {
		$summary = WPBun_AI_Builder_Protocol2_Seo_Page_Input::words_of( $in['intro'] ?? '', 240 );
		$summary = '' !== $summary ? $summary : ( $page['paragraphs'][0] ?? ( $page['included'][0] ?? $page['questions'][0]['answer'] ?? '' ) );
		if ( '' !== $summary ) {
			wp_update_post(
				wp_slash(
					array(
						'ID'           => $id,
						'post_excerpt' => wp_trim_words( $summary, 30 ),
					)
				)
			);
		}
	}

	/**
	 * Whether the parent page links to the new page. The way up is the breadcrumb trail; the way down is a link on
	 * the parent page, which only the parent's own sections can hold. Said, so the AI can add it
	 * (update_block_text, add_section) or ask.
	 *
	 * @param mixed  $hub  The parent page, or null.
	 * @param string $path The new page's address.
	 * @return array `linked_from_parent` (null without a parent) and, when it is not linked, `next`.
	 */
	private static function parent_link( $hub, string $path ): array {
		if ( ! $hub instanceof WP_Post ) {
			return array( 'linked_from_parent' => null );
		}
		$linked = false !== strpos( (string) $hub->post_content, '/' . $path . '/' ) || false !== strpos( (string) $hub->post_content, '/' . $path . '"' );
		$out    = array( 'linked_from_parent' => $linked );
		if ( ! $linked ) {
			/* translators: 1: parent page title, 2: address. */
			$out['next'] = sprintf( __( '%1$s does not link to this page yet. Add a link to /%2$s/ there, so visitors and search engines find it.', 'wpbun-ai-builder' ), wp_specialchars_decode( wp_strip_all_tags( (string) $hub->post_title ), ENT_QUOTES ), $path );
		}

		return $out;
	}
}
