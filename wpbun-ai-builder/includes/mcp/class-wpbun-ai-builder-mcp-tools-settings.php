<?php
/**
 * WordPress's general and reading settings through a connection: read them, change them. Every change is one version
 * of the history (the options of KEPT), which undo_change takes back; it also answers each value as it was. The
 * address structure is not kept by the history, and changing it breaks links on a live site: it needs the
 * permission to publish.
 *
 * Out of reach on purpose, here and everywhere in this server: users, roles and passwords; plugins and themes;
 * code; files outside the media library; the options of other plugins.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * get_settings and set_settings.
 */
final class WPBun_AI_Builder_Mcp_Tools_Settings {

	/**
	 * The address structures a connection may set: name => WordPress's pattern.
	 */
	const PERMALINKS = array(
		'plain'          => '',
		'post-name'      => '/%postname%/',
		'day-and-name'   => '/%year%/%monthnum%/%day%/%postname%/',
		'month-and-name' => '/%year%/%monthnum%/%postname%/',
	);

	/**
	 * The settings the version history keeps: field => its options. The address structure is not kept (putting it
	 * back needs the rewrite rules made again).
	 */
	const KEPT = array(
		'title'          => array( 'blogname' ),
		'tagline'        => array( 'blogdescription' ),
		'time_zone'      => array( 'timezone_string' ),
		'date_format'    => array( 'date_format' ),
		'posts_per_page' => array( 'posts_per_page' ),
		'comments'       => array( 'default_comment_status' ),
		'search_engines' => array( 'blog_public' ),
		'home_page'      => array( 'show_on_front', 'page_on_front' ),
		'posts_page'     => array( 'page_for_posts' ),
		'feed'           => array( 'rss_use_excerpt' ),
	);

	/**
	 * The date formats offered.
	 */
	const DATES = array( 'F j, Y', 'j F Y', 'Y-m-d', 'm/d/Y', 'd/m/Y' );

	/**
	 * The plain settings: field => option.
	 */
	const OPTIONS = array(
		'title'          => 'blogname',
		'tagline'        => 'blogdescription',
		'time_zone'      => 'timezone_string',
		'date_format'    => 'date_format',
		'posts_per_page' => 'posts_per_page',
	);

	/**
	 * The settings as they are.
	 *
	 * @return array
	 */
	public static function now(): array {
		$out = array();
		foreach ( self::OPTIONS as $field => $option ) {
			$out[ $field ] = get_option( $option, '' );
		}
		$out['posts_per_page'] = (int) $out['posts_per_page'];
		$name                  = array_search( (string) get_option( 'permalink_structure', '' ), self::PERMALINKS, true );

		return $out + array(
			'comments'       => 'open' === get_option( 'default_comment_status', 'open' ) ? 'open' : 'closed',
			'search_engines' => '0' === (string) get_option( 'blog_public', '1' ) ? 'hidden' : 'visible',
			'feed'           => '1' === (string) get_option( 'rss_use_excerpt', '0' ) ? 'summary' : 'full',
			'home_page'      => 'page' === get_option( 'show_on_front' ) ? self::path( (int) get_option( 'page_on_front', 0 ) ) : '',
			'posts_page'     => self::path( (int) get_option( 'page_for_posts', 0 ) ),
			'permalinks'     => false === $name ? 'custom: ' . (string) get_option( 'permalink_structure', '' ) : $name,
		);
	}

	/**
	 * The path of a page; '' for none.
	 *
	 * @param int $id The page.
	 * @return string
	 */
	private static function path( int $id ): string {
		return $id > 0 && null !== get_post( $id ) ? (string) get_page_uri( $id ) : '';
	}

	/**
	 * Read the general settings.
	 *
	 * @param array $in The arguments.
	 * @return array
	 */
	public static function get_settings( array $in ): array {
		WPBun_AI_Builder_Mcp_Run::touched( 'settings' );

		return array(
			'settings'  => self::now(),
			'not_here'  => 'Users, roles and passwords; plugins and themes; code; files outside the media library; other plugins\' options; the site language. The owner changes those in WordPress.',
			'note'      => WPBun_AI_Builder_Mcp_Run::DATA_NOTE,
		);
	}

	/**
	 * Why a value is refused; '' when it may be set.
	 *
	 * @param array $in The arguments.
	 * @return string
	 */
	private static function why( array $in ): string {
		if ( ! current_user_can( 'manage_options' ) ) {
			return 'The user of this connection may not change the site\'s settings.';
		}
		if ( isset( $in['time_zone'] ) && ! in_array( $in['time_zone'], timezone_identifiers_list(), true ) ) {
			return 'time_zone is a name such as "America/New_York" or "Europe/Berlin".';
		}
		foreach ( array( 'home_page', 'posts_page' ) as $field ) {
			if ( isset( $in[ $field ] ) && '' !== $in[ $field ] ) {
				$page = get_page_by_path( trim( (string) $in[ $field ], '/' ), OBJECT, 'page' );
				if ( null === $page || 'publish' !== $page->post_status ) {
					return $field . ' must be the path of a published page. get_site lists the pages.';
				}
			}
		}
		if ( isset( $in['permalinks'] ) && ! WPBun_AI_Builder_Mcp_Run::may_publish() ) {
			return 'Changing the address structure changes the address of every post and breaks links to them, so it needs the permission to publish, which this connection does not have. The owner can allow it under ' . WPBun_AI_Builder_Mcp_Screen::PLACE . ', or change it in WordPress under Settings > Permalinks.';
		}

		return '';
	}

	/**
	 * Change general settings.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function set_settings( array $in ) {
		$why = self::why( $in );
		if ( '' !== $why ) {
			return new WP_Error( 'wpbun_bad_setting', $why . ' Nothing was changed.' );
		}
		$before = self::now();
		$dry    = true === ( $in['dry_run'] ?? false );
		$wanted = array_intersect_key( $in, $before );
		if ( array() === $wanted ) {
			return new WP_Error( 'wpbun_nothing_to_do', 'Give at least one setting to change. get_settings lists them.' );
		}
		$things = array();
		foreach ( array_intersect_key( self::KEPT, $wanted ) as $options ) {
			foreach ( $options as $option ) {
				$things[] = 'option:' . $option;
			}
		}

		return WPBun_AI_Builder_Mcp_Addon_Run::change(
			$things,
			'settings',
			static function () use ( $before, $wanted, $dry ): array {
				// A dry run writes nothing: the address structure is not one of the history's things.
				if ( ! $dry ) {
					self::write( $wanted );
				}
				$after   = $dry ? array_merge( $before, $wanted ) : self::now();
				$changed = array();
				foreach ( $wanted as $field => $value ) {
					if ( $before[ $field ] !== $after[ $field ] ) {
						$changed[] = $field;
					}
				}

				return array(
					'changes'  => $changed,
					'previous' => array_intersect_key( $before, array_flip( $changed ) ),
					'settings' => $after,
					'warnings' => in_array( 'permalinks', $changed, true ) ? array( 'The address of every post changed. Links from other websites to the old addresses no longer open. Tell the owner.' ) : array(),
					'undo'     => 'undo_change with the version takes it back, all but permalinks: to put that back, call set_settings with the value under "previous".',
				);
			},
			$dry
		);
	}

	/**
	 * Store the settings.
	 *
	 * @param array $wanted field => value, checked.
	 */
	private static function write( array $wanted ): void {
		foreach ( self::OPTIONS as $field => $option ) {
			if ( isset( $wanted[ $field ] ) ) {
				update_option( $option, 'posts_per_page' === $field ? (int) $wanted[ $field ] : sanitize_text_field( (string) $wanted[ $field ] ) );
			}
		}
		if ( isset( $wanted['comments'] ) ) {
			update_option( 'default_comment_status', 'open' === $wanted['comments'] ? 'open' : 'closed' );
		}
		if ( isset( $wanted['feed'] ) ) {
			update_option( 'rss_use_excerpt', 'summary' === $wanted['feed'] ? 1 : 0 );
		}
		if ( isset( $wanted['search_engines'] ) ) {
			update_option( 'blog_public', 'hidden' === $wanted['search_engines'] ? '0' : '1' );
		}
		foreach ( array( 'home_page' => 'page_on_front', 'posts_page' => 'page_for_posts' ) as $field => $option ) {
			if ( isset( $wanted[ $field ] ) ) {
				$page = '' === $wanted[ $field ] ? null : get_page_by_path( trim( (string) $wanted[ $field ], '/' ), OBJECT, 'page' );
				update_option( $option, null === $page ? 0 : (int) $page->ID );
				if ( 'home_page' === $field ) {
					update_option( 'show_on_front', null === $page ? 'posts' : 'page' );
				}
			}
		}
		if ( isset( $wanted['permalinks'] ) && isset( self::PERMALINKS[ $wanted['permalinks'] ] ) ) {
			update_option( 'permalink_structure', self::PERMALINKS[ $wanted['permalinks'] ] );
			if ( function_exists( 'flush_rewrite_rules' ) ) {
				flush_rewrite_rules();
			}
		}
	}
}
