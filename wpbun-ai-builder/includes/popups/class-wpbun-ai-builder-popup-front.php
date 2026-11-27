<?php
/**
 * Popups on the site: which of them belong on the page being shown, each drawn near the end of the body, hidden
 * until the plugin's script opens it (assets/src/popup/popup.js), and a section of a page that is a popup.
 *
 * Without the script a popup never shows: it carries the `hidden` attribute and the stylesheet hides it too, so it
 * is never a stray band on the page.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Draws popups.
 */
final class WPBun_AI_Builder_Popup_Front {

	const HANDLE = 'wpbun-ai-builder-popup';

	/**
	 * Draw the popups of this page, at the end of the body.
	 */
	public static function print(): void {
		if ( is_admin() || is_feed() || is_embed() || WPBun_AI_Builder_Preview_Frame::on() ) {
			return;
		}
		$preview = self::preview();
		$posts   = null !== $preview ? array( $preview ) : self::here();
		foreach ( $posts as $post ) {
			$settings = WPBun_AI_Builder_Popup_Store::settings( $post );
			if ( null !== $preview ) {
				// The editor's preview: open at once, every time.
				$settings = array_merge(
					$settings,
					array(
						'load'      => true,
						'delay'     => 0,
						'scroll'    => 0,
						'exit'      => false,
						'frequency' => 'every',
						'phone'     => true,
					)
				);
			}
			echo self::draw( $post, $settings ); // phpcs:ignore WordPress.Security.EscapingOutput.OutputNotEscaped -- Blocks drawn by WordPress; the wrapper is escaped in draw().
		}
	}

	/**
	 * The popup the editor's Preview asks for (?wpbun_popup_preview=ID), for someone who may edit it.
	 *
	 * @return WP_Post|null
	 */
	private static function preview(): ?WP_Post {
		$id   = isset( $_GET['wpbun_popup_preview'] ) ? absint( wp_unslash( $_GET['wpbun_popup_preview'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only shows a popup to someone who may edit it.
		$post = $id > 0 ? get_post( $id ) : null;

		return $post instanceof WP_Post && WPBun_AI_Builder_Options::POSTS_POPUP === $post->post_type && current_user_can( 'edit_theme_options' ) ? $post : null;
	}

	/**
	 * The live popups that belong on the page being shown.
	 *
	 * @return WP_Post[]
	 */
	public static function here(): array {
		$context = self::context();
		$out     = array();
		foreach ( WPBun_AI_Builder_Popup_Store::live() as $post ) {
			if ( self::belongs( WPBun_AI_Builder_Popup_Store::settings( $post ), $context ) ) {
				$out[] = $post;
			}
		}

		return $out;
	}

	/**
	 * The page being shown: its id (0 when it is not one page) and its kinds.
	 *
	 * @return array `id`, `kinds`, `today`.
	 */
	public static function context(): array {
		$kinds = array();
		$map   = array(
			'front'    => is_front_page(),
			'pages'    => is_page(),
			'posts'    => is_singular() && ! is_page(),
			'blog'     => is_home(),
			'archives' => is_archive(),
			'search'   => is_search(),
			'notfound' => is_404(),
		);
		foreach ( $map as $kind => $yes ) {
			if ( $yes ) {
				$kinds[] = $kind;
			}
		}

		return array(
			'id'    => is_singular() ? (int) get_queried_object_id() : 0,
			'kinds' => $kinds,
			'today' => current_time( 'Y-m-d' ),
		);
	}

	/**
	 * Whether a popup belongs on a page: its dates, then all, only or except.
	 *
	 * @param array $settings Whole settings.
	 * @param array $context  What context() gives.
	 */
	public static function belongs( array $settings, array $context ): bool {
		if ( ( '' !== $settings['start'] && $context['today'] < $settings['start'] ) || ( '' !== $settings['end'] && $context['today'] > $settings['end'] ) ) {
			return false;
		}
		if ( 'all' === $settings['show'] ) {
			return true;
		}
		$listed = ( $context['id'] > 0 && in_array( $context['id'], $settings['pages'], true ) ) || array() !== array_intersect( $settings['kinds'], $context['kinds'] );

		return 'only' === $settings['show'] ? $listed : ! $listed;
	}

	/**
	 * One popup as it is put in the page: the wrapper the script opens, around the popup's blocks.
	 *
	 * @param WP_Post $post     The popup.
	 * @param array   $settings Whole settings.
	 */
	public static function draw( WP_Post $post, array $settings ): string {
		$html = '';
		foreach ( parse_blocks( (string) $post->post_content ) as $block ) {
			if ( null === $block['blockName'] ) {
				$html .= (string) $block['innerHTML'];
				continue;
			}
			// The popup's id as the blocks' post, so its contact form is found and sent like a page's.
			$html .= ( new WP_Block(
				$block,
				array(
					'postId'   => (int) $post->ID,
					'postType' => $post->post_type,
				)
			) )->render();
		}
		if ( function_exists( 'wp_filter_content_tags' ) ) {
			$html = wp_filter_content_tags( $html, 'wpbun_popup' );
		}
		self::enqueue();

		return sprintf(
			'<div id="%s" class="%s" data-wpbun-popup="%s" hidden>%s</div>',
			esc_attr( 'popup-' . WPBun_AI_Builder_Popup_Store::name( $post ) ),
			esc_attr( implode( ' ', WPBun_AI_Builder_Popup_Settings::classes( $settings ) ) ),
			esc_attr( (string) wp_json_encode( WPBun_AI_Builder_Popup_Settings::data( $settings, (int) $post->ID ) + array( 'label' => (string) $post->post_title ) ) ),
			$html
		) . "\n";
	}

	/**
	 * A section of a page that is a popup (a group with the class wpbun-popup): hidden, with what its classes say
	 * for the script. Its classes: wpbun-popup--modal / corner / top / bottom / full, wpbun-popup-delay-<seconds>,
	 * wpbun-popup-scroll-<per cent>, wpbun-popup-exit, wpbun-popup-load, wpbun-popup-every, wpbun-popup-days-<n>.
	 *
	 * @param mixed $html  The group as drawn.
	 * @param mixed $block The parsed block.
	 * @return mixed
	 */
	public static function section( $html, $block ) {
		$class = is_array( $block ) && is_string( $block['attrs']['className'] ?? null ) ? $block['attrs']['className'] : '';
		if ( ! is_string( $html ) || 1 !== preg_match( '/(?:^|\s)wpbun-popup(?:\s|$)/', $class ) || is_admin() ) {
			return $html;
		}
		$settings = WPBun_AI_Builder_Popup_Settings::clean( self::from_classes( $class ) );
		$add      = ' data-wpbun-popup="' . esc_attr( (string) wp_json_encode( WPBun_AI_Builder_Popup_Settings::data( $settings, 0 ) ) ) . '" hidden';
		self::enqueue();

		// A section with a stylesheet of its own starts with its <style> (WPBun_AI_Builder_Protocol2_Custom_Styles).
		return (string) preg_replace( '#^((?:\s*<style\b[^>]*>.*?</style>)*\s*<[a-z0-9]+\b)#is', '$1' . $add, $html, 1 );
	}

	/**
	 * The settings a section's classes say.
	 *
	 * @param string $class The classes.
	 */
	public static function from_classes( string $class ): array {
		$out = array( 'frequency' => 'visit' );
		if ( 1 === preg_match( '/\bwpbun-popup--(modal|corner|top|bottom|full)\b/', $class, $m ) ) {
			$out['kind'] = $m[1];
		}
		foreach ( array( 'delay', 'scroll', 'days' ) as $number ) {
			if ( 1 === preg_match( '/\bwpbun-popup-' . $number . '-(\d{1,3})\b/', $class, $m ) ) {
				$out[ $number ] = (int) $m[1];
			}
		}
		$out['exit'] = 1 === preg_match( '/\bwpbun-popup-exit\b/', $class );
		$out['load'] = 1 === preg_match( '/\bwpbun-popup-load\b/', $class );
		if ( 1 === preg_match( '/\bwpbun-popup-every\b/', $class ) ) {
			$out['frequency'] = 'every';
		} elseif ( isset( $out['days'] ) ) {
			$out['frequency'] = 'days';
		}

		return $out;
	}

	/**
	 * The script and the stylesheet, once.
	 */
	public static function enqueue(): void {
		if ( wp_script_is( self::HANDLE, 'enqueued' ) ) {
			return;
		}
		wp_enqueue_style( self::HANDLE, WPBun_AI_Builder_Assets::url( 'popup.css' ), array(), WPBun_AI_Builder_Assets::version( 'popup.css' ) );
		wp_enqueue_script( self::HANDLE, WPBun_AI_Builder_Assets::url( 'popup.js' ), array(), WPBun_AI_Builder_Assets::version( 'popup.js' ), true );
		wp_localize_script(
			self::HANDLE,
			'wpbunPopup',
			array(
				'close'   => __( 'Close', 'wpbun-ai-builder' ),
				'numbers' => esc_url_raw( rest_url( 'wpbun-ai-builder/v1/popup-numbers' ) ),
			)
		);
	}

	/**
	 * In the block editor: popups drawn as a visitor sees them (popup-editor.css), a section that is a popup shown
	 * with a dashed edge instead of hidden.
	 */
	public static function editor_assets(): void {
		if ( ! is_admin() ) {
			return;
		}
		wp_enqueue_style( self::HANDLE . '-editor', WPBun_AI_Builder_Assets::url( 'popup-editor.css' ), array(), WPBun_AI_Builder_Assets::version( 'popup-editor.css' ) );
	}
}
