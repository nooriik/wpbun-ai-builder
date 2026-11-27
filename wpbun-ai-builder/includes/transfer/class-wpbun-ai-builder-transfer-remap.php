<?php
/**
 * Every id and address of the old site turned into the new site's: the pictures (the `wp-image-N` class, `"id":N`
 * of an image, cover, video, `"mediaId"` of a media and text block, the ids of a gallery, their addresses), the
 * pages a menu link or a menu block points at (`"id"`, `"ref"`), synced patterns, the theme a template part names,
 * and in the end the old domain and uploads address, in plain and in JSON-escaped form.
 *
 * The maps are kept in the import's state: `media` and `posts` and `terms` (old id => new id), `files` (old path
 * under uploads without extension => new one, for a picture whose name had to change), `home` and `uploads` (old
 * address => new).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Id and address maps.
 */
final class WPBun_AI_Builder_Transfer_Remap {

	/**
	 * Attributes that hold a picture's id, by block.
	 */
	const MEDIA_ATTRS = array(
		'core/image'      => array( 'id' ),
		'core/cover'      => array( 'id' ),
		'core/video'      => array( 'id' ),
		'core/audio'      => array( 'id' ),
		'core/file'       => array( 'id' ),
		'core/media-text' => array( 'mediaId' ),
		'core/gallery'    => array( 'ids' ),
	);

	/**
	 * Attributes that hold a post's id, by block.
	 */
	const POST_ATTRS = array(
		'core/navigation'         => array( 'ref' ),
		'core/block'              => array( 'ref' ),
		'core/navigation-link'    => array( 'id' ),
		'core/navigation-submenu' => array( 'id' ),
		'core/page-list'          => array( 'parentPageID' ),
	);

	/**
	 * The maps.
	 *
	 * @var array
	 */
	private $maps;

	/**
	 * Keep the maps.
	 *
	 * @param array $maps `media`, `posts`, `terms`, `files` (old address without size and extension => new),
	 *                    `exact` (a picture's old main file => its new one), `home`, `uploads`, and `nav` (the new id of the menu a
	 *                    menu block without one showed on the old site).
	 */
	public function __construct( array $maps ) {
		$this->maps = $maps + array(
			'media'   => array(),
			'posts'   => array(),
			'terms'   => array(),
			'files'   => array(),
			'home'    => array(),
			'uploads' => array(),
		);
	}

	/**
	 * A new id, or 0 when the old one is not known.
	 *
	 * @param string $kind `media`, `posts` or `terms`.
	 * @param mixed  $id   The old id.
	 */
	public function id( string $kind, $id ): int {
		$id = is_numeric( $id ) ? (int) $id : 0;

		return $id > 0 ? (int) ( $this->maps[ $kind ][ $id ] ?? $this->maps[ $kind ][ (string) $id ] ?? 0 ) : 0;
	}

	/**
	 * Block markup with every id and address of the new site.
	 *
	 * @param string $markup The old markup.
	 */
	public function markup( string $markup ): string {
		$markup = (string) preg_replace_callback(
			'#<!--\s+wp:([a-z][a-z0-9-]*/)?([a-z][a-z0-9-]*)(?:\s+(\{.*?\}))?\s+(/?)-->#s',
			function ( array $m ): string {
				$name  = ( '' === $m[1] ? 'core/' : $m[1] ) . $m[2];
				$attrs = '' === $m[3] ? array() : json_decode( $m[3], true );
				if ( ! is_array( $attrs ) ) {
					return $m[0];
				}
				$new = $this->attrs( $name, $attrs );

				return $new === $attrs ? $m[0] : '<!-- wp:' . $m[1] . $m[2] . ' ' . serialize_block_attributes( $new ) . ' ' . $m[4] . '-->';
			},
			$markup
		);
		$markup = (string) preg_replace_callback(
			'#\b(wp-image-|data-id=")(\d+)#',
			function ( array $m ): string {
				$new = $this->id( 'media', $m[2] );

				return $m[1] . ( $new > 0 ? $new : $m[2] );
			},
			$markup
		);

		return $this->text( $markup );
	}

	/**
	 * A block's attributes with the new ids.
	 *
	 * @param string $name  The block.
	 * @param array  $attrs Its attributes.
	 * @return array
	 */
	private function attrs( string $name, array $attrs ): array {
		foreach ( self::MEDIA_ATTRS[ $name ] ?? array() as $key ) {
			if ( is_array( $attrs[ $key ] ?? null ) ) {
				$attrs[ $key ] = array_values( array_filter( array_map( fn ( $id ): int => $this->id( 'media', $id ), $attrs[ $key ] ) ) );
			} elseif ( isset( $attrs[ $key ] ) && $this->id( 'media', $attrs[ $key ] ) > 0 ) {
				$attrs[ $key ] = $this->id( 'media', $attrs[ $key ] );
			}
		}
		foreach ( self::POST_ATTRS[ $name ] ?? array() as $key ) {
			if ( isset( $attrs[ $key ] ) && $this->id( 'posts', $attrs[ $key ] ) > 0 ) {
				$attrs[ $key ] = $this->id( 'posts', $attrs[ $key ] );
			}
		}
		// A menu block that names no menu shows the newest menu of the site, which on this site may be another
		// one: it names the menu it showed on the old site.
		if ( 'core/navigation' === $name && ! isset( $attrs['ref'] ) && (int) ( $this->maps['nav'] ?? 0 ) > 0 ) {
			$attrs['ref'] = (int) $this->maps['nav'];
		}
		if ( 'core/template-part' === $name && isset( $attrs['theme'] ) && function_exists( 'get_stylesheet' ) ) {
			$attrs['theme'] = get_stylesheet();
		}

		return $attrs;
	}

	/**
	 * Text with the new site's addresses: a picture whose file name changed first, then the uploads address, then
	 * the domain; each in plain and in JSON-escaped form.
	 *
	 * @param string $text The text.
	 */
	public function text( string $text ): string {
		// The main file of a picture by its whole name first: the old site may have kept a "-scaled" copy the new
		// one does not make (or the other way round).
		$exact = array();
		foreach ( (array) ( $this->maps['exact'] ?? array() ) as $old => $new ) {
			foreach ( $this->pairs( (string) $old, (string) $new ) as $pair ) {
				$exact[ $pair[0] ] = $pair[1];
			}
		}
		$text = array() === $exact ? $text : strtr( $text, $exact );
		foreach ( $this->maps['files'] as $old => $new ) {
			foreach ( $this->pairs( (string) $old, (string) $new ) as $pair ) {
				$text = (string) preg_replace( '#' . preg_quote( $pair[0], '#' ) . '(?=(-\d+x\d+|-scaled|-rotated|-e\d+)*\.[A-Za-z0-9]{2,5})#', str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), $pair[1] ), $text );
			}
		}
		// One pass, longest first: the new address may begin with the old one (a site moved into a subfolder).
		$swap = array();
		foreach ( array( 'uploads', 'home' ) as $kind ) {
			foreach ( $this->maps[ $kind ] as $old => $new ) {
				foreach ( $this->pairs( (string) $old, (string) $new ) as $pair ) {
					if ( '' !== $pair[0] && $pair[0] !== $pair[1] ) {
						$swap[ $pair[0] ] = $pair[1];
					}
				}
			}
		}

		return array() === $swap ? $text : strtr( $text, $swap );
	}

	/**
	 * An old and new address, as written plainly and as JSON writes it (slashes escaped).
	 *
	 * @param string $old The old.
	 * @param string $new The new.
	 * @return array[]
	 */
	private function pairs( string $old, string $new ): array {
		return array(
			array( $old, $new ),
			array( str_replace( '/', '\\/', $old ), str_replace( '/', '\\/', $new ) ),
		);
	}

	/**
	 * Any value with the new site's addresses in each piece of text (an option, a meta field).
	 *
	 * @param mixed $value The value.
	 * @return mixed
	 */
	public function value( $value ) {
		if ( is_string( $value ) ) {
			return $this->text( $value );
		}
		if ( is_array( $value ) ) {
			foreach ( $value as $key => $item ) {
				$value[ $key ] = $this->value( $item );
			}
		}

		return $value;
	}
}
