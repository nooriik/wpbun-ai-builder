<?php
/**
 * The designs the plugin ships in its own folder (wpbun-ai-builder/designs/, tools/bundle-designs.php): one group of
 * tests/run.php. They must be exactly what the download path installs from the template repository, only Base and
 * Volt, and every photo in them credited.
 */

if ( ! defined( 'WPBUN_BUNDLED_DESIGNS' ) ) {
	define( 'WPBUN_BUNDLED_DESIGNS', array( 'base', 'local-service-volt' ) );
}

group(
	'bundled designs: Base and Volt in the plugin, the same as a download',
	static function () use ( $installed, $plugin ): void {
		$bundled = $plugin . '/designs';

		check(
			'designs/ holds Base and Volt only',
			static function () use ( $bundled ): void {
				$folders = array_map( 'basename', glob( $bundled . '/*', GLOB_ONLYDIR ) ?: array() );
				sort( $folders );
				same( WPBUN_BUNDLED_DESIGNS, $folders, 'the bundled designs' );
			}
		);

		check(
			'each bundled design loads, at the version the repository has',
			static function () use ( $installed, $bundled ): void {
				foreach ( WPBUN_BUNDLED_DESIGNS as $slug ) {
					$design = WPBun_AI_Builder_Design::load( $bundled . '/' . $slug, $slug );
					truthy( null !== $design, $slug . ' does not load' );
					same( $installed['designs'][ $slug ], $design->version(), $slug . ' version' );
				}
			}
		);

		check(
			'every photo of a bundled design is credited, and every font has its licence next to it',
			static function () use ( $bundled ): void {
				$credits = (string) file_get_contents( $bundled . '/CREDITS.txt' );
				foreach ( WPBUN_BUNDLED_DESIGNS as $slug ) {
					$own = is_file( $bundled . '/' . $slug . '/CREDITS.txt' ) ? (string) file_get_contents( $bundled . '/' . $slug . '/CREDITS.txt' ) : '';
					foreach ( glob( $bundled . '/' . $slug . '/assets/images/*' ) ?: array() as $photo ) {
						$name = basename( $photo );
						truthy( false !== strpos( $credits . $own, $name . ' |' ), $slug . '/assets/images/' . $name . ' is not credited' );
					}
					$fonts = glob( $bundled . '/' . $slug . '/fonts/*.woff2' ) ?: array();
					truthy( array() === $fonts || array() !== ( glob( $bundled . '/' . $slug . '/fonts/*.txt' ) ?: array() ), $slug . ' has fonts without a licence' );
				}
			}
		);
	}
);
