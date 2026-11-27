<?php
/**
 * Free-form work through a connection: the header and footer as markup, a page's sections as markup, and who may
 * write custom markup (a connection with the build permission).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * get_component, set_component and what get_page adds with detail "markup".
 */
final class WPBun_AI_Builder_Mcp_Tools_Custom {

	/**
	 * Why this connection may not write custom markup; null when it may.
	 *
	 * @return WP_Error|null
	 */
	public static function refused() {
		$connection = WPBun_AI_Builder_Mcp_Memory::now()->connection;
		if ( in_array( 'build', (array) ( $connection['scopes'] ?? array() ), true ) ) {
			return null;
		}

		return new WP_Error( 'wpbun_no_custom', 'This connection may not write custom markup or CSS: that needs the permission to build pages, which the owner gives under ' . WPBun_AI_Builder_Mcp_Screen::PLACE . '. Use a section of the design instead. Nothing was changed.' );
	}

	/**
	 * Read the header or footer.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function get_component( array $in ) {
		$in['part'] = (string) $in['component'];
		$target     = WPBun_AI_Builder_Edit_Target::find( array( 'part' => $in['part'] ) );
		if ( is_wp_error( $target ) ) {
			return $target;
		}
		WPBun_AI_Builder_Mcp_Run::touched( (string) $in['part'] );

		return array( 'component' => $in['part'] ) + WPBun_AI_Builder_Protocol2_Custom::read( $target->content() ) + array(
			'next' => 'To change it, send the whole markup back with set_component. Keep the navigation and site-logo blocks as they are.',
			'note' => WPBun_AI_Builder_Mcp_Run::DATA_NOTE,
		);
	}

	/**
	 * Rewrite the header or footer.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function set_component( array $in ) {
		$answer = WPBun_AI_Builder_Mcp_Run::one(
			array(
				'do'     => 'set_part',
				'part'   => (string) $in['component'],
				'markup' => (string) $in['markup'],
				'css'    => (string) ( $in['css'] ?? '' ),
			),
			$in,
			(string) $in['component']
		);

		if ( is_wp_error( $answer ) ) {
			return $answer;
		}
		$answer['warnings'] = array_merge( $answer['warnings'], self::shadowed( (string) $in['markup'] ) );

		return $answer + array( 'shows' => 'On every page of the site, now.' );
	}

	/**
	 * Set the header and footer options (set_site "parts").
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function set_header_footer( array $in ) {
		$parts = array_intersect_key( $in, array_flip( WPBun_AI_Builder_Part_Options::FIELDS ) );
		foreach ( (array) ( $in['clear'] ?? array() ) as $field ) {
			$parts[ (string) $field ] = null;
		}
		if ( array() === $parts ) {
			return new WP_Error( 'wpbun_nothing_to_do', 'Nothing to change: give logo_width, footer_logo, sticky_header, top_bar or clear.' );
		}
		$answer = WPBun_AI_Builder_Mcp_Run::turn( array( array( 'do' => 'set_site', 'parts' => $parts ) ), $in, 'header' );
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}
		$warnings = array();
		$reach = array(
			'header' => array( 'logo_width', 'top_bar' ),
			'footer' => array( 'logo_width', 'footer_logo' ),
		);
		foreach ( $reach as $name => $fields ) {
			$missed = array_keys( array_intersect_key( $parts, array_flip( $fields ) ) );
			if ( array() !== $missed && ! WPBun_AI_Builder_Site_Parts::is_written( $name ) ) {
				$warnings[] = 'The ' . $name . ' was rewritten by hand (set_component or the Site Editor), so ' . implode( ' and ', $missed ) . ' do not reach it. Change its markup with get_component and set_component instead.' . ( 'header' === $name ? ' sticky_header does reach it.' : '' );
			}
		}

		$out = WPBun_AI_Builder_Mcp_Run::written(
			$answer,
			array(
				'options' => WPBun_AI_Builder_Part_Options::stored(),
				'shows'   => 'On every page of the site, now.',
			),
			$warnings
		);
		$out['changed'] = $out['dry_run'] || null === $out['version'] ? array() : array( 'Header and footer options changed' );

		return $out;
	}

	/**
	 * The global components: what every page shares.
	 *
	 * @return array[]
	 */
	public static function components(): array {
		$about = array(
			'header' => 'The top of every page: logo or site name, the menu, a phone link or button. A top bar above it is part of the header.',
			'footer' => 'The bottom of every page: name, contact details, link columns, social links, the small print.',
		);
		$out   = array();
		foreach ( $about as $name => $holds ) {
			$target = WPBun_AI_Builder_Edit_Target::find( array( 'part' => $name ) );
			if ( is_wp_error( $target ) ) {
				continue;
			}
			$content = $target->content();
			$out[]   = array(
				'component' => $name,
				'holds'     => $holds,
				'custom'    => false !== strpos( $content, '"wpbunCss"' ),
				'blocks'    => substr_count( $content, '<!-- wp:' ),
			);
		}

		return $out;
	}

	/**
	 * List the global components.
	 *
	 * @param array $in The arguments.
	 * @return array
	 */
	public static function list_components( array $in ): array {
		return array(
			'components' => self::components(),
			'also'       => 'Logo width, the logo in the footer, a sticky header, a top bar with a phone link: set_header_footer, no markup needed. The menu\'s links: set_menu. Logo, colours, fonts: start_site and set_look. Name, phone, email, address, hours: start_site. These show in the header and footer without touching their markup.',
			'next'       => 'get_component reads one as block markup and CSS; set_component writes it back changed. A change shows on every page at once. The parts of one page are its sections: get_page.',
		);
	}

	/**
	 * What start_site does once the design is on: WordPress's untouched sample page and post go to the Trash (they
	 * would show in the footer's list of pages), and the footer is written again without them.
	 *
	 * @param array $out   start_site's answer so far.
	 * @param array $in    The arguments.
	 * @param bool  $fresh Whether a design was put on in this call.
	 * @return array
	 */
	public static function after_start( array $out, array $in, bool $fresh ): array {
		unset( $in );
		if ( $fresh && array() !== WPBun_AI_Builder_Sample_Content::remove()['trashed'] ) {
			// The footer was written while the sample page was there: its list of pages named it.
			WPBun_AI_Builder_Site_Parts::refresh_footer();
			$out['warnings'][] = 'WordPress\'s own "Sample Page" and "Hello world!" post were moved to the Trash, so they do not show on the new site. They can be restored in WordPress under Pages and Posts > Trash.';
		}

		return $out;
	}

	/**
	 * Markup with every site-logo block at a width (WPBun_AI_Builder_Part_Options::logo_width).
	 *
	 * @param string $markup Block markup.
	 * @param int    $width  Pixels.
	 * @return string
	 */
	public static function logo_width( string $markup, int $width ): string {
		return WPBun_AI_Builder_Part_Options::logo_width( $markup, $width );
	}

	/**
	 * The class names the active design styles in its own stylesheet (design.css): a block with one of them takes
	 * that styling wherever it stands.
	 *
	 * @return string[]
	 */
	public static function design_classes(): array {
		$design = WPBun_AI_Builder_Plugin::active_design();
		$file   = null === $design ? '' : $design->dir() . '/design.css';
		$css    = '' !== $file && is_file( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file of the installed design.
		$css    = (string) preg_replace( '#/\*.*?\*/|\{[^{}]*\}|url\([^)]*\)#s', ' ', $css );
		preg_match_all( '#\.([a-z][a-z0-9]*(?:-[a-z0-9]+)*)(?![\w-])#', $css, $found );
		$names = array();
		foreach ( array_unique( $found[1] ) as $name ) {
			if ( 1 !== preg_match( '#^(wp|wpbun|is|has|editor|admin|block)(-|$)#', $name ) ) {
				$names[] = $name;
			}
		}
		sort( $names );

		return array_slice( $names, 0, 240 );
	}

	/**
	 * What to tell about classes in custom markup that the design styles too.
	 *
	 * @param string $markup The markup as sent.
	 * @return string[]
	 */
	public static function shadowed( string $markup ): array {
		preg_match_all( '#"className":"([^"]*)"#', $markup, $found );
		$used = array_intersect( array_unique( preg_split( '/\s+/', implode( ' ', $found[1] ), -1, PREG_SPLIT_NO_EMPTY ) ), self::design_classes() );
		if ( array() === $used ) {
			return array();
		}

		return array( 'These classes are also the design\'s own and take its styling: ' . implode( ', ', $used ) . '. Keep them if you mean that; otherwise rename yours (for example with the prefix x-) and send the section again.' );
	}

	/**
	 * The sections of a page as they are stored: key => markup and CSS.
	 *
	 * @param string $content The page's content.
	 * @return array[]
	 */
	public static function sections( string $content ): array {
		$blocks = parse_blocks( $content );
		$out    = array();
		foreach ( WPBun_AI_Builder_Page_Outline::real( $blocks ) as $i ) {
			$key = WPBun_AI_Builder_Page_Outline::key_of( $blocks[ $i ] );
			if ( '' !== $key ) {
				$out[ $key ] = WPBun_AI_Builder_Protocol2_Custom::read( serialize_block( $blocks[ $i ] ) );
			}
		}

		return $out;
	}
}
