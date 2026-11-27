<?php
/**
 * The plugin without the parts that move to WPBun AI Builder Pro: only the designs it ships (designs/), no list of
 * more designs, no download, and no request to the network. One group of tests/mcp.php.
 *
 * The group takes the hooks of the template repository off (mcp.php hands them, as the main plugin file does) and
 * reads the designs from the plugin's own folder, then puts both back.
 */

group(
	'free: the bundled designs only, offline',
	static function (): void {
		$names = array( WPBun_AI_Builder_Design_Sources::SOURCES, WPBun_AI_Builder_Design_Sources::CATALOGUE, WPBun_AI_Builder_Design_Sources::INSTALL, 'wpbun_ai_builder_mcp_instructions' );
		$kept  = array();
		foreach ( $names as $name ) {
			$kept[ $name ] = $GLOBALS['fake_wp']['hooks'][ $name ] ?? null;
			unset( $GLOBALS['fake_wp']['hooks'][ $name ] );
		}
		$dir = WPBun_AI_Builder_Design_Memory::now()->dir;
		$url = WPBun_AI_Builder_Design_Memory::now()->dir_url;
		$run = WPBun_AI_Builder_Design_Memory::now()->dir_render;
		WPBun_AI_Builder_Designs::use_dir( null );
		$GLOBALS['fake_http'] = array();

		try {
			check(
				'the designs are the two the plugin ships, read from its own folder',
				static function (): void {
					same( array( 'bundled' ), array_column( WPBun_AI_Builder_Design_Sources::all(), 'id' ) );
					$slugs = array_keys( WPBun_AI_Builder_Designs::all() );
					sort( $slugs );
					same( array( 'base', 'local-service-volt' ), $slugs );
					same( false, WPBun_AI_Builder_Design_Sources::has_catalogue(), 'a list of more designs is hooked' );
					same( 'none', WPBun_AI_Builder_Design_Sources::catalogue( 1 )['state'] );
					same( '', WPBun_AI_Builder_Design_Sources::catalogue( 0 )['endpoint'] );
				}
			);
			check(
				'list_designs lists them with nothing to download, and asks nothing of the network',
				static function (): void {
					$out = mcp_tool( mcp_token( array( 'read' ) ), 'list_designs' );
					truthy( $out['ok'], $out['text'] );
					$slugs = array_column( $out['data']['on_this_site'], 'slug' );
					sort( $slugs );
					same( array( 'base', 'local-service-volt' ), $slugs );
					same( array(), $out['data']['to_download'] );
					truthy( false !== strpos( $out['data']['download'], 'Only the designs on this site can be used.' ), $out['data']['download'] );
					same( array(), $GLOBALS['fake_http'], 'a request was made' );
				}
			);
			check(
				'start_site takes a bundled design as it is: its check plans the design itself, with no download',
				static function (): void {
					// A check only: the WordPress in memory cannot store global styles, which applying a design does.
					$dry = mcp_tool( mcp_token( array( 'read', 'edit', 'build' ) ), 'start_site', array( 'design' => 'local-service-volt', 'dry_run' => true ) );
					truthy( $dry['ok'], $dry['text'] );
					truthy( false === strpos( $dry['text'], 'downloaded' ) && 'local-service-volt' === ( $dry['data']['design']['slug'] ?? null ), $dry['text'] );
					same( array(), $GLOBALS['fake_http'], 'a request was made' );
				}
			);
			check(
				'a design that is not bundled needs WPBun AI Builder Pro, also in a check only',
				static function (): void {
					$token = mcp_token( array( 'read', 'edit', 'build' ) );
					foreach ( array( true, false ) as $dry ) {
						$out = mcp_tool( $token, 'start_site', array( 'design' => 'trade-forge', 'dry_run' => $dry ) );
						truthy( ! $out['ok'] && false !== strpos( $out['text'], 'needs WPBun AI Builder Pro' ), $out['text'] );
					}
					$done = WPBun_AI_Builder_Design_Sources::install( 'trade-forge' );
					same( array( false, 'needs_pro', 'This design needs WPBun AI Builder Pro.' ), array( $done['ok'], $done['code'], $done['message'] ) );
					$here = WPBun_AI_Builder_Design_Sources::install( 'base' );
					same( array( true, true ), array( $here['ok'], $here['already'] ), 'a bundled design' );
					same( array(), $GLOBALS['fake_http'], 'a request was made' );
				}
			);
			check(
				'the wizard\'s gallery asks for no list of more designs when nothing gives one',
				static function (): void {
					truthy( false !== strpos( wpbun_plugin_source( 'wizard-script-data' ), "'remote'     => WPBun_AI_Builder_Design_Sources::has_catalogue()," ), 'the wizard is not told' );
					$js   = (string) file_get_contents( WPBUN_AI_BUILDER_DIR . '/assets/src/wizard/template-gallery.js' );
					$stop = strpos( $js, 'if ( ! cfg.remote ) {' );
					truthy( false !== $stop && $stop < strpos( $js, "post( 'wpbun_ai_builder_templates'" ), 'the gallery asks before it checks' );
				}
			);
			check(
				'the plugin runs a pattern file only from inside its own folder',
				static function (): void {
					$h       = new WPBun_AI_Builder_Pattern( array(), array(), static function (): array { return array(); } );
					$outside = sys_get_temp_dir() . '/wpbun-outside-' . getmypid() . '.php';
					file_put_contents( $outside, '<?php return "ran";' );
					try {
						same( '', WPBun_AI_Builder_Designs::include_own( $outside, $h ), 'a file outside the plugin ran' );
					} finally {
						unlink( $outside );
					}
					$inside = WPBUN_AI_BUILDER_DIR . '/designs/local-service-volt/patterns/badge-row.php';
					truthy( '' !== (string) WPBun_AI_Builder_Designs::include_own( $inside, $h ), 'a pattern of a bundled design did not run' );
					// A path that climbs out of the plugin is judged by where it ends.
					same( '', WPBun_AI_Builder_Designs::include_own( WPBUN_AI_BUILDER_DIR . '/designs/../../tests/stubs.php', $h ), 'a path out of the plugin ran' );
					same( '', WPBun_AI_Builder_Designs::include_own( WPBUN_AI_BUILDER_DIR . '/designs/CREDITS.txt', $h ), 'a file that is not PHP ran' );
				}
			);
		} finally {
			foreach ( $kept as $name => $hooks ) {
				if ( null !== $hooks ) {
					$GLOBALS['fake_wp']['hooks'][ $name ] = $hooks;
				}
			}
			WPBun_AI_Builder_Designs::use_dir( $dir, (string) $url, $run );
		}
	}
);
