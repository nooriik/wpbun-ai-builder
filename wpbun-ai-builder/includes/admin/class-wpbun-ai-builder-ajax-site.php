<?php
/**
 * The requests about the built site: build one page again (`rebuild`), undo a change (`undo`), publish the site or
 * take it offline (`publish`). The door is WPBun_AI_Builder_Admin_Ajax.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The builder's requests, the built site.
 */
final class WPBun_AI_Builder_Ajax_Site {

	/**
	 * Build one page again from the design. Edits made by hand are only written over when the customer said yes.
	 */
	public static function rebuild(): void {
		WPBun_AI_Builder_Ajax_Guard::referer( WPBun_AI_Builder_Admin_Ajax::NONCE, 'manage_options' );

		$page_id   = absint( WPBun_AI_Builder_Ajax_Reply::field( 'page' ) );
		$confirmed = '1' === sanitize_key( WPBun_AI_Builder_Ajax_Reply::field( 'confirmed' ) );
		$page      = $page_id > 0 ? get_post( $page_id ) : null;
		$design    = WPBun_AI_Builder_Plugin::active_design();
		if ( ! $page instanceof WP_Post || 'page' !== $page->post_type || 'trash' === $page->post_status
			|| '' === (string) get_post_meta( $page->ID, WPBun_AI_Builder_Options::META_PAGE, true ) ) {
			WPBun_AI_Builder_Ajax_Reply::fail( __( 'That page was not found among the pages built here. Reload this screen and try again.', 'wpbun-ai-builder' ), 'page_not_found', 404 );
		}
		if ( null === $design ) {
			WPBun_AI_Builder_Ajax_Reply::fail( __( 'No design is in use, so the page cannot be built again. Build your website first.', 'wpbun-ai-builder' ), 'no_design', 409 );
		}

		$instruction = WPBun_AI_Builder_Admin_Plan::page_instruction( $design, self::brief_for( $design ), (string) get_page_uri( $page ), $confirmed );
		if ( is_wp_error( $instruction ) ) {
			WPBun_AI_Builder_Ajax_Reply::fail( $instruction->get_error_message(), 'unknown_page', 409 );
		}

		$out = WPBun_AI_Builder_Admin_Plan::run( $instruction );
		if ( ! $out['ok'] ) {
			if ( 'page_was_edited' === $out['code'] && ! $confirmed ) {
				wp_send_json_success(
					array(
						'needs_confirm' => true,
						'message'       => __( 'This page was edited by hand. Building it again loses those edits.', 'wpbun-ai-builder' ),
					)
				);
			}
			WPBun_AI_Builder_Ajax_Reply::fail( $out['message'], $out['code'], 200 );
		}

		$text = ! empty( $out['result']['changed'] )
			/* translators: %s: page title. */
			? sprintf( __( 'The page %s was built again. You can undo this under Recent changes.', 'wpbun-ai-builder' ), $page->post_title )
			/* translators: %s: page title. */
			: sprintf( __( 'The page %s was already up to date, so nothing was changed.', 'wpbun-ai-builder' ), $page->post_title );
		WPBun_AI_Builder_Admin_Notice::keep( $text );

		wp_send_json_success(
			array(
				'message' => $text,
				'reload'  => true,
			)
		);
	}

	/**
	 * Take one change of the undo list back.
	 */
	public static function undo(): void {
		WPBun_AI_Builder_Ajax_Guard::referer( WPBun_AI_Builder_Admin_Ajax::NONCE, 'manage_options' );

		$entry = sanitize_key( WPBun_AI_Builder_Ajax_Reply::field( 'entry' ) );
		if ( 1 !== preg_match( '/^[a-f0-9]{12,32}$/', $entry ) ) {
			WPBun_AI_Builder_Ajax_Reply::fail( __( 'That change was not found. Reload this screen and try again.', 'wpbun-ai-builder' ), 'undo_not_found', 400 );
		}

		$out = WPBun_AI_Builder_Admin_Plan::run(
			array(
				'do'    => 'undo',
				'entry' => $entry,
			)
		);
		if ( ! $out['ok'] ) {
			WPBun_AI_Builder_Ajax_Reply::fail( $out['message'], $out['code'], 200 );
		}
		WPBun_AI_Builder_Admin_Notice::keep( $out['message'] );

		wp_send_json_success(
			array(
				'message' => $out['message'],
				'reload'  => true,
			)
		);
	}

	/**
	 * Put the built pages online ("Publish my website"), or take them offline again ("Unpublish my website").
	 * The first request only looks (a dry run) and answers what would happen, in plain lines; the second, with
	 * `confirmed`, does it. Either way it is one publish_site instruction, so it is in the undo list.
	 */
	public static function publish(): void {
		WPBun_AI_Builder_Ajax_Guard::referer( WPBun_AI_Builder_Admin_Ajax::NONCE, 'manage_options' );

		$offline     = 'draft' === sanitize_key( WPBun_AI_Builder_Ajax_Reply::field( 'to' ) );
		$confirmed   = '1' === sanitize_key( WPBun_AI_Builder_Ajax_Reply::field( 'confirmed' ) );
		$instruction = array( 'do' => 'publish_site' ) + ( $offline ? array( 'status' => 'draft' ) : array() );

		if ( ! $confirmed ) {
			$look = WPBun_AI_Builder_Admin_Plan::run( $instruction, true );
			if ( ! $look['ok'] ) {
				WPBun_AI_Builder_Ajax_Reply::fail( $look['message'], $look['code'], 200 );
			}
			$lines = self::publish_lines( $look['result'], $offline );
			if ( ! $lines['any'] ) {
				wp_send_json_success(
					array(
						'message' => $offline
							? __( 'Nothing to do: your pages are drafts already.', 'wpbun-ai-builder' )
							: __( 'Nothing to do: your pages are published already, and the home page is the first page visitors see.', 'wpbun-ai-builder' ),
						'items'   => $lines['items'],
						'reload'  => false,
					)
				);
			}
			wp_send_json_success(
				array(
					'needs_confirm' => true,
					'items'         => $lines['items'],
				)
			);
		}

		$out = WPBun_AI_Builder_Admin_Plan::run( $instruction );
		if ( ! $out['ok'] ) {
			WPBun_AI_Builder_Ajax_Reply::fail( $out['message'], $out['code'], 200 );
		}
		$text = $out['message'] . ' ' . ( ! empty( $out['result']['changed'] ) ? __( 'You can undo this under Recent changes.', 'wpbun-ai-builder' ) : '' );
		WPBun_AI_Builder_Admin_Notice::keep( trim( $text ) );

		wp_send_json_success(
			array(
				'message' => trim( $text ),
				'reload'  => true,
			)
		);
	}

	/**
	 * What publishing (or taking offline) would do, as plain lines for the question.
	 *
	 * @param array $result  The dry run's answer.
	 * @param bool  $offline True for "back to drafts".
	 * @return array `items` (sentences) and `any` (whether anything would change).
	 */
	private static function publish_lines( array $result, bool $offline ): array {
		$items  = array();
		$rows   = (array) ( $result[ $offline ? 'unpublished' : 'published' ] ?? array() );
		$front  = is_array( $result['front_page'] ?? null ) ? $result['front_page'] : array();
		if ( array() !== $rows ) {
			$items[] = sprintf(
				$offline
					/* translators: 1: number of pages, 2: their titles. */
					? _n( '%1$s page goes back to a draft: %2$s.', '%1$s pages go back to drafts: %2$s.', count( $rows ), 'wpbun-ai-builder' )
					/* translators: 1: number of pages, 2: their titles. */
					: _n( '%1$s page is published: %2$s.', '%1$s pages are published: %2$s.', count( $rows ), 'wpbun-ai-builder' ),
				number_format_i18n( count( $rows ) ),
				self::titles( $rows )
			);
		}
		if ( $offline && ! empty( $front['changed'] ) ) {
			$items[] = __( 'The front page of your site shows your latest posts again, as a new WordPress does.', 'wpbun-ai-builder' );
		} elseif ( ! $offline && ! empty( $front['changed'] ) ) {
			$now     = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
			$items[] = $now > 0 && 'publish' === get_post_status( $now )
				/* translators: 1: the new home page's title, 2: the title of the page that is the front page now. */
				? sprintf( __( '%1$s becomes the first page visitors see, in place of %2$s.', 'wpbun-ai-builder' ), get_the_title( (int) $front['page'] ), get_the_title( $now ) )
				/* translators: %s: the home page's title. */
				: sprintf( __( '%s becomes the first page visitors see.', 'wpbun-ai-builder' ), get_the_title( (int) $front['page'] ) );
		}
		$any = array() !== $items;

		$items = array_merge( $items, self::left_lines( $result, $offline ) );

		return array(
			'items' => $items,
			'any'   => $any,
		);
	}

	/**
	 * The pages publishing leaves as they are, and what stops the menu's links, as plain lines.
	 *
	 * @param array $result  The dry run's answer.
	 * @param bool  $offline True for "back to drafts".
	 */
	private static function left_lines( array $result, bool $offline ): array {
		$items  = array();
		$groups = array();
		foreach ( (array) ( $result['skipped'] ?? array() ) as $row ) {
			$groups[ (string) ( $row['reason'] ?? '' ) ][] = $row;
		}
		$why = array(
			/* translators: %s: page titles. */
			'placeholder' => __( 'Stays a draft until you have written it: %s. Open it in the editor, replace the placeholder text, then publish it there.', 'wpbun-ai-builder' ),
			/* translators: %s: page titles. */
			'pending'     => __( 'Left waiting for review, as you set it: %s.', 'wpbun-ai-builder' ),
			/* translators: %s: page titles. */
			'private'     => __( 'Left private, as you set it: %s.', 'wpbun-ai-builder' ),
			/* translators: %s: page titles. */
			'future'      => __( 'Left scheduled, as you set it: %s.', 'wpbun-ai-builder' ),
			/* translators: %s: page titles. */
			'forbidden'   => __( 'Your WordPress account may not change this page, so it stays as it is: %s.', 'wpbun-ai-builder' ),
		);
		foreach ( $groups as $reason => $group ) {
			if ( isset( $why[ $reason ] ) && ! ( $offline && 'placeholder' === $reason ) ) {
				$items[] = sprintf( $why[ $reason ], self::titles( $group ) );
			}
		}
		if ( ! $offline && array() !== (array) ( $result['missing'] ?? array() ) ) {
			/* translators: %s: page addresses. */
			$items[] = sprintf( __( 'Not built, so not published: %s. Use Build again to make it.', 'wpbun-ai-builder' ), implode( ', ', array_map( 'strval', (array) $result['missing'] ) ) );
		}
		if ( ! $offline && ! empty( $result['plain_permalinks'] ) ) {
			$items[] = __( 'This site uses plain links, so the links in the menu will not open. Change it under Settings, Permalinks: pick Post name.', 'wpbun-ai-builder' );
		}

		return $items;
	}

	/**
	 * The titles of some pages, as one line.
	 *
	 * @param array $rows The pages.
	 */
	private static function titles( array $rows ): string {
		return implode( ', ', array_map( 'strval', array_column( $rows, 'title' ) ) );
	}

	/**
	 * The brief a page is rebuilt from: the stored one, or for a site built another way (WP-CLI, WPBun) one made
	 * from what the site has.
	 *
	 * @param WPBun_AI_Builder_Design $design The design in use.
	 */
	private static function brief_for( WPBun_AI_Builder_Design $design ): array {
		$brief = WPBun_AI_Builder_Admin_Brief::stored();
		if ( array() !== $brief && ( $brief['design'] ?? '' ) === $design->slug() ) {
			return $brief;
		}
		$facts = get_option( WPBun_AI_Builder_Options::SITE, array() );
		$facts = is_array( $facts ) ? $facts : array();

		return array(
			'name'    => (string) get_bloginfo( 'name' ),
			'design'  => $design->slug(),
			'contact' => array(
				'email' => is_string( $facts['email'] ?? null ) ? $facts['email'] : '',
				'phone' => is_string( $facts['phone'] ?? null ) ? $facts['phone'] : '',
			),
		);
	}
}
