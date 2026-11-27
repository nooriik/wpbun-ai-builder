<?php
/**
 * Round 11, the site clone: the scoped stylesheet of a page. Every element of the source gets a class named after
 * its own styles (`wpc-` and seven letters of their hash), so equal elements share one rule. A rule stands under
 * `.wpbun-clone`, the class every cloned section carries. The widest capture is the base; each narrower capture is
 * a `max-width` media query holding only what changed.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The classes and rules of one cloned section or part.
 */
final class WPBun_AI_Builder_Clone_Style_Book {

	/** The widest screen each narrower capture is used for: the 820 capture up to 1100, the 390 capture up to 640. */
	const BREAKS = array( 0, 1100, 640 );

	const SCOPE = '.wpbun-clone';

	/** What follows the class in a rule's selector, by kind of block. */
	const INNER = array( 'button' => ' > .wp-block-button__link' );

	/**
	 * The rules, by class: kind, views, extra.
	 *
	 * @var array<string, array>
	 */
	private $rules = array();

	/**
	 * A font-family value as it is written.
	 *
	 * @var callable|null
	 */
	private $fonts;

	/**
	 * @param callable|null $fonts fn( string $family ): string, or null to write families as they are.
	 */
	public function __construct( $fonts = null ) {
		$this->fonts = $fonts;
	}

	/**
	 * The class of an element.
	 *
	 * @param string  $kind  The kind of block.
	 * @param array[] $views The styles to write at each width.
	 * @param array[] $extra More rules: width index, what follows the class, declarations.
	 */
	public function cls( string $kind, array $views, array $extra = array() ): string {
		$extra = array_values(
			array_filter(
				$extra,
				static function ( array $rule ): bool {
					return array() !== $rule[2];
				}
			)
		);
		if ( array() === array_filter( $views ) && array() === $extra ) {
			return '';
		}
		$class = 'wpc-' . substr( sha1( (string) json_encode( array( $kind, $views, $extra ) ) ), 0, 7 );
		if ( ! isset( $this->rules[ $class ] ) ) {
			$this->rules[ $class ] = array(
				'kind'  => $kind,
				'views' => $views,
				'extra' => $extra,
			);
		}

		return $class;
	}

	/**
	 * The stylesheet: the base rules, then one media query per narrower capture.
	 */
	public function css(): string {
		$out = array();
		foreach ( $this->rules as $class => $rule ) {
			$selector = self::SCOPE . ' .' . $class . ( self::INNER[ $rule['kind'] ] ?? '' );
			foreach ( $rule['views'] as $view => $map ) {
				if ( array() !== $map ) {
					$out[ $view ][] = $selector . '{' . $this->declarations( $map ) . '}';
				}
			}
			foreach ( $rule['extra'] as $more ) {
				$out[ $more[0] ][] = self::SCOPE . ' .' . $class . $more[1] . '{' . $this->declarations( $more[2] ) . '}';
			}
		}
		$css = '';
		ksort( $out );
		foreach ( $out as $view => $rules ) {
			$body = implode( "\n", $rules );
			$css .= 0 === $view ? $body . "\n" : '@media (max-width:' . ( self::BREAKS[ $view ] ?? 640 ) . "px){\n" . $body . "\n}\n";
		}

		return $css;
	}

	/**
	 * The declarations of one rule.
	 *
	 * @param array<string, string> $map Property => value.
	 */
	private function declarations( array $map ): string {
		$out = '';
		foreach ( $map as $prop => $value ) {
			if ( 'font-family' === $prop && null !== $this->fonts ) {
				$value = call_user_func( $this->fonts, $value );
			}
			$out .= $prop . ':' . $value . ';';
		}

		return rtrim( $out, ';' );
	}

	/**
	 * The value a property has at a width, from what was written up to it; null when it was never written.
	 *
	 * @param array[] $views The styles per width.
	 * @param string  $prop  The property.
	 * @param int     $view  The width's index.
	 * @return string|null
	 */
	public static function at( array $views, string $prop, int $view ) {
		$value = null;
		for ( $v = 0; $v <= $view; $v++ ) {
			$value = $views[ $v ][ $prop ] ?? $value;
		}

		return $value;
	}

	/**
	 * Write a property at a width so that it holds from there on, unless a narrower capture sets it again.
	 *
	 * @param array[] $views The styles per width.
	 * @param string  $prop  The property.
	 * @param int     $view  The width's index.
	 * @param string  $value The value.
	 * @return array[]
	 */
	public static function put( array $views, string $prop, int $view, string $value ): array {
		if ( self::at( $views, $prop, $view ) !== $value ) {
			$views[ $view ][ $prop ] = $value;
		}

		return $views;
	}
}
