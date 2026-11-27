<?php
/**
 * Round 11, the clone in the owner's browser and site: the guard of every address, the guarded fetch, the page as
 * the frame gets it (nothing in it that runs), the headers of the frame, the pages by kind and the owner's choice,
 * and a table as a table block. Required by clone.php; invented content only.
 */

/** A website that only lives in this file: address => answer. */
function clone_site( array $pages ): array {
	$asked = new ArrayObject();
	WPBun_AI_Builder_Clone_Guard::use_resolver(
		static function ( $host ) {
			$known = array( 'paint.example' => array( '93.184.216.34' ), 'cdn.paint.example' => array( '93.184.216.35' ), 'inside.example' => array( '10.0.0.8' ), 'example.test' => array( '93.184.216.36' ), 'mixed.example' => array( '93.184.216.34', '127.0.0.1' ) );

			return $known[ $host ] ?? array();
		}
	);
	WPBun_AI_Builder_Clone_Fetch::use_seam(
		static function ( string $address ) use ( $pages, $asked ): array {
			$asked[] = $address;

			return $pages[ $address ] ?? array( 'code' => 404 );
		}
	);

	return array( $asked );
}

group(
	'the clone in the browser: which addresses may be read',
	static function (): void {
		check(
			'only a public website over http or https on its usual port',
			static function (): void {
				clone_site( array() );
				same( '93.184.216.34', WPBun_AI_Builder_Clone_Guard::check( 'https://paint.example/about' )['ip'] );
				$refused = array( 'ftp://paint.example/', 'file:///etc/passwd', 'https://paint.example:8443/', 'https://user:pw@paint.example/', 'https://inside.example/', 'https://mixed.example/', 'http://127.0.0.1/', 'http://localhost/', 'http://169.254.169.254/latest', 'http://[::1]/', 'http://0x7f.1/', 'https://nowhere.example/', "https://paint.example/\nx", 'javascript:alert(1)', '' );
				foreach ( $refused as $address ) {
					truthy( is_wp_error( WPBun_AI_Builder_Clone_Guard::check( $address ) ), 'read: ' . $address );
				}
				foreach ( array( '10.1.2.3', '172.16.0.1', '192.168.1.1', '127.0.0.1', '169.254.1.1', '0.0.0.0', '100.64.0.1', '::1', 'fe80::1', 'fc00::1', '::ffff:10.0.0.1', 'not an ip' ) as $ip ) {
					same( false, WPBun_AI_Builder_Clone_Guard::is_public( $ip ), $ip );
				}
				same( true, WPBun_AI_Builder_Clone_Guard::is_public( '93.184.216.34' ) );
			}
		);
		check(
			'a redirect is followed only to an address that passes too, and not in a circle',
			static function (): void {
				list( $asked ) = clone_site(
					array(
						'https://paint.example/'      => array( 'code' => 301, 'location' => '/home' ),
						'https://paint.example/home'  => array( 'code' => 200, 'body' => 'hello', 'type' => 'Text/HTML; charset=utf-8' ),
						'https://paint.example/in'    => array( 'code' => 302, 'location' => 'http://127.0.0.1/wp-admin/' ),
						'https://paint.example/round' => array( 'code' => 302, 'location' => '/round' ),
						'https://paint.example/big'   => array( 'code' => 200, 'body' => str_repeat( 'a', 600 ) ),
					)
				);
				$got = WPBun_AI_Builder_Clone_Fetch::get( 'https://paint.example/', 500, 10 );
				same( array( 'url' => 'https://paint.example/home', 'body' => 'hello', 'type' => 'text/html' ), $got );
				$in = WPBun_AI_Builder_Clone_Fetch::get( 'https://paint.example/in', 500, 10 );
				truthy( is_wp_error( $in ) && ! in_array( 'http://127.0.0.1/wp-admin/', (array) $asked, true ), 'the private address was asked' );
				same( 'wpbun_clone_slow', WPBun_AI_Builder_Clone_Fetch::get( 'https://paint.example/round', 500, 10 )->get_error_code() );
				same( 'wpbun_clone_large', WPBun_AI_Builder_Clone_Fetch::get( 'https://paint.example/big', 500, 10 )->get_error_code() );
				same( 'wpbun_clone_status', WPBun_AI_Builder_Clone_Fetch::get( 'https://paint.example/gone', 500, 10 )->get_error_code() );
			}
		);
	}
);

group(
	'the clone in the browser: the page as the frame gets it',
	static function (): void {
		check(
			'nothing that runs is left: scripts, handlers, script addresses, forms, frames, a refresh, a foreign base',
			static function (): void {
				list( $asked ) = clone_site(
					array(
						'https://paint.example/site.css' => array( 'code' => 200, 'type' => 'text/css', 'body' => '@import url("http://127.0.0.1/admin.css"); @import "more.css"; .hero{background:url(img/wall.jpg)} a{behavior:url(x.htc)}' ),
						'https://paint.example/more.css' => array( 'code' => 200, 'type' => 'text/css', 'body' => '@font-face{font-family:Sign;src:url(https://cdn.paint.example/sign.woff2)} h1{color:red}' ),
					)
				);
				$html  = '<html><head><base href="https://evil.example/"><meta http-equiv="refresh" content="0;url=https://evil.example/">'
					. '<link rel="stylesheet" href="/site.css"><script>document.write("<p>boo</p>")</script><script src="//evil.example/x.js"></script></head>'
					. '<body onload="steal()"><h1 onclick="steal()">Fresh paint</h1><a href="javascript:steal()">Go</a><a href="/about">About us</a>'
					. '<form action="/wp-admin/admin-ajax.php" method="post"><input name="who"><button formaction="https://evil.example/">Send</button></form>'
					. '<iframe src="https://evil.example/frame"></iframe><object data="x.swf"></object><img src="/img/a.jpg" onerror="steal()">'
					. '<img data-src="/img/lazy.jpg" src="data:image/gif;base64,R0lGODlhAQABAAAAACw="><svg><script>steal()</script><a xlink:href="javascript:steal()">x</a></svg>'
					. '<p style="background:url(javascript:steal())">Walls and ceilings, painted with care by people who clean up after.</p>'
					. '<p>A free visit first, a written price the same week, and the work done by our own crew of six. We cover the floors, fill and sand the walls, and leave the rooms clean.</p></body></html>';
				$page  = WPBun_AI_Builder_Clone_Html::prepare( $html, 'https://paint.example/', new WPBun_AI_Builder_Clone_Sheets( 'https://example.test/door?x=1', 10 ) );
				$out   = $page['html'];
				// A frame's address waits in an attribute no browser reads; it is what an embed is made from.
				truthy( false !== strpos( $out, '<iframe data-wpc-src="https://evil.example/frame"></iframe>' ), 'the frame inside the page is not made inert' );
				$out = str_replace( 'data-wpc-src="https://evil.example/frame"', '', $out );
				same( 0, preg_match( '#<script|javascript:|\son[a-z]+=|http-equiv|evil\.example|<object|\.swf|behavior|127\.0\.0\.1|admin-ajax|formaction|\saction=#i', $out, $m ), 'left: ' . ( $m[0] ?? '' ) );
				truthy( false !== strpos( $out, '<base href="https://paint.example/">' ) && false !== strpos( $out, 'Fresh paint' ) && false !== strpos( $out, 'About us' ), 'the page itself is gone' );
				truthy( false !== strpos( $out, 'h1{color:red}' ) && false !== strpos( $out, 'https://paint.example/img/wall.jpg' ), 'its stylesheets are not written into it' );
				truthy( 1 === preg_match( '#\ssrc="(https://paint\.example)?/img/lazy\.jpg"#', $out ), 'a picture that waits for a script is not shown' );
				truthy( false !== strpos( $out, 'https://example.test/door?x=1' ) && false === strpos( $out, 'cdn.paint.example/sign.woff2' ), 'a font is not led through this site' );
				truthy( ! in_array( 'http://127.0.0.1/admin.css', (array) $asked, true ), 'a stylesheet at a private address was asked for' );
				truthy( $page['removed']['scripts'] >= 2 && $page['removed']['handlers'] >= 3 && false === $page['shell'], 'what was removed is not counted: ' . wp_json_encode( $page['removed'] ) . ( $page['shell'] ? ' shell' : '' ) );
				truthy( in_array( 'https://paint.example/img/a.jpg', $page['addresses'], true ), 'the picture addresses are not listed' );
			}
		);
		check(
			'a page that only scripts draw is told apart',
			static function (): void {
				clone_site( array() );
				$page = WPBun_AI_Builder_Clone_Html::prepare( '<html><body><div id="root"></div><script src="/app.js"></script></body></html>', 'https://paint.example/', new WPBun_AI_Builder_Clone_Sheets( 'https://example.test/door', 10 ) );
				same( true, $page['shell'] );
				// A short page that has its words is not one, with or without scripts.
				$short = '<html><body><h1>Contact</h1><p>Call us on 201 555 0142, or write to us. We answer the same day.</p><p>Open on weekdays from eight to five.</p>';
				$sheets = new WPBun_AI_Builder_Clone_Sheets( 'https://example.test/door', 10 );
				same( false, WPBun_AI_Builder_Clone_Html::prepare( $short . '</body></html>', 'https://paint.example/contact', $sheets )['shell'] );
				same( false, WPBun_AI_Builder_Clone_Html::prepare( $short . '<script src="/menu.js"></script></body></html>', 'https://paint.example/contact', $sheets )['shell'] );
				same( false, WPBun_AI_Builder_Clone_Html::prepare( '<html><body><p>Soon.</p></body></html>', 'https://paint.example/soon', $sheets )['shell'] );
			}
		);
		check(
			'the frame is served with no script, no request but pictures of the source, and never this site\'s own files',
			static function (): void {
				clone_site( array() );
				$hosts = WPBun_AI_Builder_Clone_Frame::hosts( array( 'https://cdn.paint.example/a.jpg', 'https://inside.example/b.jpg', 'https://example.test/wp-admin/c.jpg', 'http://127.0.0.1/d.jpg', 'nope' ), 'https://paint.example/about' );
				same( array( 'https://paint.example', 'https://cdn.paint.example' ), $hosts );
				$lines  = WPBun_AI_Builder_Clone_Frame::headers( array( 'door' => 'https://example.test/wp-admin/admin-ajax.php?action=x&t=1', 'hosts' => $hosts ) );
				$policy = implode( "\n", $lines );
				foreach ( array( "default-src 'none'", "script-src 'none'", "connect-src 'none'", "form-action 'none'", "frame-src 'none'", 'img-src data: https://paint.example https://cdn.paint.example;', 'font-src data: https://example.test/wp-admin/admin-ajax.php;', 'base-uri https://paint.example;', 'sandbox allow-same-origin', 'X-Content-Type-Options: nosniff', 'X-Frame-Options: SAMEORIGIN', 'Referrer-Policy: no-referrer', 'no-store' ) as $needed ) {
					truthy( false !== strpos( $policy, $needed ), 'missing: ' . $needed );
				}
				truthy( false === strpos( $policy, 'allow-scripts' ) && false === strpos( $policy, 'unsafe-eval' ), 'scripts are allowed' );
			}
		);
		check(
			'a website is read on this site: its menu and its sitemap become the plan, and this site itself is refused',
			static function (): void {
				clone_site(
					array(
						'https://paint.example/'            => array( 'code' => 200, 'type' => 'text/html', 'body' => '<html><head><title>Northfield Painting</title><script type="application/ld+json">{"@type":"HousePainter"}</script></head><body><header><nav><a href="/about/">About</a><a href="/services/">Services</a><a href="https://other.example/">Shop</a></nav></header><main><h1>Fresh paint</h1><p>We paint homes and offices in the north of the county, inside and out.</p><p>A free visit first, a written price the same week, and the work done by our own crew of six. We cover the floors, fill and sand the walls, and leave the rooms clean.</p><a href="/services/interior/">Interior</a></main></body></html>' ),
						'https://paint.example/sitemap.xml' => array( 'code' => 200, 'type' => 'application/xml', 'body' => '<urlset><url><loc>https://paint.example/contact/</loc></url><url><loc>https://paint.example/wp-admin/</loc></url><url><loc>https://other.example/x/</loc></url></urlset>' ),
						'https://example.test/'             => array( 'code' => 200, 'type' => 'text/html', 'body' => '<html><body><p>Own.</p></body></html>' ),
					)
				);
				$read  = WPBun_AI_Builder_Clone_Site::read( 'paint.example/' );
				same( 'wpbun_clone_self', WPBun_AI_Builder_Clone_Site::read( 'https://example.test/' )->get_error_code() );
				$paths = array_column( $read['plan']['pages'], 'path' );
				same( 'https://paint.example', $read['url'] );
				same( true, $read['plan']['ready'] );
				same( array(), array_diff( array( '', 'about', 'services', 'services/interior', 'contact' ), $paths ) );
				same( array(), array_intersect( array( 'wp-admin', 'x' ), $paths ) );
				same( 'House painter', $read['found']['kind'] );
			}
		);
	}
);

group(
	'the clone in the browser: the pages by kind and the owner\'s choice',
	static function (): void {
		$paths = array( 'about', 'services', 'gallery', 'contact', 'services/interior', 'services/exterior', 'service-areas', 'service-areas/north', 'service-areas/north/oakham', 'blog/which-white', 'privacy-policy', 'sitemap' );
		check(
			'each page has its kind; posts are counted, not listed',
			static function () use ( $paths ): void {
				$plan = WPBun_AI_Builder_Clone_Plan::from( $paths, array( 'about' => 'About us', 'gallery' => 'Our work' ) );
				$kind = array_column( $plan['pages'], 'kind', 'path' );
				same( 'home', $kind[''] );
				same( array( 'main', 'service', 'main', 'region', 'town' ), array( $kind['about'], $kind['services/interior'], $kind['service-areas'], $kind['service-areas/north'], $kind['service-areas/north/oakham'] ) );
				truthy( ! isset( $kind['blog/which-white'] ) && 1 === $plan['left']['posts'], 'a post is listed' );
				same( 'About us', array_column( $plan['pages'], 'title', 'path' )['about'] );
			}
		);
		check(
			'the suggested pages: home, the menu, the services, the areas page, contact and the legal page; no region, no town',
			static function () use ( $paths ): void {
				$plan = WPBun_AI_Builder_Clone_Plan::from( $paths, array( 'about' => 'About us', 'gallery' => 'Our work' ) );
				$set  = WPBun_AI_Builder_Clone_Plan::suggested( $plan['pages'] );
				same( array(), array_diff( array( '', 'about', 'gallery', 'services', 'contact', 'services/interior', 'services/exterior', 'service-areas', 'privacy-policy' ), $set ) );
				same( array(), array_intersect( array( 'service-areas/north', 'service-areas/north/oakham', 'sitemap' ), $set ) );
			}
		);
		check(
			'the choice is kept: the home page alone at first, a ticked page with the pages above it, parents first',
			static function () use ( $paths ): void {
				same( array(), WPBun_AI_Builder_Clone_Queue::choose( 'all', array() ), 'chosen with no website read' );
				update_option( WPBun_AI_Builder_Website::OPTION, array( 'url' => 'https://paint.example', 'clone' => array( 'ready' => true ) + WPBun_AI_Builder_Clone_Plan::from( $paths ) ), false );
				same( array( '' ), WPBun_AI_Builder_Clone_Queue::plan()['chosen'] );
				same( 'home', WPBun_AI_Builder_Clone_Queue::plan()['mode'] );
				same( array( '', 'service-areas', 'service-areas/north', 'service-areas/north/oakham' ), WPBun_AI_Builder_Clone_Queue::choose( 'own', array( 'service-areas/north/oakham', '../wp-admin', 'not-there' ) ) );
				same( 'own', WPBun_AI_Builder_Clone_Queue::plan()['mode'] );
				same( count( WPBun_AI_Builder_Clone_Queue::plan()['pages'] ), count( WPBun_AI_Builder_Clone_Queue::choose( 'all', array() ) ) );
				same( array( '' ), WPBun_AI_Builder_Clone_Queue::choose( 'nonsense', array( 'about' ) ) );
				same( array( '', 'a', 'b', 'a/c', 'b/d', 'a/c/e' ), WPBun_AI_Builder_Clone_Queue::whole( array( 'a/c/e', 'b/d' ) ) );
			}
		);
	}
);

group(
	'the clone in the browser: the converter on this site',
	static function (): void {
		$cell = static function ( string $tag, string $text, array $more = array() ): array {
			return array( 'k' => 'text', 't' => $tag, 'runs' => array( array( 't' => $text ) ), 's' => array( array( 'padding-top' => '8px' ) ), 'r' => array( array( 0, 0, 100, 30 ) ) ) + $more;
		};
		$box  = static function ( string $tag, array $inside ): array {
			return array( 'k' => 'box', 't' => $tag, 'c' => $inside, 's' => array( array( 'display' => 'block' ) ), 'r' => array( array( 0, 0, 600, 90 ) ) );
		};
		$page = static function ( array $inside ) use ( $box ): array {
			return array( 'page' => array( 'title' => 'Prices', 'url' => 'https://paint.example/', 'widths' => array( 1440 ), 'heights' => array( 900 ) ), 'header' => array(), 'footer' => array(), 'sections' => array( $box( 'section', $inside ) ) );
		};
		check(
			'a table of words is a table block, with its head and a cell across two columns',
			static function () use ( $cell, $box, $page ): void {
				$table = $box( 'table', array( $box( 'thead', array( $box( 'tr', array( $cell( 'th', 'Room' ), $cell( 'th', 'Price' ) ) ) ) ), $box( 'tbody', array( $box( 'tr', array( $cell( 'td', 'Kitchen <b>' ), $cell( 'td', 'From 900' ) ) ), $box( 'tr', array( $cell( 'td', 'Ask us', array( 'span' => 2 ) ) ) ) ) ) ) );
				$got   = WPBun_AI_Builder_Clone_Converter::page( WPBun_AI_Builder_Clone_Snapshot::clean( $page( array( $table ) ) ), 'https://paint.example', '', array( '' ) );
				truthy( false !== strpos( $got['content'], '<table><thead><tr><th>Room</th><th>Price</th></tr></thead><tbody><tr><td>Kitchen &lt;b&gt;</td><td>From 900</td></tr><tr><td colspan="2">Ask us</td></tr></tbody></table></figure>' ), $got['content'] );
				same( 1, $got['counts']['table'] );
				same( '', WPBun_AI_Builder_Clone_Check::markup( $got['content'] ) );
				same( '', WPBun_AI_Builder_Clone_Check::css( $got['css'] ) );
				same( serialize_blocks( parse_blocks( $got['content'] ) ), $got['content'] );
			}
		);
		check(
			'a table that holds more than words stays boxes',
			static function () use ( $cell, $box, $page ): void {
				$picture = array( 'k' => 'img', 't' => 'img', 'src' => 'https://paint.example/a.jpg', 'alt' => 'A wall', 's' => array( array() ), 'r' => array( array( 0, 0, 80, 80 ) ) );
				$table   = $box( 'table', array( $box( 'tbody', array( $box( 'tr', array( $box( 'td', array( $picture ) ), $cell( 'td', 'Blue' ) ) ) ) ) ) );
				$got     = WPBun_AI_Builder_Clone_Converter::page( WPBun_AI_Builder_Clone_Snapshot::clean( $page( array( $table ) ) ), 'https://paint.example', '', array( '' ) );
				truthy( ! isset( $got['counts']['table'] ) && false !== strpos( $got['content'], '<!-- wp:image' ), 'it became a table block' );
			}
		);
		check(
			'what is posted as a snapshot and is none converts to nothing',
			static function (): void {
				same( null, WPBun_AI_Builder_Clone_Snapshot::clean( 'nope' ) );
				same( null, WPBun_AI_Builder_Clone_Snapshot::clean( array( 'page' => array( 'widths' => array() ) ) ) );
				same( null, WPBun_AI_Builder_Clone_Snapshot::clean( array( 'page' => array( 'widths' => array( 1, 2, 3, 4, 5 ) ) ) ) );
			}
		);
	}
);
WPBun_AI_Builder_Clone_Fetch::use_seam( null );
WPBun_AI_Builder_Clone_Guard::use_resolver( null );
