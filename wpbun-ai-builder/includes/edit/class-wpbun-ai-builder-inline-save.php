<?php
/**
 * The save of texts typed in the preview of "Edit with AI" (POST /edit/inline). All of them or none; one save is one
 * version of the history.
 *
 * The steps: read the page and the parts the edits name, each once; take every edit in turn (a text of a block, or
 * a word of the contact form kept in the block's settings); then WPBun_AI_Builder_Inline_Store checks that the
 * editor can still open what would be stored, stores it and records the version.
 *
 * One object is one save: it holds the working copies and what was changed so far, and is thrown away after.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * One save of inline edits.
 */
final class WPBun_AI_Builder_Inline_Save {

	/**
	 * The page the preview shows.
	 *
	 * @var int
	 */
	private $post_id;

	/**
	 * The pages and parts the edits name: slot => array( target, blocks, index, dirty ).
	 *
	 * @var array[]
	 */
	private $open = array();

	/**
	 * The sentences of the history, one per saved text.
	 *
	 * @var string[]
	 */
	private $changes = array();

	/**
	 * The stored words of each saved text, for the preview.
	 *
	 * @var array[]
	 */
	private $texts = array();

	/**
	 * The texts already taken: `slot ref` => true. A text may be sent once.
	 *
	 * @var bool[]
	 */
	private $seen = array();

	/**
	 * Start one save.
	 *
	 * @param int $post_id The page the preview shows.
	 */
	private function __construct( int $post_id ) {
		$this->post_id = $post_id;
	}

	/**
	 * A refusal with its HTTP status.
	 *
	 * @param string $code    The code.
	 * @param string $message The sentence.
	 * @param int    $status  The status.
	 */
	private static function refuse( string $code, string $message, int $status ): WP_Error {
		return new WP_Error( $code, $message, array( 'status' => $status ) );
	}

	/**
	 * The refusal for edits that are not what the preview's script sends.
	 */
	private static function unreadable(): WP_Error {
		return self::refuse( 'wpbun_bad_edits', __( 'These edits could not be read, so nothing was saved. Reload the preview and try again.', 'wpbun-ai-builder' ), 400 );
	}

	/**
	 * The refusal for a text that is no longer the one that was typed over.
	 */
	private static function stale(): WP_Error {
		return self::refuse( 'wpbun_stale', __( 'This page was changed somewhere else since the preview was loaded, so your edits were not saved. Reload the preview and type them again.', 'wpbun-ai-builder' ), 409 );
	}

	/**
	 * Store texts typed in the preview. All of them or none; one version of the history.
	 *
	 * @param int   $post_id The page the preview shows.
	 * @param mixed $edits   Each: `slot` (`page`, `header`, `footer`), `ref`, `html`, `was`, and for a button optionally
	 *                       `href` (where it leads).
	 * @return array|WP_Error `version`, `saved`, `changes`, `texts` (the stored words of each saved text, for the
	 *                        preview; a button's also carries `href`).
	 */
	public static function save( int $post_id, $edits ) {
		if ( ! is_array( $edits ) || array() === $edits || count( $edits ) > WPBun_AI_Builder_Edit_Inline::MAX_EDITS || array_values( $edits ) !== $edits ) {
			return self::refuse( 'wpbun_bad_edits', __( 'There was nothing to save. Change a text first.', 'wpbun-ai-builder' ), 400 );
		}
		$run     = new self( $post_id );
		$problem = $run->read( $edits );
		foreach ( $edits as $edit ) {
			$problem = null !== $problem ? $problem : $run->take( $edit );
		}
		if ( null !== $problem ) {
			return $problem;
		}
		if ( array() === $run->texts ) {
			return array(
				'version' => null,
				'saved'   => 0,
				'changes' => array(),
				'texts'   => array(),
			);
		}
		$stored = WPBun_AI_Builder_Inline_Store::store( $run->open );
		if ( is_wp_error( $stored ) ) {
			return $stored;
		}

		return WPBun_AI_Builder_Inline_Store::record( $post_id, $stored, $run->changes, $run->texts );
	}

	/**
	 * Read the pages and parts the edits name, each once, when the user may change them.
	 *
	 * @param array $edits The edits.
	 * @return WP_Error|null What stops the save.
	 */
	private function read( array $edits ) {
		foreach ( $edits as $edit ) {
			if ( ! is_array( $edit ) || ! in_array( $edit['slot'] ?? null, WPBun_AI_Builder_Edit_Inline::SLOTS, true ) || ! is_string( $edit['ref'] ?? null ) || ! is_string( $edit['html'] ?? null ) || ! is_string( $edit['was'] ?? null ) || strlen( $edit['ref'] ) > 200 || strlen( $edit['html'] ) > WPBun_AI_Builder_Edit_Inline::MAX_HTML || ( array_key_exists( 'href', $edit ) && ! is_string( $edit['href'] ) ) ) {
				return self::unreadable();
			}
			$slot = $edit['slot'];
			if ( isset( $this->open[ $slot ] ) ) {
				continue;
			}
			$target = WPBun_AI_Builder_Edit_Target::find( 'page' === $slot ? array( 'post' => $this->post_id ) : array( 'part' => $slot ) );
			if ( is_wp_error( $target ) ) {
				$target->add_data( array( 'status' => 404 ) );

				return $target;
			}
			if ( ! $target->can_edit() ) {
				return self::refuse(
					'rest_forbidden',
					'page' === $slot
						? __( 'Your WordPress account is not allowed to edit this page, so nothing was saved.', 'wpbun-ai-builder' )
						: __( 'Your WordPress account is not allowed to change the header and footer, so nothing was saved. Ask an administrator of this site.', 'wpbun-ai-builder' ),
					403
				);
			}
			$blocks              = parse_blocks( $target->content() );
			$this->open[ $slot ] = array(
				'target' => $target,
				'blocks' => $blocks,
				'index'  => WPBun_AI_Builder_Page_Outline::index( $blocks ),
				'dirty'  => false,
			);
		}

		return null;
	}

	/**
	 * Take one edit: check it and change the working copy of its page or part.
	 *
	 * @param array $edit `slot`, `ref`, `html`, `was`, and for a button optionally `href`.
	 * @return WP_Error|null What stops the save.
	 */
	private function take( array $edit ) {
		$key = $edit['slot'] . ' ' . $edit['ref'];
		if ( isset( $this->seen[ $key ] ) ) {
			return self::unreadable();
		}
		$this->seen[ $key ] = true;

		return false !== strpos( $edit['ref'], '#' ) ? $this->form_word( $edit ) : $this->text( $edit );
	}

	/**
	 * Round 8: a word of a contact form, kept in the block's settings (`<block ref>#<setting>`).
	 *
	 * @param array $edit The edit.
	 * @return WP_Error|null What stops the save.
	 */
	private function form_word( array $edit ) {
		$slot  = $edit['slot'];
		$parts = explode( '#', $edit['ref'], 2 );
		$where = $this->open[ $slot ]['index'][ $parts[0] ] ?? null;
		$block = null === $where ? null : WPBun_AI_Builder_Page_Outline::at( $this->open[ $slot ]['blocks'], $where['path'] );
		$form  = WPBun_AI_Builder_Edit_Above::contact_form();
		$done  = null === $block || ! class_exists( $form ) ? null : $form::inline_edit( $block, $parts[1], $edit['html'], $edit['was'] );
		if ( null === $done ) {
			return self::stale();
		}
		if ( is_wp_error( $done ) ) {
			return $done;
		}
		if ( null !== $done['block'] ) {
			$this->put( $slot, $where['path'], $done['block'], $done['change'] );
			$this->texts[] = array(
				'slot' => $slot,
				'ref'  => $edit['ref'],
				'html' => $done['html'],
				'was'  => WPBun_AI_Builder_Inline_Texts::was( $done['html'] ),
			);
		}

		return null;
	}

	/**
	 * The words of one block, and for a button where it leads.
	 *
	 * @param array $edit The edit.
	 * @return WP_Error|null What stops the save.
	 */
	private function text( array $edit ) {
		$slot  = $edit['slot'];
		$where = $this->open[ $slot ]['index'][ $edit['ref'] ] ?? null;
		$block = null === $where ? null : WPBun_AI_Builder_Page_Outline::at( $this->open[ $slot ]['blocks'], $where['path'] );
		$about = null === $block ? array() : WPBun_AI_Builder_Inline_Texts::about( $block, WPBun_AI_Builder_Inline_Texts::ancestors( $this->open[ $slot ]['blocks'], $where['path'] ) );
		// The ref must still name a text, and the text must still be the one that was typed over.
		if ( ! isset( $about['edit'] ) || ! hash_equals( $about['was'], $edit['was'] ) ) {
			return self::stale();
		}
		$name  = (string) $block['blockName'];
		$clean = WPBun_AI_Builder_Inline_Sanitizer::clean( $about['html'], $edit['html'], $about['breaks'], $name );
		if ( ! WPBun_AI_Builder_Inline_Texts::has_words( $clean ) ) {
			return self::refuse( 'wpbun_empty_text', __( 'A text cannot be left empty, so nothing was saved. Type something, or press Escape in that text to get the old words back.', 'wpbun-ai-builder' ), 400 );
		}
		$before = WPBun_AI_Builder_Page_Outline::describe( $block );
		$href   = self::address( $edit, $name, $before );
		if ( is_wp_error( $href ) ) {
			return $href;
		}
		if ( $clean === $about['html'] && null === $href ) {
			return null;
		}
		$changed = WPBun_AI_Builder_Page_Outline::with_html( $block, $clean );
		if ( null !== $changed && null !== $href ) {
			$changed = WPBun_AI_Builder_Inline_Links::with_href( $changed, $href );
		}
		if ( null === $changed || null === $before ) {
			return self::stale();
		}
		$after  = (array) WPBun_AI_Builder_Page_Outline::describe( $changed );
		$linked = null !== $href || WPBun_AI_Builder_Inline_Links::links( $about['html'] ) !== WPBun_AI_Builder_Inline_Links::links( $clean );
		$this->put( $slot, $where['path'], $changed, self::sentence( $before, $after, $linked ) );
		$text = array(
			'slot' => $slot,
			'ref'  => $edit['ref'],
			'html' => $clean,
			'was'  => WPBun_AI_Builder_Inline_Texts::was( $clean ),
		);
		if ( 'core/button' === $name && isset( $after['href'] ) ) {
			$text['href'] = (string) $after['href'];
		}
		$this->texts[] = $text;

		return null;
	}

	/**
	 * Where a button is to lead now: the block's own link, sent next to its label.
	 *
	 * @param array      $edit   The edit.
	 * @param string     $name   The block's name.
	 * @param array|null $before What the outline said about the block.
	 * @return string|WP_Error|null The new address; null when none was sent or it is the one the button has.
	 */
	private static function address( array $edit, string $name, $before ) {
		if ( ! array_key_exists( 'href', $edit ) ) {
			return null;
		}
		$href = 'core/button' === $name ? WPBun_AI_Builder_Inline_Links::address( $edit['href'] ) : null;
		if ( null === $href ) {
			return self::refuse(
				'wpbun_bad_address',
				'core/button' === $name
					? __( 'That address cannot be used for a button, so nothing was saved. Use one that starts with https://, /, #, mailto: or tel:.', 'wpbun-ai-builder' )
					: __( 'These edits could not be read, so nothing was saved. Reload the preview and try again.', 'wpbun-ai-builder' ),
				400
			);
		}

		return $href === (string) ( $before['href'] ?? '' ) ? null : $href;
	}

	/**
	 * Put a changed block into the working copy of its page or part, with its sentence for the history.
	 *
	 * @param string $slot   `page`, `header` or `footer`.
	 * @param int[]  $path   Where the block is.
	 * @param array  $block  The changed block.
	 * @param string $change The sentence.
	 */
	private function put( string $slot, array $path, array $block, string $change ): void {
		$this->open[ $slot ]['blocks'] = WPBun_AI_Builder_Page_Outline::put( $this->open[ $slot ]['blocks'], $path, $block );
		$this->open[ $slot ]['dirty']  = true;
		$this->changes[]               = $change;
	}

	/**
	 * The sentence of the history for one saved text.
	 *
	 * @param array $before What the outline said about the block (describe()).
	 * @param array $after  What it says now.
	 * @param bool  $linked Whether an address changed: the button's own, or a link in the text.
	 */
	private static function sentence( array $before, array $after, bool $linked ): string {
		$words = static function ( string $text ): string {
			// Bold and italic stand inside words too; only a line break parts two words.
			return trim( (string) preg_replace( '/\s+/', ' ', html_entity_decode( (string) preg_replace( '/<[^>]+>/', '', (string) preg_replace( '/<br\s*\/?>/i', ' ', $text ) ), ENT_QUOTES, 'UTF-8' ) ) );
		};
		// The sentence shows words, so formatting inside a word must not part it.
		$bare = static function ( string $text ): string {
			return (string) preg_replace( '/<\/?(?:strong|em|b|i|a|span)\b[^>]*>/i', '', $text );
		};
		$was  = $bare( (string) ( $before['text'] ?? '' ) );
		$now  = $bare( (string) ( $after['text'] ?? '' ) );
		$old  = $words( $was );
		if ( $old !== $words( $now ) ) {
			return WPBun_AI_Builder_Protocol2::text_change( (string) $before['kind'], $was, $now );
		}
		if ( $linked ) {
			// The same words twice: the sentence for a link that changed.
			return WPBun_AI_Builder_Protocol2::text_change( (string) $before['kind'], $was, $was );
		}
		$short = function_exists( 'mb_strlen' ) && mb_strlen( $old ) > 60 ? trim( mb_substr( $old, 0, 56 ) ) . '…' : $old;

		/* translators: 1: kind of text ("Heading", "Text"), 2: its words. */
		return sprintf( __( '%1$s "%2$s": bold or italic was changed', 'wpbun-ai-builder' ), ucfirst( (string) preg_replace( '/ \d$/', '', (string) $before['kind'] ) ), $short );
	}
}
