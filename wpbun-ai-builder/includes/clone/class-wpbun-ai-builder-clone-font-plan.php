<?php
/**
 * Round 11, the site clone: the fonts of a cloned page. A family of the source is kept, and its files are hosted by
 * this site, only when both hold: the family is on the list of fonts published under an open licence (the SIL Open
 * Font License or Apache 2.0, as on Google Fonts), and the page names a woff2 file for it. Any other family is
 * replaced by the closest font the design already ships (Inter, Nunito, Instrument Serif). Nothing is ever linked
 * from another host.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Which fonts a clone keeps.
 */
final class WPBun_AI_Builder_Clone_Font_Plan {

	/** Families published under an open licence that allows self-hosting. Lower case, no spaces. */
	const OPEN = array(
		'roboto', 'robotoflex', 'robotoslab', 'robotocondensed', 'robotomono', 'robotoserif', 'opensans', 'lato', 'montserrat', 'poppins', 'inter', 'intertight', 'nunito', 'nunitosans',
		'raleway', 'oswald', 'sourcesans3', 'sourcesanspro', 'sourceserif4', 'sourceserifpro', 'sourcecodepro', 'playfairdisplay', 'merriweather', 'merriweathersans', 'ptsans', 'ptserif', 'ubuntu',
		'worksans', 'rubik', 'mulish', 'muli', 'karla', 'manrope', 'dmsans', 'dmserifdisplay', 'dmseriftext', 'dmmono', 'figtree', 'outfit', 'plusjakartasans', 'spacegrotesk', 'spacemono', 'lexend',
		'lexenddeca', 'urbanist', 'sora', 'jost', 'barlow', 'barlowcondensed', 'barlowsemicondensed', 'quicksand', 'cabin', 'archivo', 'archivonarrow', 'archivoblack', 'heebo', 'hind', 'firasans',
		'firasanscondensed', 'firacode', 'firamono', 'ibmplexsans', 'ibmplexserif', 'ibmplexmono', 'notosans', 'notoserif', 'librebaskerville', 'librefranklin', 'librecaslontext', 'lora', 'bitter',
		'crimsontext', 'crimsonpro', 'cormorant', 'cormorantgaramond', 'ebgaramond', 'spectral', 'fraunces', 'bebasneue', 'anton', 'teko', 'exo2', 'titilliumweb', 'josefinsans', 'josefinslab',
		'dosis', 'asap', 'assistant', 'overpass', 'publicsans', 'redhatdisplay', 'redhattext', 'epilogue', 'syne', 'alegreya', 'alegreyasans', 'arvo', 'zillaslab', 'domine', 'cardo', 'vollkorn',
		'greatvibes', 'dancingscript', 'pacifico', 'caveat', 'satisfy', 'sacramento', 'lobster', 'kaushanscript', 'allura', 'parisienne', 'yellowtail', 'courgette', 'cookie', 'shadowsintolight',
		'indieflower', 'permanentmarker', 'amaticsc', 'abrilfatface', 'righteous', 'comfortaa', 'varelaround', 'mplusrounded1c', 'baloo2', 'fredoka', 'fredokaone', 'kanit', 'prompt', 'sarabun',
		'mukta', 'catamaran', 'signika', 'signikanegative', 'questrial', 'oxygen', 'ptsansnarrow', 'yanonekaffeesatz', 'pathwaygothicone', 'abeezee', 'alata', 'albertsans', 'bevietnampro',
		'geist', 'geistmono', 'instrumentsans', 'instrumentserif', 'onest', 'schibstedgrotesk', 'hankengrotesk', 'bricolagegrotesque', 'unbounded', 'chivo', 'newsreader', 'literata', 'gelasio',
		'jetbrainsmono', 'inconsolata', 'spacemono', 'courierprime', 'atkinsonhyperlegible', 'readexpro', 'mavenpro', 'encodesans', 'saira', 'sairacondensed', 'rajdhani', 'orbitron', 'play',
	);

	const GENERIC = array(
		'serif', 'sans-serif', 'monospace', 'cursive', 'fantasy', 'system-ui', 'ui-sans-serif', 'ui-serif', 'ui-monospace', 'ui-rounded', 'math', 'emoji', 'inherit', 'initial',
		'-apple-system', 'blinkmacsystemfont', 'segoe ui', 'helvetica neue', 'helvetica', 'arial', 'georgia', 'times new roman', 'times', 'courier new', 'menlo', 'monaco', 'consolas',
		'apple color emoji', 'segoe ui emoji', 'segoe ui symbol', 'noto color emoji', 'tahoma', 'verdana', 'trebuchet ms',
	);

	/**
	 * Family as the source names it => its faces that have a file.
	 *
	 * @var array<string, array[]>
	 */
	private $kept = array();

	/**
	 * Family of the source => what is written instead.
	 *
	 * @var array<string, string>
	 */
	public $mapped = array();

	/**
	 * Kept families that a style used.
	 *
	 * @var array<string, bool>
	 */
	public $used = array();

	/**
	 * @param array[]  $faces The faces of a cleaned snapshot (`fonts.faces`).
	 * @param callable $has   fn( string $url ): bool, whether the file at an address can be had.
	 */
	public function __construct( array $faces, callable $has ) {
		foreach ( $faces as $face ) {
			if ( ! in_array( self::name( $face['family'] ), self::OPEN, true ) ) {
				continue;
			}
			foreach ( $face['src'] as $source ) {
				$path = strtolower( (string) parse_url( $source[0], PHP_URL_PATH ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- A checked address; no WordPress here.
				if ( ( 'woff2' === $source[1] || '.woff2' === substr( $path, -6 ) ) && $has( $source[0] ) ) {
					$this->kept[ $face['family'] ][] = array(
						'family' => $face['family'],
						'weight' => '' !== $face['weight'] ? $face['weight'] : '400',
						'style'  => '' !== $face['style'] ? $face['style'] : 'normal',
						'range'  => $face['range'],
						'source' => $source[0],
						'key'    => sha1( $source[0] ),
					);
					break;
				}
			}
		}
	}

	/**
	 * A font-family value as the clone writes it.
	 *
	 * @param string $value The value at the source.
	 */
	public function family( string $value ): string {
		$out   = array();
		$names = array();
		foreach ( explode( ',', $value ) as $name ) {
			$names[] = trim( $name, " \t\"'" );
		}
		$lower = array_map( 'strtolower', $names );
		$serif = in_array( 'serif', $lower, true ) && ! in_array( 'sans-serif', $lower, true );
		foreach ( $names as $name ) {
			if ( '' === $name || 1 === preg_match( '/fallback/i', $name ) ) {
				continue;
			}
			if ( in_array( strtolower( $name ), self::GENERIC, true ) ) {
				$out[] = false !== strpos( $name, ' ' ) ? '"' . $name . '"' : $name;
			} elseif ( isset( $this->kept[ $name ] ) ) {
				$this->used[ $name ] = true;
				$out[]               = '"' . $name . '"';
			} elseif ( 1 === preg_match( '/^[\p{L}\p{N} _.-]{1,60}$/u', $name ) ) {
				if ( ! isset( $this->mapped[ $name ] ) ) {
					$this->mapped[ $name ] = self::closest( $name, $serif );
				}
				$out[] = '"' . $this->mapped[ $name ] . '"';
			}
		}
		$out = array_values( array_unique( $out ) );

		return array() === $out ? 'sans-serif' : implode( ', ', $out );
	}

	/**
	 * The font files this site hosts for the families that were used.
	 *
	 * @return array[] family, weight, style, range, source, key.
	 */
	public function faces(): array {
		$out = array();
		foreach ( array_keys( $this->used ) as $family ) {
			foreach ( array_slice( $this->kept[ $family ], 0, 8 ) as $face ) {
				$out[] = $face;
			}
		}

		return array_slice( $out, 0, 16 );
	}

	/**
	 * The font the design ships that is closest to a family it may not host.
	 *
	 * @param string $family The family.
	 * @param bool   $serif  Whether its stack ends in `serif`.
	 */
	public static function closest( string $family, bool $serif ): string {
		$name = strtolower( $family );
		if ( $serif || ( 1 === preg_match( '/serif|garamond|times|georgia|baskerville|caslon|didot|bodoni|playfair|merri|slab|roman/', $name ) && false === strpos( $name, 'sans' ) ) ) {
			return 'Instrument Serif';
		}

		return 1 === preg_match( '/round|nunito|quicksand|comfortaa|varela|fredoka|baloo|circular|gotham rounded|proxima soft/', $name ) ? 'Nunito Variable' : 'Inter Variable';
	}

	/**
	 * A family's name as the list holds it: a build tool's own name for a font ("__Roboto_Flex_a1b2c3") is the
	 * family with marks around it.
	 *
	 * @param string $family The family.
	 */
	private static function name( string $family ): string {
		$name = (string) preg_replace( '/_[0-9a-f]{6}$/i', '', trim( $family, '_ ' ) );

		return strtolower( (string) preg_replace( '/[^A-Za-z0-9]/', '', (string) preg_replace( '/\s*variable$/i', '', $name ) ) );
	}
}
