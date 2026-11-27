<?php
/**
 * Connect Claude: what the tools answer matches what they promise. Every tool that writes answers its outputSchema,
 * a dry run too; the limits of set_page_seo are the ones the server keeps; a popup linked from the header, the
 * footer or a page is not called unreachable.
 *
 * @package WPBun_AI_Builder
 */

/** Arguments a schema accepts, the smallest of each kind; only the required fields. */
function mcp_answers_sample( array $schema ) {
	if ( isset( $schema['enum'] ) ) {
		return $schema['enum'][0];
	}
	$type = is_array( $schema['type'] ?? null ) ? $schema['type'][0] : ( $schema['type'] ?? 'string' );
	switch ( $type ) {
		case 'integer':
		case 'number':
			return max( 1, (int) ( $schema['minimum'] ?? 1 ) );
		case 'boolean':
			return false;
		case 'array':
			return array_fill( 0, max( 1, (int) ( $schema['minItems'] ?? 1 ) ), mcp_answers_sample( (array) ( $schema['items'] ?? array() ) ) );
		case 'object':
			$out = array();
			foreach ( (array) ( $schema['required'] ?? array() ) as $field ) {
				$out[ $field ] = mcp_answers_sample( (array) ( $schema['properties'][ $field ] ?? array() ) );
			}
			return $out;
	}

	return str_repeat( 'x', max( 1, (int) ( $schema['minLength'] ?? 1 ) ) );
}

/** Why a value does not match a JSON schema (type, required, properties, items); '' when it does. */
function mcp_answers_mismatch( array $schema, $value, string $at = 'answer' ): string {
	if ( isset( $schema['type'] ) ) {
		$kinds = (array) $schema['type'];
		$is    = array(
			'object'  => ( is_array( $value ) && ( array() === $value || array_keys( $value ) !== range( 0, count( $value ) - 1 ) ) ) || $value instanceof stdClass,
			'array'   => is_array( $value ) && ( array() === $value || array_keys( $value ) === range( 0, count( $value ) - 1 ) ),
			'string'  => is_string( $value ),
			'boolean' => is_bool( $value ),
			'integer' => is_int( $value ),
			'number'  => is_int( $value ) || is_float( $value ),
			'null'    => null === $value,
		);
		$match = false;
		foreach ( $kinds as $kind ) {
			$match = $match || ! empty( $is[ $kind ] );
		}
		if ( ! $match ) {
			return $at . ' is not ' . implode( ' or ', $kinds ) . ': ' . json_encode( $value );
		}
	}
	$value = $value instanceof stdClass ? (array) $value : $value;
	foreach ( (array) ( $schema['required'] ?? array() ) as $field ) {
		if ( ! is_array( $value ) || ! array_key_exists( $field, $value ) ) {
			return $at . ' has no required property \'' . $field . '\'';
		}
	}
	foreach ( (array) ( $schema['properties'] ?? array() ) as $field => $inner ) {
		if ( is_array( $value ) && array_key_exists( $field, $value ) ) {
			$why = mcp_answers_mismatch( (array) $inner, $value[ $field ], $at . '.' . $field );
			if ( '' !== $why ) {
				return $why;
			}
		}
	}
	if ( isset( $schema['items'] ) && is_array( $value ) ) {
		foreach ( $value as $i => $item ) {
			$why = mcp_answers_mismatch( (array) $schema['items'], $item, $at . '[' . $i . ']' );
			if ( '' !== $why ) {
				return $why;
			}
		}
	}

	return '';
}

/** Call a tool and check a successful answer against the tool's outputSchema. Returns the call. */
function mcp_answers_call( string $token, string $name, array $arguments ): array {
	$out = mcp_tool( $token, $name, $arguments );
	if ( $out['ok'] ) {
		$entry = WPBun_AI_Builder_Mcp_Tools::entry( $name, WPBun_AI_Builder_Mcp_Tools::get( $name ) );
		$why   = mcp_answers_mismatch( $entry['outputSchema'], $out['data'] );
		truthy( '' === $why, $name . ' ' . json_encode( $arguments ) . ': ' . $why . ' — ' . substr( $out['text'], 0, 300 ) );
	}

	return $out;
}

if ( ! function_exists( 'wp_upload_dir' ) ) {
	/** Test stub: the uploads folder is a temporary folder. */
	function wp_upload_dir() {
		$dir = sys_get_temp_dir() . '/wpbun-answers-uploads-' . getmypid();

		return array( 'path' => $dir, 'url' => 'https://example.test/wp-content/uploads', 'basedir' => $dir, 'baseurl' => 'https://example.test/wp-content/uploads' );
	}
}
if ( ! function_exists( 'wp_mkdir_p' ) ) {
	/** Test stub of wp_mkdir_p(). */
	function wp_mkdir_p( $dir ) {
		return is_dir( $dir ) || mkdir( $dir, 0777, true );
	}
}
if ( ! function_exists( 'trailingslashit' ) ) {
	/** Test stub of trailingslashit(). */
	function trailingslashit( $value ) {
		return rtrim( (string) $value, '/\\' ) . '/';
	}
}
if ( ! function_exists( 'wp_generate_password' ) ) {
	/** Test stub of wp_generate_password(). */
	function wp_generate_password( $length = 12, $special = true ) {
		return substr( bin2hex( random_bytes( $length ) ), 0, $length );
	}
}
if ( ! function_exists( 'wp_add_inline_style' ) ) {
	/** Test stub: the inline styles are kept by handle. */
	function wp_add_inline_style( $handle, $css ) {
		$GLOBALS['mcp_answers_inline'][ $handle ] = ( $GLOBALS['mcp_answers_inline'][ $handle ] ?? '' ) . $css;

		return true;
	}
}
if ( ! function_exists( 'wp_register_style' ) ) {
	/** Test stub of wp_register_style(). */
	function wp_register_style( $handle, $src = '', $deps = array(), $ver = false, $media = 'all' ) {
		return true;
	}
}

/** A real PNG in the media library, wide like a logo. */
function mcp_answers_logo(): int {
	$file = sys_get_temp_dir() . '/wpbun-answers-' . getmypid() . '.png';
	$img  = imagecreatetruecolor( 878, 150 );
	imagefilledrectangle( $img, 10, 12, 129, 139, imagecolorallocate( $img, 30, 90, 160 ) );
	imagepng( $img, $file );
	$id = wp_insert_post( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_title' => 'logo', 'post_name' => 'logo', 'post_mime_type' => 'image/png' ) );
	update_post_meta( $id, '_wp_attachment_metadata', array( 'width' => 878, 'height' => 150 ) );
	update_post_meta( $id, '_wp_attached_file', $file );

	return $id;
}

group(
	'connect claude: answers match their schemas',
	static function (): void {
		check(
			'every tool that writes: a dry run with its required fields answers what its outputSchema requires (ok, changed, version, warnings)',
			static function (): void {
				mcp_design();
				$token = mcp_token( array( 'read', 'edit', 'build', 'publish', 'addons' ) );
				$tried = 0;
				foreach ( WPBun_AI_Builder_Mcp_Tools::all() as $name => $tool ) {
					if ( 'read' === $tool['kind'] ) {
						continue;
					}
					$input              = WPBun_AI_Builder_Mcp_Tools::input( $tool );
					$arguments          = mcp_answers_sample( $input );
					$arguments['dry_run'] = true;
					mcp_answers_call( $token, (string) $name, $arguments );
					++$tried;
				}
				truthy( $tried > 20, 'only ' . $tried . ' writing tools' );
			}
		);
		check(
			'set_site_icon: the dry run of a crop answers version null with its preview, nothing is set',
			static function (): void {
				mcp_design();
				$token = mcp_token( array( 'read', 'edit', 'build' ) );
				$logo  = mcp_answers_logo();
				$dry   = mcp_answers_call( $token, 'set_site_icon', array( 'image' => $logo, 'crop' => array( 'mode' => 'auto' ), 'pad' => array( 'colour' => 'transparent' ), 'dry_run' => true ) );
				truthy( $dry['ok'] && array_key_exists( 'version', $dry['data'] ) && null === $dry['data']['version'] && '' !== (string) ( $dry['data']['preview'] ?? '' ), $dry['text'] );
				same( 0, (int) get_option( 'site_icon', 0 ), 'a dry run set the icon' );
			}
		);
		check(
			'set_page_seo and home_description: 155 characters in the schema, the description of the tool and the refusal',
			static function (): void {
				mcp_design();
				$token = mcp_token();
				$tool  = WPBun_AI_Builder_Mcp_Tools::get( 'set_page_seo' );
				same( WPBun_AI_Builder_Seo_Text::DESCRIPTION_CHARS, $tool['fields']['description']['maxLength'] );
				same( 155, WPBun_AI_Builder_Seo_Text::DESCRIPTION_CHARS );
				truthy( false !== strpos( $tool['about'], '155' ) && false === strpos( $tool['about'], '160' ), $tool['about'] );
				$page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'About', 'post_name' => 'about', 'post_content' => '<!-- wp:paragraph --><p>About us</p><!-- /wp:paragraph -->' ) );
				$long = mcp_tool( $token, 'set_page_seo', array( 'page' => (string) $page, 'description' => str_repeat( 'Painting ', 17 ) . 'abc' ) );
				truthy( ! $long['ok'] && false !== strpos( $long['text'], '155' ), $long['text'] );
				$fits = mcp_tool( $token, 'set_page_seo', array( 'page' => (string) $page, 'description' => substr( 'House painting in Morris County: interiors, exteriors and cabinets by a family crew with fifteen years of local work, free estimates in two days.', 0, 155 ) ) );
				truthy( $fits['ok'], $fits['text'] );
				$home = mcp_tool( mcp_token( array( 'read', 'edit', 'settings' ) ), 'set_site_seo', array( 'settings' => array( 'home_description' => str_repeat( 'a', 156 ) ) ) );
				truthy( ! $home['ok'] && false !== strpos( $home['text'], '155' ), $home['text'] );
			}
		);
		check(
			'set_popup: a link to #popup-name in the header, the footer or a page counts as a way to open it',
			static function (): void {
				mcp_design();
				$token = mcp_token( array( 'read', 'edit', 'build', 'publish' ) );
				$first = mcp_tool( $token, 'set_popup', array( 'name' => 'estimate', 'markup' => mcp_popup_markup() ) );
				truthy( $first['ok'] && false !== strpos( $first['text'], 'Nothing opens this popup' ), $first['text'] );
				$header = WPBun_AI_Builder_Edit_Target::find( array( 'part' => 'header' ) );
				truthy( ! is_wp_error( $header ), 'no header' );
				wp_insert_post( array( 'post_type' => 'wp_template_part', 'post_status' => 'publish', 'post_title' => 'Header', 'post_name' => 'header', 'post_content' => $header->content() . "\n<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"#popup-estimate\">Free estimate</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->" ) );
				$again = mcp_tool( $token, 'set_popup', array( 'name' => 'estimate', 'markup' => mcp_popup_markup() ) );
				truthy( $again['ok'] && false === strpos( $again['text'], 'Nothing opens this popup' ), $again['text'] );
				wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Prices', 'post_name' => 'prices', 'post_content' => '<!-- wp:paragraph --><p><a href="/#popup-callback">Call me back</a></p><!-- /wp:paragraph -->' ) );
				$page = mcp_tool( $token, 'set_popup', array( 'name' => 'callback', 'markup' => mcp_popup_markup() ) );
				truthy( $page['ok'] && false === strpos( $page['text'], 'Nothing opens this popup' ), $page['text'] );
				$near = mcp_tool( $token, 'set_popup', array( 'name' => 'estim', 'markup' => mcp_popup_markup() ) );
				truthy( false !== strpos( $near['text'], 'Nothing opens this popup' ), 'a link to #popup-estimate counted for "estim": ' . $near['text'] );
			}
		);
	}
);

group(
	'connect claude: custom sections in create_page, and where add_section puts a section',
	static function (): void {
		check(
			'create_page takes "custom" sections beside the design\'s, refuses a bad one by its place, and add_section goes first or before a key',
			static function (): void {
				mcp_design();
				$token  = mcp_token( array( 'read', 'edit', 'build', 'publish' ) );
				$hero   = array( 'section' => 'hero-statement', 'content' => array( 'title' => 'House painting in Morris County', 'text' => 'Interiors, exteriors and cabinets.' ) );
				$custom = array( 'section' => 'custom', 'content' => array( 'markup' => mcp_custom(), 'css' => '.section h2{margin:0}' ) );
				$bad    = array( 'section' => 'custom', 'content' => array( 'markup' => mcp_custom( '<script>x</script>' ) ) );
				$refused = mcp_answers_call( $token, 'create_page', array( 'path' => 'offer', 'title' => 'Offer', 'sections' => array( $hero, $bad ) ) );
				truthy( ! $refused['ok'] && false !== strpos( $refused['text'], 'Section 2 (custom)' ) && false !== strpos( $refused['text'], '<script>' ), $refused['text'] );
				$dry = mcp_answers_call( $token, 'create_page', array( 'path' => 'offer', 'title' => 'Offer', 'sections' => array( $hero, $custom ), 'dry_run' => true ) );
				truthy( $dry['ok'], $dry['text'] );
				$made = mcp_answers_call( $token, 'create_page', array( 'path' => 'offer', 'title' => 'Offer', 'sections' => array( $hero, $custom ) ) );
				truthy( $made['ok'], $made['text'] );
				$page = get_page_by_path( 'offer', OBJECT, 'page' );
				truthy( $page instanceof WP_Post && false !== strpos( $page->post_content, '"wpbunCss"' ) && false !== strpos( $page->post_content, '"wpbun":"offer.custom"' ), $page instanceof WP_Post ? substr( $page->post_content, -400 ) : 'no page' );
				$only = mcp_answers_call( $token, 'create_page', array( 'path' => 'promo', 'title' => 'Promo', 'sections' => array( $custom ) ) );
				truthy( $only['ok'], 'a page of custom sections only: ' . $only['text'] );
				$first = mcp_answers_call( $token, 'add_section', $custom + array( 'page' => 'offer', 'position' => 'first' ) );
				truthy( $first['ok'], $first['text'] );
				$blocks = array_values( array_filter( parse_blocks( get_page_by_path( 'offer', OBJECT, 'page' )->post_content ), static fn( $b ) => null !== $b['blockName'] ) );
				same( $first['data']['key'], $blocks[0]['attrs']['metadata']['wpbun'] ?? '', 'position first' );
				$before = mcp_answers_call( $token, 'add_section', $custom + array( 'page' => 'offer', 'before' => 'offer.custom' ) );
				truthy( $before['ok'], $before['text'] );
				$keys = array();
				foreach ( parse_blocks( get_page_by_path( 'offer', OBJECT, 'page' )->post_content ) as $b ) {
					$keys[] = $b['attrs']['metadata']['wpbun'] ?? '';
				}
				$keys = array_values( array_filter( $keys ) );
				same( array_search( 'offer.custom', $keys, true ) - 1, array_search( $before['data']['key'], $keys, true ), 'before: ' . json_encode( $keys ) );
				$both = mcp_tool( $token, 'add_section', $custom + array( 'page' => 'offer', 'position' => 'first', 'after' => 'offer.custom' ) );
				truthy( ! $both['ok'] && false !== strpos( $both['text'], 'Give one of after, before or position' ), $both['text'] );
			}
		);
	}
);

group(
	'connect claude: a header written by hand',
	static function (): void {
		check(
			'sticky_header reaches a header written with set_component, the other options are named as not reaching it, and set_menu takes dropdowns',
			static function (): void {
				mcp_design();
				$token  = mcp_token( array( 'read', 'edit', 'build' ) );
				$header = mcp_tool( $token, 'set_component', array( 'component' => 'header', 'markup' => mcp_custom( "<!-- wp:navigation /-->\n" ), 'css' => '.section .wp-block-navigation a{text-decoration:none}' ) );
				truthy( $header['ok'], $header['text'] );
				$sticky = mcp_tool( $token, 'set_header_footer', array( 'sticky_header' => true ) );
				truthy( $sticky['ok'] && array() === $sticky['data']['warnings'], $sticky['text'] );
				$wide = mcp_tool( $token, 'set_header_footer', array( 'logo_width' => 180 ) );
				truthy( $wide['ok'] && false !== strpos( implode( ' ', $wide['data']['warnings'] ), 'logo_width do not reach it' ), $wide['text'] );
				$GLOBALS['mcp_answers_inline'] = array();
				WPBun_AI_Builder_Part_Options::enqueue();
				$css = (string) ( $GLOBALS['mcp_answers_inline'][ WPBun_AI_Builder_Part_Options::STYLE ] ?? '' );
				truthy( false !== strpos( $css, '.wp-site-blocks > header.wp-block-template-part,' ) && false !== strpos( $css, 'position:sticky' ), $css );
				$menu = mcp_answers_call(
					$token,
					'set_menu',
					array(
						'items' => array(
							array( 'label' => 'Home', 'url' => '/' ),
							array(
								'label'    => 'Services',
								'url'      => '/services/',
								'children' => array( array( 'label' => 'Interior painting', 'url' => '/services/interior/' ), array( 'label' => 'Cabinets', 'url' => '/services/cabinets/' ) ),
							),
						),
					)
				);
				truthy( $menu['ok'], $menu['text'] );
				$nav = get_posts( array( 'post_type' => 'wp_navigation', 'post_status' => 'any', 'numberposts' => 1 ) );
				truthy( array() !== $nav && false !== strpos( $nav[0]->post_content, 'wp:navigation-submenu' ) && false !== strpos( $nav[0]->post_content, 'Cabinets' ), array() === $nav ? 'no menu' : $nav[0]->post_content );
				$bad = mcp_tool( $token, 'set_menu', array( 'items' => array( array( 'label' => 'Services', 'url' => '/s/', 'children' => array( array( 'label' => 'x' ) ) ) ) ) );
				truthy( ! $bad['ok'] && false !== strpos( $bad['text'], 'items[1].children[1] needs a page or a url' ), $bad['text'] );
			}
		);
	}
);

group(
	'connect claude: set_look says when the brand colour is shown darker',
	static function (): void {
		check(
			'set_look: "adjusted" names the colour asked and the one small text shows, and the guide says so',
			static function (): void {
				$design = mcp_design();
				$out    = mcp_answers_call( mcp_token( array( 'read', 'build' ) ), 'set_look', array( 'primary' => '#2f92fa', 'dry_run' => true ) );
				truthy( $out['ok'], $out['text'] );
				$adjusted = (array) ( $out['data']['adjusted'] ?? array() );
				same( '#2f92fa', $adjusted['asked'] ?? null );
				same( WPBun_AI_Builder_Brand_Palette::apply( $design->generated( 'tokens' ), '#2f92fa', null )['changed']['brand']['to'], $adjusted['used'] ?? null );
				truthy( false !== strpos( implode( ' ', $out['data']['warnings'] ), 'use #2f92fa exactly' ), implode( ' ', $out['data']['warnings'] ) );
				$own = mcp_answers_call( mcp_token( array( 'read', 'build' ) ), 'set_look', array( 'primary' => WPBun_AI_Builder_Mcp_Look::plain( $design )['primary'], 'dry_run' => true ) );
				truthy( ! isset( $own['data']['adjusted'] ), $own['text'] );
				truthy( false !== strpos( (string) json_encode( WPBun_AI_Builder_Mcp_Guide_Match::part( $design ) ), '\"adjusted\"' ), 'the guide does not name adjusted' );
			}
		);
		check(
			'set_look exact_colour: the brand colour kept for small text and a button label at 3 to 1, each below 4.5 to 1 warned; without it the label turns black; false goes back',
			static function (): void {
				$design = mcp_design();
				$token  = mcp_token( array( 'read', 'build' ) );
				// The design's button label is white. #2f92fa takes white at 3.3 to 1: the label turns black without exact.
				$orange = '#2f92fa';
				$no     = mcp_answers_call( $token, 'set_look', array( 'primary' => $orange, 'dry_run' => true ) );
				truthy( $no['ok'] && '#050505' === WPBun_AI_Builder_Mcp_Look::merged( $design, array( 'primary' => $orange ) )['button']['ink'], $no['text'] );
				$out = mcp_answers_call( $token, 'set_look', array( 'primary' => $orange, 'exact_colour' => true, 'dry_run' => true ) );
				truthy( $out['ok'], $out['text'] );
				truthy( ! isset( $out['data']['adjusted'] ) && true === ( $out['data']['look']['exact_colour'] ?? null ), $out['text'] );
				$warned = implode( ' ', $out['data']['warnings'] );
				truthy( false !== strpos( $warned, 'main button\'s label is #ffffff' ) && false !== strpos( $warned, 'Small text in the brand colour' ), $warned );
				$look = WPBun_AI_Builder_Mcp_Look::merged( $design, array( 'primary' => $orange, 'exact_colour' => true ) );
				same( array(), WPBun_AI_Builder_Look::check( $look, WPBun_AI_Builder_Look::env( $design ) ) );
				truthy( array() !== WPBun_AI_Builder_Look::check( array( 'exact' => false ) + $look, WPBun_AI_Builder_Look::env( $design ) ), 'exact false was taken' );
				same( '#ffffff', $look['button']['ink'] );
				$grey          = $look;
				$grey['button']['colour'] = '#9a9a9a';
				truthy( array() !== WPBun_AI_Builder_Look::check( $grey, WPBun_AI_Builder_Look::env( $design ) ), 'a label under 3 to 1 was taken' );
				same( '#050505', WPBun_AI_Builder_Mcp_Look::merged( $design, array( 'primary' => '#f59e0b', 'exact_colour' => true ) )['button']['ink'], 'white at 2.1 to 1 was kept' );
				// The global styles take the brand colour as given.
				update_option( WPBun_AI_Builder_Options::LOOK, $look );
				$palette = array_column( WPBun_AI_Builder_Global_Styles::tree( $design, array( 'primary' => $orange ) )['settings']['color']['palette']['theme'], 'color', 'slug' );
				same( $orange, $palette['brand'] ?? null, json_encode( $palette ) );
				update_option( WPBun_AI_Builder_Options::LOOK, array_diff_key( $look, array( 'exact' => 1 ) ) );
				$palette = array_column( WPBun_AI_Builder_Global_Styles::tree( $design, array( 'primary' => $orange ) )['settings']['color']['palette']['theme'], 'color', 'slug' );
				truthy( $orange !== ( $palette['brand'] ?? null ), 'without exact the text colour is the checked shade' );
				truthy( ! isset( WPBun_AI_Builder_Mcp_Look::merged( $design, array( 'exact_colour' => false ) )['exact'] ), 'false did not go back' );
				delete_option( WPBun_AI_Builder_Options::LOOK );
			}
		);
	}
);

group(
	'connect claude: opening hours as people write them',
	static function (): void {
		check(
			'hours: "Mon–Fri 8am–5pm, Sat 9-1, Sun closed" and the like become the plugin\'s form; a text with anything not understood is refused',
			static function (): void {
				$h     = 'WPBun_AI_Builder_Seo_Hours';
				$cases = array(
					"Mon\u{2013}Fri 8am\u{2013}5pm"                                => 'Monday to Friday 08:00 to 17:00',
					'Mon-Fri 8-5, Sat 9-1, Sun closed'                        => 'Monday to Friday 08:00 to 17:00; Saturday 09:00 to 13:00',
					'Monday to Friday 8:30 a.m. - 6 p.m.; Saturday 10am - 2pm' => 'Monday to Friday 08:30 to 18:00; Saturday 10:00 to 14:00',
					'24/7'                                                    => 'Open 24 hours',
					'Tues, Thurs 9-5'                                         => 'Tuesday 09:00 to 17:00; Thursday 09:00 to 17:00',
					'Weekdays 9-5'                                            => 'Monday to Friday 09:00 to 17:00',
					'Mon-Fri 1-5pm'                                           => 'Monday to Friday 13:00 to 17:00',
					'Mon-Fri 7am-noon'                                        => 'Monday to Friday 07:00 to 12:00',
					'Mon-Fri 8-5 except holidays'                             => '',
					'Whenever you call'                                       => '',
					'Mon-Fri 25-5'                                            => '',
				);
				foreach ( $cases as $given => $want ) {
					same( $want, $h::normal( $given ), $given );
					truthy( '' === $want || array() !== WPBun_AI_Builder_Seo_Text::hours( $want ), 'not readable as rows: ' . $want );
				}
				mcp_design();
				$token = mcp_token( array( 'read', 'settings' ) );
				$set   = mcp_answers_call( $token, 'set_site_seo', array( 'settings' => array( 'business' => array( 'hours' => "Mon\u{2013}Fri 8am\u{2013}5pm, Sat 9-1" ) ) ) );
				truthy( $set['ok'], $set['text'] );
				same( 'Monday to Friday 08:00 to 17:00; Saturday 09:00 to 13:00', WPBun_AI_Builder_Seo_Settings::settings()['business']['hours'] );
				$bad = mcp_tool( $token, 'set_site_seo', array( 'settings' => array( 'business' => array( 'hours' => 'Whenever you call' ) ) ) );
				truthy( ! $bad['ok'] && false !== strpos( $bad['text'], 'Mon-Fri 8am-5pm' ), $bad['text'] );
			}
		);
	}
);

group(
	'connect claude: set_site_seo names what changed',
	static function (): void {
		check(
			'set_site_seo: "changed" names the settings, two levels deep',
			static function (): void {
				mcp_design();
				$token = mcp_token( array( 'read', 'settings' ) );
				$out   = mcp_answers_call( $token, 'set_site_seo', array( 'settings' => array( 'sitemap' => array( 'exclude' => array( 41 ) ), 'business' => array( 'locality' => 'Morristown' ) ) ) );
				truthy( $out['ok'], $out['text'] );
				$said = implode( ' ', $out['data']['changed'] );
				truthy( false !== strpos( $said, 'sitemap.exclude' ) && false !== strpos( $said, 'business.locality' ), $said );
				same( array( 'a', 'b.c' ), WPBun_AI_Builder_Protocol2_Seo_Writes::changed_names( array( 'a' => 1, 'b' => array( 'c' => 1, 'd' => 2 ) ), array( 'a' => 2, 'b' => array( 'c' => 2, 'd' => 2 ) ) ) );
			}
		);
	}
);
