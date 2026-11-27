<?php
/**
 * Where the designs of this site come from, how a design not on this site is added, and the list of designs to
 * choose from. The plugin knows one source itself: the designs it ships in its own folder (designs/<slug>/, Base and
 * Volt). Every other source, list and install comes through a filter, so this plugin never names the code that
 * downloads designs (WPBun AI Builder Pro adds WPBun's template repository that way).
 *
 * The filters:
 *
 *   wpbun_ai_builder_design_sources    array of sources, the bundled one first. A source is an array:
 *                                        id      a short name ('bundled', 'downloaded')
 *                                        dir     the folder: <slug>/design.json or <slug>/<version>/design.json
 *                                        url     the folder's address
 *                                        pinned  optional callable: slug => version this site uses of a design
 *                                                (that version's folder is read, not the newest)
 *                                        render  callable( string $file, WPBun_AI_Builder_Pattern $h ): the
 *                                                markup of one pattern or template file of a design of this
 *                                                source; null only for the bundled source. The plugin runs a
 *                                                pattern file itself only when it is inside the plugin's own
 *                                                folder (WPBun_AI_Builder_Designs::include_own).
 *   wpbun_ai_builder_design_catalogue  ( array $list, array $ask ): the designs that can be added. $ask: `page`
 *                                      (0 asks only where they come from: no request), `kind`, `q`, `fresh`.
 *                                      $list: `state` (none, ok, failed, off), `templates` (cards), `meta`,
 *                                      `endpoint` (where they come from, '' for none). Without the filter: none.
 *   wpbun_ai_builder_design_install    ( array|null $done, string $slug, string $version ): add a design that is
 *                                      not on this site. Without an answer: a design the plugin ships is there
 *                                      already, any other one needs WPBun AI Builder Pro.
 *
 * When two sources have the same design, the higher version is used; at the same version the one the plugin ships.
 * So with Pro, a newer version downloaded from WPBun wins over the copy in the plugin, and an older one does not.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Design sources, the list of designs to add and the install of one.
 */
final class WPBun_AI_Builder_Design_Sources {

	const SOURCES   = 'wpbun_ai_builder_design_sources';
	const CATALOGUE = 'wpbun_ai_builder_design_catalogue';
	const INSTALL   = 'wpbun_ai_builder_design_install';

	/**
	 * The designs the plugin ships in its own folder.
	 */
	public static function bundled(): array {
		$dir = defined( 'WPBUN_AI_BUILDER_DIR' ) ? WPBUN_AI_BUILDER_DIR . '/designs' : '';

		return array(
			'id'     => 'bundled',
			'dir'    => $dir,
			'url'    => function_exists( 'plugins_url' ) && defined( 'WPBUN_AI_BUILDER_FILE' ) ? rtrim( (string) plugins_url( 'designs', WPBUN_AI_BUILDER_FILE ), '/' ) : '',
			'pinned' => null,
			'render' => null,
		);
	}

	/**
	 * Every source: the bundled one first, then those the filter adds. A source that is not usable is left out, and
	 * only the bundled one may leave the rendering to the plugin.
	 *
	 * @return array[]
	 */
	public static function all(): array {
		$sources = array( self::bundled() );
		if ( function_exists( 'apply_filters' ) ) {
			$sources = (array) apply_filters( self::SOURCES, $sources );
		}
		$out = array();
		foreach ( $sources as $source ) {
			if ( ! is_array( $source ) || ! is_string( $source['dir'] ?? null ) || '' === $source['dir'] || ! is_dir( $source['dir'] ) ) {
				continue;
			}
			$own = 'bundled' === ( $source['id'] ?? '' ) && $source['dir'] === self::bundled()['dir'];
			if ( ! $own && ! is_callable( $source['render'] ?? null ) ) {
				continue;
			}
			$out[] = array(
				'id'     => (string) ( $source['id'] ?? '' ),
				'dir'    => rtrim( $source['dir'], '/\\' ),
				'url'    => rtrim( (string) ( $source['url'] ?? '' ), '/' ),
				'pinned' => is_callable( $source['pinned'] ?? null ) ? $source['pinned'] : null,
				'render' => $own ? null : $source['render'],
			);
		}

		return $out;
	}

	/**
	 * The designs of one source, by slug: the pinned version of each where the source names one, else the newest
	 * version folder (only folders an install finished: a version name, never .tmp-).
	 *
	 * @param array $source One of all().
	 * @return WPBun_AI_Builder_Design[]
	 */
	public static function read( array $source ): array {
		$out = array();
		if ( null !== $source['pinned'] ) {
			foreach ( (array) call_user_func( $source['pinned'] ) as $slug => $version ) {
				$design = WPBun_AI_Builder_Design::load( $source['dir'] . '/' . $slug . '/' . $version, (string) $slug );
				if ( null !== $design ) {
					$design->set_url( $source['url'] . '/' . $slug . '/' . $version );
					$out[ (string) $slug ] = $design;
				}
			}
		}

		return $out + self::folders( $source['dir'], $source['url'], $out );
	}

	/**
	 * Every design folder of a folder: <slug>/design.json, or the newest <slug>/<version>/.
	 *
	 * @param string $dir  The folder.
	 * @param string $url  Its address.
	 * @param array  $skip Designs already read, by slug: their folders are left out.
	 * @return WPBun_AI_Builder_Design[]
	 */
	public static function folders( string $dir, string $url, array $skip = array() ): array {
		$out     = array();
		$folders = glob( $dir . '/*', GLOB_ONLYDIR );
		foreach ( false === $folders ? array() : $folders as $folder ) {
			$slug = basename( $folder );
			if ( isset( $skip[ $slug ] ) ) {
				continue;
			}
			$path = $slug;
			if ( ! is_file( $folder . '/design.json' ) ) {
				$versions = array();
				foreach ( glob( $folder . '/*', GLOB_ONLYDIR ) ?: array() as $sub ) {
					if ( 1 === preg_match( '/^\d+\.\d+\.\d+(-[0-9A-Za-z.-]+)?$/', basename( $sub ) ) ) {
						$versions[] = basename( $sub );
					}
				}
				usort( $versions, 'version_compare' );
				if ( array() === $versions ) {
					continue;
				}
				$path   = $slug . '/' . end( $versions );
				$folder = $folder . '/' . end( $versions );
			}
			$design = WPBun_AI_Builder_Design::load( $folder, $slug );
			if ( null !== $design ) {
				$design->set_url( $url . '/' . $path );
				$out[ $design->slug() ] = $design;
			}
		}

		return $out;
	}

	/**
	 * The designs that can be added to this site, one page at a time. Without a source of more designs: none, and
	 * no request is made.
	 *
	 * @param int    $page  1 and up; 0 asks only where they come from (`endpoint`), with no request.
	 * @param string $kind  A kind, or ''.
	 * @param string $query Search words, or ''.
	 * @param bool   $fresh True to ask again at once.
	 * @return array `state` (none, ok, failed, off), `templates`, `meta`, `endpoint`, and what the source adds.
	 */
	public static function catalogue( int $page = 1, string $kind = '', string $query = '', bool $fresh = false ): array {
		$none = array(
			'state'     => 'none',
			'templates' => array(),
			'meta'      => array(
				'page'      => 1,
				'last_page' => 1,
				'total'     => 0,
				'kinds'     => array(),
			),
			'endpoint'  => '',
		);
		if ( ! function_exists( 'apply_filters' ) ) {
			return $none;
		}
		$list = apply_filters(
			self::CATALOGUE,
			$none,
			array(
				'page'  => max( 0, $page ),
				'kind'  => $kind,
				'q'     => $query,
				'fresh' => $fresh,
			)
		);
		if ( ! is_array( $list ) ) {
			return $none;
		}
		$list['templates'] = is_array( $list['templates'] ?? null ) ? $list['templates'] : array();
		$list['endpoint']  = is_string( $list['endpoint'] ?? null ) ? $list['endpoint'] : '';
		$list['state']     = is_string( $list['state'] ?? null ) ? $list['state'] : 'none';

		return $list + $none;
	}

	/**
	 * Whether anything lists designs that are not on this site (a source of more designs is hooked).
	 */
	public static function has_catalogue(): bool {
		return function_exists( 'has_filter' ) && false !== has_filter( self::CATALOGUE );
	}

	/**
	 * Whether anything can add a design that is not on this site.
	 */
	public static function can_install(): bool {
		return function_exists( 'has_filter' ) && false !== has_filter( self::INSTALL );
	}

	/**
	 * Add a design that is not on this site. A design the plugin ships is there already; any other one is added by
	 * what answers the filter, and without an answer it needs WPBun AI Builder Pro.
	 *
	 * @param string $slug    The design.
	 * @param string $version A version, or '' for the current one.
	 * @param bool   $update  True to move a design on this site to the version asked for (or the newest).
	 * @return array `ok`, `code`, `message`, `slug`, `version`, `already`.
	 */
	public static function install( string $slug, string $version = '', bool $update = false ): array {
		$here = WPBun_AI_Builder_Designs::get( $slug );
		if ( null !== $here && ! $update && ( '' === $version || $version === $here->version() ) ) {
			return self::answer( true, '', '', $slug, $here->version(), true );
		}
		$done = function_exists( 'apply_filters' ) ? apply_filters( self::INSTALL, null, $slug, $version, $update ) : null;
		if ( is_array( $done ) && isset( $done['ok'] ) ) {
			return $done + self::answer( false, '', '', $slug, '', false );
		}
		if ( null !== $here ) {
			return self::answer( true, '', '', $slug, $here->version(), true );
		}

		return self::answer( false, 'needs_pro', __( 'This design needs WPBun AI Builder Pro.', 'wpbun-ai-builder' ), $slug, '', false );
	}

	/**
	 * An answer of install().
	 *
	 * @param bool   $ok      Whether the design is on this site now.
	 * @param string $code    Why not, or ''.
	 * @param string $message One sentence, or ''.
	 * @param string $slug    The design.
	 * @param string $version Its version, or ''.
	 * @param bool   $already True when nothing was added.
	 */
	private static function answer( bool $ok, string $code, string $message, string $slug, string $version, bool $already ): array {
		return array(
			'ok'      => $ok,
			'code'    => $code,
			'message' => $message,
			'slug'    => $slug,
			'version' => $version,
			'already' => $already,
		);
	}
}
