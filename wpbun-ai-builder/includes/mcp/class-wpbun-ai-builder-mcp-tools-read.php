<?php
/**
 * The tools that only read. Nothing here returns a secret: no token, no key, no password hash, no email address
 * of a user. What comes from the site's content is marked as data.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The read tools.
 */
final class WPBun_AI_Builder_Mcp_Tools_Read {

	/**
	 * The design for any business, which WPBun's template list does not show as a card.
	 */
	const GENERAL = 'base';

	const LOOK_FREE  = 'set_look can change it: colours, corners, buttons, headings, fonts, spacing.';
	const LOOK_FIXED = 'Its own look. Only the two brand colours change, with start_site "colours"; set_look is refused.';

	/**
	 * Whether the site has a logo, in words.
	 *
	 * @return string
	 */
	private static function logo(): string {
		// The site logo block and set_brand both use the option site_logo.
		$id = (int) get_option( 'site_logo', 0 );

		return $id > 0 ? 'Set: picture ' . $id . ' of the media library.' : 'None set: the header shows the site\'s name. start_site takes a logo (a picture id from import_image or list_media, as 14 or {"id": 14}).';
	}

	/**
	 * Read the site.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function get_site( array $in ): array {
		unset( $in );
		$site       = WPBun_AI_Builder_Edit_Context::site();
		$connection = WPBun_AI_Builder_Mcp_Memory::now()->connection;
		$stored     = get_option( WPBun_AI_Builder_Options::SITE, array() );
		$built      = 0;
		foreach ( $site['pages'] as $page ) {
			$built += empty( $page['built'] ) ? 0 : 1;
		}
		$ready = null !== $site['design'] && WPBun_AI_Builder_Plugin::theme_ready();
		unset( $site['patterns'], $site['media'], $site['may'], $site['posts'] );
		// Only what was stored for this business: never the sample facts of the design.
		$site['facts'] = (object) ( is_array( $stored ) ? array_diff_key( $stored, array( 'labels' => 1 ) ) : array() );

		return array(
			'empty'      => 0 === $built,
			'started'    => $ready,
			'next'       => $ready ? ( 0 === $built ? 'No page is built yet. Read get_design_guide, then make the pages with create_page.' : '' ) : 'No design is set up yet. Call list_designs, then start_site.',
			'address'    => (string) home_url( '/' ),
			'connection' => array(
				'name'        => WPBun_AI_Builder_Mcp_Run::who(),
				'may'         => array_values( (array) ( $connection['scopes'] ?? array() ) ),
				'may_publish' => WPBun_AI_Builder_Mcp_Run::may_publish(),
			),
			'history'    => WPBun_AI_Builder_Mcp_Run::reach(),
			'look'       => WPBun_AI_Builder_Mcp_Look::told( WPBun_AI_Builder_Look::stored() ),
			'look_note'  => null === $site['design'] || null === WPBun_AI_Builder_Plugin::active_design() ? '' : ( WPBun_AI_Builder_Mcp_Look::takes( WPBun_AI_Builder_Plugin::active_design() ) ? self::LOOK_FREE : self::LOOK_FIXED ),
			'logo'       => self::logo(),
			'site_icon'  => WPBun_AI_Builder_Mcp_Tools_Icon::describe(),
			'components' => WPBun_AI_Builder_Mcp_Tools_Custom::components(),
			'note'       => WPBun_AI_Builder_Mcp_Run::DATA_NOTE,
		) + $site;
	}

	/**
	 * Read the design guide.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function get_design_guide( array $in ) {
		$design = WPBun_AI_Builder_Mcp_Run::design();
		if ( is_wp_error( $design ) ) {
			return $design;
		}
		$part = WPBun_AI_Builder_Mcp_Guide::part( $design, $in );

		return is_string( $part ) ? new WP_Error( 'wpbun_bad_guide', $part ) : $part;
	}

	/**
	 * What list_designs says about "to_download": where those come from, or that only the designs on this site can
	 * be used.
	 *
	 * @param array $list WPBun_AI_Builder_Design_Sources::catalogue().
	 */
	private static function download_note( array $list ): string {
		if ( 'ok' === $list['state'] ) {
			return 'start_site downloads a design of "to_download" from WPBun\'s public template list (' . $list['endpoint'] . '). Nothing about this site is sent. Tell the owner before you choose one of these.';
		}
		if ( 'none' === $list['state'] ) {
			return 'Only the designs on this site can be used. More designs come with WPBun AI Builder Pro.';
		}

		return 'WPBun\'s template list could not be reached now. Only the designs on this site can be used.';
	}

	/**
	 * List the designs.
	 *
	 * @param array $in The arguments.
	 */
	public static function list_designs( array $in ): array {
		unset( $in );
		$active = WPBun_AI_Builder_Plugin::active_design();
		$here   = array();
		foreach ( WPBun_AI_Builder_Designs::all() as $design ) {
			$here[ $design->slug() ] = array(
				'slug'    => $design->slug(),
				'name'    => $design->name(),
				'version' => $design->version(),
				'summary' => $design->summary(),
				'in_use'  => null !== $active && $active->slug() === $design->slug(),
				'fonts'   => array_values( array_filter( array_keys( (array) ( $design->manifest()['font_pairings'] ?? array() ) ), 'is_string' ) ),
				'look'    => WPBun_AI_Builder_Mcp_Look::takes( $design ) ? self::LOOK_FREE : self::LOOK_FIXED,
			);
		}
		// The designs the site can add: none without a source of more designs, and then no request is made.
		$list = WPBun_AI_Builder_Design_Sources::catalogue( 1 );
		$more = array();
		foreach ( (array) $list['templates'] as $card ) {
			if ( isset( $here[ $card['slug'] ] ) ) {
				continue;
			}
			$more[] = array(
				'slug'     => (string) $card['slug'],
				'name'     => (string) $card['name'],
				'kind'     => (string) ( $card['kind'] ?? '' ),
				'best_for' => (string) ( $card['best_for'] ?? '' ),
				'pages'    => $card['pages'] ?? null,
			);
		}

		// The general design is never a card of the template list: it is offered by its name.
		if ( 'ok' === $list['state'] && ! isset( $here[ self::GENERAL ] ) ) {
			array_unshift(
				$more,
				array(
					'slug'     => self::GENERAL,
					'name'     => 'Start from scratch: Clean',
					'kind'     => 'General',
					'best_for' => 'Any business. A clean design with sections for every kind of page.',
					'pages'    => null,
					'look'     => self::LOOK_FREE,
				)
			);
		}

		return array(
			'choose'       => 'To match a screenshot or another website, choose "' . self::GENERAL . '": it is the design whose look set_look can change, and it has the most sections. A ready-made design fits its kind of business as it is and keeps its own look.',
			'on_this_site' => array_values( $here ),
			'to_download'  => $more,
			'download'     => self::download_note( $list ),
		);
	}

	/**
	 * Read a page.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function get_page( array $in ) {
		$target = WPBun_AI_Builder_Edit_Target::find( WPBun_AI_Builder_Mcp_Run::target( (string) $in['page'] ) );
		if ( is_wp_error( $target ) ) {
			return new WP_Error( $target->get_error_code(), $target->get_error_message() . ' get_site lists the pages.' );
		}
		if ( ! $target->can_edit() ) {
			return new WP_Error( 'wpbun_forbidden', 'The user of this connection may not change that page.' );
		}
		$post     = get_post( $target->id() );
		$about    = WPBun_AI_Builder_Edit_Context::describe( $target );
		$full     = 'content' === ( $in['detail'] ?? 'outline' );
		$sections = array();
		foreach ( (array) ( $about['sections'] ?? array() ) as $section ) {
			$row = array(
				'key'     => (string) $section['ref'],
				'section' => (string) ( $section['name'] ?? '' ),
				'anchor'  => (string) ( $section['anchor'] ?? '' ),
			);
			if ( $full ) {
				$row['texts']    = self::blocks( (array) ( $section['texts'] ?? array() ) );
				$row['pictures'] = self::blocks( (array) ( $section['images'] ?? array() ) );
			} else {
				$row['heading'] = self::headline( (array) ( $section['texts'] ?? array() ) );
				$row['texts']   = count( (array) ( $section['texts'] ?? array() ) );
			}
			$sections[] = $row;
		}
		if ( 'markup' === ( $in['detail'] ?? '' ) ) {
			$stored = WPBun_AI_Builder_Mcp_Tools_Custom::sections( $target->content() );
			$key    = (string) ( $in['key'] ?? '' );
			if ( ! isset( $stored[ $key ] ) ) {
				return new WP_Error( 'wpbun_no_section', 'With detail "markup" name one section by key. This page has: ' . implode( ', ', array_keys( $stored ) ) . '.' );
			}

			return array(
				'path' => 'page' === $post->post_type ? (string) get_page_uri( $post ) : '',
				'key'  => $key,
				'next' => 'Change what was asked and send it back with replace_section, section "custom", content {"markup", "css"}. Keep the metadata of the blocks you do not change.',
				'note' => WPBun_AI_Builder_Mcp_Run::DATA_NOTE,
			) + $stored[ $key ];
		}
		WPBun_AI_Builder_Mcp_Run::touched( (string) $post->post_title );

		return array(
			'id'       => (string) $post->ID,
			'path'     => 'page' === $post->post_type ? (string) get_page_uri( $post ) : '',
			'type'     => (string) $post->post_type,
			'title'    => (string) $post->post_title,
			'status'   => (string) $post->post_status,
			'address'  => (string) get_permalink( $post ),
			// Send it back as `expect` with the section tools and update_page: a change made since is refused.
			'version'  => WPBun_AI_Builder_Page_Outline::fingerprint( $target->content() ),
			'sections' => $sections,
			'note'     => WPBun_AI_Builder_Mcp_Run::DATA_NOTE,
		);
	}

	/**
	 * The headline of a section: its highest heading, not the small line above it. Its first text when it has no
	 * heading.
	 *
	 * @param array[] $texts The section's texts, in order.
	 */
	private static function headline( array $texts ): string {
		$best = null;
		foreach ( $texts as $text ) {
			$kind = (string) ( $text['kind'] ?? '' );
			if ( 0 === strpos( $kind, 'heading ' ) && ( null === $best || (int) substr( $kind, 8 ) < $best[0] ) ) {
				$best = array( (int) substr( $kind, 8 ), (string) ( $text['text'] ?? '' ) );
			}
		}

		return null !== $best ? $best[1] : (string) ( $texts[0]['text'] ?? '' );
	}

	/**
	 * The texts or pictures of a section, with `block` for the id the block tools take.
	 *
	 * @param array[] $items What the outline gives.
	 * @return array[]
	 */
	private static function blocks( array $items ): array {
		$out = array();
		foreach ( $items as $item ) {
			$ref = (string) ( $item['ref'] ?? '' );
			unset( $item['ref'] );
			$out[] = array( 'block' => $ref ) + $item;
		}

		return $out;
	}

	/**
	 * List posts or entries.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function list_entries( array $in ) {
		$type   = (string) ( $in['type'] ?? 'post' );
		$object = '' === $type ? null : get_post_type_object( $type );
		if ( null === $object || in_array( $type, array( 'page', 'attachment' ), true ) || empty( $object->public ) || ! current_user_can( $object->cap->edit_posts ) ) {
			return new WP_Error( 'wpbun_unknown_type', 'There is no content type "' . substr( (string) preg_replace( '/[^a-z0-9_-]/', '?', $type ), 0, 40 ) . '" on this site. Use "post", or a type get_site lists.' );
		}
		$page  = (int) ( $in['page'] ?? 1 );
		$query = new WP_Query(
			array(
				'post_type'      => $type,
				'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page' => 30,
				'paged'          => $page,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		$rows  = array();
		foreach ( $query->posts as $post ) {
			$rows[] = array(
				'id'      => (string) $post->ID,
				'title'   => (string) $post->post_title,
				'status'  => (string) $post->post_status,
				'date'    => (string) mysql2date( 'Y-m-d', $post->post_date ),
				'address' => (string) get_permalink( $post ),
			);
		}

		return array(
			'type'    => $type,
			'page'    => $page,
			'pages'   => (int) $query->max_num_pages,
			'total'   => (int) $query->found_posts,
			'entries' => $rows,
			'note'    => WPBun_AI_Builder_Mcp_Run::DATA_NOTE,
		);
	}

	/**
	 * Read SEO.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function get_seo( array $in ) {
		return WPBun_AI_Builder_Mcp_Tools_Seo::get_seo( $in );
	}

	/**
	 * List pictures.
	 *
	 * @param array $in The arguments.
	 */
	public static function list_media( array $in ): array {
		$page  = (int) ( $in['page'] ?? 1 );
		$query = new WP_Query(
			array(
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'post_status'    => 'inherit',
				'posts_per_page' => 40,
				'paged'          => $page,
				'orderby'        => 'date',
				'order'          => 'DESC',
			) + ( '' === trim( (string) ( $in['search'] ?? '' ) ) ? array() : array( 's' => sanitize_text_field( (string) $in['search'] ) ) )
				+ ( empty( $in['missing_alt'] ) ? array() : array( 'meta_query' => array( 'relation' => 'OR', array( 'key' => '_wp_attachment_image_alt', 'compare' => 'NOT EXISTS' ), array( 'key' => '_wp_attachment_image_alt', 'value' => '' ) ) ) ) // phpcs:ignore WordPress.DB.SlowDBQuery
		);
		$rows  = array();
		foreach ( $query->posts as $image ) {
			$meta   = wp_get_attachment_metadata( $image->ID );
			$rows[] = array(
				'id'     => (int) $image->ID,
				'file'   => basename( (string) get_attached_file( $image->ID ) ),
				'title'  => (string) $image->post_title,
				'alt'    => (string) get_post_meta( $image->ID, '_wp_attachment_image_alt', true ),
				'width'  => (int) ( $meta['width'] ?? 0 ),
				'height' => (int) ( $meta['height'] ?? 0 ),
			);
		}

		return array(
			'page'     => $page,
			'pages'    => (int) $query->max_num_pages,
			'total'    => (int) $query->found_posts,
			'pictures' => $rows,
			'use'      => 'In a section\'s content a picture of this list is {"id": <id>, "alt": "..."}. set_image takes the id as "media".',
			'note'     => WPBun_AI_Builder_Mcp_Run::DATA_NOTE,
		);
	}

	/**
	 * List versions.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function list_history( array $in ) {
		if ( isset( $in['page'] ) ) {
			$target = WPBun_AI_Builder_Edit_Target::find( WPBun_AI_Builder_Mcp_Run::target( (string) $in['page'] ) );
			if ( is_wp_error( $target ) ) {
				return $target;
			}
			$versions = (array) WPBun_AI_Builder_Edit_History::listing( $target->id() )['versions'];
		} else {
			$versions = WPBun_AI_Builder_Edit_History::all();
		}
		$rows = array();
		foreach ( array_slice( $versions, 0, (int) ( $in['limit'] ?? 20 ) ) as $version ) {
			if ( ! is_string( $version['id'] ?? null ) ) {
				continue;
			}
			$rows[] = array(
				'version' => $version['id'],
				'at'      => gmdate( 'Y-m-d\TH:i:s\Z', (int) ( $version['at'] ?? 0 ) ),
				'by'      => '' !== (string) ( $version['via'] ?? '' ) ? 'a connection' : ( 'you' === ( $version['by'] ?? '' ) ? 'the owner' : 'AI' ),
				'summary' => (string) ( $version['summary'] ?? '' ),
				'changes' => array_values( array_map( 'strval', (array) ( $version['changes'] ?? array() ) ) ),
				'undone'  => ! empty( $version['undone'] ),
			);
		}

		return WPBun_AI_Builder_Mcp_Run::reach() + array(
			'versions' => $rows,
			'note'     => 'undo_change takes back any version that is still kept and not undone: can_undo says how many, oldest_version is the furthest back. Ask for more with limit. ' . WPBun_AI_Builder_Mcp_Run::DATA_NOTE,
		);
	}
}
