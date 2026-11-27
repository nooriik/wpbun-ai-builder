<?php
/**
 * The instructions of protocol 2 for popups: set_popup (make one or change it) and remove_popup (to the bin). Each
 * is one version of the history with the popup's body, settings and status before and after, so undo brings back
 * what was there, a removed popup out of the bin included.
 *
 * The body is checked as a custom section is (WPBun_AI_Builder_Protocol2_Custom): one group around everything,
 * only allowed blocks, no script, frame, form field or event attribute, the stylesheet scoped to the section. Or it
 * is one of the ready-made designs (WPBun_AI_Builder_Popup_Designs), drawn from the site's colours and fonts.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Writes popups.
 */
final class WPBun_AI_Builder_Popup_Ops {

	/**
	 * The fields of each instruction.
	 */
	const FIELDS = array(
		'set_popup'    => array( 'name', 'title', 'markup', 'css', 'design', 'texts', 'settings', 'on' ),
		'remove_popup' => array( 'name' ),
	);

	/**
	 * Run one.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry Check only.
	 * @return array|WP_Error
	 */
	public static function run( array $in, string $id, bool $dry ) {
		unset( $id );

		return 'remove_popup' === $in['do'] ? self::remove( $in, $dry ) : self::set( $in, $dry );
	}

	/**
	 * Make a popup, or change one: only what is given changes.
	 *
	 * @param array $in  The instruction.
	 * @param bool  $dry Check only.
	 * @return array|WP_Error
	 */
	private static function set( array $in, bool $dry ) {
		$why = WPBun_AI_Builder_Popup_Store::why_name( $in['name'] ?? null );
		if ( '' !== $why ) {
			return new WP_Error( 'wpbun_bad_popup', $why );
		}
		$name = (string) $in['name'];
		$post = WPBun_AI_Builder_Popup_Store::find( $name, true );
		if ( null === $post && count( WPBun_AI_Builder_Popup_Store::all() ) >= WPBun_AI_Builder_Popups::MAX ) {
			return new WP_Error( 'wpbun_bad_popup', 'This site has ' . WPBun_AI_Builder_Popups::MAX . ' popups, the most it keeps. Remove one first.' );
		}
		// A new popup from a ready-made design starts from that design's settings.
		$designs = WPBun_AI_Builder_Popup_Designs::all();
		$base    = null === $post && is_string( $in['design'] ?? null ) && isset( $designs[ $in['design'] ] ) ? $designs[ $in['design'] ]['settings'] : array();
		$checked = WPBun_AI_Builder_Popup_Settings::check( $in['settings'] ?? array(), null === $post ? $base : WPBun_AI_Builder_Popup_Store::settings( $post ) );
		if ( array() !== $checked['errors'] ) {
			return new WP_Error( 'wpbun_bad_popup', implode( ' ', $checked['errors'] ) );
		}
		$title   = isset( $in['title'] ) && is_string( $in['title'] ) && '' !== trim( $in['title'] ) ? substr( trim( wp_strip_all_tags( $in['title'] ) ), 0, 80 ) : ( null === $post ? ucfirst( str_replace( '-', ' ', $name ) ) : (string) $post->post_title );
		$content = self::body( $in, $post, $title );
		if ( is_wp_error( $content ) ) {
			return $content;
		}
		$on = isset( $in['on'] ) ? true === $in['on'] : ( null === $post || 'publish' === $post->post_status );
		/* translators: %s: the popup's title. */
		$change = sprintf( null === $post ? __( 'Popup made: %s', 'wpbun-ai-builder' ) : __( 'Popup changed: %s', 'wpbun-ai-builder' ), $title );
		if ( $dry ) {
			return array(
				'changed' => false,
				'change'  => $change,
			);
		}
		$before = null === $post ? null : self::state( 'post:' . $post->ID );
		if ( null !== $post && 'trash' === $post->post_status ) {
			wp_untrash_post( $post->ID );
		}
		$done = WPBun_AI_Builder_Popup_Store::write( null === $post ? 0 : (int) $post->ID, $name, $title, $content, $checked['settings'], $on );
		if ( is_wp_error( $done ) ) {
			return $done;
		}

		return array(
			'changed' => true,
			'change'  => $change,
			'popup'   => $done,
		) + ( null === $before ? array( 'created' => $done ) : array( 'things' => array( 'post:' . $done => $before ) ) );
	}

	/**
	 * The body of the popup: the markup given, a ready-made design, or the body it has.
	 *
	 * @param array        $in    The instruction.
	 * @param WP_Post|null $post  The popup, or null for a new one.
	 * @param string       $title Its title.
	 * @return string|WP_Error
	 */
	private static function body( array $in, ?WP_Post $post, string $title ) {
		if ( isset( $in['design'] ) ) {
			$made = WPBun_AI_Builder_Popup_Designs::make( $in['design'], is_array( $in['texts'] ?? null ) ? $in['texts'] : array() );
			if ( is_wp_error( $made ) ) {
				return $made;
			}
			$in['markup'] = $made['markup'];
			$in['css']    = isset( $in['css'] ) ? $in['css'] : $made['css'];
		}
		if ( ! isset( $in['markup'] ) ) {
			return null === $post
				? new WP_Error( 'wpbun_bad_popup', 'A new popup needs markup (one group block around everything, as a custom section) or a ready-made design.' )
				: (string) $post->post_content;
		}
		if ( is_string( $in['markup'] ) && 1 === preg_match( '/class="[^"]*\bwpbun-popup\b/', $in['markup'] ) ) {
			return new WP_Error( 'wpbun_bad_popup', 'Leave the class wpbun-popup out of the markup: the popup is drawn around it. Its kind, size and triggers are settings.' );
		}

		return WPBun_AI_Builder_Protocol2_Custom::build(
			array(
				'markup' => $in['markup'],
				'css'    => $in['css'] ?? '',
				'name'   => $title,
			),
			''
		);
	}

	/**
	 * The state of a thing as the history keeps it.
	 *
	 * @param string $key The thing.
	 */
	private static function state( string $key ): array {
		$history = WPBun_AI_Builder_Protocol2_Above::history();

		return $history::state( $key );
	}

	/**
	 * Move a popup to the bin.
	 *
	 * @param array $in  The instruction.
	 * @param bool  $dry Check only.
	 * @return array|WP_Error
	 */
	private static function remove( array $in, bool $dry ) {
		$post = is_string( $in['name'] ?? null ) ? WPBun_AI_Builder_Popup_Store::find( $in['name'] ) : null;
		if ( null === $post ) {
			return new WP_Error( 'wpbun_not_found', 'There is no popup of that name. list_popups lists them.' );
		}
		/* translators: %s: the popup's title. */
		$change = sprintf( __( 'Popup moved to the Trash: %s', 'wpbun-ai-builder' ), $post->post_title );
		if ( $dry ) {
			return array(
				'changed' => false,
				'change'  => $change,
			);
		}
		$before = self::state( 'post:' . $post->ID );
		wp_trash_post( $post->ID );

		return array(
			'changed' => true,
			'change'  => $change,
			'things'  => array( 'post:' . $post->ID => $before ),
		);
	}
}
