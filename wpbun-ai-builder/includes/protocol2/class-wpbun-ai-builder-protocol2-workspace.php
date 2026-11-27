<?php
/**
 * The working copies of one request of protocol 2.
 *
 * An instruction never writes a page itself. It opens the page here, changes the copy, and the request stores each
 * changed copy once, at its end (or before a step of protocol 1, whose handler reads pages from the database). So
 * several instructions on one page are one write, and a request that fails has stored nothing to take back but what
 * is listed here.
 *
 * The state is that of the request that is running: WPBun_AI_Builder_Protocol2_Request empties it with reset()
 * before the first instruction and after the answer is made.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Working copies, what was stored, and what it held before.
 */
final class WPBun_AI_Builder_Protocol2_Workspace {

	/**
	 * The working copies of this request: slot => array( target, content, snapshot, dirty, first ).
	 *
	 * @var array
	 */
	private static $work = array();

	/**
	 * What each thing this request has stored held before: slot => snapshot.
	 *
	 * @var array
	 */
	private static $snapshots = array();

	/**
	 * The state of each thing this request has stored, as the history keeps it, read just before the first write:
	 * slot => state.
	 *
	 * @var array
	 */
	private static $before = array();

	/**
	 * Forget everything: a new request starts, or one has ended.
	 */
	public static function reset(): void {
		self::$work      = array();
		self::$snapshots = array();
		self::$before    = array();
	}

	/**
	 * The working copy of what an instruction names, checked for the right to change it and for `expect`.
	 *
	 * @param array $in    The instruction.
	 * @param bool  $write True when the instruction changes it.
	 * @return string|WP_Error The slot.
	 */
	public static function open( array $in, bool $write = true ) {
		$named = array_intersect_key( $in, array_flip( array( 'page', 'post', 'part' ) ) );
		if ( 1 !== count( $named ) ) {
			return new WP_Error( 'wpbun_bad_target', 'Name exactly one of page, post or part.' );
		}
		if ( ( isset( $in['page'] ) && ! is_string( $in['page'] ) ) || ( isset( $in['post'] ) && ! is_int( $in['post'] ) ) || ( isset( $in['part'] ) && ! is_string( $in['part'] ) ) ) {
			return new WP_Error( 'wpbun_bad_target', 'page is an address, post a number, part header or footer.' );
		}
		$targets = WPBun_AI_Builder_Protocol2_Above::target();
		$outline = WPBun_AI_Builder_Protocol2_Above::outline();
		$target  = $targets::find( $named );
		if ( is_wp_error( $target ) ) {
			return $target;
		}
		$slot = $target->slot();
		if ( ! isset( self::$work[ $slot ] ) ) {
			if ( ! $target->can_edit() ) {
				return new WP_Error( 'wpbun_forbidden', __( 'Your WordPress account is not allowed to change this.', 'wpbun-ai-builder' ) );
			}
			self::$work[ $slot ] = array(
				'target'   => $target,
				'content'  => $target->content(),
				'snapshot' => $target->snapshot(),
				'dirty'    => false,
				'first'    => $outline::fingerprint( $target->content() ),
			);
		}
		// `expect` is the fingerprint of the content the caller read. It is compared with the content as the
		// request found it, so several instructions of one request can all carry the same value.
		if ( $write && isset( $in['expect'] ) && $in['expect'] !== self::$work[ $slot ]['first'] ) {
			/* translators: %s: "the page About", "the header". */
			return new WP_Error( 'wpbun_page_changed', sprintf( __( '%s was changed since it was read, so nothing was done. Read it again and try once more.', 'wpbun-ai-builder' ), ucfirst( $target->label() ) ) );
		}

		return $slot;
	}

	/**
	 * The content of a working copy as the request sees it now.
	 *
	 * @param string $slot The slot open() gave.
	 */
	public static function content( string $slot ): string {
		return self::$work[ $slot ]['content'];
	}

	/**
	 * What a working copy is a copy of.
	 *
	 * @param string $slot The slot open() gave.
	 * @return object The target (WPBun_AI_Builder_Edit_Target).
	 */
	public static function target( string $slot ) {
		return self::$work[ $slot ]['target'];
	}

	/**
	 * Keep new content in a working copy, after checking it is still well-formed block markup.
	 *
	 * @param string $slot    The slot.
	 * @param string $content The new content.
	 * @return true|WP_Error
	 */
	public static function keep( string $slot, string $content ) {
		if ( array() !== WPBun_AI_Builder_Blocks::check( $content )['errors'] ) {
			return new WP_Error( 'wpbun_bad_markup', 'The page would not open in the editor after this change, so nothing was saved.' );
		}
		if ( $content !== self::$work[ $slot ]['content'] ) {
			self::$work[ $slot ]['content'] = $content;
			self::$work[ $slot ]['dirty']   = true;
		}

		return true;
	}

	/**
	 * Change the content of a page, post or template part through its working copy, so the change is stored,
	 * undone and recorded like every other one of the request.
	 *
	 * @param array    $in     What to change: one of page, post or part (and `expect`).
	 * @param callable $change fn( string $content ): string|WP_Error, the new content.
	 * @return bool|WP_Error True when the content changed.
	 */
	public static function rewrite( array $in, callable $change ) {
		$slot = self::open( $in );
		if ( is_wp_error( $slot ) ) {
			return $slot;
		}
		$before = self::$work[ $slot ]['content'];
		$after  = $change( $before );
		if ( is_wp_error( $after ) ) {
			return $after;
		}
		$kept = self::keep( $slot, (string) $after );

		return is_wp_error( $kept ) ? $kept : $after !== $before;
	}

	/**
	 * Store every changed working copy. A request stores each page once, at its end, unless an instruction of
	 * protocol 1 runs in between: its handler reads pages from the database, so the copies are stored before it.
	 *
	 * @return true|WP_Error
	 */
	public static function flush() {
		$history = WPBun_AI_Builder_Protocol2_Above::history();
		foreach ( self::$work as $slot => $copy ) {
			if ( ! $copy['dirty'] ) {
				continue;
			}
			if ( ! isset( self::$before[ $slot ] ) ) {
				self::$before[ $slot ] = $history::state( $slot );
			}
			$saved = $copy['target']->save( $copy['content'] );
			if ( is_wp_error( $saved ) ) {
				return $saved;
			}
			if ( ! isset( self::$snapshots[ $slot ] ) ) {
				self::$snapshots[ $slot ] = $copy['snapshot'];
			}
			self::$work[ $slot ]['dirty']   = false;
			self::$work[ $slot ]['content'] = $copy['target']->content();
		}

		return true;
	}

	/**
	 * What each thing this request has stored held before it: slot => snapshot.
	 *
	 * @return array
	 */
	public static function stored(): array {
		return self::$snapshots;
	}

	/**
	 * The things this request has stored, as the answer lists them: slot, post, part and the new fingerprint.
	 *
	 * @return array[]
	 */
	public static function changed(): array {
		$outline = WPBun_AI_Builder_Protocol2_Above::outline();
		$out     = array();
		foreach ( self::$work as $slot => $copy ) {
			if ( isset( self::$snapshots[ $slot ] ) ) {
				$out[] = array(
					'slot'        => $slot,
					'post'        => $copy['target']->id(),
					'part'        => $copy['target']->part(),
					'fingerprint' => $outline::fingerprint( $copy['target']->content() ),
				);
			}
		}

		return $out;
	}

	/**
	 * The state of a stored thing as the history keeps it, read just before this request first wrote it.
	 *
	 * @param string $slot The slot.
	 * @return array|null Null when this request has not read it.
	 */
	public static function before( string $slot ) {
		return self::$before[ $slot ] ?? null;
	}
}
