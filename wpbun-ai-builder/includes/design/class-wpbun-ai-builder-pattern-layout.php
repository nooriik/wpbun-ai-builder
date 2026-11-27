<?php
/**
 * The containers a pattern file writes: the section around a pattern, a group, columns, the `<main>` of a template,
 * and blocks put one after the other. One of the classes WPBun_AI_Builder_Pattern hands on to.
 *
 * Uses esc_attr from WordPress (stubbed in WPBun's tests).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Layout blocks of a pattern.
 */
final class WPBun_AI_Builder_Pattern_Layout {

	/**
	 * The key of the section, for example `home.hero`, or ''.
	 *
	 * @var string
	 */
	private $key;

	/**
	 * The anchor of the section, or ''.
	 *
	 * @var string
	 */
	private $anchor;

	/**
	 * Set up for one section.
	 *
	 * @param string $key    The section key, or ''.
	 * @param string $anchor The section anchor, or ''.
	 */
	public function __construct( string $key = '', string $anchor = '' ) {
		$this->key    = $key;
		$this->anchor = $anchor;
	}

	/**
	 * A full-width section: the outermost block of a pattern.
	 *
	 * @param string   $class    Class names.
	 * @param string   $name     The name shown in the editor's list view.
	 * @param string[] $children The markup of the blocks inside.
	 */
	public function section( string $class, string $name, array $children ): string {
		$attrs = array(
			'tagName'  => 'section',
			'metadata' => array( 'name' => $name ),
			'align'    => 'full',
		);
		if ( '' !== $this->key ) {
			$attrs['metadata']['wpbun'] = $this->key;
		}
		$attrs['className'] = trim( 'wpbun-section ' . $class );
		$attrs['layout']    = array( 'type' => 'default' );
		// The anchor goes in both places. A newer editor (seen in WordPress 7.1) keeps it in the block's attributes
		// and writes the id from there; older ones read it back from the id. With only the id, the newer editor
		// finds the section's markup different from what it would save.
		if ( '' !== $this->anchor ) {
			$attrs['anchor'] = $this->anchor;
		}

		$id = '' === $this->anchor ? '' : ' id="' . esc_attr( $this->anchor ) . '"';

		return WPBun_AI_Builder_Blocks::open( 'group', $attrs ) . "\n"
			. '<section' . $id . ' class="wp-block-group alignfull ' . esc_attr( $attrs['className'] ) . '">' . self::join( $children ) . '</section>' . "\n"
			. WPBun_AI_Builder_Blocks::close( 'group' );
	}

	/**
	 * A group.
	 *
	 * @param string   $class    Class names.
	 * @param string[] $children The markup of the blocks inside.
	 * @param string   $anchor   An id a link can point at (`service-area` for `/#service-area`), or ''. Written in
	 *                           the block's attributes and in the markup, as section() does.
	 */
	public function group( string $class, array $children, string $anchor = '' ): string {
		$attrs = array();
		if ( '' !== $class ) {
			$attrs['className'] = $class;
		}
		$attrs['layout'] = array( 'type' => 'default' );
		if ( '' !== $anchor ) {
			$attrs['anchor'] = $anchor;
		}
		$id = '' === $anchor ? '' : ' id="' . esc_attr( $anchor ) . '"';

		return WPBun_AI_Builder_Blocks::open( 'group', $attrs ) . "\n"
			. '<div' . $id . ' class="' . esc_attr( trim( 'wp-block-group ' . $class ) ) . '">' . self::join( $children ) . '</div>' . "\n"
			. WPBun_AI_Builder_Blocks::close( 'group' );
	}

	/**
	 * Columns: one list of block markup per column.
	 *
	 * @param string     $class   Class names of the row.
	 * @param string[][] $columns The blocks of each column.
	 */
	public function columns( string $class, array $columns ): string {
		$inner = array();
		foreach ( $columns as $children ) {
			$inner[] = WPBun_AI_Builder_Blocks::open( 'column' ) . "\n"
				. '<div class="wp-block-column">' . self::join( $children ) . '</div>' . "\n"
				. WPBun_AI_Builder_Blocks::close( 'column' );
		}

		return WPBun_AI_Builder_Blocks::open( 'columns', '' === $class ? array() : array( 'className' => $class ) ) . "\n"
			. '<div class="' . esc_attr( trim( 'wp-block-columns ' . $class ) ) . '">' . self::join( $inner ) . '</div>' . "\n"
			. WPBun_AI_Builder_Blocks::close( 'columns' );
	}

	/**
	 * The main part of a template: a group written as `<main>`.
	 *
	 * @param string   $class    Class names.
	 * @param string[] $children The markup of the blocks inside.
	 */
	public function main( string $class, array $children ): string {
		$attrs = array( 'tagName' => 'main' );
		if ( '' !== trim( $class ) ) {
			$attrs['className'] = trim( $class );
		}
		$attrs['layout'] = array( 'type' => 'default' );

		return WPBun_AI_Builder_Blocks::open( 'group', $attrs ) . "\n"
			. '<main class="' . esc_attr( trim( 'wp-block-group ' . $class ) ) . '">' . self::join( $children ) . '</main>' . "\n"
			. WPBun_AI_Builder_Blocks::close( 'group' );
	}

	/**
	 * Blocks one after the other, empty ones left out.
	 *
	 * @param string[] $children Block markup.
	 */
	public static function join( array $children ): string {
		return implode( "\n\n", array_values( array_filter( $children, 'strlen' ) ) );
	}
}
