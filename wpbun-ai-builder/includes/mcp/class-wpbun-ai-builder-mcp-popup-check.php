<?php
/**
 * What check_page says about popups: the ones that show on the page (kept with the site, or a section of the page),
 * and what is wrong with them: no heading (a dialog needs a name), nothing that opens one (no link to it, no timed
 * opening), more than one on load. Every popup gets its close button, Esc and the backdrop from the plugin's
 * script, so a popup always has a way to close.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Checks the popups of a page.
 */
final class WPBun_AI_Builder_Mcp_Popup_Check {

	/**
	 * The popups of a page and their problems.
	 *
	 * @param WP_Post $post The page.
	 * @param string  $html The page as drawn.
	 * @return array `popups`, `problems`.
	 */
	public static function page( WP_Post $post, string $html ): array {
		$context = array(
			'id'    => (int) $post->ID,
			'kinds' => self::kinds( $post ),
			'today' => current_time( 'Y-m-d' ),
		);
		$links   = $html . self::parts();
		$out     = array();
		$problems = array();
		$on_load = 0;
		foreach ( WPBun_AI_Builder_Popup_Store::live() as $popup ) {
			$settings = WPBun_AI_Builder_Popup_Store::settings( $popup );
			if ( ! WPBun_AI_Builder_Popup_Front::belongs( $settings, $context ) ) {
				continue;
			}
			$name     = WPBun_AI_Builder_Popup_Store::name( $popup );
			$out[]    = array(
				'name'  => $name,
				'kind'  => $settings['kind'],
				'opens' => WPBun_AI_Builder_Mcp_Tools_Popups::summary( $popup )['opens'],
			);
			$on_load += $settings['load'] ? 1 : 0;
			$problems = array_merge( $problems, self::problems( $name, (string) $popup->post_content, $settings, $links ) );
		}
		// A section of the page that is a popup.
		if ( 1 <= preg_match_all( '#<[a-z0-9]+\b[^>]*\bclass="[^"]*\bwpbun-popup\b[^"]*"[^>]*>#i', $html, $found ) ) {
			foreach ( $found[0] as $tag ) {
				$name  = 1 === preg_match( '/\sid="popup-([a-z0-9-]+)"/', $tag, $m ) ? $m[1] : '';
				$out[] = array(
					'name' => '' === $name ? '(a section without the anchor popup-<name>)' : $name,
					'kind' => 'section of this page',
				);
				if ( '' === $name ) {
					$problems[] = 'A section with the class wpbun-popup has no anchor popup-<name>, so no link can open it.';
				}
			}
		}
		if ( $on_load > 1 ) {
			$problems[] = $on_load . ' popups open on load on this page; only the first one opens. Keep one.';
		}

		return array(
			'popups'   => $out,
			'problems' => $problems,
		);
	}

	/**
	 * What is wrong with one popup.
	 *
	 * @param string $name     Its name.
	 * @param string $content  Its blocks.
	 * @param array  $settings Its settings.
	 * @param string $links    The page and its header and footer.
	 * @return string[]
	 */
	private static function problems( string $name, string $content, array $settings, string $links ): array {
		$out = array();
		if ( in_array( $settings['kind'], array( 'modal', 'full' ), true ) && 1 !== preg_match( '#<h[1-6]\b#i', (string) do_blocks( $content ) ) ) {
			$out[] = 'Popup ' . $name . ' has no heading: a modal needs one as its name for screen readers (a bar or corner box is named by its title).';
		}
		if ( ! WPBun_AI_Builder_Popup_Settings::opens_by_itself( $settings ) && false === strpos( $links, '#popup-' . $name . '"' ) ) {
			$out[] = 'Nothing opens popup ' . $name . ' on this page: no link to "#popup-' . $name . '" and no timed opening.';
		}
		if ( $settings['load'] && $settings['phone'] && in_array( $settings['kind'], array( 'modal', 'full' ), true ) ) {
			$out[] = 'Popup ' . $name . ' opens on load over the whole page, also on a phone: use a bar or corner box, or settings.phone false.';
		}

		return $out;
	}

	/**
	 * The kinds a page is, as a popup's "kinds" name them.
	 *
	 * @param WP_Post $post The page.
	 * @return string[]
	 */
	private static function kinds( WP_Post $post ): array {
		$out = array( 'page' === $post->post_type ? 'pages' : 'posts' );
		if ( 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === (int) $post->ID ) {
			$out[] = 'front';
		}

		return $out;
	}

	/**
	 * The header and the footer as stored, for links that open a popup.
	 */
	private static function parts(): string {
		$out = '';
		foreach ( WPBun_AI_Builder_Edit_Target::PARTS as $part ) {
			$target = WPBun_AI_Builder_Edit_Target::find( array( 'part' => $part ) );
			$out   .= is_wp_error( $target ) ? '' : $target->content();
		}

		return $out;
	}
}
