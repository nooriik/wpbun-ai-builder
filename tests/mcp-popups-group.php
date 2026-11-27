<?php
/**
 * Connect Claude: popups. The settings check, the tools' contract, storage with the settings in the history, undo of
 * a change and of a removal, the refusals, the ready-made designs, check_page, and what the site draws.
 *
 * @package WPBun_AI_Builder
 */

/** The body of a small popup, as Claude writes it. */
function mcp_popup_markup( string $heading = 'Get a free estimate' ): string {
	return "<!-- wp:group {\"className\":\"x-box\"} -->\n<div class=\"wp-block-group x-box\"><!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . $heading . "</h2>\n<!-- /wp:heading --><!-- wp:paragraph -->\n<p>We reply within a day.</p>\n<!-- /wp:paragraph --></div>\n<!-- /wp:group -->";
}

group(
	'connect claude: popups',
	static function (): void {
		check(
			'the settings: defaults, every kind of value checked, and a value of the wrong kind named',
			static function (): void {
				$c    = 'WPBun_AI_Builder_Popup_Settings';
				$good = $c::check( array( 'kind' => 'corner', 'delay' => 10, 'frequency' => 'days', 'days' => 3, 'show' => 'only', 'pages' => array( 4 ), 'kinds' => array( 'front' ), 'backdrop' => '#112233', 'start' => '2026-01-01', 'end' => '2026-02-01' ) );
				same( array(), $good['errors'] );
				same( array( 'corner', 10, 'days', array( 4 ) ), array( $good['settings']['kind'], $good['settings']['delay'], $good['settings']['frequency'], $good['settings']['pages'] ) );
				foreach ( array( array( 'kind' => 'sideways' ), array( 'delay' => 9000 ), array( 'delay' => '5' ), array( 'exit' => 'yes' ), array( 'backdrop' => 'red' ), array( 'pages' => array( 'home' ) ), array( 'kinds' => array( 'shop' ) ), array( 'start' => 'tomorrow' ), array( 'colour' => 'red' ), array( 'start' => '2026-03-01', 'end' => '2026-02-01' ) ) as $bad ) {
					truthy( array() !== $c::check( $bad )['errors'], 'taken: ' . json_encode( $bad ) );
				}
				same( $c::DEFAULTS, $c::clean( '{"kind":"sideways","delay":-1}' ), 'a wrong stored value is not the default' );
				same( array( 'wpbun-popup', 'wpbun-popup--corner', 'wpbun-popup--large', 'wpbun-popup--left', 'wpbun-popup--flush' ), $c::classes( array( 'kind' => 'corner', 'size' => 'large', 'corner' => 'left', 'padding' => 'none' ) + $c::DEFAULTS ) );
			}
		);
		check(
			'where a popup shows: all, only, except, kinds and dates',
			static function (): void {
				$f    = 'WPBun_AI_Builder_Popup_Front';
				$base = WPBun_AI_Builder_Popup_Settings::DEFAULTS;
				$home = array( 'id' => 3, 'kinds' => array( 'front', 'pages' ), 'today' => '2026-05-10' );
				$post = array( 'id' => 9, 'kinds' => array( 'posts' ), 'today' => '2026-05-10' );
				truthy( $f::belongs( $base, $home ) && $f::belongs( $base, $post ), 'all' );
				$only = array( 'show' => 'only', 'pages' => array( 3 ) ) + $base;
				truthy( $f::belongs( $only, $home ) && ! $f::belongs( $only, $post ), 'only' );
				$except = array( 'show' => 'except', 'kinds' => array( 'posts' ) ) + $base;
				truthy( $f::belongs( $except, $home ) && ! $f::belongs( $except, $post ), 'except' );
				truthy( ! $f::belongs( array( 'start' => '2026-06-01' ) + $base, $home ) && ! $f::belongs( array( 'end' => '2026-05-09' ) + $base, $home ) && $f::belongs( array( 'start' => '2026-05-10', 'end' => '2026-05-10' ) + $base, $home ), 'dates' );
				same( array( 'frequency' => 'days', 'kind' => 'bottom', 'delay' => 5, 'days' => 7, 'exit' => true, 'load' => false ), $f::from_classes( 'wpbun-popup wpbun-popup--bottom wpbun-popup-delay-5 wpbun-popup-exit wpbun-popup-days-7' ) );
			}
		);
		check(
			'set_popup makes a popup kept with its settings, list_popups and get_popup read it, a change is one version that undo_change takes back',
			static function (): void {
				mcp_design();
				$token = mcp_token( array( 'read', 'edit', 'build', 'publish' ) );
				$made  = mcp_tool( $token, 'set_popup', array( 'name' => 'estimate', 'markup' => mcp_popup_markup(), 'css' => '.section h2{margin:0}', 'settings' => array( 'kind' => 'modal', 'delay' => 8 ) ) );
				truthy( $made['ok'], $made['text'] );
				$post = WPBun_AI_Builder_Popup_Store::find( 'estimate' );
				truthy( null !== $post && 'publish' === $post->post_status && WPBun_AI_Builder_Options::POSTS_POPUP === $post->post_type, 'not kept as a live popup' );
				same( 8, WPBun_AI_Builder_Popup_Store::settings( $post )['delay'] );
				truthy( false !== strpos( $post->post_content, '"wpbunCss":".section h2{margin:0}"' ), $post->post_content );
				truthy( is_string( $made['data']['version'] ), 'no version' );
				$list = mcp_tool( $token, 'list_popups' );
				same( array( 'estimate', 'modal', true ), array( $list['data']['popups'][0]['name'], $list['data']['popups'][0]['kind'], $list['data']['popups'][0]['on'] ) );
				$read = mcp_tool( $token, 'get_popup', array( 'name' => 'estimate' ) );
				truthy( $read['ok'] && '.section h2{margin:0}' === $read['data']['css'] && 8 === $read['data']['settings']['delay'], $read['text'] );
				$change = mcp_tool( $token, 'set_popup', array( 'name' => 'estimate', 'settings' => array( 'delay' => 0, 'scroll' => 50 ) ) );
				truthy( $change['ok'], $change['text'] );
				same( array( 0, 50, 'modal' ), array( WPBun_AI_Builder_Popup_Store::settings( $post )['delay'], WPBun_AI_Builder_Popup_Store::settings( $post )['scroll'], WPBun_AI_Builder_Popup_Store::settings( $post )['kind'] ), 'what was not sent changed' );
				$undo = mcp_tool( $token, 'undo_change', array( 'version' => $change['data']['version'] ) );
				truthy( $undo['ok'], $undo['text'] );
				same( array( 8, 0 ), array( WPBun_AI_Builder_Popup_Store::settings( $post )['delay'], WPBun_AI_Builder_Popup_Store::settings( $post )['scroll'] ), 'undo did not bring the settings back' );
			}
		);
		check(
			'remove_popup needs the permission to publish; it moves the popup to the bin and undo brings it back on',
			static function (): void {
				mcp_design();
				WPBun_AI_Builder_Popup_Store::write( 0, 'estimate', 'Estimate', mcp_popup_markup(), WPBun_AI_Builder_Popup_Settings::DEFAULTS, true );
				$no = mcp_tool( mcp_token( array( 'read', 'edit', 'build' ) ), 'remove_popup', array( 'name' => 'estimate' ) );
				truthy( ! $no['ok'], 'a connection without publish removed a popup' );
				$token = mcp_token( array( 'read', 'edit', 'build', 'publish' ) );
				$gone  = mcp_tool( $token, 'remove_popup', array( 'name' => 'estimate' ) );
				truthy( $gone['ok'], $gone['text'] );
				same( null, WPBun_AI_Builder_Popup_Store::find( 'estimate' ) );
				$back = mcp_tool( $token, 'undo_change', array( 'version' => $gone['data']['version'] ) );
				truthy( $back['ok'], $back['text'] );
				$post = WPBun_AI_Builder_Popup_Store::find( 'estimate' );
				truthy( null !== $post && 'publish' === $post->post_status, 'undo did not bring it back on' );
			}
		);
		check(
			'refusals: a bad name, bad settings, markup with a script or the popup class, a new popup without a body, on without publish, markup without build',
			static function (): void {
				mcp_design();
				$token = mcp_token( array( 'read', 'edit', 'build', 'publish' ) );
				foreach (
					array(
						array( 'name' => 'Big Offer!', 'markup' => mcp_popup_markup() ),
						array( 'name' => 'x', 'markup' => mcp_popup_markup(), 'settings' => array( 'kind' => 'sideways' ) ),
						array( 'name' => 'x', 'markup' => mcp_popup_markup( '<script>alert(1)</script>' ) ),
						array( 'name' => 'x', 'markup' => str_replace( 'x-box', 'wpbun-popup', mcp_popup_markup() ) ),
						array( 'name' => 'empty' ),
						array( 'name' => 'x', 'design' => 'offer' ),
					) as $bad
				) {
					$out = mcp_tool( $token, 'set_popup', $bad );
					truthy( ! $out['ok'], 'taken: ' . json_encode( $bad ) );
				}
				same( null, WPBun_AI_Builder_Popup_Store::find( 'x' ) );
				$draft = mcp_token( array( 'read', 'edit', 'build' ) );
				truthy( ! mcp_tool( $draft, 'set_popup', array( 'name' => 'y', 'markup' => mcp_popup_markup(), 'on' => true ) )['ok'], 'on without publish' );
				$off = mcp_tool( $draft, 'set_popup', array( 'name' => 'y', 'markup' => mcp_popup_markup() ) );
				truthy( $off['ok'] && 'draft' === WPBun_AI_Builder_Popup_Store::find( 'y' )->post_status && false !== strpos( $off['text'], 'off' ), $off['text'] );
				truthy( ! mcp_tool( mcp_token( array( 'read', 'edit' ) ), 'set_popup', array( 'name' => 'z', 'markup' => mcp_popup_markup() ) )['ok'], 'markup without build' );
			}
		);
		check(
			'the ready-made designs pass the checks, and the guide\'s examples are valid set_popup arguments',
			static function (): void {
				mcp_design();
				$token = mcp_token( array( 'read', 'edit', 'build', 'publish' ) );
				foreach ( array( 'estimate', 'newsletter', 'bar' ) as $design ) {
					$out = mcp_tool( $token, 'set_popup', array( 'name' => 'd-' . $design, 'design' => $design ) );
					truthy( $out['ok'], $design . ': ' . $out['text'] );
				}
				same( 'corner', WPBun_AI_Builder_Popup_Store::settings( WPBun_AI_Builder_Popup_Store::find( 'd-newsletter' ) )['kind'], 'a design\'s settings were not used' );
				truthy( false !== strpos( WPBun_AI_Builder_Popup_Store::find( 'd-estimate' )->post_content, '<!-- wp:wpbun/contact-form' ), 'the estimate design has no form' );
				$guide = WPBun_AI_Builder_Mcp_Guide_Popups::part();
				truthy( false !== strpos( $guide['opening']['frequency'], 'no cookie' ) && 5 === count( $guide['examples'] ), 'the guide' );
				$bar = $guide['examples']['bottom bar'];
				$out = mcp_tool( $token, 'set_popup', array_intersect_key( $bar, array_flip( array( 'name', 'markup', 'css', 'settings' ) ) ) );
				truthy( $out['ok'], $out['text'] );
				// The callback form: only a phone after the name, the phone required, the button in its own colour.
				$call = $guide['examples']['callback form: name and phone only, phone required, in the brand colour'];
				$out  = mcp_tool( $token, 'set_popup', array_intersect_key( $call, array_flip( array( 'name', 'design', 'texts', 'settings' ) ) ) );
				truthy( $out['ok'], $out['text'] );
				$form = (string) WPBun_AI_Builder_Popup_Store::find( 'callback' )->post_content;
				truthy( false !== strpos( $form, '"showPhone":true' ) && false !== strpos( $form, '"requirePhone":true' ) && false !== strpos( $form, '"showEmail":false' ), $form );
				// The quote form: a list to pick from, hints, a consent box and its own recipient.
				$quote = $guide['examples']['quote form: a list to pick from, hints, a consent box, its own recipient'];
				$out   = mcp_tool( $token, 'set_popup', array_intersect_key( $quote, array_flip( array( 'name', 'design', 'texts', 'settings' ) ) ) );
				truthy( $out['ok'], $out['text'] );
				preg_match( '#<!-- wp:wpbun/contact-form (\{.*?\}) /-->#', (string) WPBun_AI_Builder_Popup_Store::find( 'quote' )->post_content, $m );
				$attrs = json_decode( $m[1] ?? '{}', true );
				same( array( true, true, true, true, "Interior painting\nExterior painting\nWallpaper", 'quotes@example.com', 'you@example.com', 'Pick a job' ), array( $attrs['showTopic'] ?? null, $attrs['requireTopic'] ?? null, $attrs['showConsent'] ?? null, $attrs['requireEmail'] ?? null, $attrs['topics'] ?? null, $attrs['recipient'] ?? null, $attrs['emailPlaceholder'] ?? null, $attrs['topicPlaceholder'] ?? null ), json_encode( $attrs ) );
				foreach ( array( array( 'recipient' => 'not mail' ), array( 'placeholders' => 'colour: red' ) ) as $bad ) {
					$out = mcp_tool( $token, 'set_popup', array( 'name' => 'quote-bad', 'design' => 'estimate', 'texts' => $bad ) );
					truthy( ! $out['ok'] && false !== strpos( $out['text'], 'texts.' . key( $bad ) ), $out['text'] );
				}
			}
		);
		check(
			'check_page lists the popups of a page and flags one without a heading, one nothing opens and more than one on load',
			static function (): void {
				mcp_design();
				$page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Prices', 'post_name' => 'prices', 'post_content' => '<!-- wp:paragraph --><p>Prices</p><!-- /wp:paragraph -->' ) );
				$post = get_post( $page );
				WPBun_AI_Builder_Popup_Store::write( 0, 'quiet', 'Quiet', "<!-- wp:paragraph -->\n<p>No heading</p>\n<!-- /wp:paragraph -->", WPBun_AI_Builder_Popup_Settings::DEFAULTS, true );
				WPBun_AI_Builder_Popup_Store::write( 0, 'loud', 'Loud', mcp_popup_markup(), array( 'load' => true, 'kind' => 'bottom' ) + WPBun_AI_Builder_Popup_Settings::DEFAULTS, true );
				WPBun_AI_Builder_Popup_Store::write( 0, 'loud-two', 'Loud two', mcp_popup_markup(), array( 'load' => true, 'show' => 'except', 'pages' => array( $page ) ) + WPBun_AI_Builder_Popup_Settings::DEFAULTS, true );
				$out   = WPBun_AI_Builder_Mcp_Popup_Check::page( $post, (string) do_blocks( $post->post_content ) );
				$names = array_column( $out['popups'], 'name' );
				truthy( in_array( 'quiet', $names, true ) && in_array( 'loud', $names, true ) && ! in_array( 'loud-two', $names, true ), json_encode( $names ) );
				$text = implode( "\n", $out['problems'] );
				truthy( false !== strpos( $text, 'Popup quiet has no heading' ) && false !== strpos( $text, 'Nothing opens popup quiet' ), $text );
				WPBun_AI_Builder_Popup_Store::write( (int) WPBun_AI_Builder_Popup_Store::find( 'loud-two' )->ID, 'loud-two', 'Loud two', mcp_popup_markup(), array( 'load' => true ) + WPBun_AI_Builder_Popup_Settings::DEFAULTS, true );
				truthy( false !== strpos( implode( "\n", WPBun_AI_Builder_Mcp_Popup_Check::page( $post, '' )['problems'] ), 'popups open on load' ), 'two on load passed' );
			}
		);
		check(
			'the site draws a popup hidden, with its kind, its data for the script and its name as the anchor; a section that is a popup is hidden too',
			static function (): void {
				WPBun_AI_Builder_Popup_Store::write( 0, 'loud', 'Loud', mcp_popup_markup(), array( 'load' => true, 'kind' => 'bottom' ) + WPBun_AI_Builder_Popup_Settings::DEFAULTS, true );
				$post = WPBun_AI_Builder_Popup_Store::find( 'loud' );
				$html = WPBun_AI_Builder_Popup_Front::draw( $post, WPBun_AI_Builder_Popup_Store::settings( $post ) );
				truthy( 0 === strpos( $html, '<div id="popup-loud" class="wpbun-popup wpbun-popup--bottom" data-wpbun-popup="' ) && false !== strpos( $html, ' hidden><div class="wp-block-group x-box">' ), $html );
				truthy( false !== strpos( $html, '&quot;load&quot;:true' ), $html );
				$section = WPBun_AI_Builder_Popup_Front::section( '<style>.x{}</style><div class="wp-block-group wpbun-popup" id="popup-p"><p>x</p></div>', array( 'attrs' => array( 'className' => 'wpbun-popup wpbun-popup-delay-4' ) ) );
				truthy( 1 === preg_match( '#^<style>\.x\{\}</style><div data-wpbun-popup="[^"]*&quot;delay&quot;:4[^"]*" hidden class=#', $section ), $section );
				$js = (string) file_get_contents( WPBUN_AI_BUILDER_DIR . '/assets/src/popup/popup.js' );
				foreach ( array( "'role', 'dialog'", "'aria-modal', 'true'", "'Escape'", 'trap( event )', 'opener.focus', 'wpbun-popup-locked', 'sessionStorage', 'localStorage', 'wpbun-form-sent', '(pointer: fine)', 'sendBeacon' ) as $needle ) {
					truthy( false !== strpos( $js, $needle ), 'popup.js lacks ' . $needle );
				}
				$css = (string) file_get_contents( WPBUN_AI_BUILDER_DIR . '/assets/src/popup/popup.css' );
				truthy( false !== strpos( $css, '.wpbun-popup[hidden]' ) && false !== strpos( $css, 'prefers-reduced-motion: no-preference' ), 'popup.css' );
			}
		);
		check(
			'the history holds a popup\'s settings with its body, labels it, and counts it as site-wide',
			static function (): void {
				WPBun_AI_Builder_Popup_Store::write( 0, 'loud', 'Loud', mcp_popup_markup(), array( 'load' => true ) + WPBun_AI_Builder_Popup_Settings::DEFAULTS, true );
				$post  = WPBun_AI_Builder_Popup_Store::find( 'loud' );
				$state = WPBun_AI_Builder_History_State::state( 'post:' . $post->ID );
				truthy( isset( $state['popup'] ) && false !== strpos( $state['popup'], '"load":true' ), json_encode( $state ) );
				$other          = $state;
				$other['popup'] = '{}';
				truthy( WPBun_AI_Builder_History_State::differs( $state, $other, 'content' ), 'a change of settings alone is not a change' );
				same( 'the popup Loud', WPBun_AI_Builder_History_Labels::label( 'post:' . $post->ID ) );
				truthy( in_array( WPBun_AI_Builder_Options::POSTS_POPUP, WPBun_AI_Builder_History_State::SITE_TYPES, true ), 'site types' );
			}
		);
		check(
			'ready-made forms: the estimate asks for a phone, fields and required come from texts, the newsletter has no message, the button can take a colour',
			static function (): void {
				$est = WPBun_AI_Builder_Popup_Designs::make( 'estimate', array() );
				truthy( false !== strpos( $est['markup'], '"showPhone":true' ) && false !== strpos( $est['markup'], '"showMessage":true' ), $est['markup'] );
				$own = WPBun_AI_Builder_Popup_Designs::make( 'estimate', array( 'fields' => 'phone, place', 'required' => 'phone', 'button_colour' => '#2F92FA' ) );
				truthy( false !== strpos( $own['markup'], '"showEmail":false' ) && false !== strpos( $own['markup'], '"requirePhone":true' ) && false !== strpos( $own['markup'], '"showMessage":false' ), $own['markup'] );
				truthy( false !== strpos( $own['css'], 'background:#2f92fa' ), 'the colour is not in the css' );
				$news = WPBun_AI_Builder_Popup_Designs::make( 'newsletter', array() );
				truthy( false !== strpos( $news['markup'], '"showMessage":false' ) && false !== strpos( $news['markup'], '"requireEmail":true' ), $news['markup'] );
				truthy( is_wp_error( WPBun_AI_Builder_Popup_Designs::make( 'estimate', array( 'button_colour' => 'blue' ) ) ), 'a wrong colour was taken' );
				$f = WPBun_AI_Builder_Contact_Form_Check::fields( array( 'showMessage' => false ) );
				same( array( false, false ), $f['message'] );
				same( array( true, true ), WPBun_AI_Builder_Contact_Form_Check::fields( array() )['message'] );
			}
		);
		check(
			'the Popups screen: the designs on Add new start valid popups, a card says how it opens and where, a save in the block editor is one version by the owner',
			static function (): void {
				mcp_design();
				$offer = WPBun_AI_Builder_Popups_Designs_Offer::all();
				same( array( 'blank', 'estimate', 'newsletter', 'offer', 'bar', 'lightbox' ), array_keys( $offer ) );
				foreach ( $offer as $key => $design ) {
					if ( ! $design['ready'] ) {
						continue;
					}
					$made = WPBun_AI_Builder_Popups_Designs_Offer::make( $key );
					truthy( ! is_wp_error( $made ) && 0 === strpos( $made['content'], '<!-- wp:group' ), $key . ': ' . ( is_wp_error( $made ) ? $made->get_error_message() : $made['content'] ) );
				}
				truthy( is_wp_error( WPBun_AI_Builder_Popups_Designs_Offer::make( 'nope' ) ), 'an unknown design was taken' );
				$settings = array( 'delay' => 20, 'exit' => true, 'show' => 'only', 'pages' => array( 3, 4 ), 'start' => '2026-12-01' ) + WPBun_AI_Builder_Popup_Settings::DEFAULTS;
				same( 'Opens from a link, after 20 s, when leaving', WPBun_AI_Builder_Popups_Cards::opens( $settings ) );
				same( 'Only on 2 pages or kinds, 2026-12-01 to …', WPBun_AI_Builder_Popups_Cards::where( $settings ) );
				$id   = WPBun_AI_Builder_Popup_Store::write( 0, 'saved', 'Saved', mcp_popup_markup(), WPBun_AI_Builder_Popup_Settings::DEFAULTS, false );
				$card = WPBun_AI_Builder_Popups_Cards::card( get_post( $id ) );
				truthy( ! $card['on'] && 'Centred box' === $card['kind_label'] && false !== strpos( $card['preview'], 'wpbun_popup_preview=' . $id ), json_encode( $card ) );
				$count = WPBun_AI_Builder_History_Store::count();
				WPBun_AI_Builder_Popups_Editor::before( (object) array( 'ID' => $id ), null );
				WPBun_AI_Builder_Popup_Store::write( $id, 'saved', 'Saved', mcp_popup_markup( 'A new heading' ), WPBun_AI_Builder_Popup_Settings::DEFAULTS, false );
				WPBun_AI_Builder_Popups_Editor::after( get_post( $id ), null, false );
				same( $count + 1, WPBun_AI_Builder_History_Store::count(), 'the save made no version' );
				$all  = WPBun_AI_Builder_History_Store::all();
				$last = end( $all );
				same( array( 'you', 'Popup changed in the editor: Saved' ), array( $last['by'], $last['changes'][0] ?? '' ) );
				WPBun_AI_Builder_Popups_Editor::after( get_post( $id ), null, false );
				same( $count + 1, WPBun_AI_Builder_History_Store::count(), 'a save without its state before made a version' );
			}
		);
	}
);
