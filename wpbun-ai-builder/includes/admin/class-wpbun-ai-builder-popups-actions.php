<?php
/**
 * What the owner does on WPBun AI Builder > Popups: add a popup (blank or from a ready-made design), turn one on or
 * off, duplicate it, move it to the Trash. Each is a form sent to admin-post.php with its own nonce, needs the right
 * to change the site's design (edit_theme_options, as the popups themselves), and is one version of the history,
 * so Undo on the Overview and undo_change take it back as they take back what Claude did.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The actions of the Popups screen.
 */
final class WPBun_AI_Builder_Popups_Actions {

	const CAPABILITY = 'edit_theme_options';

	/**
	 * The actions: admin-post action => method.
	 */
	const ACTIONS = array(
		'wpbun_popup_add'       => 'add',
		'wpbun_popup_switch'    => 'turn',
		'wpbun_popup_duplicate' => 'duplicate',
		'wpbun_popup_trash'     => 'trash',
	);

	/**
	 * Add the hooks.
	 */
	public static function boot(): void {
		foreach ( self::ACTIONS as $action => $method ) {
			add_action( 'admin_post_' . $action, array( __CLASS__, $method ) );
		}
	}

	/**
	 * The hidden fields of an action's form.
	 *
	 * @param string $action The action.
	 * @param int    $id     The popup, or 0.
	 */
	public static function fields( string $action, int $id = 0 ): string {
		return '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">'
			. ( $id > 0 ? '<input type="hidden" name="popup" value="' . (int) $id . '">' : '' )
			. wp_nonce_field( $action . ( $id > 0 ? '-' . $id : '' ), '_wpnonce', true, false );
	}

	/**
	 * Add a popup: a ready-made design or a blank one. It starts off, and the block editor opens on it.
	 */
	public static function add(): void {
		self::allowed( 'wpbun_popup_add' );
		$design = isset( $_POST['design'] ) ? sanitize_key( wp_unslash( $_POST['design'] ) ) : 'blank'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in allowed().
		$made   = WPBun_AI_Builder_Popups_Designs_Offer::make( $design );
		if ( is_wp_error( $made ) ) {
			self::back( 'failed', 0, $made->get_error_message() );
		}
		$name = self::free_name( 'blank' === $design ? 'popup' : $design );
		/* translators: %s: popup title. */
		$id = self::write_new( $name, $made['title'], $made['content'], $made['settings'], __( 'Popup made: %s', 'wpbun-ai-builder' ) );
		wp_safe_redirect( (string) get_edit_post_link( $id, 'url' ) );
		exit;
	}

	/**
	 * Turn a popup on (it shows on the site) or off (kept, not shown).
	 */
	public static function turn(): void {
		$post = self::allowed( 'wpbun_popup_switch' );
		$on   = 'publish' !== $post->post_status;
		/* translators: %s: popup title. */
		$change = sprintf( $on ? __( 'Popup turned on: %s', 'wpbun-ai-builder' ) : __( 'Popup turned off: %s', 'wpbun-ai-builder' ), $post->post_title );
		self::recorded(
			'post:' . $post->ID,
			$change,
			static function () use ( $post, $on ): void {
				wp_update_post(
					array(
						'ID'          => $post->ID,
						'post_status' => $on ? 'publish' : 'draft',
					)
				);
			}
		);
		self::back( $on ? 'on' : 'off', (int) $post->ID );
	}

	/**
	 * A copy of a popup, off, named "<name>-copy".
	 */
	public static function duplicate(): void {
		$post = self::allowed( 'wpbun_popup_duplicate' );
		$name = self::free_name( WPBun_AI_Builder_Popup_Store::name( $post ) . '-copy' );
		/* translators: %s: popup title. */
		$title = sprintf( __( '%s (copy)', 'wpbun-ai-builder' ), $post->post_title );
		/* translators: %s: popup title. */
		$id = self::write_new( $name, $title, (string) $post->post_content, WPBun_AI_Builder_Popup_Store::settings( $post ), __( 'Popup copied: %s', 'wpbun-ai-builder' ) );
		self::back( 'copied', $id );
	}

	/**
	 * Move a popup to the Trash: it no longer shows. Restore brings it back from the Trash.
	 */
	public static function trash(): void {
		$post = self::allowed( 'wpbun_popup_trash' );
		/* translators: %s: popup title. */
		$change = sprintf( __( 'Popup moved to the Trash: %s', 'wpbun-ai-builder' ), $post->post_title );
		self::recorded(
			'post:' . $post->ID,
			$change,
			static function () use ( $post ): void {
				wp_trash_post( $post->ID );
			}
		);
		self::back( 'trashed', (int) $post->ID );
	}

	/**
	 * A new popup, off, as one version of the history.
	 *
	 * @param string $name     Its name.
	 * @param string $title    Its title.
	 * @param string $content  Its body.
	 * @param array  $settings Its settings.
	 * @param string $words    The change, with %s for the title.
	 */
	private static function write_new( string $name, string $title, string $content, array $settings, string $words ): int {
		if ( count( WPBun_AI_Builder_Popup_Store::all() ) >= WPBun_AI_Builder_Popups::MAX ) {
			/* translators: %d: most popups. */
			self::back( 'failed', 0, sprintf( __( 'This site has %d popups, the most it keeps. Move one to the Trash first.', 'wpbun-ai-builder' ), WPBun_AI_Builder_Popups::MAX ) );
		}
		$id = WPBun_AI_Builder_Popup_Store::write( 0, $name, $title, $content, $settings, false );
		if ( is_wp_error( $id ) ) {
			self::back( 'failed', 0, $id->get_error_message() );
		}
		$change = sprintf( $words, $title );
		WPBun_AI_Builder_Edit_History::record(
			array(
				'by'      => 'you',
				'kind'    => 'popups',
				'summary' => $change,
				'changes' => array( $change ),
				'things'  => array(
					'post:' . $id => array(
						'before' => WPBun_AI_Builder_History_State::gone(),
						'after'  => WPBun_AI_Builder_Edit_History::state( 'post:' . $id ),
					),
				),
			)
		);

		return (int) $id;
	}

	/**
	 * Make a change to a thing as one version of the history.
	 *
	 * @param string   $key    The thing (`post:12`).
	 * @param string   $change The change in words.
	 * @param callable $make   Makes it.
	 */
	private static function recorded( string $key, string $change, callable $make ): void {
		$before = WPBun_AI_Builder_Edit_History::state( $key );
		$make();
		WPBun_AI_Builder_Edit_History::record(
			array(
				'by'      => 'you',
				'kind'    => 'popups',
				'summary' => $change,
				'changes' => array( $change ),
				'things'  => array(
					$key => array(
						'before' => $before,
						'after'  => WPBun_AI_Builder_Edit_History::state( $key ),
					),
				),
			)
		);
	}

	/**
	 * A free name: the one given, else with -2, -3...
	 *
	 * @param string $want The name wanted.
	 */
	private static function free_name( string $want ): string {
		$want = substr( (string) preg_replace( '/[^a-z0-9-]+/', '-', strtolower( $want ) ), 0, 34 );
		$want = '' === trim( $want, '-' ) ? 'popup' : trim( $want, '-' );
		$name = $want;
		for ( $i = 2; null !== WPBun_AI_Builder_Popup_Store::find( $name, true ) && $i < 100; $i++ ) {
			$name = $want . '-' . $i;
		}

		return $name;
	}

	/**
	 * Stop unless the request is the owner's: the right, the nonce, and for a popup that it is one.
	 *
	 * @param string $action The action.
	 * @return WP_Post|null The popup the action is about (null for add).
	 */
	private static function allowed( string $action ) {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Only someone who may change the design of this site can change its popups.', 'wpbun-ai-builder' ), '', array( 'response' => 403 ) );
		}
		$id = isset( $_POST['popup'] ) ? absint( wp_unslash( $_POST['popup'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked next.
		check_admin_referer( $action . ( $id > 0 ? '-' . $id : '' ) );
		if ( 'wpbun_popup_add' === $action ) {
			return null;
		}
		$post = get_post( $id );
		if ( ! $post instanceof WP_Post || WPBun_AI_Builder_Options::POSTS_POPUP !== $post->post_type ) {
			self::back( 'failed', 0, __( 'That popup is not there any more. The list below is up to date.', 'wpbun-ai-builder' ) );
		}

		return $post;
	}

	/**
	 * Back to the screen, with what happened.
	 *
	 * @param string $done   on, off, copied, trashed or failed.
	 * @param int    $id     The popup.
	 * @param string $reason Why it failed.
	 */
	private static function back( string $done, int $id, string $reason = '' ): void {
		$args = array(
			'done'  => $done,
			'popup' => $id,
		);
		if ( '' !== $reason ) {
			set_transient( 'wpbun_popups_failed_' . get_current_user_id(), $reason, 60 );
		}
		wp_safe_redirect( add_query_arg( $args, WPBun_AI_Builder_Popups_Screen::url() ) );
		exit;
	}
}
