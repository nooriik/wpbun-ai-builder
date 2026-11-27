<?php
/**
 * The tools that start a site: the design and the business facts, a page from sections, the menu, publishing.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The build tools.
 */
final class WPBun_AI_Builder_Mcp_Tools_Build {

	const LIVE = 'This page is published: visitors see the new version now. undo_change brings the earlier one back.';

	/**
	 * Start the site.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function start_site( array $in ) {
		$dry    = true === ( $in['dry_run'] ?? false );
		$design = self::chosen( $in, $dry );
		if ( is_wp_error( $design ) ) {
			return $design;
		}
		$warnings = array();
		if ( is_string( $design ) ) {
			// A check only: the design is not on the site yet, and nothing is downloaded for a check.
			return array(
				'ok'       => true,
				'dry_run'  => true,
				'changed'  => array(),
				'version'  => null,
				'warnings' => array( 'The design ' . $design . ' would be downloaded from WPBun\'s public template list first.' ),
			);
		}
		$active = WPBun_AI_Builder_Plugin::active_design();
		$list   = array();
		if ( null === $active || $active->slug() !== $design->slug() || ! WPBun_AI_Builder_Plugin::theme_ready() ) {
			if ( ! WPBun_AI_Builder_Plugin::theme_ready() ) {
				$warnings[] = 'The site\'s theme was switched to Hello WPBun. Tell the owner.';
			}
			$list[] = array(
				'do'             => 'apply_design',
				'design'         => $design->slug(),
				'activate_theme' => ! WPBun_AI_Builder_Plugin::theme_ready(),
			);
		}
		$brand = array_intersect_key( $in, array_flip( array( 'colours', 'fonts' ) ) );
		if ( isset( $in['logo'] ) ) {
			$brand['logo'] = (int) $in['logo'] > 0 ? array( 'attachment_id' => (int) $in['logo'] ) : null;
			$warnings      = array_merge( $warnings, self::wide_logo( (int) $in['logo'] ) );
		}
		if ( array() !== $brand ) {
			$list[] = array( 'do' => 'set_brand' ) + $brand;
		}
		$site = array_intersect_key( $in, array_flip( array( 'name', 'tagline' ) ) );
		if ( isset( $in['logo_width'] ) ) {
			// A header and footer option: kept with the site and applied whenever the plugin writes them.
			$site['parts'] = array( 'logo_width' => (int) $in['logo_width'] );
		}
		if ( isset( $in['facts'] ) || ! is_array( get_option( WPBun_AI_Builder_Options::SITE, null ) ) ) {
			$site['facts'] = self::facts( $design, (array) ( $in['facts'] ?? array() ) );
		}
		if ( array() !== $site ) {
			$list[] = array( 'do' => 'set_site' ) + $site;
		}
		if ( array() === $list ) {
			return new WP_Error( 'wpbun_nothing_to_do', 'Nothing to change: give a design, a name, a tagline, facts, colours, fonts or a logo.' );
		}

		$out = WPBun_AI_Builder_Mcp_Start::run( $list, $dry, $design, $warnings );

		return is_wp_error( $out ) || $dry ? $out : WPBun_AI_Builder_Mcp_Tools_Custom::after_start( $out, $in, 'apply_design' === $list[0]['do'] );
	}

	/**
	 * What to tell about a logo that is a line of words: the header shows the logo small, as a mark beside the
	 * site's name, so a wide one cannot be read there.
	 *
	 * @param int $id The picture, 0 for none.
	 * @return string[]
	 */
	private static function wide_logo( int $id ): array {
		$size = $id > 0 ? wp_get_attachment_image_src( $id, 'full' ) : false;
		if ( ! is_array( $size ) || (int) $size[2] < 1 || (int) $size[1] / (int) $size[2] <= 2 ) {
			return array();
		}

		return array( 'This logo is wide (' . (int) $size[1] . ' by ' . (int) $size[2] . ' pixels). The header shows the logo as a small mark beside the site name, so a logo that is a line of words comes out too small to read. Use a square mark if the business has one, or tell the owner: the size of the logo is changed in WordPress under Appearance > Editor, in the header.' );
	}

	/**
	 * The design start_site is to use, downloaded when the site does not have it.
	 *
	 * @param array $in  The arguments.
	 * @param bool  $dry True to check only.
	 * @return WPBun_AI_Builder_Design|WP_Error|string The slug when a check only would have to download it.
	 */
	private static function chosen( array $in, bool $dry ) {
		if ( ! isset( $in['design'] ) ) {
			$design = WPBun_AI_Builder_Plugin::active_design();

			return null !== $design ? $design : new WP_Error( 'wpbun_no_design', 'Give a design: list_designs shows the ones to choose from.' );
		}
		$slug = (string) $in['design'];
		if ( 1 !== preg_match( '/^[a-z0-9][a-z0-9-]{1,59}$/', $slug ) ) {
			return new WP_Error( 'wpbun_unknown_design', 'A design is named by its slug, for example "base". list_designs shows them.' );
		}
		$design = WPBun_AI_Builder_Designs::get( $slug );
		if ( null !== $design ) {
			return $design;
		}
		if ( ! WPBun_AI_Builder_Design_Sources::can_install() ) {
			return new WP_Error( 'wpbun_design_needs_pro', 'The design ' . $slug . ' is not on this site: it needs WPBun AI Builder Pro. Choose a design list_designs shows under "on_this_site".' );
		}
		if ( $dry ) {
			return $slug;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'wpbun_forbidden', 'The user of this connection may not add a design to the site.' );
		}
		$installed = WPBun_AI_Builder_Design_Sources::install( $slug );
		$design    = empty( $installed['ok'] ) ? null : WPBun_AI_Builder_Designs::get( $slug );
		if ( null === $design ) {
			return new WP_Error( 'needs_pro' === ( $installed['code'] ?? '' ) ? 'wpbun_design_needs_pro' : 'wpbun_design_not_installed', 'The design ' . $slug . ' could not be added: ' . (string) ( $installed['message'] ?? 'no answer.' ) . ' Choose a design list_designs shows under "on_this_site".' );
		}

		return $design;
	}

	/**
	 * The business facts as the design's header, footer and contact sections read them: what is stored, with what
	 * was given now over it. Nothing comes from the design's sample but the labels ("Phone", "Opening hours").
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $given  The tool's `facts`.
	 */
	private static function facts( WPBun_AI_Builder_Design $design, array $given ): array {
		$stored = get_option( WPBun_AI_Builder_Options::SITE, array() );
		$sample = $design->sample_site();
		$facts  = is_array( $stored ) && array() !== $stored ? $stored : array(
			'phone'       => '',
			'email'       => '',
			'address'     => '',
			'hours'       => '',
			'serviceArea' => array(),
			'social'      => array(),
			'credentials' => array(),
			'links'       => array(),
			'language'    => (string) get_bloginfo( 'language' ),
		);
		$facts['labels'] = is_array( $facts['labels'] ?? null ) ? $facts['labels'] : (array) ( $sample['labels'] ?? array() );
		$names           = array(
			'phone'   => 'phone',
			'email'   => 'email',
			'address' => 'address',
			'hours'   => 'hours',
			'areas'   => 'serviceArea',
			'social'  => 'social',
			'button'  => 'headerCta',
		);
		foreach ( $names as $from => $to ) {
			if ( array_key_exists( $from, $given ) ) {
				$facts[ $to ] = $given[ $from ];
			}
		}
		if ( '' !== (string) $facts['phone'] ) {
			$facts['phoneLabel'] = (string) ( $facts['phoneLabel'] ?? $sample['phoneLabel'] ?? 'Call us' );
		} else {
			unset( $facts['phoneLabel'] );
		}

		return $facts;
	}

	/**
	 * The sections of a new page as the plugin's instruction takes them, each with a key of its own.
	 *
	 * @param array[] $given  Each `section`, `content`, maybe `anchor`.
	 * @param string  $prefix The page's part of the keys.
	 * @return array[]
	 */
	private static function keyed( array $given, string $prefix ): array {
		$sections = array();
		$seen     = array();
		foreach ( $given as $section ) {
			$name          = WPBun_AI_Builder_Mcp_Run::camel( (string) $section['section'], 'section' );
			$seen[ $name ] = ( $seen[ $name ] ?? 0 ) + 1;
			$sections[]    = array(
				'pattern' => (string) $section['section'],
				'content' => (array) $section['content'],
				'key'     => $prefix . '.' . $name . ( $seen[ $name ] > 1 ? $seen[ $name ] : '' ),
			) + ( '' === (string) ( $section['anchor'] ?? '' ) ? array() : array( 'anchor' => (string) $section['anchor'] ) );
		}

		return $sections;
	}

	/**
	 * Create a page.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function create_page( array $in ) {
		$design = WPBun_AI_Builder_Mcp_Run::design();
		if ( is_wp_error( $design ) ) {
			return $design;
		}
		$why = self::custom_refused( (array) $in['sections'] );
		$why = '' !== $why ? $why : WPBun_AI_Builder_Mcp_Guide::check( $design, array_values( array_filter( (array) $in['sections'], array( __CLASS__, 'of_design' ) ) ) );
		if ( '' !== $why ) {
			return new WP_Error( 'wpbun_bad_content', $why . ' Nothing was made.' );
		}
		$path     = trim( (string) $in['path'], '/' );
		$existing = get_page_by_path( $path, OBJECT, 'page' );
		WPBun_AI_Builder_Mcp_Run::touched( $path );
		if ( true !== ( $in['replace'] ?? false ) && $existing instanceof WP_Post && 'trash' !== $existing->post_status ) {
			return new WP_Error( 'wpbun_page_exists', 'There already is a page at "' . $path . '" (' . $existing->post_title . '). Change it with add_section, replace_section and set_text, or send "replace": true to write the whole page again. Nothing was made.' );
		}
		// A page visitors already see stays live when it is written again, and that needs the permission to publish.
		$live = $existing instanceof WP_Post && 'publish' === $existing->post_status;
		if ( $live && ! WPBun_AI_Builder_Mcp_Run::may_publish() ) {
			return new WP_Error( 'wpbun_page_is_live', 'The page "' . $path . '" is published, and this connection may not publish, so it cannot write the whole page again. Change single parts with replace_section, add_section and set_text, or ask the owner to allow publishing for this connection (' . WPBun_AI_Builder_Mcp_Screen::PLACE . '). Nothing was changed.' );
		}
		$sections = self::keyed( (array) $in['sections'], WPBun_AI_Builder_Mcp_Run::camel( $path, 'page' ) );
		$answer   = WPBun_AI_Builder_Mcp_Run::turn(
			array(
				array(
					'do'         => 'create_page',
					'slug'       => $path,
					'title'      => (string) $in['title'],
					'sections'   => $sections,
					'status'     => $live ? 'publish' : 'draft',
					'front_page' => false,
					'replace'    => true === ( $in['replace'] ?? false ),
				),
			),
			$in,
			$path
		);
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}
		$made  = (array) $answer['results'][0];
		$fresh = $live && true !== ( $in['dry_run'] ?? false );

		return WPBun_AI_Builder_Mcp_Run::written(
			$answer,
			array(
				'page' => array(
					'id'      => (string) ( $made['page'] ?? '' ),
					'path'    => $path,
					'status'  => (string) ( $made['status'] ?? 'draft' ),
					'preview' => (string) ( $made['view'] ?? '' ),
					'edit'    => (string) ( $made['edit'] ?? '' ),
				),
			),
			array_merge( $fresh ? array( self::LIVE ) : array(), count( $sections ) < 3 ? array( 'This page has fewer than three sections. A page reads well with three to six.' ) : array() )
		);
	}

	/**
	 * Whether a section of create_page is one of the design's (not "custom").
	 *
	 * @param mixed $section A section.
	 */
	public static function of_design( $section ): bool {
		return WPBun_AI_Builder_Protocol2_Custom::PATTERN !== ( $section['section'] ?? '' );
	}

	/**
	 * Why the custom sections of create_page are refused: the connection may not write markup, or a section's markup
	 * or CSS breaks a rule. '' when they are fine.
	 *
	 * @param array $sections The sections.
	 */
	private static function custom_refused( array $sections ): string {
		foreach ( $sections as $index => $section ) {
			if ( self::of_design( $section ) ) {
				continue;
			}
			$refused = WPBun_AI_Builder_Mcp_Tools_Custom::refused();
			$built   = null === $refused ? WPBun_AI_Builder_Protocol2_Custom::build( $section['content'] ?? null, '' ) : $refused;
			if ( is_wp_error( $built ) ) {
				return 'Section ' . ( $index + 1 ) . ' (custom): ' . preg_replace( '/ Nothing was changed\.$/', '', $built->get_error_message() );
			}
		}

		return '';
	}

	/**
	 * Publish pages.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function publish_site( array $in ) {
		if ( ! WPBun_AI_Builder_Mcp_Run::may_publish() ) {
			WPBun_AI_Builder_Mcp_Run::touched( 'site' );

			return WPBun_AI_Builder_Mcp_Run::no_publish();
		}
		$home   = trim( (string) ( $in['home'] ?? 'home' ), '/' );
		$do     = array(
			'do'         => 'publish_site',
			'front_page' => null !== get_page_by_path( $home, OBJECT, 'page' ) ? $home : false,
		) + ( isset( $in['pages'] ) ? array( 'pages' => array_values( array_map( array( __CLASS__, 'path' ), (array) $in['pages'] ) ) ) : array() );
		$answer = WPBun_AI_Builder_Mcp_Run::turn( array( $do ), $in, 'site' );
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}
		$result   = (array) $answer['results'][0];
		$warnings = array();
		if ( ! empty( $result['plain_permalinks'] ) ) {
			$warnings[] = 'The site uses plain permalinks, so links such as /about/ do not open. The owner can change this in WordPress: Settings > Permalinks > Post name.';
		}
		if ( 'missing' === ( $result['front_page']['reason'] ?? '' ) || false === $do['front_page'] ) {
			$warnings[] = 'No home page was set: there is no page at "' . $home . '". Give "home" the path of the page visitors should see first.';
		}

		return WPBun_AI_Builder_Mcp_Run::written(
			$answer,
			array(
				'published' => array_column( (array) ( $result['published'] ?? array() ), 'slug' ),
				'already'   => array_column( (array) ( $result['already'] ?? array() ), 'slug' ),
				'skipped'   => array_values( (array) ( $result['skipped'] ?? array() ) ),
				'missing'   => array_values( (array) ( $result['missing'] ?? array() ) ),
				'home'      => (string) ( $result['home'] ?? '' ),
			),
			$warnings
		);
	}

	/**
	 * A page path without slashes around it.
	 *
	 * @param mixed $path The path.
	 */
	public static function path( $path ): string {
		return trim( (string) $path, '/' );
	}
}
