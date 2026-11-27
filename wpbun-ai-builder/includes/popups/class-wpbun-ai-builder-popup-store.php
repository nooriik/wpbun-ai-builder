<?php
/**
 * Reading and writing popups: by name, all of them, and one written whole (its title, body, settings, on or off).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The popups as posts.
 */
final class WPBun_AI_Builder_Popup_Store {

	/**
	 * The statuses a popup has: on (publish) or off (draft); the bin is apart.
	 */
	const STATUSES = array( 'publish', 'draft', 'pending', 'private', 'future' );

	/**
	 * Why a name cannot be a popup's name; ''.
	 *
	 * @param mixed $name The name.
	 */
	public static function why_name( $name ): string {
		return is_string( $name ) && 1 === preg_match( '/^[a-z0-9](?:[a-z0-9-]{0,38}[a-z0-9])?$/', $name )
			? ''
			: 'name is 1 to 40 lower-case letters, digits and hyphens, like "estimate" or "spring-offer". A link to #popup-<name> opens it.';
	}

	/**
	 * A popup by its name, in the bin too when asked.
	 *
	 * @param string $name  The name.
	 * @param bool   $trash Whether a popup in the bin counts.
	 * @return WP_Post|null
	 */
	public static function find( string $name, bool $trash = false ): ?WP_Post {
		$found = get_posts(
			array(
				'post_type'        => WPBun_AI_Builder_Options::POSTS_POPUP,
				'post_status'      => $trash ? array_merge( self::STATUSES, array( 'trash' ) ) : self::STATUSES,
				'name'             => $name,
				'numberposts'      => 1,
				'suppress_filters' => true,
			)
		);
		if ( array() === $found && $trash ) {
			// WordPress renames the slug of a post in the bin (name__trashed).
			$found = get_posts(
				array(
					'post_type'        => WPBun_AI_Builder_Options::POSTS_POPUP,
					'post_status'      => 'trash',
					'name'             => $name . '__trashed',
					'numberposts'      => 1,
					'suppress_filters' => true,
				)
			);
		}

		return $found[0] ?? null;
	}

	/**
	 * Every popup that is not in the bin, oldest first.
	 *
	 * @return WP_Post[]
	 */
	public static function all(): array {
		return get_posts(
			array(
				'post_type'        => WPBun_AI_Builder_Options::POSTS_POPUP,
				'post_status'      => self::STATUSES,
				'numberposts'      => WPBun_AI_Builder_Popups::MAX,
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'suppress_filters' => true,
			)
		);
	}

	/**
	 * The popups that are on, oldest first.
	 *
	 * @return WP_Post[]
	 */
	public static function live(): array {
		return array_values(
			array_filter(
				self::all(),
				static function ( $post ) {
					return 'publish' === $post->post_status;
				}
			)
		);
	}

	/**
	 * A popup's settings, whole.
	 *
	 * @param WP_Post|int $post The popup.
	 */
	public static function settings( $post ): array {
		$id = $post instanceof WP_Post ? (int) $post->ID : (int) $post;

		return WPBun_AI_Builder_Popup_Settings::clean( (string) get_post_meta( $id, WPBun_AI_Builder_Options::META_POPUP, true ) );
	}

	/**
	 * A popup's name: its slug without what the bin adds.
	 *
	 * @param WP_Post $post The popup.
	 */
	public static function name( WP_Post $post ): string {
		return (string) preg_replace( '/__trashed(-\d+)?$/', '', (string) $post->post_name );
	}

	/**
	 * Write a popup whole: a new one, or the one with that id.
	 *
	 * @param int    $id       The popup to change; 0 for a new one.
	 * @param string $name     Its name.
	 * @param string $title    What the owner calls it.
	 * @param string $content  Its body, block markup.
	 * @param array  $settings Whole settings.
	 * @param bool   $on       Whether it shows on the site.
	 * @return int|WP_Error The popup's id.
	 */
	public static function write( int $id, string $name, string $title, string $content, array $settings, bool $on ) {
		$post = array(
			'post_type'    => WPBun_AI_Builder_Options::POSTS_POPUP,
			'post_title'   => $title,
			'post_name'    => $name,
			'post_content' => $content,
			'post_status'  => $on ? 'publish' : 'draft',
		);
		if ( $id > 0 ) {
			$post['ID'] = $id;
		}
		$done = $id > 0 ? wp_update_post( wp_slash( $post ), true ) : wp_insert_post( wp_slash( $post ), true );
		if ( is_wp_error( $done ) ) {
			return $done;
		}
		update_post_meta( (int) $done, WPBun_AI_Builder_Options::META_POPUP, wp_slash( (string) wp_json_encode( WPBun_AI_Builder_Popup_Settings::clean( $settings ) ) ) );

		return (int) $done;
	}
}
