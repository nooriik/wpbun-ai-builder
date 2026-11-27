<?php
/**
 * setup_search of protocol 2: a search field in the header, and one as a section of a page.
 *
 * The header's field is core's Search block, put as the first block into the group the design names
 * (`dynamic.search.header.into`), with the class the design gives it, so it can be found and taken out again. The
 * results use the design's search template.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Gives the site a search.
 */
final class WPBun_AI_Builder_Protocol2_Dynamic_Search {

	/**
	 * Whether a parsed block is the search field this plugin puts into the header.
	 *
	 * @param array  $block The block.
	 * @param string $class The class the design gives it.
	 */
	private static function is_header_search( array $block, string $class ): bool {
		return 'core/search' === ( $block['blockName'] ?? '' ) && false !== strpos( ' ' . (string) ( $block['attrs']['className'] ?? '' ) . ' ', ' ' . $class . ' ' );
	}

	/**
	 * A block without the search fields of ours among its inner blocks, and without the white space that followed
	 * each.
	 *
	 * @param array  $block The block.
	 * @param string $class The class of the search block.
	 * @param bool   $done  Set to true when one was taken out.
	 * @return array `innerBlocks` (the ones kept) and `innerContent`.
	 */
	private static function without_search( array $block, string $class, bool &$done ): array {
		$inner   = (array) ( $block['innerBlocks'] ?? array() );
		$kept    = array();
		$content = array();
		$n       = 0;
		$skip    = false;
		foreach ( (array) ( $block['innerContent'] ?? array() ) as $piece ) {
			if ( null !== $piece ) {
				if ( $skip && '' === trim( $piece ) ) {
					$skip = false;
					continue;
				}
				$skip      = false;
				$content[] = $piece;
				continue;
			}
			$child = $inner[ $n ];
			++$n;
			if ( self::is_header_search( $child, $class ) ) {
				$done = true;
				$skip = true;
				continue;
			}
			$kept[]    = $child;
			$content[] = null;
		}

		return array(
			'innerBlocks'  => $kept,
			'innerContent' => $content,
		);
	}

	/**
	 * Put the search field into the header, or take it out: the first group of the header that carries the class
	 * the design names (`dynamic.search.header.into`) gets core's Search block as its first block.
	 *
	 * @param array  $blocks Parsed blocks.
	 * @param string $into   The class of the group.
	 * @param string $class  The class of the search block.
	 * @param array  $search The search block, parsed; null to take it out.
	 * @param bool   $done   Set to true once the change was made.
	 * @return array The blocks.
	 */
	private static function header_search( array $blocks, string $into, string $class, $search, bool &$done ): array {
		foreach ( $blocks as $at => $block ) {
			$inner = (array) ( $block['innerBlocks'] ?? array() );
			if ( null === $search ) {
				// Out: every search field of ours, with the white space that followed it.
				$left                          = self::without_search( $block, $class, $done );
				$blocks[ $at ]['innerBlocks']  = self::header_search( $left['innerBlocks'], $into, $class, null, $done );
				$blocks[ $at ]['innerContent'] = $left['innerContent'];
				continue;
			}
			if ( $done ) {
				break;
			}
			$is_group = 'core/group' === ( $block['blockName'] ?? '' ) && false !== strpos( ' ' . (string) ( $block['attrs']['className'] ?? '' ) . ' ', ' ' . $into . ' ' );
			if ( $is_group && count( (array) ( $block['innerContent'] ?? array() ) ) >= 2 ) {
				$content = $block['innerContent'];
				array_splice( $content, 1, 0, array( null, "\n\n" ) );
				array_unshift( $inner, $search );
				$blocks[ $at ]['innerBlocks']  = $inner;
				$blocks[ $at ]['innerContent'] = $content;
				$done                          = true;
				break;
			}
			$blocks[ $at ]['innerBlocks'] = self::header_search( $inner, $into, $class, $search, $done );
		}

		return $blocks;
	}

	/**
	 * Whether the header holds our search field.
	 *
	 * @param array  $blocks Parsed blocks.
	 * @param string $class  The class of the search block.
	 */
	private static function has_header_search( array $blocks, string $class ): bool {
		foreach ( $blocks as $block ) {
			if ( self::is_header_search( $block, $class ) || self::has_header_search( (array) ( $block['innerBlocks'] ?? array() ), $class ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Give the site a search: a field in the header (`header`, on unless it says false) and, when a page is
	 * named, a search section on that page. The results use the design's search template.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function setup( array $in, string $id, bool $dry ) {
		$design = WPBun_AI_Builder_Protocol2_Dynamic_Support::design();
		if ( is_wp_error( $design ) ) {
			return $design;
		}
		if ( isset( $in['header'] ) && ! is_bool( $in['header'] ) ) {
			return new WP_Error( 'wpbun_bad_search', 'header is true (a search field in the header) or false (none).' );
		}
		$on_page = isset( $in['page'] ) || isset( $in['post'] );
		if ( ! $on_page && array() !== array_intersect_key( $in, array_flip( array( 'key', 'anchor', 'after', 'before', 'expect', 'eyebrow', 'title', 'text' ) ) ) ) {
			return new WP_Error( 'wpbun_bad_search', __( 'To put a search section on a page, name the page.', 'wpbun-ai-builder' ) );
		}
		$out     = array(
			'changed' => false,
			'results' => home_url( '/?s=' ),
		);
		$changes = array();

		// The header.
		$wanted = $in['header'] ?? ( $on_page ? null : true );
		if ( null !== $wanted ) {
			$header = self::in_header( $in, $design, $wanted, $dry );
			if ( is_wp_error( $header ) ) {
				return $header;
			}
			$out    += $header['out'];
			$changes = $header['changes'];
		}

		// A section on a page.
		if ( $on_page ) {
			$section = self::on_page( $in, $design, $id, $dry );
			if ( is_wp_error( $section ) ) {
				return $section;
			}
			$out['key'] = $section['key'];
			$changes[]  = $section['change'];
		}
		if ( array() !== $changes && ! $dry ) {
			$out['changed'] = true;
			$out['change']  = implode( '. ', $changes );
		}

		return $out;
	}

	/**
	 * The search block for the header, parsed, as the design wants it.
	 *
	 * @param array                   $in     The instruction (`button`, `placeholder`).
	 * @param WPBun_AI_Builder_Design $design The design in use.
	 * @param array                   $spot   `dynamic.search.header` of the design.
	 * @return array
	 */
	private static function block( array $in, $design, array $spot ): array {
		$helper = new WPBun_AI_Builder_Pattern(
			array(),
			WPBun_AI_Builder_Plugin::site_facts( $design ),
			static function (): array {
				return array(
					'url' => '',
					'id'  => 0,
				);
			}
		);
		$button = isset( $in['button'] ) ? WPBun_AI_Builder_Protocol2_Dynamic_Support::text( $in['button'], 30 ) : '';
		$label  = '' !== $button ? $button : (string) ( $spot['label'] ?? __( 'Search', 'wpbun-ai-builder' ) );
		$hint   = isset( $in['placeholder'] ) ? WPBun_AI_Builder_Protocol2_Dynamic_Support::text( $in['placeholder'], 60 ) : '';

		return parse_blocks(
			$helper->dynamic(
				'search',
				array(
					'label'       => $label,
					'showLabel'   => false,
					'placeholder' => '' !== $hint ? $hint : (string) ( $spot['placeholder'] ?? $label ),
					'buttonText'  => $label,
				) + ( is_array( $spot['attrs'] ?? null ) ? $spot['attrs'] : array() ),
				trim( (string) ( $spot['look'] ?? '' ) . ' ' . $spot['class'] )
			)
		)[0];
	}

	/**
	 * The search field of the header: in, or out.
	 *
	 * @param array                   $in     The instruction.
	 * @param WPBun_AI_Builder_Design $design The design in use.
	 * @param bool                    $wanted True for a field in the header, false for none.
	 * @param bool                    $dry    True to check only.
	 * @return array|WP_Error `out` (what the answer gains: `header`, `options`) and `changes` (lines).
	 */
	private static function in_header( array $in, $design, bool $wanted, bool $dry ) {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return new WP_Error( 'wpbun_forbidden', __( 'Your WordPress account is not allowed to change the header.', 'wpbun-ai-builder' ) );
		}
		$spot = $design->dynamic( 'search.header' );
		if ( ! is_array( $spot ) || ! is_string( $spot['into'] ?? null ) || ! is_string( $spot['class'] ?? null ) ) {
			/* translators: %s: design name. */
			return new WP_Error( 'wpbun_not_in_design', sprintf( __( 'The header of the design %s has no place for a search field. Add a search section to a page instead.', 'wpbun-ai-builder' ), $design->name() ) );
		}
		$block = self::block( $in, $design, $spot );
		$moved = WPBun_AI_Builder_Protocol2_Workspace::rewrite(
			array( 'part' => 'header' ),
			static function ( string $content ) use ( $spot, $block, $wanted ) {
				$blocks = parse_blocks( $content );
				if ( self::has_header_search( $blocks, $spot['class'] ) === $wanted ) {
					return $content;
				}
				$done   = false;
				$blocks = self::header_search( $blocks, $spot['into'], $spot['class'], $wanted ? $block : null, $done );
				if ( ! $done ) {
					return new WP_Error( 'wpbun_header_changed', __( 'The header was rebuilt by hand and has no place for the search field any more. Add a Search block to it in the Site Editor, or add a search section to a page.', 'wpbun-ai-builder' ) );
				}

				return serialize_blocks( $blocks );
			}
		);
		if ( is_wp_error( $moved ) ) {
			return $moved;
		}
		$out     = array( 'header' => $wanted );
		$changes = array();
		if ( $moved ) {
			$changes[] = $wanted ? __( 'Search field added to the header', 'wpbun-ai-builder' ) : __( 'Search field taken out of the header', 'wpbun-ai-builder' );
		}
		$dynamic  = WPBun_AI_Builder_Protocol2_Above::dynamic();
		$settings = $dynamic::settings();
		if ( ! $dry && ! empty( $settings['search']['header'] ) !== $wanted ) {
			$out['options']               = array( WPBun_AI_Builder_Options::DYNAMIC => $settings );
			$settings['search']           = is_array( $settings['search'] ?? null ) ? $settings['search'] : array();
			$settings['search']['header'] = $wanted;
			update_option( WPBun_AI_Builder_Options::DYNAMIC, $settings, true );
		}

		return array(
			'out'     => $out,
			'changes' => $changes,
		);
	}

	/**
	 * A search section on the page the instruction names.
	 *
	 * @param array                   $in     The instruction.
	 * @param WPBun_AI_Builder_Design $design The design in use.
	 * @param string                  $id     The request's id.
	 * @param bool                    $dry    True to check only.
	 * @return array|WP_Error `key` (the section's) and `change` (one line).
	 */
	private static function on_page( array $in, $design, string $id, bool $dry ) {
		$pattern = WPBun_AI_Builder_Protocol2_Dynamic_Support::pattern( 'search.section', __( 'a search field', 'wpbun-ai-builder' ) );
		if ( is_wp_error( $pattern ) ) {
			return $pattern;
		}
		$sample  = $design->sample( $pattern )['content'];
		$content = array_replace(
			is_array( $sample ) ? $sample : array(),
			WPBun_AI_Builder_Protocol2_Dynamic_Support::texts(
				$in,
				array(
					'eyebrow'     => 40,
					'title'       => 80,
					'text'        => 240,
					'placeholder' => 60,
					'button'      => 30,
				)
			)
		);
		$made    = WPBun_AI_Builder_Protocol2_Dynamic_Support::add_section( $in, $pattern, $content, $id, $dry );
		if ( is_wp_error( $made ) ) {
			return $made;
		}

		return array(
			'key'    => $made['key'],
			/* translators: %s: the section's heading. */
			'change' => sprintf( __( 'Search section added: %s', 'wpbun-ai-builder' ), (string) ( $content['title'] ?? '' ) ),
		);
	}
}
