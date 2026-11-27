<?php
/**
 * "Undo import": the last import is one version of the history (so the pages it replaced go back to their
 * WordPress revisions), and a record of its own: the value every setting it wrote had before, and the ids of what
 * it added. Undo puts the settings back, moves the added pages, posts, popups, menus, templates and media to the
 * Trash (never deleted), and removes only the categories and tags it made that nothing uses.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Undo of an import.
 */
final class WPBun_AI_Builder_Transfer_Undo {

	const OPTION = WPBun_AI_Builder_Options::TRANSFER_UNDO;

	/**
	 * Keep an option's value before the import writes it (once per import).
	 *
	 * @param string $name  The option.
	 * @param array  $state The import (changed).
	 */
	public static function remember( string $name, array &$state ): void {
		if ( isset( $state['before'][ $name ] ) ) {
			return;
		}
		$value                    = get_option( $name, null );
		$state['before'][ $name ] = array(
			'had'   => null !== $value,
			'value' => $value,
		);
	}

	/**
	 * Before the first change: what the site is, for the history.
	 *
	 * @param array $state The import.
	 */
	public static function begin( array $state ): void {
		$capture = class_exists( 'WPBun_AI_Builder_Edit_History' ) ? WPBun_AI_Builder_Edit_History::capture() : array();
		file_put_contents( WPBun_AI_Builder_Transfer_Jobs::dir( $state['id'] ) . '/capture.json', (string) wp_json_encode( $capture ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}

	/**
	 * After the last change: the version of the history and the record for undo.
	 *
	 * @param array $state The import.
	 * @return string The version's id, or ''.
	 */
	public static function finish( array $state ): string {
		$version = '';
		$file    = WPBun_AI_Builder_Transfer_Jobs::dir( $state['id'] ) . '/capture.json';
		$capture = is_file( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( is_array( $capture ) && array() !== $capture && class_exists( 'WPBun_AI_Builder_Edit_History' ) ) {
			$version = WPBun_AI_Builder_Edit_History::record(
				array(
					'by'      => 'you',
					'kind'    => 'import',
					/* translators: %s: the old site's address. */
					'summary' => sprintf( __( 'Imported the site from %s', 'wpbun-ai-builder' ), (string) $state['manifest']['site'] ),
					'things'  => WPBun_AI_Builder_Edit_History::captured( $capture ),
					'log'     => false,
				)
			);
		}
		update_option(
			self::OPTION,
			array(
				'at'       => time(),
				'from'     => (string) $state['manifest']['site'],
				'version'  => $version,
				'before'   => (array) ( $state['before'] ?? array() ),
				'created'  => (array) ( $state['created'] ?? array() ),
				'replaced' => array_values( array_unique( array_map( 'intval', (array) ( $state['replaced'] ?? array() ) ) ) ),
			),
			false
		);

		return $version;
	}

	/**
	 * The last import that can be undone: when and from where, or null.
	 *
	 * @return array|null
	 */
	public static function last() {
		$record = get_option( self::OPTION, null );

		return is_array( $record ) && isset( $record['at'] ) ? array(
			'at'   => (int) $record['at'],
			'from' => (string) $record['from'],
		) : null;
	}

	/**
	 * Undo the last import.
	 *
	 * @return array|WP_Error `message`, `notes`.
	 */
	public static function undo() {
		$record = get_option( self::OPTION, null );
		if ( ! is_array( $record ) ) {
			return new WP_Error( 'wpbun_transfer_undo', __( 'There is no import to undo.', 'wpbun-ai-builder' ), array( 'status' => 404 ) );
		}
		$notes = array();
		// First what the import added goes to the Trash: then the history finds no header or footer of the import
		// left to reset (resetting one to the theme's file deletes it, the Trash keeps it).
		$trashed = self::trash( (array) $record['created'], $notes );
		if ( '' !== (string) $record['version'] && class_exists( 'WPBun_AI_Builder_Edit_History' ) ) {
			$undone = WPBun_AI_Builder_Edit_History::undo( (string) $record['version'] );
			if ( is_wp_error( $undone ) ) {
				/* translators: %s: why. */
				$notes[] = sprintf( __( 'The history could not take back every page: %s The pages keep their WordPress revisions.', 'wpbun-ai-builder' ), $undone->get_error_message() );
			}
		}
		foreach ( (array) $record['before'] as $name => $before ) {
			if ( ! empty( $before['had'] ) ) {
				update_option( (string) $name, $before['value'] );
			} else {
				delete_option( (string) $name );
			}
		}
		delete_option( self::OPTION );
		if ( class_exists( 'WP_Theme_JSON_Resolver' ) ) {
			WP_Theme_JSON_Resolver::clean_cached_data();
		}

		return array(
			'ok'      => true,
			/* translators: %d: how many pages, posts and files. */
			'message' => sprintf( __( 'Import undone. The settings are back as they were, the pages it replaced are back, and %d things it added are in the Trash.', 'wpbun-ai-builder' ), $trashed ),
			'notes'   => $notes,
		);
	}

	/**
	 * Move what the import added to the Trash; remove the terms it made that nothing uses.
	 *
	 * @param array $created `posts`, `media` (ids), `terms` ([id, taxonomy]).
	 * @param array $notes   Notes (changed).
	 * @return int How many were moved to the Trash.
	 */
	private static function trash( array $created, array &$notes ): int {
		$count = 0;
		foreach ( array_merge( (array) ( $created['posts'] ?? array() ), (array) ( $created['media'] ?? array() ) ) as $id ) {
			$post = get_post( (int) $id );
			if ( ! $post instanceof WP_Post ) {
				continue;
			}
			if ( 'trash' === $post->post_status ) {
				++$count;
				continue;
			}
			if ( ! EMPTY_TRASH_DAYS ) {
				// With the Trash switched off, wp_trash_post would delete: the post is made a draft instead.
				wp_update_post( array( 'ID' => (int) $id, 'post_status' => 'attachment' === $post->post_type ? 'inherit' : 'draft' ) );
				continue;
			}
			$count += wp_trash_post( (int) $id ) ? 1 : 0;
		}
		if ( ! EMPTY_TRASH_DAYS ) {
			$notes[] = __( 'The Trash is switched off on this site (EMPTY_TRASH_DAYS), so the pages the import added were made drafts instead.', 'wpbun-ai-builder' );
		}
		foreach ( (array) ( $created['terms'] ?? array() ) as $term ) {
			$found = is_array( $term ) ? get_term( (int) $term[0], (string) $term[1] ) : null;
			if ( $found instanceof WP_Term && 0 === (int) $found->count ) {
				wp_delete_term( (int) $found->term_id, $found->taxonomy );
			}
		}

		return $count;
	}
}
