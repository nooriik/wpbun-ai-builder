<?php
/**
 * The things a version of the history holds, and the state of each.
 *
 * A "thing" is
 *
 *   post:23          a page or post, the menu (wp_navigation) or the site's styles (wp_global_styles)
 *   part:header      the header or the footer, whether it is still the theme's file or a customised template part
 *   option:blogname  one of the few site settings a turn may change (OPTIONS below)
 *   seo:23           the SEO fields of a page, kept whole in the state (they are a few short texts)
 *
 * and a state has two sides that are compared and restored apart: the content, and for a post whether it exists
 * and with which status. The content of a post is not copied: its state points at a WordPress revision (`rev`,
 * WPBun_AI_Builder_History_Pins) and carries the md5 of the content. The header, the footer, options and SEO fields
 * are small and are kept in the state itself.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * States of things.
 */
final class WPBun_AI_Builder_History_State {

	/**
	 * The site settings a version may hold.
	 */
	const OPTIONS = array(
		'blogname',
		'blogdescription',
		'show_on_front',
		'page_on_front',
		'page_for_posts',
		'site_logo',
		// The favicon (set_site_icon).
		'site_icon',
		// The owner's redirects (set_redirect).
		WPBun_AI_Builder_Options::SEO_RULES,
		WPBun_AI_Builder_Options::BRAND,
		// Round 9: the look of a site started from a design (class-wpbun-ai-builder-look.php).
		WPBun_AI_Builder_Options::LOOK,
		WPBun_AI_Builder_Options::SITE,
		WPBun_AI_Builder_Options::PARTS,
		WPBun_AI_Builder_Options::PART_OPTIONS,
		// Round 5: the content types the owner defined, the blog's and search's choices, posts on a page.
		WPBun_AI_Builder_Options::TYPES,
		WPBun_AI_Builder_Options::DYNAMIC,
		'posts_per_page',
		// set_settings: whether search engines may list the site, comments on new posts, the time zone, the date
		// format, and whether feeds carry the whole post.
		'blog_public',
		'default_comment_status',
		'timezone_string',
		'date_format',
		'rss_use_excerpt',
		// The site-wide SEO settings (class-wpbun-ai-builder-seo.php).
		WPBun_AI_Builder_Options::SEO,
	);

	/**
	 * Post types that belong to the whole site, not to one page: the menu, the styles and the popups (whose state
	 * holds their settings too, `popup`).
	 */
	const SITE_TYPES = array( 'wp_navigation', 'wp_global_styles', WPBun_AI_Builder_Options::POSTS_POPUP );

	/**
	 * Whether a thing is of a kind a folder above handed over (WPBun_AI_Builder_History_Above::kind_with()).
	 *
	 * @param string $key The thing.
	 */
	public static function handed( string $key ): bool {
		return WPBun_AI_Builder_History_Above::has_kind( self::parts( $key )[0] );
	}

	/**
	 * Whether a thing is kept whole in its state (SEO fields, an option, a kind a folder above handed over) rather
	 * than pointing at a revision.
	 *
	 * @param string $key The thing.
	 */
	public static function whole( string $key ): bool {
		$kind = self::parts( $key )[0];

		return 'seo' === $kind || 'option' === $kind || WPBun_AI_Builder_History_Above::has_kind( $kind );
	}

	/**
	 * The two halves of a thing's name: its kind (`post`, `part`, `option`, `seo`, or one handed over) and which one.
	 *
	 * @param string $key The thing.
	 * @return string[] Kind, name.
	 */
	public static function parts( string $key ): array {
		return explode( ':', $key, 2 ) + array( '', '' );
	}

	/**
	 * The state of one thing as it is now.
	 *
	 * @param string $key  The thing.
	 * @param bool   $keep True to make the state restorable (a revision or the content itself); false to compare only.
	 * @return array
	 */
	public static function state( string $key, bool $keep = true ): array {
		$memory = WPBun_AI_Builder_History_Memory::now();
		if ( ! $keep && null !== $memory->memo ) {
			if ( ! isset( $memory->memo[ $key ] ) ) {
				$memo         = $memory->memo;
				$memory->memo = null;
				$memo[ $key ] = self::state( $key, false );
				$memory->memo = $memo;
			}

			return $memory->memo[ $key ];
		}
		list( $kind, $name ) = self::parts( $key );
		if ( 'seo' === $kind ) {
			return WPBun_AI_Builder_History_Above::seo_state( (int) $name );
		}
		if ( 'option' === $kind ) {
			return self::option_state( $name );
		}
		if ( 'part' === $kind ) {
			return self::part_state( $name, $keep );
		}
		if ( WPBun_AI_Builder_History_Above::has_kind( $kind ) ) {
			return (array) WPBun_AI_Builder_History_Above::kind( $kind, 'state', array( $name ) );
		}
		$post = get_post( (int) $name );

		return $post instanceof WP_Post ? self::post_state( $post, $keep ) : self::gone();
	}

	/**
	 * The state of a site setting.
	 *
	 * @param string $name The option.
	 * @return array
	 */
	private static function option_state( string $name ): array {
		$value = get_option( $name, null );

		return null === $value
			? array(
				'none' => true,
				'hash' => '',
			)
			: array(
				'value' => $value,
				'hash'  => md5( (string) wp_json_encode( $value ) ),
			);
	}

	/**
	 * The state of the header or the footer.
	 *
	 * @param string $name `header` or `footer`.
	 * @param bool   $keep True to make it restorable.
	 * @return array
	 */
	private static function part_state( string $name, bool $keep ): array {
		$target = WPBun_AI_Builder_Edit_Target::find( array( 'part' => $name ) );
		if ( is_wp_error( $target ) ) {
			return array(
				'none' => true,
				'hash' => '',
			);
		}
		$state = array(
			'file' => 0 === $target->id(),
			'hash' => md5( $target->content() ),
		);
		if ( $keep && ! $state['file'] ) {
			$state['content'] = $target->content();
		}

		return $state;
	}

	/**
	 * The state of a post.
	 *
	 * @param WP_Post $post The post.
	 * @param bool    $keep True to make it restorable.
	 * @return array
	 */
	public static function post_state( WP_Post $post, bool $keep ): array {
		$trashed = 'trash' === $post->post_status;
		$state   = array(
			'gone'   => $trashed,
			'status' => $trashed ? (string) get_post_meta( $post->ID, '_wp_trash_meta_status', true ) : (string) $post->post_status,
			'type'   => (string) $post->post_type,
			'title'  => (string) $post->post_title,
			'hash'   => md5( (string) $post->post_content ),
		);
		if ( in_array( $post->post_type, WPBun_AI_Builder_Edit_Target::post_types(), true ) ) {
			$state['meta'] = array(
				'hash' => (string) get_post_meta( $post->ID, WPBun_AI_Builder_Options::META_HASH, true ),
				'sent' => (string) get_post_meta( $post->ID, WPBun_AI_Builder_Options::META_SENT, true ),
			);
		}
		if ( WPBun_AI_Builder_Options::POSTS_POPUP === $post->post_type ) {
			$state['popup'] = (string) get_post_meta( $post->ID, WPBun_AI_Builder_Options::META_POPUP, true );
		}
		if ( $keep ) {
			$revision = WPBun_AI_Builder_History_Pins::revision( $post );
			if ( $revision > 0 ) {
				$state['rev'] = $revision;
			} else {
				$state['content'] = (string) $post->post_content;
			}
		}

		return $state;
	}

	/**
	 * The state of a post that does not exist (yet, or any more).
	 *
	 * @return array
	 */
	public static function gone(): array {
		return array(
			'gone'   => true,
			'status' => '',
			'hash'   => '',
		);
	}

	/**
	 * Whether two states differ on one side.
	 *
	 * @param array  $a      A state.
	 * @param array  $b      Another.
	 * @param string $aspect `content` or `status`.
	 */
	public static function differs( array $a, array $b, string $aspect ): bool {
		if ( 'status' === $aspect ) {
			if ( ! array_key_exists( 'gone', $a ) && ! array_key_exists( 'gone', $b ) ) {
				return false;
			}
			if ( ! empty( $a['gone'] ) !== ! empty( $b['gone'] ) ) {
				return true;
			}

			return empty( $a['gone'] ) && (string) ( $a['status'] ?? '' ) !== (string) ( $b['status'] ?? '' );
		}
		// The content of a post that is not there has nothing to compare.
		if ( ( ! empty( $a['gone'] ) && '' === (string) ( $a['hash'] ?? '' ) ) || ( ! empty( $b['gone'] ) && '' === (string) ( $b['hash'] ?? '' ) ) ) {
			return false;
		}

		return (string) ( $a['hash'] ?? '' ) !== (string) ( $b['hash'] ?? '' )
			|| ( ( isset( $a['popup'] ) || isset( $b['popup'] ) ) && (string) ( $a['popup'] ?? '' ) !== (string) ( $b['popup'] ?? '' ) )
			|| ! empty( $a['file'] ) !== ! empty( $b['file'] )
			|| ! empty( $a['none'] ) !== ! empty( $b['none'] );
	}

	/**
	 * Whether two states differ on either side.
	 *
	 * @param array $a A state.
	 * @param array $b Another.
	 */
	public static function changed( array $a, array $b ): bool {
		return self::differs( $a, $b, 'content' ) || self::differs( $a, $b, 'status' );
	}

	/**
	 * The content a state stands for, or null when WordPress no longer has it.
	 *
	 * @param array $state A state of a post or a part.
	 * @return string|null
	 */
	public static function content( array $state ) {
		if ( isset( $state['content'] ) && is_string( $state['content'] ) ) {
			return $state['content'];
		}
		$revision = (int) ( $state['rev'] ?? 0 );
		$post     = $revision > 0 ? get_post( $revision ) : null;
		if ( $post instanceof WP_Post && md5( (string) $post->post_content ) === (string) ( $state['hash'] ?? '' ) ) {
			return (string) $post->post_content;
		}

		return null;
	}

	/**
	 * Whether one side of a thing cannot be put back to a state because WordPress no longer has the content: the
	 * revision the state points at was deleted. An option holds its value, and a part that was the theme's file or a
	 * thing that was not there need no content.
	 *
	 * @param string $key    The thing.
	 * @param string $aspect `content` or `status`.
	 * @param array  $want   The state it should get.
	 */
	public static function lost( string $key, string $aspect, array $want ): bool {
		return 'content' === $aspect && 0 !== strpos( $key, 'option:' ) && ! self::handed( $key ) && empty( $want['file'] ) && empty( $want['none'] ) && null === self::content( $want );
	}
}
