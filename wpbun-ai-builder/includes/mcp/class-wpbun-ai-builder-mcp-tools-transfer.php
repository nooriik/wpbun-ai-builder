<?php
/**
 * export_site and import_site (rows in WPBun_AI_Builder_Mcp_Defs_Transfer), through the same code as Settings >
 * Import and export (includes/transfer/). Only an administrator of the site may use them. An export answers a link
 * that works once and for one hour (WPBun_AI_Builder_Transfer_Link). An import takes a site file from an https address,
 * fetched through the clone's guarded fetch (public addresses only),
 * never a path on the server; it answers the preview until confirm is true.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Transfer tools.
 */
final class WPBun_AI_Builder_Mcp_Tools_Transfer {

	/**
	 * The largest site file fetched from an address.
	 */
	const URL_BYTES = 134217728;

	/**
	 * Seconds one call works before it answers how far it got.
	 */
	const SECONDS = 25;

	/**
	 * Why this connection may not move the site, or null.
	 *
	 * @return WP_Error|null
	 */
	private static function refused() {
		if ( ! WPBun_AI_Builder_Transfer::allowed() ) {
			return new WP_Error( 'wpbun_forbidden', 'Only an administrator of the site can export or import the whole site.' );
		}
		if ( ! WPBun_AI_Builder_Transfer::ready() ) {
			return new WP_Error( 'wpbun_transfer_zip', 'This server\'s PHP cannot read or write zip files (the zip extension is off). The host can switch it on.' );
		}

		return null;
	}

	/**
	 * Export the site.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function export_site( array $in ) {
		$no = self::refused();
		if ( null !== $no ) {
			return $no;
		}
		$until = microtime( true ) + self::SECONDS;
		$state = isset( $in['job'] ) ? WPBun_AI_Builder_Transfer_Export::step( (string) $in['job'] ) : WPBun_AI_Builder_Transfer_Export::start( false !== ( $in['photos'] ?? true ) );
		while ( ! is_wp_error( $state ) && empty( $state['done'] ) && microtime( true ) < $until ) {
			$state = WPBun_AI_Builder_Transfer_Export::step( (string) $state['job'] );
		}
		if ( is_wp_error( $state ) ) {
			return $state;
		}
		if ( empty( $state['done'] ) ) {
			return array(
				'ok'      => true,
				'done'    => false,
				'job'     => (string) $state['job'],
				'percent' => (int) $state['percent'],
				'next'    => 'Call export_site again with this job to go on.',
			);
		}

		return array(
			'ok'       => true,
			'done'     => true,
			'file'     => (string) $state['name'],
			'bytes'    => (int) $state['size'],
			'counts'   => (array) $state['counts'],
			'download' => WPBun_AI_Builder_Transfer_Link::make( (string) $state['job'] ),
			'expires'  => 'The link works once, for one hour. Give it to the owner; export again for another copy.',
		);
	}

	/**
	 * Import a site: the preview, or with confirm the import.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function import_site( array $in ) {
		$no = self::refused();
		if ( null !== $no ) {
			return $no;
		}
		if ( isset( $in['upload'] ) === isset( $in['url'] ) ) {
			return new WP_Error( 'wpbun_nothing_to_do', 'Send the site file as "url" (https), or "upload" (the id an earlier import_site answered), one of the two.' );
		}
		$job = isset( $in['url'] ) ? self::fetch( (string) $in['url'] ) : (string) $in['upload'];
		if ( is_wp_error( $job ) ) {
			return $job;
		}
		$state = WPBun_AI_Builder_Transfer_Jobs::get( $job, 'import' );
		if ( is_wp_error( $state ) ) {
			return $state;
		}
		$confirm = true === ( $in['confirm'] ?? false ) && true !== ( $in['dry_run'] ?? false );
		if ( empty( $state['started'] ) ) {
			$preview = WPBun_AI_Builder_Transfer_Inspect::inspect( $job );
			if ( is_wp_error( $preview ) || ! $confirm ) {
				return is_wp_error( $preview ) ? $preview : array(
					'ok'      => true,
					'dry_run' => true,
					'upload'  => $job,
					'preview' => $preview,
					'next'    => 'Show the owner what is added and replaced. When the owner agrees, call import_site with this upload and confirm: true.',
				);
			}
		}
		$until   = microtime( true ) + self::SECONDS;
		$choices = array( 'same' => (string) ( $in['same'] ?? 'replace' ) );
		do {
			$step = WPBun_AI_Builder_Transfer_Import::step( $job, $choices );
		} while ( ! is_wp_error( $step ) && ! $step['done'] && '' === $step['failed'] && microtime( true ) < $until );
		if ( is_wp_error( $step ) ) {
			return $step;
		}

		return array(
			'ok'     => '' === $step['failed'],
			'upload' => $job,
			'next'   => $step['done'] || '' !== $step['failed'] ? 'The owner can take the whole import back with "Undo import" on Settings > Import and export.' : 'Call import_site again with this upload and confirm: true to go on.',
		) + $step;
	}

	/**
	 * A site file from an https address into a new job.
	 *
	 * @param string $url The address.
	 * @return string|WP_Error The job.
	 */
	private static function fetch( string $url ) {
		if ( 0 !== strpos( $url, 'https://' ) ) {
			return new WP_Error( 'wpbun_transfer_url', 'The site file\'s address must start with https://.' );
		}
		WPBun_AI_Builder_Transfer::more_time();
		$got = WPBun_AI_Builder_Clone_Fetch::get( $url, self::URL_BYTES, 120 );
		if ( is_wp_error( $got ) ) {
			return $got;
		}
		if ( 0 !== strpos( (string) $got['body'], "PK\x03\x04" ) ) {
			return new WP_Error( 'wpbun_transfer_url', 'The address does not give a .zip file.' );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$tmp = wp_tempnam( 'wpbun-site.zip' );
		file_put_contents( $tmp, (string) $got['body'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		$state = WPBun_AI_Builder_Transfer_Upload::adopt( $tmp );
		if ( is_file( $tmp ) ) {
			wp_delete_file( $tmp );
		}

		return is_wp_error( $state ) ? $state : (string) $state['id'];
	}
}
