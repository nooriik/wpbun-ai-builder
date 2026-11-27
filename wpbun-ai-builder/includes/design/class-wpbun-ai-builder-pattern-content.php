<?php
/**
 * What a pattern file reads: the content of its section and the site's facts, by dotted path, and the buttons made
 * from them. One of the classes WPBun_AI_Builder_Pattern hands on to.
 *
 * Uses esc_html from WordPress (stubbed in WPBun's tests).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The content and the site's facts of a pattern.
 */
final class WPBun_AI_Builder_Pattern_Content {

	/**
	 * The content of this section.
	 *
	 * @var array
	 */
	private $content;

	/**
	 * The site's facts (phone, email, address...).
	 *
	 * @var array
	 */
	private $site;

	/**
	 * Set up for one section.
	 *
	 * @param array $content The section's content.
	 * @param array $site    The site's facts.
	 */
	public function __construct( array $content, array $site ) {
		$this->content = $content;
		$this->site    = $site;
	}

	/**
	 * A value of the content by dotted path.
	 *
	 * @param string $path     For example `badge.label`.
	 * @param mixed  $fallback Returned when there is no such value.
	 * @return mixed
	 */
	public function get( string $path, $fallback = null ) {
		$value = WPBun_AI_Builder_Content::get( $this->content, $path );

		return null === $value ? $fallback : $value;
	}

	/**
	 * A text of the content ('' when missing or not text).
	 *
	 * @param string $path Dotted path.
	 */
	public function str( string $path ): string {
		$value = $this->get( $path );

		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	/**
	 * A list of the content; only its array items.
	 *
	 * @param string $path Dotted path.
	 * @return array[]
	 */
	public function items( string $path ): array {
		$value = $this->get( $path );

		return is_array( $value ) ? array_values( array_filter( $value, 'is_array' ) ) : array();
	}

	/**
	 * A list of texts of the content.
	 *
	 * @param string $path Dotted path.
	 * @return string[]
	 */
	public function strings( string $path ): array {
		$value = $this->get( $path );
		$out   = array();
		foreach ( is_array( $value ) ? $value : array() as $item ) {
			if ( is_scalar( $item ) && '' !== trim( (string) $item ) ) {
				$out[] = trim( (string) $item );
			}
		}

		return $out;
	}

	/**
	 * A fact of the site by dotted path ('' when missing).
	 *
	 * @param string $path For example `phone`.
	 * @return mixed
	 */
	public function site( string $path ) {
		$value = WPBun_AI_Builder_Content::get( $this->site, $path );

		return null === $value ? '' : $value;
	}

	/**
	 * A text, escaped for HTML.
	 *
	 * @param mixed $text The text.
	 */
	public function esc( $text ): string {
		return esc_html( is_scalar( $text ) ? (string) $text : '' );
	}

	/**
	 * A link to the site's phone number, or ''.
	 */
	public function tel(): string {
		$digits = preg_replace( '/[^0-9+]/', '', (string) $this->site( 'phone' ) );

		return '' === $digits ? '' : 'tel:' . $digits;
	}

	/**
	 * A button from a content value {label, href}.
	 *
	 * @param string $path  Where the button is in the content, for example `primary`.
	 * @param string $class Class names of the button.
	 * @return array A button for buttons().
	 */
	public function cta( string $path, string $class = '' ): array {
		return array( $this->str( $path . '.label' ), $this->str( $path . '.href' ), $class, $path . '.label' );
	}

	/**
	 * The "call us" button, or an empty button when the site has no phone number.
	 *
	 * @return array A button for buttons().
	 */
	public function phone_button(): array {
		return array( (string) $this->site( 'phone' ), $this->tel(), 'wpbun-phone', '' );
	}
}
