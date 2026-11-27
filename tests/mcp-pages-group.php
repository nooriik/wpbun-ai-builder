<?php
/**
 * Connect Claude: page management. A page's title, address, parent, order, status and role changed as one version
 * that undo_change takes back; a copy made as a draft without the SEO fields; the Trash and back; the home page
 * guarded; edit conflicts through the version get_page gives (`expect`).
 *
 * @package WPBun_AI_Builder
 */

/** A page. */
function pages_make( string $title, string $slug, string $status = 'publish', int $parent = 0 ): int {
	return (int) wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => $status,
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_parent'  => $parent,
			'post_content' => '<!-- wp:paragraph --><p>' . $title . '</p><!-- /wp:paragraph -->',
		)
	);
}

/** A token that may do everything; publishing as asked. */
function pages_token( bool $publish = true ): string {
	mcp_design();
	$token = mcp_token( array( 'read', 'edit', 'build', 'settings' ) );
	WPBun_AI_Builder_Mcp_Connections::set_publish( 'site', $publish );

	return $token;
}

/** Call a tool that must work, and answer its data. */
function pages_ok( string $token, string $tool, array $args = array() ): array {
	$out = mcp_tool( $token, $tool, $args );
	truthy( $out['ok'], $tool . ': ' . $out['text'] );

	return (array) json_decode( $out['text'], true );
}

group(
	'connect claude: pages, menus and batches',
	static function (): void {
		check(
			'update_page: title, address, parent and order as one version; a page under itself refused; undo puts all of it back',
			static function (): void {
				$token    = pages_token();
				$services = pages_make( 'Services', 'services' );
				$roofing  = pages_make( 'Roofing', 'roofing' );
				$out      = pages_ok( $token, 'update_page', array( 'page' => (string) $roofing, 'title' => 'Roof repair', 'slug' => 'roof-repair', 'parent' => 'services', 'order' => 3 ) );
				$post     = get_post( $roofing );
				same( array( 'Roof repair', 'roof-repair', $services, 3 ), array( $post->post_title, $post->post_name, (int) $post->post_parent, (int) $post->menu_order ) );
				truthy( false !== strpos( implode( ' ', $out['warnings'] ), '301' ), json_encode( $out['warnings'] ) );
				$loop = mcp_tool( $token, 'update_page', array( 'page' => (string) $services, 'parent' => (string) $roofing ) );
				truthy( ! $loop['ok'] && false !== strpos( $loop['text'], 'under itself' ), $loop['text'] );
				pages_ok( $token, 'undo_change', array( 'version' => $out['version'] ) );
				$post = get_post( $roofing );
				same( array( 'Roofing', 'roofing', 0, 0 ), array( $post->post_title, $post->post_name, (int) $post->post_parent, (int) $post->menu_order ) );
				$dry = pages_ok( $token, 'update_page', array( 'page' => 'roofing', 'title' => 'Dry', 'dry_run' => true ) );
				same( array( true, null, 'Roofing' ), array( $dry['dry_run'], $dry['version'], get_post( $roofing )->post_title ) );
			}
		);
		check(
			'update_page role: only a published page; the home page stays published and out of the Trash; undo gives the old home page back',
			static function (): void {
				$token = pages_token();
				$home  = pages_make( 'Home', 'home' );
				$about = pages_make( 'About', 'about' );
				$draft = pages_make( 'Soon', 'soon', 'draft' );
				update_option( 'show_on_front', 'page' );
				update_option( 'page_on_front', $home );
				$no = mcp_tool( $token, 'update_page', array( 'page' => (string) $draft, 'role' => 'home' ) );
				truthy( ! $no['ok'] && false !== strpos( $no['text'], 'published' ), $no['text'] );
				$no = mcp_tool( $token, 'update_page', array( 'page' => (string) $home, 'status' => 'draft' ) );
				truthy( ! $no['ok'] && false !== strpos( $no['text'], 'home page' ), $no['text'] );
				$no = mcp_tool( $token, 'trash_page', array( 'page' => 'home' ) );
				truthy( ! $no['ok'] && false !== strpos( $no['text'], 'home page' ), $no['text'] );
				$out = pages_ok( $token, 'update_page', array( 'page' => 'about', 'role' => 'home' ) );
				same( $about, (int) get_option( 'page_on_front' ) );
				same( 'home', $out['page']['role'] );
				pages_ok( $token, 'update_page', array( 'page' => (string) $home, 'role' => 'posts' ) );
				same( $home, (int) get_option( 'page_for_posts' ) );
				pages_ok( $token, 'undo_change', array( 'version' => $out['version'] ) );
				same( $home, (int) get_option( 'page_on_front' ) );
				$list = pages_ok( $token, 'list_pages' );
				same( 3, count( $list['pages'] ) );
				WPBun_AI_Builder_Mcp_Connections::set_publish( 'site', false );
				$no = mcp_tool( $token, 'update_page', array( 'page' => 'soon', 'status' => 'publish' ) );
				truthy( ! $no['ok'] && false !== strpos( $no['text'], 'May publish' ), $no['text'] );
			}
		);
		check(
			'duplicate_page: a draft with the words and meta, not the SEO fields nor the builder\'s marks; undo moves it to the Trash',
			static function (): void {
				$token = pages_token();
				$about = pages_make( 'About', 'about' );
				update_post_meta( $about, '_wp_page_template', 'wide' );
				update_post_meta( $about, '_wpbun_seo_title', 'About us | Paint Co' );
				update_post_meta( $about, WPBun_AI_Builder_Options::META_PAGE, 'about' );
				$out  = pages_ok( $token, 'duplicate_page', array( 'page' => 'about', 'title' => 'About the team' ) );
				$copy = (int) $out['page']['id'];
				same( array( 'draft', 'about-the-team' ), array( get_post( $copy )->post_status, get_post( $copy )->post_name ) );
				same( get_post( $about )->post_content, get_post( $copy )->post_content );
				same( array( 'wide', '', '' ), array( get_post_meta( $copy, '_wp_page_template', true ), get_post_meta( $copy, '_wpbun_seo_title', true ), get_post_meta( $copy, WPBun_AI_Builder_Options::META_PAGE, true ) ) );
				pages_ok( $token, 'undo_change', array( 'version' => $out['version'] ) );
				same( 'trash', get_post( $copy )->post_status );
			}
		);
		check(
			'trash_page and restore_page: back with its status, a draft when the connection may not publish',
			static function (): void {
				$token = pages_token( false );
				$about = pages_make( 'About', 'about' );
				pages_ok( $token, 'trash_page', array( 'page' => 'about' ) );
				same( 'trash', get_post( $about )->post_status );
				same( 1, count( pages_ok( $token, 'list_pages', array( 'status' => 'trash' ) )['pages'] ) );
				$back = pages_ok( $token, 'restore_page', array( 'page' => (string) $about ) );
				same( array( 'draft', 'draft' ), array( $back['status'], get_post( $about )->post_status ) );
			}
		);
		check(
			'edit conflicts: get_page gives a version; update_page and the section tools refuse a stale one',
			static function (): void {
				$token   = pages_token();
				$about   = pages_make( 'About', 'about' );
				$version = WPBun_AI_Builder_Page_Outline::fingerprint( get_post( $about )->post_content );
				same( $version, pages_ok( $token, 'list_pages' )['pages'][0]['version'] );
				pages_ok( $token, 'update_page', array( 'page' => 'about', 'title' => 'About us', 'expect' => $version ) );
				wp_update_post( array( 'ID' => $about, 'post_content' => '<!-- wp:paragraph --><p>Changed by the owner</p><!-- /wp:paragraph -->' ) );
				$no = mcp_tool( $token, 'update_page', array( 'page' => 'about', 'title' => 'Ours', 'expect' => $version ) );
				truthy( ! $no['ok'] && false !== strpos( $no['text'], 'changed since' ), $no['text'] );
				$no = mcp_tool( $token, 'remove_section', array( 'page' => (string) $about, 'key' => 'hero', 'expect' => $version ) );
				truthy( ! $no['ok'] && false !== strpos( $no['text'], 'changed since' ), $no['text'] );
				truthy( isset( WPBun_AI_Builder_Mcp_Tools::get( 'set_text' )['fields']['expect'] ), 'set_text takes no expect' );
			}
		);
		check(
			'set_menu: three levels; a second menu placed in the footer gives the footer its links and is never the header\'s; list_menus says where each is; undo takes the footer menu back',
			static function (): void {
				$token = pages_token();
				$deep  = array(
					array(
						'label'    => 'Services',
						'url'      => '/services/',
						'children' => array(
							array(
								'label'    => 'Painting',
								'url'      => '/services/painting/',
								'children' => array( array( 'label' => 'Cabinets', 'url' => '/services/painting/cabinets/' ) ),
							),
						),
					),
				);
				pages_ok( $token, 'set_menu', array( 'items' => $deep ) );
				$main = get_posts( array( 'post_type' => 'wp_navigation', 'post_status' => 'publish', 'title' => 'Main menu', 'numberposts' => 1 ) )[0];
				same( 2, substr_count( $main->post_content, '<!-- wp:navigation-submenu' ), $main->post_content );
				$four = mcp_tool( $token, 'set_menu', array( 'items' => array( array( 'label' => 'A', 'url' => '/a/', 'children' => array( array( 'label' => 'B', 'url' => '/b/', 'children' => array( array( 'label' => 'C', 'url' => '/c/', 'children' => array( array( 'label' => 'D', 'url' => '/d/' ) ) ) ) ) ) ) ) ) );
				truthy( ! $four['ok'], 'a fourth level was taken' );
				$out    = pages_ok( $token, 'set_menu', array( 'menu' => 'Footer links', 'place' => 'footer', 'items' => array( array( 'label' => 'Privacy', 'url' => '/privacy/' ), array( 'label' => 'Careers', 'url' => '/careers/' ) ) ) );
				$footer = WPBun_AI_Builder_Menu_Places::footer_menu();
				truthy( null !== $footer && 'Footer links' === $footer->post_title, 'no footer menu' );
				same( array( '/privacy/', '/careers/' ), array_column( (array) WPBun_AI_Builder_Menu::footer_links(), 'href' ) );
				same( (int) $main->ID, WPBun_AI_Builder_Menu_Places::newest() );
				$groups = WPBun_AI_Builder_Menu_Places::groups();
				same( array( 'Footer links', array( 'Privacy', 'Careers' ) ), array( $groups[0]['title'], array_column( $groups[0]['links'], 'label' ) ) );
				$menus = array_column( pages_ok( $token, 'list_menus' )['menus'], 'place', 'name' );
				same( array( 'header', 'footer' ), array( $menus['Main menu'], $menus['Footer links'] ) );
				pages_ok( $token, 'set_menu', array( 'menu' => 'Footer links', 'place' => 'none', 'items' => array( array( 'label' => 'Privacy', 'url' => '/privacy/' ) ) ) );
				same( null, WPBun_AI_Builder_Menu_Places::footer_menu() );
				pages_ok( $token, 'undo_change', array( 'version' => $out['version'] ) );
				same( null, WPBun_AI_Builder_Menu_Places::footer_menu() );
				same( 'trash', get_post( $footer->ID )->post_status );
			}
		);
		check(
			'set_menu places: a footer menu is dated a second before the header\'s, not in 2000; moving the header\'s menu to the footer and undoing it gives the header its menu and the menu its date again',
			static function (): void {
				$token = pages_token();
				pages_ok( $token, 'set_menu', array( 'menu' => 'Top', 'items' => array( array( 'label' => 'Home', 'url' => '/' ) ) ) );
				$top = get_posts( array( 'post_type' => 'wp_navigation', 'post_status' => 'publish', 'title' => 'Top', 'numberposts' => 1 ) )[0];
				pages_ok( $token, 'set_menu', array( 'menu' => 'Bottom', 'place' => 'footer', 'items' => array( array( 'label' => 'Privacy', 'url' => '/privacy/' ) ) ) );
				$bottom = get_posts( array( 'post_type' => 'wp_navigation', 'post_status' => 'publish', 'title' => 'Bottom', 'numberposts' => 1 ) )[0];
				$top    = get_post( $top->ID );
				truthy( WPBun_AI_Builder_Menu_Places::OLD !== $bottom->post_date && strcmp( $bottom->post_date, $top->post_date ) < 0, $bottom->post_date . ' / ' . $top->post_date );
				same( (int) $top->ID, WPBun_AI_Builder_Menu_Places::newest() );
				$was  = $top->post_date;
				$move = pages_ok( $token, 'set_menu', array( 'menu' => 'Top', 'place' => 'footer', 'items' => array( array( 'label' => 'Home', 'url' => '/' ) ) ) );
				truthy( (int) $top->ID !== WPBun_AI_Builder_Menu_Places::newest(), 'the moved menu is still the header\'s' );
				pages_ok( $token, 'undo_change', array( 'version' => $move['version'] ) );
				same( array( $was, (int) $top->ID ), array( get_post( $top->ID )->post_date, WPBun_AI_Builder_Menu_Places::newest() ) );
			}
		);
		check(
			'batch: calls in order as one step; undo_change of one of its versions takes all back; a refused call takes the ones before back; tools a batch does not run are refused first',
			static function (): void {
				$token = pages_token();
				$about = pages_make( 'About', 'about' );
				$team  = pages_make( 'Team', 'team' );
				$calls = array(
					array( 'tool' => 'update_page', 'arguments' => array( 'page' => 'about', 'title' => 'About us' ) ),
					array( 'tool' => 'update_page', 'arguments' => array( 'page' => 'team', 'parent' => 'about', 'order' => 2 ) ),
				);
				$dry = pages_ok( $token, 'batch', array( 'calls' => $calls, 'dry_run' => true ) );
				same( array( true, null, 'About' ), array( $dry['dry_run'], $dry['version'], get_post( $about )->post_title ) );
				$out = pages_ok( $token, 'batch', array( 'calls' => $calls ) );
				same( array( 2, 2, array() ), array( count( $out['versions'] ), $out['done'], $out['left'] ) );
				same( array( 'About us', $about ), array( get_post( $about )->post_title, (int) get_post( $team )->post_parent ) );
				pages_ok( $token, 'undo_change', array( 'version' => $out['versions'][0] ) );
				same( array( 'About', 0 ), array( get_post( $about )->post_title, (int) get_post( $team )->post_parent ) );
				$bad = mcp_tool( $token, 'batch', array( 'calls' => array( $calls[0], array( 'tool' => 'update_page', 'arguments' => array( 'page' => 'no-such-page', 'title' => 'X' ) ) ) ) );
				truthy( ! $bad['ok'] && false !== strpos( $bad['text'], 'Call 2 (update_page)' ) && false !== strpos( $bad['text'], 'taken back' ), $bad['text'] );
				same( 'About', get_post( $about )->post_title );
				foreach ( array( 'publish_site', 'get_page', 'batch' ) as $not ) {
					$no = mcp_tool( $token, 'batch', array( 'calls' => array( array( 'tool' => $not, 'arguments' => array() ) ) ) );
					truthy( ! $no['ok'] && false !== strpos( $no['text'], 'a batch runs' ), $not . ': ' . $no['text'] );
				}
				$no = mcp_tool( $token, 'batch', array( 'calls' => array( array( 'tool' => 'update_page', 'arguments' => array( 'title' => 'X' ) ) ) ) );
				truthy( ! $no['ok'] && false !== strpos( $no['text'], 'Call 1' ), $no['text'] );
			}
		);
	}
);
