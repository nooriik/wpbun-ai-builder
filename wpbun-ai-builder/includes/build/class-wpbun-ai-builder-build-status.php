<?php
/**
 * What the site has before and after a build: what publish_site did, whether visitors can see the built site,
 * whether there is a build to show, and what the customer should know before a build changes a site that is
 * already in use.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * What a build did and what it will change.
 */
final class WPBun_AI_Builder_Build_Status {

	/**
	 * What publish_site did, in a sentence or two.
	 *
	 * @param array $result The handler's answer.
	 */
	public static function published( array $result ): string {
		if ( 'draft' === ( $result['status'] ?? '' ) ) {
			$count = count( (array) ( $result['unpublished'] ?? array() ) );
			if ( 0 === $count ) {
				return __( 'Your pages were drafts already, so nothing was changed.', 'wpbun-ai-builder' );
			}

			return sprintf(
				/* translators: %s: number of pages. */
				_n( '%s page is a draft again. Visitors no longer see it.', '%s pages are drafts again. Visitors no longer see them.', $count, 'wpbun-ai-builder' ),
				number_format_i18n( $count )
			);
		}

		$count = count( (array) ( $result['published'] ?? array() ) ) + count( (array) ( $result['already'] ?? array() ) );
		$front = is_array( $result['front_page'] ?? null ) ? $result['front_page'] : array();
		$is_on = ! empty( $front['changed'] ) || 'already' === ( $front['reason'] ?? '' );
		if ( 0 === $count ) {
			return __( 'No page could be published. Open Pages and publish them there.', 'wpbun-ai-builder' );
		}
		$text = sprintf(
			/* translators: %s: number of pages. */
			_n( 'Your website is online: %s page is published.', 'Your website is online: %s pages are published.', $count, 'wpbun-ai-builder' ),
			number_format_i18n( $count )
		);
		$text .= ' ' . ( $is_on
			? __( 'Visitors see the home page first.', 'wpbun-ai-builder' )
			: __( 'The home page could not be set as the first page visitors see. Set it under Settings, Reading.', 'wpbun-ai-builder' ) );
		if ( ! empty( $result['plain_permalinks'] ) ) {
			$text .= ' ' . __( 'This site uses plain links, so the links in the menu will not open. Change it under Settings, Permalinks: pick Post name.', 'wpbun-ai-builder' );
		}

		return $text;
	}

	/**
	 * Whether visitors can see the built site: at least one built page is published, and the front page is one
	 * of the built pages.
	 */
	public static function is_live(): bool {
		$front = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
		foreach ( WPBun_AI_Builder_Built_Pages::built_pages() as $page ) {
			if ( $page['id'] === $front && 'publish' === $page['status'] ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * What the customer should know before a build changes a site that is already in use. Empty for a new site.
	 *
	 * @return string[] Plain sentences.
	 */
	public static function reasons(): array {
		$reasons = array();
		$count   = self::own_pages();
		if ( $count > 0 ) {
			$reasons[] = sprintf(
				/* translators: %s: number of pages. */
				_n(
					'This site has %s published page of its own. It stays as it is. If a new page needs the same address, that step stops and asks you.',
					'This site has %s published pages of their own. They stay as they are. If a new page needs the same address as one of them, that step stops and asks you.',
					$count,
					'wpbun-ai-builder'
				),
				number_format_i18n( $count )
			);
		}

		$built = WPBun_AI_Builder_Built_Pages::built_pages();
		$front = self::front_reason( $count, array_column( $built, 'id' ) );
		if ( '' !== $front ) {
			array_unshift( $reasons, $front );
		}
		if ( array() !== $built ) {
			$reasons[] = sprintf(
				/* translators: %s: number of pages. */
				_n(
					'%s page was built here before and will be built again. If you edited it by hand, that step stops and asks you first.',
					'%s pages were built here before and will be built again. If you edited one by hand, that step stops and asks you first.',
					count( $built ),
					'wpbun-ai-builder'
				),
				number_format_i18n( count( $built ) )
			);
		}

		if ( ! WPBun_AI_Builder_Plugin::theme_ready() && 1 !== preg_match( '/^twenty/', (string) get_stylesheet() ) ) {
			/* translators: %s: theme name. */
			$reasons[] = sprintf( __( 'This site uses the theme %s. The build switches it to Hello WPBun, so every page of the site looks different straight away.', 'wpbun-ai-builder' ), wp_get_theme()->get( 'Name' ) );
		}

		$rest     = WPBun_AI_Builder_Build_Above::rest();
		$builders = $rest::status_data()['page_builders'];
		if ( array() !== $builders ) {
			/* translators: %s: page builder names. */
			$reasons[] = sprintf( __( '%s is active on this site. Pages made with it are left alone, but they may look different under the new theme.', 'wpbun-ai-builder' ), implode( ', ', $builders ) );
		}

		return $reasons;
	}

	/**
	 * How many published pages of the site were not built here. The "Sample Page" every new WordPress starts with is
	 * not the customer's content.
	 */
	private static function own_pages(): int {
		$own = get_posts(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'numberposts'  => 200,
				'fields'       => 'ids',
				'meta_key'     => WPBun_AI_Builder_Options::META_PAGE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One lookup before a build.
				'meta_compare' => 'NOT EXISTS',
			)
		);
		$count = 0;
		foreach ( $own as $page_id ) {
			if ( 'sample-page' !== get_post_field( 'post_name', $page_id ) ) {
				++$count;
			}
		}

		return $count;
	}

	/**
	 * What the build does to the first page visitors see, on a site that already shows them something of its own.
	 * '' on a new site, and when the front page is already a page that was built here.
	 *
	 * @param int   $own_pages Published pages that were not built here.
	 * @param int[] $built     The pages that were built here.
	 */
	private static function front_reason( int $own_pages, array $built ): string {
		$front = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
		if ( $front > 0 && in_array( $front, $built, true ) ) {
			return '';
		}
		if ( $front > 0 && 'publish' === get_post_status( $front ) ) {
			/* translators: %s: page title. */
			return sprintf( __( 'Visitors now see the page %s first. The new home page takes its place as soon as it is built. The page %s itself is kept.', 'wpbun-ai-builder' ), get_the_title( $front ), get_the_title( $front ) );
		}
		$posts = get_posts(
			array(
				'post_type'   => 'post',
				'post_status' => 'publish',
				'numberposts' => 5,
				'fields'      => 'ids',
			)
		);
		foreach ( $posts as $post_id ) {
			// The "Hello world!" post every new WordPress starts with is not the customer's content.
			if ( 'hello-world' !== get_post_field( 'post_name', $post_id ) ) {
				return __( 'Visitors now see your latest posts first. The new home page takes their place as soon as it is built. Your posts are kept.', 'wpbun-ai-builder' );
			}
		}

		return $own_pages > 0 ? __( 'The new pages are published straight away, and the new home page becomes the first page visitors see.', 'wpbun-ai-builder' ) : '';
	}

	/**
	 * Whether this site has a build to show: a design in use and at least one page built with the plugin.
	 */
	public static function has_build(): bool {
		return null !== WPBun_AI_Builder_Plugin::active_design() && array() !== WPBun_AI_Builder_Built_Pages::built_pages();
	}
}
