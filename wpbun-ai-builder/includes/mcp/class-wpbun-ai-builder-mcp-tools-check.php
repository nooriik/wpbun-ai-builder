<?php
/**
 * check_page and check_site: a page as the server draws it, read for what a visitor or a search engine would trip
 * over. The reading itself is WPBun_AI_Builder_Mcp_Page_Check; the SEO and structured data checks are the SEO
 * module's own.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * check_page, check_site.
 */
final class WPBun_AI_Builder_Mcp_Tools_Check {

	/**
	 * A picture file above this many bytes, served without smaller sizes, is heavy.
	 */
	const HEAVY = 400000;

	/**
	 * What only a browser can tell, said in every answer.
	 */
	const BROWSER = 'Read on the server, not in a browser: whether the page really scrolls sideways at 390 or 1440 pixels, and how the design\'s rules meet a custom section, is for the owner to look at (or a client with a browser). The CSS risks above are the usual causes.';

	/**
	 * Check one page.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function check_page( array $in ) {
		$target = WPBun_AI_Builder_Edit_Target::find( WPBun_AI_Builder_Mcp_Run::target( (string) $in['page'] ) );
		if ( is_wp_error( $target ) ) {
			return new WP_Error( $target->get_error_code(), $target->get_error_message() . ' get_site lists the pages.' );
		}
		$post = get_post( $target->id() );
		if ( ! $post instanceof WP_Post || ! $target->can_edit() ) {
			return new WP_Error( 'wpbun_forbidden', 'The user of this connection may not read that page.' );
		}
		WPBun_AI_Builder_Mcp_Run::touched( (string) $post->post_title );
		if ( 'layout' === ( $in['mode'] ?? '' ) ) {
			return array(
				'page'  => (string) get_page_uri( $post ),
				'title' => (string) $post->post_title,
				'mode'  => 'layout',
			) + WPBun_AI_Builder_Mcp_Page_Layout::of( (string) $post->post_content ) + array(
				'browser' => 'Worked out from the blocks, not measured in a browser: how the design\'s CSS draws them (a grid that wraps, text that grows with the window) is for the owner to look at on a phone and a wide screen.',
				'note'    => WPBun_AI_Builder_Mcp_Run::DATA_NOTE,
			);
		}

		return self::report( $post ) + array(
			'browser' => self::BROWSER,
			'note'    => WPBun_AI_Builder_Mcp_Run::DATA_NOTE,
		);
	}

	/**
	 * Check every page of the site, in short.
	 *
	 * @param array $in The arguments.
	 * @return array
	 */
	public static function check_site( array $in ): array {
		unset( $in );
		$pages = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page' => 40,
				'orderby'        => 'menu_order title',
				'order'          => 'ASC',
			)
		);
		$rows  = array();
		$total = 0;
		foreach ( $pages as $post ) {
			if ( ! current_user_can( 'edit_post', $post->ID ) ) {
				continue;
			}
			$report = self::report( $post );
			$total += count( $report['problems'] );
			$rows[] = array(
				'page'     => (string) get_page_uri( $post ),
				'title'    => (string) $post->post_title,
				'status'   => (string) $post->post_status,
				'problems' => count( $report['problems'] ),
				'first'    => $report['problems'][0] ?? '',
			);
		}
		usort(
			$rows,
			static function ( $a, $b ) {
				return $b['problems'] <=> $a['problems'];
			}
		);

		$site = array();
		if ( (int) get_option( 'site_icon', 0 ) <= 0 ) {
			$site[] = 'The site has no site icon (favicon): browsers show a blank tab icon. set_site_icon makes one from the logo.';
		}

		/**
		 * More problems of the whole site, one sentence each (a shop with no products, no way to pay or no shipping
		 * cannot sell yet).
		 *
		 * @param string[] $site The problems so far.
		 */
		$site = array_values( array_map( 'strval', (array) ( function_exists( 'apply_filters' ) ? apply_filters( 'wpbun_ai_builder_mcp_check_site', $site ) : $site ) ) );

		return array(
			'site'     => $site,
			'pages'    => $rows,
			'problems' => $total + count( $site ),
			'next'     => 'check_page with a page gives its whole list.',
			'browser'  => self::BROWSER,
			'note'     => WPBun_AI_Builder_Mcp_Run::DATA_NOTE,
		);
	}

	/**
	 * The report of one page.
	 *
	 * @param WP_Post $post The page.
	 * @return array
	 */
	private static function report( WP_Post $post ): array {
		$content  = (string) $post->post_content;
		// As the_content draws it: blocks, then the picture sizes, srcset and lazy loading WordPress adds.
		$html     = (string) do_blocks( $content );
		$html     = function_exists( 'wp_filter_content_tags' ) ? (string) wp_filter_content_tags( $html ) : $html;
		// The template may print the title as the h1 around the content (any template but the full-width canvas).
		$title    = WPBun_AI_Builder_Seo_Check::template_h1( $post ) > 0 ? '<h1>' . esc_html( (string) $post->post_title ) . '</h1>' : '';
		$outline  = WPBun_AI_Builder_Mcp_Page_Check::outline( $title . $html );
		$problems = $outline['problems'];
		$sections = array();
		foreach ( WPBun_AI_Builder_Mcp_Tools_Custom::sections( $content ) as $key => $section ) {
			$drawn      = (string) do_blocks( (string) ( $section['markup'] ?? '' ) );
			$text       = html_entity_decode( wp_strip_all_tags( $drawn ), ENT_QUOTES, 'UTF-8' );
			$words      = count( preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY ) );
			$custom     = '' !== (string) ( $section['css'] ?? '' ) || 1 === preg_match( '/\.custom\d*$/', (string) $key );
			$sections[] = array(
				'key'    => (string) $key,
				'custom' => $custom,
				'words'  => $words,
			);
			// A section of the design uses the design's classes on purpose; only a custom one is asked about them.
			foreach ( $custom ? WPBun_AI_Builder_Mcp_Tools_Custom::shadowed( (string) ( $section['markup'] ?? '' ) ) : array() as $told ) {
				$problems[] = 'Section ' . $key . ': ' . $told;
			}
			if ( 0 === $words && false === stripos( $drawn, '<img' ) ) {
				$problems[] = 'Section ' . $key . ' has no words and no picture.';
			}
			foreach ( WPBun_AI_Builder_Mcp_Page_Check::css_risks( (string) ( $section['css'] ?? '' ) ) as $risk ) {
				$problems[] = 'Section ' . $key . ': ' . $risk;
			}
		}
		$pictures = WPBun_AI_Builder_Mcp_Page_Check::images( $html );
		foreach ( $pictures as $picture ) {
			foreach ( array_merge( $picture['problems'], self::weight( $picture ) ) as $what ) {
				$problems[] = 'Picture ' . basename( (string) wp_parse_url( $picture['src'], PHP_URL_PATH ) ) . ': ' . $what . '.';
			}
		}
		foreach ( WPBun_AI_Builder_Mcp_Page_Check::leftovers( $html ) as $phrase ) {
			$problems[] = 'Example text left over: "' . $phrase . '".';
		}
		$popups   = WPBun_AI_Builder_Mcp_Popup_Check::page( $post, $html );
		$problems = array_merge( $problems, $popups['problems'], self::seo( $post ) );

		return array(
			'page'     => (string) get_page_uri( $post ),
			'title'    => (string) $post->post_title,
			'status'   => (string) $post->post_status,
			'address'  => 'publish' === $post->post_status ? (string) get_permalink( $post ) : (string) get_preview_post_link( $post ),
			'problems' => array_values( array_unique( $problems ) ),
			'outline'  => $outline['headings'],
			'sections' => $sections,
			'pictures' => count( $pictures ),
			'popups'   => $popups['popups'],
		);
	}

	/**
	 * Whether a picture is heavy: a large file served without smaller sizes to choose from.
	 *
	 * @param array $picture A picture of the page.
	 * @return string[]
	 */
	private static function weight( array $picture ): array {
		if ( $picture['id'] <= 0 ) {
			return 0 === strpos( $picture['src'], home_url() ) || '' === $picture['src'] ? array() : array( 'not from this site\'s media library, so it has no smaller sizes and loads from another server' );
		}
		$file  = (string) get_attached_file( $picture['id'] );
		$bytes = '' !== $file && is_file( $file ) ? (int) filesize( $file ) : 0;
		if ( $picture['srcset'] || $bytes <= self::HEAVY ) {
			return array();
		}

		return array( 'a ' . round( $bytes / 1000000, 1 ) . ' MB file with no smaller sizes (no srcset): use it as {"id": ' . $picture['id'] . '} so WordPress serves a size that fits' );
	}

	/**
	 * The SEO check's problems and the structured data's, for one page.
	 *
	 * @param WP_Post $post The page.
	 * @return string[]
	 */
	private static function seo( WP_Post $post ): array {
		$out = array();
		foreach ( (array) ( WPBun_AI_Builder_Seo_Check::page( $post )['items'] ?? array() ) as $item ) {
			if ( 'problem' === ( $item['status'] ?? '' ) && '' !== (string) ( $item['message'] ?? '' ) ) {
				$out[] = 'SEO: ' . $item['message'];
			}
		}
		$graph = WPBun_AI_Builder_Seo_Schema_Graph::graph( WPBun_AI_Builder_Seo_Head_Context::context_of( $post ) );
		foreach ( WPBun_AI_Builder_Seo_Check_Graph::validate( $graph, (array) WPBun_AI_Builder_Seo_Settings::settings()['rating'] ) as $problem ) {
			$out[] = 'Structured data: ' . ( is_array( $problem ) ? (string) ( $problem['message'] ?? wp_json_encode( $problem ) ) : (string) $problem );
		}

		return $out;
	}
}
