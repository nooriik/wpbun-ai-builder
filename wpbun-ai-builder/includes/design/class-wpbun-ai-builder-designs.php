<?php
/**
 * The designs this site can build with: those of every source (WPBun_AI_Builder_Design_Sources): the ones the plugin
 * ships in its own folder (designs/<slug>/), and those another source adds through the filter
 * `wpbun_ai_builder_design_sources`, such as the designs downloaded from WPBun's template repository
 * (wp-content/uploads/wpbun-designs/<slug>/<version>/, docs/wordpress-builder/template-repository.md).
 *
 * A pattern file is run by the plugin itself only when it is inside the plugin's own folder (include_own); a design
 * of another source is rendered by that source's own `render`.
 *
 * What a request has read is kept in WPBun_AI_Builder_Design_Memory, with the folder a test reads designs from.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Design registry and pattern renderer.
 */
final class WPBun_AI_Builder_Designs {

	/**
	 * Hand the classes of this folder to the plugin's bootstrap, which is below it and so does not name them: the
	 * patterns for the inserter and the design's stylesheet and scripts. Called when the plugin is loaded; nothing
	 * is hooked and nothing is read here.
	 */
	public static function hand(): void {
		WPBun_AI_Builder_Core_Above::hand( 'patterns', 'WPBun_AI_Builder_Pattern_Registrar' );
		WPBun_AI_Builder_Core_Above::hand( 'design_assets', 'WPBun_AI_Builder_Design_Assets' );
		WPBun_AI_Builder_Core_Above::hand( 'designs', __CLASS__ );
	}

	/**
	 * Read designs from another folder only (tests): every sub-folder with a design.json.
	 *
	 * @param string|null   $dir    The folder, or null for the designs of every source.
	 * @param string        $url    The folder's address.
	 * @param callable|null $render How a pattern file of that folder is run (a source's `render`); null lets the
	 *                              plugin run it, which it does only for a file inside its own folder.
	 */
	public static function use_dir( $dir, string $url = 'https://example.test/designs', ?callable $render = null ): void {
		$memory             = WPBun_AI_Builder_Design_Memory::now();
		$memory->dir        = $dir;
		$memory->dir_url    = rtrim( $url, '/' );
		$memory->dir_render = $render;
		$memory->designs    = null;
	}

	/**
	 * Read the designs again (after one was installed).
	 */
	public static function reset(): void {
		WPBun_AI_Builder_Design_Memory::now()->designs = null;
	}

	/**
	 * Every design by slug. A design in more than one source: the higher version; at the same version, the source
	 * named first (the plugin's own).
	 *
	 * @return WPBun_AI_Builder_Design[]
	 */
	public static function all(): array {
		$memory = WPBun_AI_Builder_Design_Memory::now();
		if ( null !== $memory->designs ) {
			return $memory->designs;
		}
		$memory->designs = array();
		$sources         = null !== $memory->dir
			? array(
				array(
					'dir'    => rtrim( (string) $memory->dir, '/\\' ),
					'url'    => $memory->dir_url,
					'pinned' => null,
					'render' => $memory->dir_render,
				),
			)
			: WPBun_AI_Builder_Design_Sources::all();
		foreach ( $sources as $source ) {
			foreach ( WPBun_AI_Builder_Design_Sources::read( $source ) as $slug => $design ) {
				$had = $memory->designs[ $slug ] ?? null;
				if ( null !== $had && version_compare( $design->version(), $had->version(), '<=' ) ) {
					continue;
				}
				$memory->designs[ $slug ]             = $design;
				$memory->renderers[ $design->dir() ] = $source['render'];
			}
		}
		ksort( $memory->designs );

		return $memory->designs;
	}

	/**
	 * The classes the designs on this site give a role (WPBun_AI_Builder_Design::role_classes), all designs
	 * together: what the SEO code looks for on a page, whichever design built it.
	 *
	 * @param string $role The role.
	 * @return string[]
	 */
	public static function role_classes( string $role ): array {
		$out = array();
		foreach ( self::all() as $design ) {
			$out = array_merge( $out, $design->role_classes( $role ) );
		}

		return array_values( array_unique( $out ) );
	}

	/**
	 * One design, or null.
	 *
	 * @param mixed $slug The slug.
	 * @return WPBun_AI_Builder_Design|null
	 */
	public static function get( $slug ) {
		$all = self::all();

		return is_string( $slug ) && isset( $all[ $slug ] ) ? $all[ $slug ] : null;
	}

	/**
	 * What the instruction check needs to know: design slug => the patterns a page may use.
	 *
	 * @return array
	 */
	public static function known(): array {
		$known = array();
		foreach ( self::all() as $slug => $design ) {
			$known[ $slug ] = array();
			foreach ( $design->patterns() as $name ) {
				if ( ! isset( $design->pattern_info( $name )['part'] ) ) {
					$known[ $slug ][] = $name;
				}
			}
		}

		return $known;
	}

	/**
	 * The markup of one pattern with its content filled in, checked.
	 *
	 * @param WPBun_AI_Builder_Design $design  The design.
	 * @param string                  $name    The pattern.
	 * @param array                   $content The section's content.
	 * @param array                   $site    The site's facts.
	 * @param callable                $photos  fn( array $photo ): array with `url` and `id`.
	 * @param string                  $key     The section key, or ''.
	 * @param string                  $anchor  The section anchor, or ''.
	 * @return array `markup` and `errors` (empty when the markup is fine).
	 */
	public static function render( WPBun_AI_Builder_Design $design, string $name, array $content, array $site, callable $photos, string $key = '', string $anchor = '' ): array {
		$file = $design->pattern_file( $name );
		if ( null === $file ) {
			return array(
				'markup' => '',
				'errors' => array( 'The design ' . $design->slug() . ' has no pattern ' . $name . '.' ),
			);
		}

		$markup = self::include_pattern( $design, $file, new WPBun_AI_Builder_Pattern( $content, $site, $photos, $key, $anchor ) );
		if ( ! is_string( $markup ) || '' === trim( $markup ) ) {
			return array(
				'markup' => '',
				'errors' => array( 'The pattern ' . $name . ' gave no markup for this content.' ),
			);
		}

		return array(
			'markup' => $markup,
			'errors' => WPBun_AI_Builder_Blocks::check( $markup )['errors'],
		);
	}

	/**
	 * The markup of one of the design's templates (templates/<name>.php) with its content filled in, checked.
	 * A template holds no picture of its own, so it needs no photo resolver.
	 *
	 * @param WPBun_AI_Builder_Design $design  The design.
	 * @param string                  $name    The template.
	 * @param array                   $content The template's content.
	 * @param array                   $site    The site's facts.
	 * @return array `markup` and `errors` (empty when the markup is fine).
	 */
	public static function render_template( WPBun_AI_Builder_Design $design, string $name, array $content, array $site ): array {
		$file = $design->template_file( $name );
		if ( null === $file ) {
			return array(
				'markup' => '',
				'errors' => array( 'The design ' . $design->slug() . ' has no template ' . $name . '.' ),
			);
		}
		$none   = static function (): array {
			return array(
				'url' => '',
				'id'  => 0,
			);
		};
		$markup = self::include_pattern( $design, $file, new WPBun_AI_Builder_Pattern( $content, $site, $none ) );
		if ( ! is_string( $markup ) || '' === trim( $markup ) ) {
			return array(
				'markup' => '',
				'errors' => array( 'The template ' . $name . ' gave no markup for this content.' ),
			);
		}

		return array(
			'markup' => $markup,
			'errors' => WPBun_AI_Builder_Blocks::check( $markup )['errors'],
		);
	}

	/**
	 * Run a pattern or template file of a design: through the `render` of the design's source, or by the plugin
	 * itself (include_own) for a design without one.
	 *
	 * @param WPBun_AI_Builder_Design  $design The design.
	 * @param string                   $file   The file, from WPBun_AI_Builder_Design::pattern_file() or template_file().
	 * @param WPBun_AI_Builder_Pattern $h      The helper.
	 * @return mixed What the file returns; '' when it may not be run.
	 */
	private static function include_pattern( WPBun_AI_Builder_Design $design, string $file, WPBun_AI_Builder_Pattern $h ) {
		$render = WPBun_AI_Builder_Design_Memory::now()->renderers[ $design->dir() ] ?? null;
		if ( is_callable( $render ) ) {
			return call_user_func( $render, $file, $h );
		}

		return self::include_own( $file, $h );
	}

	/**
	 * Run a pattern file that is part of this plugin: only a file whose real path is inside the plugin's own folder
	 * (WPBUN_AI_BUILDER_DIR). Any other file is not run and gives ''.
	 *
	 * @param string                   $file The file.
	 * @param WPBun_AI_Builder_Pattern $h    The helper.
	 * @return mixed What the file returns, or ''.
	 */
	public static function include_own( string $file, WPBun_AI_Builder_Pattern $h ) {
		$root = defined( 'WPBUN_AI_BUILDER_DIR' ) ? realpath( WPBUN_AI_BUILDER_DIR ) : false;
		$real = realpath( $file );
		if ( false === $root || false === $real || 0 !== strpos( $real, $root . DIRECTORY_SEPARATOR ) || '.php' !== substr( $real, -4 ) ) {
			return '';
		}

		return self::run_file( $real, $h );
	}

	/**
	 * Run one file. It sees `$h` and nothing else of this class.
	 *
	 * @param string                   $file The file.
	 * @param WPBun_AI_Builder_Pattern $h    The helper.
	 * @return mixed What the file returns.
	 */
	private static function run_file( string $file, WPBun_AI_Builder_Pattern $h ) {
		return include $file;
	}

	/**
	 * A photo resolver that never touches the media library: a design photo (`/images/name.jpg`) gets the address
	 * of the copy in the design's folder, an http(s) address is used as it is.
	 *
	 * @param WPBun_AI_Builder_Design $design   The design.
	 * @param string                  $base_url The address of the design's folder, without a trailing slash; the
	 *                                          design's own address (WPBun_AI_Builder_Design::url) when left out.
	 * @return callable
	 */
	public static function bundled_photos( WPBun_AI_Builder_Design $design, string $base_url = '' ): callable {
		$base_url = '' === $base_url ? $design->url() : rtrim( $base_url, '/' );

		return static function ( array $photo ) use ( $design, $base_url ): array {
			$file = self::bundled_file( $design, $photo['src'] ?? null );
			if ( null !== $file ) {
				return array(
					'url' => $base_url . '/assets/images/' . basename( $file ),
					'id'  => 0,
				);
			}
			$src = isset( $photo['src'] ) && is_string( $photo['src'] ) ? $photo['src'] : '';

			return array(
				'url' => 1 === preg_match( '#^https?://#', $src ) && '#' !== WPBun_AI_Builder_Content::safe_href( $src ) ? $src : '',
				'id'  => 0,
			);
		};
	}

	/**
	 * The file of a design photo named as `/images/name.jpg`, or null. Only a plain file name is accepted, and the
	 * file must be in the design's own assets/images folder.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param mixed                   $src    The photo's `src`.
	 * @return string|null
	 */
	public static function bundled_file( WPBun_AI_Builder_Design $design, $src ) {
		if ( ! is_string( $src ) || 1 !== preg_match( '#^/images/([a-z0-9][a-z0-9_-]*\.(?:jpe?g|png|webp))$#', $src, $m ) ) {
			return null;
		}
		$file = $design->dir() . '/assets/images/' . $m[1];

		return is_file( $file ) ? $file : null;
	}
}
