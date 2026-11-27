<?php
/**
 * The door from protocol 2 to protocol 1 and to the turns that came before.
 *
 * A request of protocol 2 may carry set_brand, set_site, set_menu, create_page and publish_site: those are handed
 * to protocol 1's own handler (WPBun_AI_Builder_Handler), one request each, and the entry of its undo list rides
 * along in the turn. The same door adds a link to the menu (a set_menu with one item more), takes entries of the
 * undo list back when a turn fails, and takes a whole earlier turn back (undo_turn).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Protocol 1 inside a turn.
 */
final class WPBun_AI_Builder_Protocol2_Legacy_Bridge {

	/**
	 * One request of protocol 1 with a list of instructions.
	 *
	 * @param string $id   The request's id.
	 * @param array  $list The instructions.
	 * @param array  $more More fields of the request (`dry_run`).
	 * @return array The answer of protocol 1.
	 */
	private static function send( string $id, array $list, array $more = array() ): array {
		return WPBun_AI_Builder_Handler::handle(
			array(
				'protocol' => 1,
				'id'       => $id,
			) + $more + array( 'instructions' => $list )
		);
	}

	/**
	 * Hand one instruction of protocol 1 to its own handler. Working copies are stored first, because that handler
	 * reads pages from the database.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function protocol_1( array $in, string $id, bool $dry ) {
		if ( ! $dry ) {
			$saved = WPBun_AI_Builder_Protocol2_Workspace::flush();
			if ( is_wp_error( $saved ) ) {
				return $saved;
			}
		}
		$answer = self::send( $id, array( $in ), array( 'dry_run' => $dry ) );
		if ( ! $answer['ok'] ) {
			$error = $answer['errors'][0] ?? ( $answer['results'][0]['error'] ?? array() );

			return new WP_Error( 'wpbun_' . (string) ( $error['code'] ?? 'refused' ), (string) ( $error['message'] ?? 'The instruction was refused.' ) );
		}
		$result = $answer['results'][0];
		unset( $result['do'], $result['ok'] );
		if ( isset( $result['undo'] ) ) {
			$result['handler_undo'] = (string) $result['undo'];
			unset( $result['undo'] );
		}
		$names = array(
			'set_brand'    => __( 'Colours or logo changed', 'wpbun-ai-builder' ),
			'set_site'     => __( 'Site name or business details changed', 'wpbun-ai-builder' ),
			'set_menu'     => __( 'Menu changed', 'wpbun-ai-builder' ),
			/* translators: %s: page title. */
			'create_page'  => sprintf( __( 'Page made: %s', 'wpbun-ai-builder' ), (string) ( $in['title'] ?? '' ) ),
			'publish_site' => __( 'Website published', 'wpbun-ai-builder' ),
		);
		$result['change'] = $names[ $in['do'] ];

		return $result;
	}

	/**
	 * Take back what protocol 1 stored, newest first: one undo per entry of its undo list.
	 *
	 * @param string[] $entries The entries, in the order they were made.
	 * @param string   $id      The id of the request that failed.
	 */
	public static function take_back( array $entries, string $id ): void {
		foreach ( array_reverse( $entries ) as $entry ) {
			self::send(
				'rollback-' . substr( $id, 0, 40 ),
				array(
					array(
						'do'    => 'undo',
						'entry' => $entry,
					),
				)
			);
		}
	}

	/**
	 * Put one more link at the end of the site's menu. Returns the entry to undo it with, or ''.
	 *
	 * @param array  $menu   The menu as the context describes it (`name`, `items`).
	 * @param string $label  The words of the link.
	 * @param string $url    Where it leads.
	 * @param string $prefix The start of the request's id, which says who added it.
	 */
	public static function add_to_menu( array $menu, string $label, string $url, string $prefix ): string {
		$items   = $menu['items'];
		$items[] = array(
			'label' => $label,
			'url'   => $url,
		);
		$answer  = self::send(
			$prefix . bin2hex( random_bytes( 4 ) ),
			array(
				array(
					'do'    => 'set_menu',
					'name'  => $menu['name'],
					'items' => $items,
				),
			)
		);

		return empty( $answer['results'][0]['undo'] ) ? '' : (string) $answer['results'][0]['undo'];
	}

	/**
	 * Add a link to the site's menu, unless one to that address is there. Returns the entry to undo it with, or ''.
	 *
	 * @param string $label  The words of the link.
	 * @param string $path   The address on this site, `/projects/`.
	 * @param string $prefix The start of the request's id, which says who added it.
	 */
	public static function menu_link( string $label, string $path, string $prefix ): string {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return '';
		}
		$context = WPBun_AI_Builder_Protocol2_Above::context();
		$menu    = $context::menu();
		if ( $menu['id'] < 1 ) {
			return '';
		}
		// Round 8: a menu made from the pages links a live page by itself (WPBun_AI_Builder_Menu); replacing it
		// would make it a menu kept by hand.
		if ( ! empty( $menu['follows'] ) && WPBun_AI_Builder_Menu::live_page_at( $path ) > 0 ) {
			WPBun_AI_Builder_Menu::sync();

			return '';
		}
		foreach ( $menu['items'] as $item ) {
			if ( untrailingslashit( (string) $item['url'] ) === untrailingslashit( $path ) || untrailingslashit( (string) $item['url'] ) === untrailingslashit( home_url( $path ) ) ) {
				return '';
			}
		}

		return self::add_to_menu( $menu, $label, $path, $prefix );
	}

	/**
	 * Take a whole earlier turn back.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function undo_turn( array $in, string $id, bool $dry ) {
		if ( ! is_string( $in['turn'] ?? null ) ) {
			return new WP_Error( 'wpbun_undo_not_found', 'turn is the id an earlier answer gave.' );
		}
		if ( $dry ) {
			return array( 'changed' => false );
		}
		$turns = WPBun_AI_Builder_Protocol2_Above::turns();

		return $turns::undo( $in['turn'] );
	}
}
