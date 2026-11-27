<?php
/**
 * One popup as the Popups screen shows it: plain words for its kind, how it opens and where it shows, its numbers,
 * and the addresses of Edit and Preview.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The cards of the Popups screen.
 */
final class WPBun_AI_Builder_Popups_Cards {

	/**
	 * The kinds in words.
	 */
	public static function kinds(): array {
		return array(
			'modal'  => __( 'Centred box', 'wpbun-ai-builder' ),
			'corner' => __( 'Corner box', 'wpbun-ai-builder' ),
			'top'    => __( 'Bar at the top', 'wpbun-ai-builder' ),
			'bottom' => __( 'Bar at the bottom', 'wpbun-ai-builder' ),
			'full'   => __( 'Whole screen', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * One card.
	 *
	 * @param WP_Post $post The popup.
	 * @return array id, title, name, on, kind, kind_label, opens, ways, where, numbers, edit, preview.
	 */
	public static function card( WP_Post $post ): array {
		$settings = WPBun_AI_Builder_Popup_Store::settings( $post );
		$kinds    = self::kinds();

		return array(
			'id'         => (int) $post->ID,
			'title'      => '' !== (string) $post->post_title ? (string) $post->post_title : WPBun_AI_Builder_Popup_Store::name( $post ),
			'name'       => WPBun_AI_Builder_Popup_Store::name( $post ),
			'on'         => 'publish' === $post->post_status,
			'kind'       => (string) $settings['kind'],
			'kind_label' => $kinds[ $settings['kind'] ] ?? (string) $settings['kind'],
			'opens'      => self::opens( $settings ),
			'ways'       => self::ways( $settings ),
			'where'      => self::where( $settings ),
			'numbers'    => WPBun_AI_Builder_Popup_Numbers::of( (int) $post->ID ),
			'edit'       => (string) get_edit_post_link( $post->ID, 'url' ),
			'preview'    => add_query_arg( array( 'wpbun_popup_preview' => (int) $post->ID ), home_url( '/' ) ),
		);
	}

	/**
	 * How it opens, in words.
	 *
	 * @param array $settings Whole settings.
	 */
	public static function opens( array $settings ): string {
		/* translators: %s: list of ways, such as "from a link, after 20 s". */
		return sprintf( __( 'Opens %s', 'wpbun-ai-builder' ), self::way_list( $settings ) );
	}

	/**
	 * How it opens, for the Opens column: the same ways, the first word capitalised ("From a link, after 20 s").
	 *
	 * @param array $settings Whole settings.
	 */
	public static function ways( array $settings ): string {
		$list = self::way_list( $settings );

		return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $list, 0, 1 ) ) . mb_substr( $list, 1 ) : ucfirst( $list );
	}

	/**
	 * The ways a popup opens, joined with commas.
	 *
	 * @param array $settings Whole settings.
	 */
	private static function way_list( array $settings ): string {
		$out = array( __( 'from a link', 'wpbun-ai-builder' ) );
		if ( $settings['load'] ) {
			$out[] = __( 'on load', 'wpbun-ai-builder' );
		}
		if ( $settings['delay'] > 0 ) {
			/* translators: %d: seconds. */
			$out[] = sprintf( __( 'after %d s', 'wpbun-ai-builder' ), (int) $settings['delay'] );
		}
		if ( $settings['scroll'] > 0 ) {
			/* translators: %d: per cent. */
			$out[] = sprintf( __( 'at %d%% scrolled', 'wpbun-ai-builder' ), (int) $settings['scroll'] );
		}
		if ( $settings['exit'] ) {
			$out[] = __( 'when leaving', 'wpbun-ai-builder' );
		}

		return implode( ', ', $out );
	}

	/**
	 * Where it shows, in words.
	 *
	 * @param array $settings Whole settings.
	 */
	public static function where( array $settings ): string {
		$count = count( (array) $settings['pages'] ) + count( (array) $settings['kinds'] );
		if ( 'only' === $settings['show'] ) {
			/* translators: %d: number of pages or kinds of page. */
			$out = sprintf( _n( 'Only on %d page or kind', 'Only on %d pages or kinds', $count, 'wpbun-ai-builder' ), $count );
		} elseif ( 'except' === $settings['show'] ) {
			/* translators: %d: number of pages or kinds of page. */
			$out = sprintf( _n( 'Every page but %d', 'Every page but %d', $count, 'wpbun-ai-builder' ), $count );
		} else {
			$out = __( 'Every page', 'wpbun-ai-builder' );
		}
		if ( '' !== $settings['start'] || '' !== $settings['end'] ) {
			/* translators: 1: first day, 2: last day. */
			$out .= ', ' . sprintf( __( '%1$s to %2$s', 'wpbun-ai-builder' ), '' !== $settings['start'] ? $settings['start'] : '…', '' !== $settings['end'] ? $settings['end'] : '…' );
		}

		return $out;
	}
}
