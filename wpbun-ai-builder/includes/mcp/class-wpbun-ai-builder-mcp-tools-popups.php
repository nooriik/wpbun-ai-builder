<?php
/**
 * The popup tools through a connection. Writes go through protocol 2 (set_popup, remove_popup), so each is one
 * version of the history that undo_change takes back.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * list_popups, get_popup, set_popup, remove_popup.
 */
final class WPBun_AI_Builder_Mcp_Tools_Popups {

	/**
	 * Every popup.
	 *
	 * @param array $in The arguments.
	 * @return array
	 */
	public static function list_popups( array $in ): array {
		unset( $in );
		$out = array();
		foreach ( WPBun_AI_Builder_Popup_Store::all() as $post ) {
			$out[] = self::summary( $post );
		}
		WPBun_AI_Builder_Mcp_Run::touched( 'popups' );

		return array(
			'popups' => $out,
			'next'   => array() === $out ? 'No popups yet. set_popup makes one; get_design_guide part "popups" has examples.' : 'get_popup reads one whole.',
			'note'   => WPBun_AI_Builder_Mcp_Run::DATA_NOTE,
		);
	}

	/**
	 * One popup whole.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function get_popup( array $in ) {
		$post = WPBun_AI_Builder_Popup_Store::find( (string) $in['name'] );
		if ( null === $post ) {
			return new WP_Error( 'wpbun_not_found', 'There is no popup of that name. list_popups lists them.' );
		}
		WPBun_AI_Builder_Mcp_Run::touched( 'popup ' . $in['name'] );

		return self::summary( $post ) + array( 'settings' => self::readable( WPBun_AI_Builder_Popup_Store::settings( $post ) ) ) + WPBun_AI_Builder_Protocol2_Custom::read( (string) $post->post_content ) + array(
			'next' => 'To change it, send set_popup with only what changes. A body you change goes back whole as markup and css.',
			'note' => WPBun_AI_Builder_Mcp_Run::DATA_NOTE,
		);
	}

	/**
	 * Make or change a popup.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function set_popup( array $in ) {
		if ( ( isset( $in['markup'] ) || isset( $in['css'] ) ) && null !== WPBun_AI_Builder_Mcp_Tools_Custom::refused() ) {
			return WPBun_AI_Builder_Mcp_Tools_Custom::refused();
		}
		$warnings = array();
		$exists   = null !== WPBun_AI_Builder_Popup_Store::find( (string) $in['name'], true );
		if ( true === ( $in['on'] ?? null ) && ! WPBun_AI_Builder_Mcp_Run::may_publish() ) {
			return WPBun_AI_Builder_Mcp_Run::no_publish();
		}
		$instruction = array(
			'do'   => 'set_popup',
			'name' => (string) $in['name'],
		);
		foreach ( array( 'title', 'markup', 'css', 'design', 'texts', 'on' ) as $field ) {
			if ( isset( $in[ $field ] ) ) {
				$instruction[ $field ] = $in[ $field ];
			}
		}
		if ( ! $exists && ! isset( $in['on'] ) ) {
			$instruction['on'] = WPBun_AI_Builder_Mcp_Run::may_publish();
			if ( ! $instruction['on'] ) {
				$warnings[] = 'The popup is kept but off: this connection may not publish. The owner turns it on under WPBun AI Builder > Popups.';
			}
		}
		if ( isset( $in['settings'] ) ) {
			$settings = self::pages( (array) $in['settings'] );
			if ( is_wp_error( $settings ) ) {
				return $settings;
			}
			$instruction['settings'] = $settings;
		}
		$answer = WPBun_AI_Builder_Mcp_Run::turn( array( $instruction ), $in, 'popup ' . $in['name'] );
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}
		$warnings = array_merge( $warnings, WPBun_AI_Builder_Mcp_Tools_Custom::shadowed( (string) ( $in['markup'] ?? '' ) ), self::advice( (string) $in['name'] ) );
		$post     = WPBun_AI_Builder_Popup_Store::find( (string) $in['name'] );

		return WPBun_AI_Builder_Mcp_Run::written( $answer, null === $post ? array() : array( 'popup' => self::summary( $post ) ), $warnings );
	}

	/**
	 * Move a popup to the bin.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function remove_popup( array $in ) {
		if ( ! WPBun_AI_Builder_Mcp_Run::may_publish() ) {
			return new WP_Error( 'wpbun_publish_not_allowed', 'Removing a popup needs the permission to publish, which this connection does not have. Turn it off instead (set_popup with "on": false), or the owner removes it under WPBun AI Builder > Popups. Nothing was changed.' );
		}

		return WPBun_AI_Builder_Mcp_Run::one(
			array(
				'do'   => 'remove_popup',
				'name' => (string) $in['name'],
			),
			$in,
			'popup ' . $in['name']
		);
	}

	/**
	 * Pages given by path turned into ids.
	 *
	 * @param array $settings The settings sent.
	 * @return array|WP_Error
	 */
	private static function pages( array $settings ) {
		if ( ! isset( $settings['pages'] ) ) {
			return $settings;
		}
		$ids = array();
		foreach ( (array) $settings['pages'] as $page ) {
			$target = WPBun_AI_Builder_Mcp_Run::target( (string) $page );
			$post   = isset( $target['post'] ) ? get_post( $target['post'] ) : get_page_by_path( $target['page'], OBJECT, array( 'page', 'post' ) );
			if ( ! $post instanceof WP_Post ) {
				return new WP_Error( 'wpbun_not_found', 'settings.pages: there is no page "' . $page . '". Nothing was changed.' );
			}
			$ids[] = (int) $post->ID;
		}
		$settings['pages'] = $ids;

		return $settings;
	}

	/**
	 * What the owner or Claude should know about the popups after a change.
	 *
	 * @param string $name The popup just written.
	 * @return string[]
	 */
	private static function advice( string $name ): array {
		$post = WPBun_AI_Builder_Popup_Store::find( $name );
		if ( null === $post ) {
			return array();
		}
		$out      = array();
		$settings = WPBun_AI_Builder_Popup_Store::settings( $post );
		if ( ! WPBun_AI_Builder_Popup_Settings::opens_by_itself( $settings ) && ! self::linked( $name ) ) {
			$out[] = 'Nothing opens this popup yet but a link: put a button or link to "#popup-' . $name . '" on a page or in the header.';
		}
		if ( $settings['load'] && $settings['phone'] && in_array( $settings['kind'], array( 'modal', 'full' ), true ) ) {
			$out[] = 'It opens on load over the whole page, also on phones. Consider "phone": false or a bar or corner box.';
		}
		$on_load = 0;
		foreach ( WPBun_AI_Builder_Popup_Store::live() as $live ) {
			$on_load += WPBun_AI_Builder_Popup_Store::settings( $live )['load'] ? 1 : 0;
		}
		if ( $on_load > 1 ) {
			$out[] = $on_load . ' live popups open on load; only the first one opens on a page. Keep one.';
		}

		return $out;
	}

	/**
	 * Whether a link to the popup is on the site: in the header, the footer, a page, a post, a template, a menu or
	 * another popup.
	 *
	 * @param string $name The popup.
	 */
	private static function linked( string $name ): bool {
		$link = '#popup-' . $name;
		foreach ( array( 'header', 'footer' ) as $part ) {
			$target = WPBun_AI_Builder_Edit_Target::find( array( 'part' => $part ) );
			if ( ! is_wp_error( $target ) && self::holds_link( $target->content(), $link ) ) {
				return true;
			}
		}
		$found = get_posts(
			array(
				'post_type'        => array( 'page', 'post', 'wp_template', 'wp_template_part', 'wp_navigation', 'wpbun_popup' ),
				'post_status'      => array( 'publish', 'private', 'draft', 'pending', 'future' ),
				's'                => $link,
				'sentence'         => true,
				'numberposts'      => 20,
				'suppress_filters' => true,
			)
		);
		foreach ( $found as $post ) {
			if ( self::holds_link( (string) $post->post_content, $link ) ) {
				return true;
			}
		}
		$items = get_posts(
			array(
				'post_type'        => 'nav_menu_item',
				'numberposts'      => 5,
				'fields'           => 'ids',
				'meta_key'         => '_menu_item_url', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Only after a popup is written.
				'meta_value'       => $link, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'suppress_filters' => true,
			)
		);
		foreach ( $items as $item ) {
			if ( $link === (string) get_post_meta( (int) $item, '_menu_item_url', true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether markup links to an address that ends in the popup's anchor (#popup-name, /#popup-name, a full address).
	 *
	 * @param string $markup Block markup.
	 * @param string $link   #popup-name.
	 */
	private static function holds_link( string $markup, string $link ): bool {
		return 1 === preg_match( '/(?:href=["\']|"url":\s*")[^"\'\s]*' . preg_quote( $link, '/' ) . '(?![a-z0-9-])/i', $markup );
	}

	/**
	 * A popup in a few fields.
	 *
	 * @param WP_Post $post The popup.
	 */
	public static function summary( WP_Post $post ): array {
		$settings = WPBun_AI_Builder_Popup_Store::settings( $post );
		$opens    = array( 'a link to #popup-' . WPBun_AI_Builder_Popup_Store::name( $post ) );
		foreach ( array( 'load' => 'on load', 'exit' => 'when leaving' ) as $key => $words ) {
			if ( $settings[ $key ] ) {
				$opens[] = $words;
			}
		}
		if ( $settings['delay'] > 0 ) {
			$opens[] = 'after ' . $settings['delay'] . ' s';
		}
		if ( $settings['scroll'] > 0 ) {
			$opens[] = 'at ' . $settings['scroll'] . ' % scrolled';
		}

		return array(
			'name'    => WPBun_AI_Builder_Popup_Store::name( $post ),
			'title'   => (string) $post->post_title,
			'kind'    => $settings['kind'],
			'on'      => 'publish' === $post->post_status,
			'opens'   => $opens,
			'where'   => $settings['show'],
			'changed' => (string) get_post_modified_time( 'Y-m-d H:i', false, $post ),
			'numbers' => WPBun_AI_Builder_Popup_Numbers::of( (int) $post->ID ),
		);
	}

	/**
	 * Settings as they are sent, with pages as paths.
	 *
	 * @param array $settings Whole settings.
	 */
	private static function readable( array $settings ): array {
		$settings['pages'] = array_values(
			array_map(
				static function ( $id ) {
					$path = get_page_uri( $id );
					return is_string( $path ) && '' !== $path ? $path : (string) $id;
				},
				$settings['pages']
			)
		);

		return $settings;
	}
}
