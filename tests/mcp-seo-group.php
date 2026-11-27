<?php
/**
 * Connect Claude: the SEO settings of round 12 (titles per kind, home title, indexing, sitemap, robots.txt with AI
 * crawlers, social, verification, geo, the owner's rating) and the redirects (chain, loop, 410, undo, 404 log).
 *
 * @package WPBun_AI_Builder
 */

group(
	'connect claude: SEO settings and redirects',
	static function (): void {
		check(
			'set_site_seo: the new settings are kept, wrong ones refused with what to send, a rating only with its source, undo takes it back',
			static function (): void {
				mcp_design();
				$token = mcp_token( array( 'read', 'edit', 'build', 'settings' ) );
				$set   = mcp_tool(
					$token,
					'set_site_seo',
					array(
						'settings' => array(
							'home_title'  => 'House Painters in Leeds',
							'kind_titles' => array( 'page' => '%title% in Leeds %sep% %site%' ),
							'noindex'     => array( 'tags' => true ),
							'sitemap'     => array( 'exclude' => array( 41 ), 'skip' => array( 'post' ) ),
							'robots'      => array( 'ai' => array( 'GPTBot' => 'block', 'OAI-SearchBot' => 'allow' ), 'extra' => "User-agent: *\nDisallow: /private/" ),
							'social'      => array( 'twitter' => 'njpainting', 'facebook' => 'https://www.facebook.com/njpainting' ),
							'verify'      => array( 'pinterest' => 'abc123def456', 'yandex' => '<meta name="yandex-verification" content="y_77aa88bb" />' ),
							'business'    => array( 'geo' => '53.7997, -1.5492', 'type' => 'HousePainter' ),
							'rating'      => array( 'value' => 4.8, 'count' => 37, 'source' => 'Google reviews' ),
						),
					)
				);
				truthy( $set['ok'], $set['text'] );
				$seo = WPBun_AI_Builder_Seo_Settings::settings();
				same( '@njpainting', $seo['social']['twitter'] );
				same( 'y_77aa88bb', $seo['verify']['yandex'] );
				same( true, $seo['noindex']['tags'] );
				same( true, $seo['noindex']['dates'], 'a default switch was lost' );
				same( array( 'value' => 4.8, 'count' => 37, 'source' => 'Google reviews' ), $seo['rating'] );
				$txt = WPBun_AI_Builder_Seo_Robots_Rules::txt( "User-agent: *\nDisallow: /wp-admin/\n", $seo, 'https://example.test/wp-sitemap.xml' );
				truthy( false !== strpos( $txt, "User-agent: GPTBot\nDisallow: /" ) && false !== strpos( $txt, "User-agent: OAI-SearchBot\nAllow: /" ) && false !== strpos( $txt, 'Disallow: /private/' ) && false !== strpos( $txt, 'Sitemap: https://example.test/wp-sitemap.xml' ), $txt );
				$bad = array(
					array( 'rating' => array( 'value' => 4.8, 'count' => 37 ) ),
					array( 'rating' => array( 'value' => 7, 'count' => 3, 'source' => 'x' ) ),
					array( 'robots' => array( 'extra' => "User-agent: *\nDisallow: /" ) ),
					array( 'robots' => array( 'extra' => 'Block everything please' ) ),
					array( 'robots' => array( 'ai' => array( 'SomeBot' => 'block' ) ) ),
					array( 'social' => array( 'facebook' => 'https://example.com/me' ) ),
					array( 'business' => array( 'geo' => 'Leeds' ) ),
					array( 'kind_titles' => array( 'page' => 'No title word' ) ),
					array( 'noindex' => array( 'everything' => true ) ),
					array( 'verify' => array( 'baidu' => 'x' ) ),
				);
				foreach ( $bad as $settings ) {
					$out = mcp_tool( $token, 'set_site_seo', array( 'settings' => $settings ) );
					truthy( ! $out['ok'], 'taken: ' . json_encode( $settings ) );
				}
				$all = mcp_tool( $token, 'set_site_seo', array( 'settings' => array( 'robots' => array( 'extra' => "User-agent: *\nDisallow: /", 'block_site' => true ) ) ) );
				truthy( $all['ok'], 'a confirmed block was refused: ' . $all['text'] );
				$undo = mcp_tool( $token, 'undo_change', array( 'version' => json_decode( $all['text'], true )['version'] ) );
				truthy( $undo['ok'], $undo['text'] );
				same( "User-agent: *\nDisallow: /private/", WPBun_AI_Builder_Seo_Settings::settings()['robots']['extra'], 'undo did not put the lines back' );
				$node = WPBun_AI_Builder_Seo_Schema_Business::node( true );
				same( 4.8, $node['aggregateRating']['ratingValue'] ?? null, 'the owner\'s rating is not in the structured data' );
				same( 53.7997, $node['geo']['latitude'] ?? null );
				truthy( in_array( 'https://x.com/njpainting', $node['sameAs'] ?? array(), true ), json_encode( $node ) );
				same( array(), preg_grep( '/rating/', WPBun_AI_Builder_Seo_Check_Graph::validate( array( $node ), WPBun_AI_Builder_Seo_Settings::settings()['rating'] ) ), 'the owner\'s rating is reported' );
				$guide = mcp_tool( $token, 'get_design_guide', array( 'part' => 'seo' ) );
				truthy( $guide['ok'] && false !== strpos( $guide['text'], 'Never a rating' ), substr( $guide['text'], 0, 300 ) );
			}
		);
		check(
			'set_redirect: 301, 302 and 410 kept; itself, a chain and a loop refused; a pattern only when asked and working; remove; undo; get_seo lists them',
			static function (): void {
				mcp_design();
				$token = mcp_token( array( 'read', 'edit', 'build', 'settings' ) );
				$a     = mcp_tool( $token, 'set_redirect', array( 'from' => '/old-services/', 'to' => '/services/' ) );
				truthy( $a['ok'], $a['text'] );
				same( array( 'to' => '/services/', 'code' => 301, 'regex' => false ), WPBun_AI_Builder_Seo_Redirect_Rules::rules()['old-services'] ?? null );
				truthy( mcp_tool( $token, 'set_redirect', array( 'from' => '/spring-offer', 'code' => 410 ) )['ok'], 'a 410 was refused' );
				foreach ( array(
					array( 'from' => '/services/', 'to' => '/services/' ),
					array( 'from' => '/older/', 'to' => '/old-services/' ),
					array( 'from' => '/services/', 'to' => '/old-services/' ),
					array( 'from' => '/x/', 'to' => '/y/', 'code' => 307 ),
					array( 'from' => '/x/', 'to' => 'javascript:alert(1)' ),
					array( 'from' => '(unclosed', 'to' => '/y/', 'regex' => true ),
					array( 'from' => '^blog/.*', 'to' => '/blog/old/', 'regex' => true ),
				) as $bad ) {
					$out = mcp_tool( $token, 'set_redirect', $bad );
					truthy( ! $out['ok'], 'taken: ' . json_encode( $bad ) . ' ' . $out['text'] );
				}
				truthy( mcp_tool( $token, 'set_redirect', array( 'from' => '^news/(.*)', 'to' => '/blog/', 'regex' => true ) )['ok'], 'a working pattern was refused' );
				same( '/blog/', WPBun_AI_Builder_Seo_Redirect_Rules::rule_for( '/news/2024/hello/' )['to'] ?? '' );
				same( null, WPBun_AI_Builder_Seo_Redirect_Rules::rule_for( '/nothing/' ) );
				$gone = mcp_tool( $token, 'set_redirect', array( 'from' => '/old-services/', 'code' => 0 ) );
				truthy( $gone['ok'] && ! isset( WPBun_AI_Builder_Seo_Redirect_Rules::rules()['old-services'] ), $gone['text'] );
				$undo = mcp_tool( $token, 'undo_change', array( 'version' => json_decode( $gone['text'], true )['version'] ) );
				truthy( $undo['ok'] && isset( WPBun_AI_Builder_Seo_Redirect_Rules::rules()['old-services'] ), 'undo did not bring the redirect back' );
				update_option( WPBun_AI_Builder_Options::SEO_404, array( 'missing-page' => array( 'n' => 3, 'last' => '2026-11-25 10:00', 'from' => 'google.com' ) ) );
				$seo  = json_decode( mcp_tool( $token, 'get_seo' )['text'], true );
				same( 3, count( $seo['redirects_list'] ?? array() ), json_encode( $seo['redirects_list'] ?? null ) );
				same( '/missing-page', $seo['not_found'][0]['address'] ?? '' );
				truthy( ! mcp_tool( mcp_token( array( 'read', 'edit', 'build' ) ), 'set_redirect', array( 'from' => '/a/', 'to' => '/b/' ) )['ok'], 'a connection without settings set a redirect' );
			}
		);
		check(
			'home title: a title and description the build filled in give way to home_title and home_description; a page field set by hand still wins and get_seo and set_site_seo name the page',
			static function (): void {
				mcp_design();
				$token = mcp_token( array( 'read', 'edit', 'build', 'settings' ) );
				delete_option( WPBun_AI_Builder_Options::SEO );
				$home = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Home', 'post_name' => 'home-seo', 'post_content' => '<!-- wp:paragraph --><p>Local painters who turn up on time and leave the house clean every day.</p><!-- /wp:paragraph -->' ) );
				$about = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'About', 'post_name' => 'about-seo' ) );
				update_option( 'show_on_front', 'page' );
				update_option( 'page_on_front', $home );
				// What the build wrote: the tagline as title, the hero eyebrow as description.
				WPBun_AI_Builder_Seo_Fields::save( $home, array( 'title' => 'Painting you can trust', 'description' => 'Local • Family-Owned • Fully Insured' ) );
				update_post_meta( $home, WPBun_AI_Builder_Options::META_SEO_FILLED, '1' );
				update_post_meta( $home, WPBun_AI_Builder_Options::META_SEO_AUTO, array( 'title' => 'Painting you can trust', 'description' => 'Local • Family-Owned • Fully Insured' ) );
				$r = WPBun_AI_Builder_Seo_Resolver::resolved( get_post( $home ) );
				same( 'Painting you can trust', $r['title'], 'with no site-wide title the automatic one is used' );
				same( 'field', $r['title_source'] );
				$set = mcp_tool( $token, 'set_site_seo', array( 'settings' => array( 'home_title' => 'House Painters in Leeds', 'home_description' => 'Interior and exterior painting in Leeds, quoted in a day.' ) ) );
				truthy( $set['ok'], $set['text'] );
				same( array(), json_decode( $set['text'], true )['warnings'] ?? null, 'automatic fields were reported as the owner\'s' );
				$r = WPBun_AI_Builder_Seo_Resolver::resolved( get_post( $home ) );
				same( 'House Painters in Leeds', $r['title'], 'home_title did not take the place of the automatic title' );
				same( 'site', $r['title_source'] );
				same( 'Interior and exterior painting in Leeds, quoted in a day.', $r['description'] );
				// The owner sets the home page's own title: it wins, and both tools say what is hidden.
				$own = mcp_tool( $token, 'set_page_seo', array( 'page' => (string) $home, 'title' => 'Our own home title' ) );
				truthy( $own['ok'], $own['text'] );
				same( 'Our own home title', WPBun_AI_Builder_Seo_Resolver::resolved( get_post( $home ) )['title'] );
				same( 'Interior and exterior painting in Leeds, quoted in a day.', WPBun_AI_Builder_Seo_Resolver::resolved( get_post( $home ) )['description'], 'the automatic description came back' );
				$seo = json_decode( mcp_tool( $token, 'get_seo' )['text'], true );
				same( 1, count( $seo['overridden'] ?? array() ), json_encode( $seo['overridden'] ?? null ) );
				truthy( false !== strpos( $seo['overridden'][0], 'home_title' ) && false !== strpos( $seo['overridden'][0], '"Home" (id ' . $home . ')' ), $seo['overridden'][0] );
				// A title per kind: pages with their own titles are named, automatic ones are not.
				WPBun_AI_Builder_Seo_Fields::save( $about, array( 'title' => 'About the painters' ) );
				$kind = mcp_tool( $token, 'set_site_seo', array( 'settings' => array( 'kind_titles' => array( 'page' => '%title% in Leeds %sep% %site%' ) ) ) );
				$warn = json_decode( $kind['text'], true )['warnings'] ?? array();
				truthy( 2 === count( $warn ) && false !== strpos( $warn[1], 'kind_titles.page' ) && false !== strpos( $warn[1], '"About" (id ' . $about . ')' ), json_encode( $warn ) );
				update_post_meta( $about, WPBun_AI_Builder_Options::META_SEO_AUTO, array( 'title' => 'About the painters' ) );
				same( 0 === strpos( WPBun_AI_Builder_Seo_Resolver::resolved( get_post( $about ) )['title'], 'About in Leeds' ), true, 'kind_titles did not take the place of an automatic title' );
				same( 1, count( WPBun_AI_Builder_Seo_Overrides::warnings() ) );
				update_option( 'show_on_front', 'posts' );
				delete_option( WPBun_AI_Builder_Options::SEO );
			}
		);
		check(
			'set_site_seo: the home page left out of the sitemap or llms.txt is warned about by name, a dry run too; llms takes an object, and get_seo shows which files are served',
			static function (): void {
				mcp_design();
				$token = mcp_token( array( 'read', 'edit', 'build', 'settings' ) );
				delete_option( WPBun_AI_Builder_Options::SEO );
				$home = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Home', 'post_name' => 'home-left-out' ) );
				update_option( 'show_on_front', 'page' );
				update_option( 'page_on_front', $home );
				$dry  = json_decode( mcp_tool( $token, 'set_site_seo', array( 'settings' => array( 'sitemap' => array( 'exclude' => array( $home ) ) ), 'dry_run' => true ) )['text'], true );
				truthy( 1 === count( $dry['warnings'] ?? array() ) && 0 === strpos( $dry['warnings'][0], 'sitemap.exclude holds the home page "Home" (id ' . $home . ')' ), json_encode( $dry ) );
				same( array(), WPBun_AI_Builder_Seo_Settings::settings()['sitemap']['exclude'], 'the dry run kept the setting' );
				$set = mcp_tool( $token, 'set_site_seo', array( 'settings' => array( 'llms' => array( 'exclude' => array( $home ), 'intro' => 'Painters in Leeds.' ) ) ) );
				$out = json_decode( $set['text'], true );
				truthy( $set['ok'] && 1 === count( $out['warnings'] ) && 0 === strpos( $out['warnings'][0], 'llms.exclude holds the home page' ), $set['text'] );
				$said = implode( ' ', (array) $out['changed'] );
				truthy( false !== strpos( $said, 'llms.exclude' ) && false !== strpos( $said, 'llms.intro' ), $set['text'] );
				same( array( 'on' => true, 'full' => true, 'intro' => 'Painters in Leeds.', 'exclude' => array( $home ) ), WPBun_AI_Builder_Seo_Settings::settings()['llms'] );
				truthy( mcp_tool( $token, 'set_site_seo', array( 'settings' => array( 'llms' => false ) ) )['ok'], 'llms false was refused' );
				same( false, WPBun_AI_Builder_Seo_Settings::settings()['llms']['on'] );
				$seo = json_decode( mcp_tool( $token, 'get_seo' )['text'], true );
				same( array( 'sitemap', 'llms', 'llms_full' ), array_keys( $seo['files'] ?? array() ), json_encode( $seo['files'] ?? null ) );
				same( '', $seo['files']['llms'], 'llms.txt is said to be served while off' );
				update_option( 'show_on_front', 'posts' );
				delete_option( WPBun_AI_Builder_Options::SEO );
			}
		);
	}
);
