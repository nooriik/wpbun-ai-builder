<?php
/**
 * What was typed over a text in the preview of "Edit with AI", made safe to store in place of the old words.
 *
 * The typed HTML is read tag by tag. Text is escaped. A tag the stored words already have (same name, same
 * attributes) is set aside and written back exactly as it is stored; a tag of the block's short list of formatting
 * (WPBun_AI_Builder_Edit_Inline::FORMATS) is written from scratch; every other tag is dropped and its words kept.
 * What is new then goes through wp_kses, and the tags set aside are put back.
 *
 * One object is one cleaning: it holds the output so far and the tags that are open, and is thrown away after.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The sanitizer of the inline edits.
 */
final class WPBun_AI_Builder_Inline_Sanitizer {

	/**
	 * The block's name: which formatting may be added.
	 *
	 * @var string
	 */
	private $block;

	/**
	 * Whether the block takes line breaks.
	 *
	 * @var bool
	 */
	private $breaks;

	/**
	 * The tags the stored words have: signature => the tag as it is written back.
	 *
	 * @var string[]
	 */
	private $known;

	/**
	 * Whether the stored words hold a non-breaking space: only then is one kept.
	 *
	 * @var bool
	 */
	private $keep_nbsp;

	/**
	 * What stands in the output for a tag set aside, up to its number.
	 *
	 * @var string
	 */
	private $mark;

	/**
	 * The stored tags set aside while the rest goes through wp_kses, so that it checks only what is new.
	 *
	 * @var string[]
	 */
	private $aside = array();

	/**
	 * The output so far.
	 *
	 * @var string
	 */
	private $out = '';

	/**
	 * Every tag that is open: array( the name the browser used, what closes it in the output or '' ).
	 *
	 * @var array[]
	 */
	private $stack = array();

	/**
	 * Start one cleaning.
	 *
	 * @param string $old    The stored words of the block.
	 * @param bool   $breaks Whether the block takes line breaks.
	 * @param string $block  The block's name.
	 */
	private function __construct( string $old, bool $breaks, string $block ) {
		$this->block     = $block;
		$this->breaks    = $breaks;
		$this->known     = self::known( $old );
		$this->keep_nbsp = false !== strpos( $old, '&nbsp;' ) || false !== strpos( $old, "\xC2\xA0" );
		$this->mark      = '[[wpbun-' . bin2hex( random_bytes( 8 ) ) . '-';
	}

	/**
	 * The attributes of an opening tag, names in lower case, values read back from their entities.
	 *
	 * @param string $tag An opening tag.
	 * @return array|null `name`, `attrs`; null when this is not an opening tag.
	 */
	public static function tag( string $tag ) {
		if ( 1 !== preg_match( '/^<([a-zA-Z][a-zA-Z0-9]*)\b(.*?)\/?>$/s', $tag, $m ) ) {
			return null;
		}
		$attrs = array();
		preg_match_all( '/([a-zA-Z_:][-a-zA-Z0-9_:.]*)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+)))?/', $m[2], $found, PREG_SET_ORDER );
		foreach ( $found as $attr ) {
			$value                           = $attr[2] ?? '';
			$value                           = '' !== $value ? $value : ( $attr[3] ?? '' );
			$value                           = '' !== $value ? $value : ( $attr[4] ?? '' );
			$attrs[ strtolower( $attr[1] ) ] = html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}

		return array(
			'name'  => strtolower( $m[1] ),
			'attrs' => $attrs,
		);
	}

	/**
	 * What tells two tags apart: the name and every attribute with its value, whatever their order and quoting.
	 *
	 * @param string $tag An opening tag.
	 */
	public static function signature( string $tag ): string {
		$read = self::tag( $tag );
		if ( null === $read ) {
			return '';
		}
		ksort( $read['attrs'] );

		return $read['name'] . ' ' . (string) json_encode( $read['attrs'] );
	}

	/**
	 * The allow-list of one kind of block, in the shape wp_kses takes.
	 *
	 * @param string $block A block name.
	 * @param bool   $breaks Whether the block takes line breaks.
	 * @return array
	 */
	public static function allowed( string $block, bool $breaks = false ): array {
		$allowed = $breaks ? array( 'br' => array() ) : array();
		foreach ( WPBun_AI_Builder_Edit_Inline::FORMATS[ $block ] ?? array() as $name ) {
			$allowed[ $name ] = 'a' === $name ? array_fill_keys( WPBun_AI_Builder_Edit_Inline::LINK_ATTRS, true ) : array();
		}

		return $allowed;
	}

	/**
	 * The tags the stored text has. They are written back as stored; for a user WordPress does not trust with raw
	 * HTML, as wp_kses leaves them (a tag it removes is not kept at all).
	 *
	 * @param string $old The stored words of the block.
	 * @return string[] signature => the tag as it is written back.
	 */
	private static function known( string $old ): array {
		$kses    = function_exists( 'wp_kses' );
		$trusted = ! function_exists( 'current_user_can' ) || current_user_can( 'unfiltered_html' );
		$known   = array();
		preg_match_all( '/<[a-zA-Z][a-zA-Z0-9]*\b[^>]*>/', $old, $tags );
		foreach ( $tags[0] as $tag ) {
			$as = $tag;
			if ( $kses && ! $trusted ) {
				$as = trim( (string) wp_kses( $tag, wp_kses_allowed_html( 'post' ) ) );
				if ( 1 !== preg_match( '/^<[a-zA-Z][^<>]*>$/', $as ) ) {
					continue;
				}
			}
			$known[ self::signature( $tag ) ] = $as;
		}

		return $known;
	}

	/**
	 * What was typed, made safe to store in place of the old words.
	 *
	 * @param string $old    The stored words of the block.
	 * @param string $html   What the browser sent.
	 * @param bool   $breaks Whether the block takes line breaks.
	 * @param string $block  The block's name: which formatting may be added (FORMATS).
	 * @return string
	 */
	public static function clean( string $old, string $html, bool $breaks = false, string $block = 'core/paragraph' ): string {
		$html = (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $html );
		$html = (string) preg_replace( '/<!--.*?-->/s', '', $html );
		$run  = new self( $old, $breaks, $block );
		foreach ( (array) preg_split( '/(<[^>]*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY ) as $piece ) {
			$run->take( (string) $piece );
		}

		return $run->finish();
	}

	/**
	 * Read one piece of what was typed: some text, a closing tag or an opening tag.
	 *
	 * @param string $piece The piece.
	 */
	private function take( string $piece ): void {
		if ( '<' !== $piece[0] ) {
			$this->text( $piece );

			return;
		}
		if ( 1 === preg_match( '/^<\/([a-zA-Z][a-zA-Z0-9]*)\s*>$/', $piece, $m ) ) {
			$this->close( strtolower( $m[1] ) );

			return;
		}
		$read = self::tag( $piece );
		if ( null !== $read ) {
			$this->open( $piece, $read );
		}
	}

	/**
	 * Text: escaped, on one line, with a non-breaking space only where the stored words had one.
	 *
	 * @param string $piece The text, as the browser sent it.
	 */
	private function text( string $piece ): void {
		$text = html_entity_decode( $piece, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		if ( ! $this->keep_nbsp ) {
			$text = str_replace( "\xC2\xA0", ' ', $text );
		}
		$text       = htmlspecialchars( (string) preg_replace( '/\s*[\r\n]+\s*/', ' ', $text ), ENT_NOQUOTES, 'UTF-8' );
		$this->out .= $this->keep_nbsp ? str_replace( "\xC2\xA0", '&nbsp;', $text ) : $text;
	}

	/**
	 * A closing tag: everything opened since its opening tag is closed with it. One that closes nothing is dropped.
	 *
	 * @param string $name The tag's name, in lower case.
	 */
	private function close( string $name ): void {
		if ( ! in_array( $name, array_column( $this->stack, 0 ), true ) ) {
			return;
		}
		do {
			$top        = array_pop( $this->stack );
			$this->out .= $top[1];
		} while ( $top[0] !== $name );
	}

	/**
	 * An opening tag: a line break, a tag the stored words have, one of the block's formatting, or one to drop.
	 *
	 * @param string $piece The tag.
	 * @param array  $read  Its `name` and `attrs` (tag()).
	 */
	private function open( string $piece, array $read ): void {
		$name = $read['name'];
		if ( 'br' === $name ) {
			$this->out .= $this->breaks ? '<br>' : ' ';

			return;
		}
		$void      = in_array( $name, WPBun_AI_Builder_Edit_Inline::VOID, true );
		$signature = self::signature( $piece );
		if ( isset( $this->known[ $signature ] ) ) {
			$this->aside[] = $this->known[ $signature ];
			$this->out    .= $this->mark . ( count( $this->aside ) - 1 ) . ']]';
			if ( ! $void && '/>' !== substr( $this->known[ $signature ], -2 ) ) {
				$this->aside[] = '</' . $name . '>';
				$this->stack[] = array( $name, $this->mark . ( count( $this->aside ) - 1 ) . ']]' );
			}

			return;
		}
		// Not a tag this text had. One of the list is written from scratch; anything else goes, its words stay.
		$as    = WPBun_AI_Builder_Edit_Inline::SAME_AS[ $name ] ?? $name;
		$start = null;
		if ( in_array( $as, WPBun_AI_Builder_Edit_Inline::FORMATS[ $this->block ] ?? array(), true ) && ! $this->is_open( $as ) ) {
			$start = 'a' === $as ? WPBun_AI_Builder_Inline_Links::link( $read['attrs'] ) : '<' . $as . '>';
		}
		if ( null !== $start ) {
			$this->out .= $start;
		}
		if ( ! $void ) {
			$this->stack[] = array( $name, null === $start ? '' : '</' . $as . '>' );
		}
	}

	/**
	 * Whether a formatting tag is open in the output.
	 *
	 * @param string $name `strong`, `em` or `a`.
	 */
	private function is_open( string $name ): bool {
		foreach ( $this->stack as $entry ) {
			if ( '</' . $name . '>' === $entry[1] ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Close what is still open, run what is new through wp_kses, tidy it, and put the stored tags back.
	 */
	private function finish(): string {
		$out = $this->out;
		while ( array() !== $this->stack ) {
			$out .= array_pop( $this->stack )[1];
		}
		if ( function_exists( 'wp_kses' ) ) {
			$out = (string) wp_kses( $out, self::allowed( $this->block, $this->breaks ), WPBun_AI_Builder_Edit_Inline::PROTOCOLS );
		}
		// Formatting around nothing goes; two pieces of the same formatting that touch are one.
		do {
			$before = $out;
			$out    = (string) preg_replace( '/<(strong|em)>((?:\s|<br>)*)<\/\1>/', '$2', $out );
			$out    = (string) preg_replace( '/<a\s[^>]*>((?:\s|<br>)*)<\/a>/', '$1', $out );
			$out    = (string) preg_replace( '/<\/(strong|em)><\1>/', '', $out );
		} while ( $before !== $out );
		// A browser leaves a line break at the end of an emptied line, and double spaces where words were cut.
		$out = (string) preg_replace( '/(?:\s|<br>)+$/', '', (string) preg_replace( '/^(?:\s|<br>)+/', '', $out ) );
		$out = (string) preg_replace( '/[ \t]{2,}/', ' ', $out );

		foreach ( $this->aside as $i => $tag ) {
			$out = str_replace( $this->mark . $i . ']]', $tag, $out );
		}

		return $out;
	}
}
