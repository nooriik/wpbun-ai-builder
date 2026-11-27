<?php
/**
 * The rows of WPBun AI Builder > History: every kept version of the site's history (WPBun_AI_Builder_Edit_History,
 * the newest 100, WordPress revisions for content) and the builder's own steps that are not versions (the one-page
 * form's build: a page built, the design applied, the menu set; WPBun_AI_Builder_Handler's undo list), newest first.
 * Nothing here changes how either is kept. Each row says what changed, who made it (you, Edit with AI, the website
 * builder, or an MCP app by name), on which page, when, and how to take it back:
 *
 *   undo `version` → POST /edit/undo { turn } (WPBun_AI_Builder_Edit_Direct::undo)
 *   undo `log`     → admin-ajax wpbun_ai_builder_undo { entry } (the Overview's Undo)
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The history's rows and filters.
 */
final class WPBun_AI_Builder_History_Rows {

	/** Rows on one page of the screen. */
	const PER_PAGE = 20;

	/** The filters, in the order the screen shows them. */
	const FILTERS = array( 'all', 'pages', 'design', 'seo', 'popups', 'mcp' );

	/** The builder's own steps, by what they are about. */
	const LOG_GROUPS = array(
		'create_page'       => 'pages',
		'update_block_text' => 'pages',
		'publish_site'      => 'pages',
		'remove_samples'    => 'pages',
		'apply_design'      => 'design',
		'set_brand'         => 'design',
		'set_menu'          => 'design',
		'set_site'          => 'design',
	);

	/** Site settings that are the design's (the look, the logo, the colours, the header and footer). */
	const DESIGN_OPTIONS = array( 'site_logo', 'site_icon', 'blogname', 'blogdescription' );

	/**
	 * The filters' names.
	 *
	 * @return array<string,string>
	 */
	public static function filter_names(): array {
		return array(
			'all'    => __( 'All', 'wpbun-ai-builder' ),
			'pages'  => __( 'Pages', 'wpbun-ai-builder' ),
			'design' => __( 'Design', 'wpbun-ai-builder' ),
			'seo'    => __( 'SEO', 'wpbun-ai-builder' ),
			'popups' => __( 'Popups', 'wpbun-ai-builder' ),
			'mcp'    => __( 'By MCP apps', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * Every row, newest first.
	 *
	 * @return array[] Each: id, source (version or log), what, by, by_kind (you, ai, builder, mcp), page, at, undone,
	 *                 groups (the filters it is in, besides all).
	 */
	public static function all(): array {
		$rows = array();
		foreach ( WPBun_AI_Builder_Edit_History::all() as $version ) {
			if ( is_array( $version ) && is_string( $version['id'] ?? null ) ) {
				$rows[] = self::from_version( $version );
			}
		}
		foreach ( WPBun_AI_Builder_Handler::entries() as $entry ) {
			// A version is in the undo list too (edit_with_ai); it is listed once, as the version.
			if ( is_array( $entry ) && 'edit_with_ai' !== ( $entry['do'] ?? '' ) && '' !== (string) ( $entry['id'] ?? '' ) ) {
				$rows[] = self::from_log( $entry );
			}
		}
		usort(
			$rows,
			static function ( array $a, array $b ): int {
				return $b['at'] <=> $a['at'];
			}
		);

		return $rows;
	}

	/**
	 * The rows of one filter, and how many each filter has.
	 *
	 * @param array[] $rows   All rows.
	 * @param string  $filter One of FILTERS.
	 * @return array{rows:array[],counts:array<string,int>}
	 */
	public static function filtered( array $rows, string $filter ): array {
		$counts = array_fill_keys( self::FILTERS, 0 );
		$out    = array();
		foreach ( $rows as $row ) {
			++$counts['all'];
			foreach ( $row['groups'] as $group ) {
				++$counts[ $group ];
			}
			if ( 'all' === $filter || in_array( $filter, $row['groups'], true ) ) {
				$out[] = $row;
			}
		}

		return array(
			'rows'   => $out,
			'counts' => $counts,
		);
	}

	/**
	 * A row of a version.
	 *
	 * @param array $version The version.
	 */
	public static function from_version( array $version ): array {
		$via  = (string) ( $version['via'] ?? '' );
		$kind = (string) ( $version['kind'] ?? '' );
		$what = trim( (string) ( $version['summary'] ?? '' ) );
		if ( 'mcp' === $via ) {
			$app     = self::app( $version );
			$by      = $app;
			$by_kind = 'mcp';
			// The summary starts with the app's name (WPBun_AI_Builder_Mcp_Run::sign()): the By column says it.
			if ( 0 === strpos( $what, $app . ': ' ) ) {
				$what = substr( $what, strlen( $app ) + 2 );
			}
		} elseif ( 'outside' === $kind ) {
			$by      = __( 'You, in WordPress', 'wpbun-ai-builder' );
			$by_kind = 'you';
		} elseif ( 'you' === ( $version['by'] ?? '' ) ) {
			$by      = __( 'You', 'wpbun-ai-builder' );
			$by_kind = 'you';
		} else {
			$by      = __( 'Edit with AI', 'wpbun-ai-builder' );
			$by_kind = 'ai';
		}

		return array(
			'id'      => (string) $version['id'],
			'source'  => 'version',
			'what'    => '' === $what ? __( 'A change', 'wpbun-ai-builder' ) : WPBun_AI_Builder_History_Labels::upper( $what ),
			'by'      => $by,
			'by_kind' => $by_kind,
			'page'    => self::page( $version ),
			'at'      => (int) ( $version['at'] ?? 0 ),
			'undone'  => ! empty( $version['undone'] ),
			'groups'  => self::groups( $version, 'mcp' === $via ),
		);
	}

	/**
	 * A row of the builder's own undo list.
	 *
	 * @param array $entry The entry.
	 */
	public static function from_log( array $entry ): array {
		$do    = (string) ( $entry['do'] ?? '' );
		$page  = '';
		$post  = (int) ( $entry['undo']['page'] ?? 0 );
		if ( $post > 0 && in_array( get_post_type( $post ), array( 'page', 'post' ), true ) ) {
			$page = (string) get_post_field( 'post_title', $post, 'raw' );
		}

		return array(
			'id'      => (string) $entry['id'],
			'source'  => 'log',
			'what'    => WPBun_AI_Builder_History_Labels::change_name( $do ),
			'by'      => __( 'Website builder', 'wpbun-ai-builder' ),
			'by_kind' => 'builder',
			'page'    => $page,
			'at'      => (int) ( $entry['at'] ?? 0 ),
			'undone'  => ! empty( $entry['undone'] ),
			'groups'  => isset( self::LOG_GROUPS[ $do ] ) ? array( self::LOG_GROUPS[ $do ] ) : array(),
		);
	}

	/**
	 * The app that made a version through MCP: the name stored with it, or the one in front of its summary.
	 *
	 * @param array $version The version.
	 */
	public static function app( array $version ): string {
		$app = trim( (string) ( $version['app'] ?? '' ) );
		if ( '' === $app && 1 === preg_match( '/^([^:]{1,80}): /', (string) ( $version['summary'] ?? '' ), $match ) ) {
			$app = $match[1];
		}

		return '' === $app ? __( 'An MCP app', 'wpbun-ai-builder' ) : $app;
	}

	/**
	 * The page a version was about: the page open when it was made, or the first page it changed; '' for the site.
	 *
	 * @param array $version The version.
	 */
	private static function page( array $version ): string {
		$origin = (int) ( $version['origin'] ?? 0 );
		if ( $origin > 0 ) {
			$title = (string) get_post_field( 'post_title', $origin, 'raw' );
			if ( '' !== $title ) {
				return $title;
			}
		}
		foreach ( (array) $version['things'] as $key => $pair ) {
			list( $kind, $name ) = WPBun_AI_Builder_History_State::parts( (string) $key );
			if ( 'post' === $kind && in_array( self::type( (int) $name, (array) $pair ), array( 'page', 'post' ), true ) ) {
				return WPBun_AI_Builder_History_Labels::label( (string) $key, (array) ( $pair['after'] ?? array() ) );
			}
		}

		return '';
	}

	/**
	 * The filters a version is in.
	 *
	 * @param array $version The version.
	 * @param bool  $mcp     Made through MCP.
	 * @return string[]
	 */
	public static function groups( array $version, bool $mcp ): array {
		$groups = array();
		$kind   = (string) ( $version['kind'] ?? '' );
		if ( 'seo' === $kind ) {
			$groups[] = 'seo';
		}
		if ( 'popups' === $kind ) {
			$groups[] = 'popups';
		}
		foreach ( (array) $version['things'] as $key => $pair ) {
			list( $part, $name ) = WPBun_AI_Builder_History_State::parts( (string) $key );
			$type                = 'post' === $part ? self::type( (int) $name, (array) $pair ) : '';
			if ( 'seo' === $part || ( 'option' === $part && in_array( $name, array( WPBun_AI_Builder_Options::SEO, WPBun_AI_Builder_Options::SEO_RULES ), true ) ) ) {
				$groups[] = 'seo';
			} elseif ( 'part' === $part || 'wp_global_styles' === $type || 'wp_navigation' === $type || ( 'option' === $part && ( in_array( $name, self::DESIGN_OPTIONS, true ) || in_array( $name, array( WPBun_AI_Builder_Options::BRAND, WPBun_AI_Builder_Options::LOOK, WPBun_AI_Builder_Options::PARTS, WPBun_AI_Builder_Options::PART_OPTIONS ), true ) ) ) ) {
				$groups[] = 'design';
			} elseif ( WPBun_AI_Builder_Options::POSTS_POPUP === $type ) {
				$groups[] = 'popups';
			} elseif ( 'post' === $part ) {
				$groups[] = 'pages';
			}
		}
		if ( $mcp ) {
			$groups[] = 'mcp';
		}

		return array_values( array_unique( $groups ) );
	}

	/**
	 * A post's type, also for one that is gone (its state keeps it).
	 *
	 * @param int   $id   The post.
	 * @param array $pair Its before and after.
	 */
	private static function type( int $id, array $pair ): string {
		$type = $id > 0 ? (string) get_post_type( $id ) : '';
		if ( '' === $type ) {
			$type = (string) ( $pair['after']['type'] ?? $pair['before']['type'] ?? '' );
		}

		return $type;
	}
}
