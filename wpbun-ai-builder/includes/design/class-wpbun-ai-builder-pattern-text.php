<?php
/**
 * The text blocks a pattern file writes: headings, paragraphs, a paragraph WordPress fills in, lists and a question
 * that opens to show its answer. One of the classes WPBun_AI_Builder_Pattern hands on to.
 *
 * Uses esc_html and esc_attr from WordPress (stubbed in WPBun's tests).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Text blocks of a pattern.
 */
final class WPBun_AI_Builder_Pattern_Text {

	/**
	 * The key of the section, for example `home.hero`, or ''.
	 *
	 * @var string
	 */
	private $key;

	/**
	 * Set up for one section.
	 *
	 * @param string $key The section key, or ''.
	 */
	public function __construct( string $key = '' ) {
		$this->key = $key;
	}

	/**
	 * The key of a text inside a section (`home.hero` + `title`), or '' for a section without a key.
	 *
	 * @param string $key    The section key, or ''.
	 * @param string $suffix The name of the text.
	 */
	public static function key_of( string $key, string $suffix ): string {
		return '' === $key || '' === $suffix ? '' : $key . '.' . $suffix;
	}

	/**
	 * A heading. Returns '' for an empty text.
	 *
	 * @param string $text  The words (plain text).
	 * @param int    $level 1 to 6.
	 * @param string $class Class names.
	 * @param string $name  The name of this text inside the section, for update_block_text ('' for none).
	 * @param string $href  When given, the words are a link.
	 */
	public function heading( string $text, int $level = 2, string $class = '', string $name = '', string $href = '' ): string {
		if ( '' === $text ) {
			return '';
		}
		$html = esc_html( $text );
		if ( '' !== $href ) {
			$html = '<a href="' . WPBun_AI_Builder_Pattern_Links::href( $href ) . '">' . $html . '</a>';
		}

		return $this->heading_html( $html, $level, $class, $name );
	}

	/**
	 * A heading whose words are already HTML (escaped by the caller; only em, strong, br and a).
	 *
	 * @param string $html  The words.
	 * @param int    $level 1 to 6.
	 * @param string $class Class names.
	 * @param string $name  The name of this text inside the section.
	 */
	public function heading_html( string $html, int $level = 2, string $class = '', string $name = '' ): string {
		$level = max( 1, min( 6, $level ) );
		$attrs = array();
		if ( 2 !== $level ) {
			$attrs['level'] = $level;
		}
		if ( '' !== $class ) {
			$attrs['className'] = $class;
		}
		if ( '' !== self::key_of( $this->key, $name ) ) {
			$attrs['metadata'] = array( 'wpbun' => self::key_of( $this->key, $name ) );
		}

		return WPBun_AI_Builder_Blocks::open( 'heading', $attrs ) . "\n"
			. '<h' . $level . ' class="' . esc_attr( trim( 'wp-block-heading ' . $class ) ) . '">' . $html . '</h' . $level . '>' . "\n"
			. WPBun_AI_Builder_Blocks::close( 'heading' );
	}

	/**
	 * A paragraph of plain text. Returns '' for an empty text.
	 *
	 * @param string $text  The words.
	 * @param string $class Class names.
	 * @param string $name  The name of this text inside the section.
	 */
	public function text( string $text, string $class = '', string $name = '' ): string {
		return '' === $text ? '' : $this->html( esc_html( $text ), $class, $name );
	}

	/**
	 * A paragraph whose words are already HTML (escaped by the caller; only em, strong, br and a).
	 *
	 * @param string $html  The words.
	 * @param string $class Class names.
	 * @param string $name  The name of this text inside the section.
	 */
	public function html( string $html, string $class = '', string $name = '' ): string {
		if ( '' === $html ) {
			return '';
		}
		$attrs = array();
		if ( '' !== $class ) {
			$attrs['className'] = $class;
		}
		if ( '' !== self::key_of( $this->key, $name ) ) {
			$attrs['metadata'] = array( 'wpbun' => self::key_of( $this->key, $name ) );
		}

		return WPBun_AI_Builder_Blocks::open( 'paragraph', $attrs ) . "\n"
			. '<p' . ( '' === $class ? '' : ' class="' . esc_attr( $class ) . '"' ) . '>' . $html . '</p>' . "\n"
			. WPBun_AI_Builder_Blocks::close( 'paragraph' );
	}

	/**
	 * A paragraph WordPress fills in when the page is shown (a block binding): the copyright line with the current
	 * year. The words given here are what is stored, and what shows when the plugin is switched off.
	 *
	 * @param string $text   The words stored in the page.
	 * @param string $source The binding source, for example `wpbun-ai-builder/copyright`.
	 * @param string $class  Class names.
	 */
	public function bound( string $text, string $source, string $class = '' ): string {
		if ( '' === $text || 1 !== preg_match( '/^wpbun-ai-builder\/[a-z][a-z-]{1,40}$/', $source ) ) {
			return $this->text( $text, $class );
		}
		$attrs = array();
		if ( '' !== $class ) {
			$attrs['className'] = $class;
		}
		$attrs['metadata'] = array( 'bindings' => array( 'content' => array( 'source' => $source ) ) );

		return WPBun_AI_Builder_Blocks::open( 'paragraph', $attrs ) . "\n"
			. '<p' . ( '' === $class ? '' : ' class="' . esc_attr( $class ) . '"' ) . '>' . esc_html( $text ) . '</p>' . "\n"
			. WPBun_AI_Builder_Blocks::close( 'paragraph' );
	}

	/**
	 * A list. Each item is HTML already escaped by the caller.
	 *
	 * @param string[] $items The items.
	 * @param string   $class Class names.
	 */
	public function bullets( array $items, string $class = '' ): string {
		$inner = array();
		foreach ( $items as $item ) {
			if ( '' !== $item ) {
				$inner[] = WPBun_AI_Builder_Blocks::open( 'list-item' ) . "\n" . '<li>' . $item . '</li>' . "\n" . WPBun_AI_Builder_Blocks::close( 'list-item' );
			}
		}
		if ( array() === $inner ) {
			return '';
		}

		// A list is saved with the class wp-block-list (WordPress 6.6 and later). Without it the editor takes the
		// list for one saved by an older WordPress and rewrites it the next time the page is saved.
		return WPBun_AI_Builder_Blocks::open( 'list', '' === $class ? array() : array( 'className' => $class ) ) . "\n"
			. '<ul class="' . esc_attr( trim( 'wp-block-list ' . $class ) ) . '">' . WPBun_AI_Builder_Pattern_Layout::join( $inner ) . '</ul>' . "\n"
			. WPBun_AI_Builder_Blocks::close( 'list' );
	}

	/**
	 * A question that opens to show its answer.
	 *
	 * @param string $question The question.
	 * @param string $answer   The answer.
	 */
	public function details( string $question, string $answer ): string {
		if ( '' === $question ) {
			return '';
		}

		return WPBun_AI_Builder_Blocks::open( 'details' ) . "\n"
			. '<details class="wp-block-details"><summary>' . esc_html( $question ) . '</summary>' . $this->text( $answer ) . '</details>' . "\n"
			. WPBun_AI_Builder_Blocks::close( 'details' );
	}
}
