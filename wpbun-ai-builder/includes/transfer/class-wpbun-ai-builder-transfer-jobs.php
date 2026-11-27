<?php
/**
 * The jobs of an export or an import: each one is a folder under uploads/wpbun-transfer/ named by 40 random
 * characters, holding the zip and the job's state (state.json). The folder has an empty index.php and deny rules
 * for Apache; nginx ignores those, so the name is the protection, the zip of an export is removed once it was
 * downloaded or after an hour, and every job folder is removed after a day.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Transfer jobs.
 */
final class WPBun_AI_Builder_Transfer_Jobs {

	/**
	 * How long a job folder lives, and how long the zip of an export waits for its download.
	 */
	const LIFE = DAY_IN_SECONDS;
	const ZIP_LIFE = HOUR_IN_SECONDS;

	/**
	 * The folder of every job; made and protected when missing. '' when it cannot be made.
	 */
	public static function root(): string {
		$root = WPBun_AI_Builder_Transfer::uploads_dir() . '/' . WPBun_AI_Builder_Transfer::DIR;
		if ( ! is_dir( $root ) && ! wp_mkdir_p( $root ) ) {
			return '';
		}
		if ( ! is_file( $root . '/index.php' ) ) {
			file_put_contents( $root . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		if ( ! is_file( $root . '/.htaccess' ) ) {
			file_put_contents( $root . '/.htaccess', "Options -Indexes\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}

		return $root;
	}

	/**
	 * Whether a job id has the shape of one.
	 *
	 * @param mixed $id The id.
	 */
	public static function valid_id( $id ): bool {
		return is_string( $id ) && 1 === preg_match( '/^[a-f0-9]{40}$/D', $id );
	}

	/**
	 * Start a job.
	 *
	 * @param string $kind  `export` or `import`.
	 * @param array  $state What the job starts with.
	 * @return array|WP_Error The state, with `id`.
	 */
	public static function create( string $kind, array $state = array() ) {
		self::sweep();
		$root = self::root();
		if ( '' === $root ) {
			return new WP_Error( 'wpbun_transfer_folder', __( 'The plugin could not make its working folder in the uploads folder. Check that WordPress can write to wp-content/uploads, then try again.', 'wpbun-ai-builder' ), array( 'status' => 500 ) );
		}
		$id  = bin2hex( random_bytes( 20 ) );
		$dir = $root . '/' . $id;
		if ( ! wp_mkdir_p( $dir ) ) {
			return new WP_Error( 'wpbun_transfer_folder', __( 'The plugin could not make its working folder in the uploads folder. Check that WordPress can write to wp-content/uploads, then try again.', 'wpbun-ai-builder' ), array( 'status' => 500 ) );
		}
		file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		$state = array(
			'id'   => $id,
			'kind' => $kind,
			'user' => get_current_user_id(),
			'made' => time(),
		) + $state;
		self::save( $state );

		return $state;
	}

	/**
	 * The folder of a job.
	 *
	 * @param string $id The job.
	 */
	public static function dir( string $id ): string {
		return self::root() . '/' . $id;
	}

	/**
	 * A job's state, or an error when there is no such job of that kind.
	 *
	 * @param mixed  $id   The job.
	 * @param string $kind `export` or `import`.
	 * @return array|WP_Error
	 */
	public static function get( $id, string $kind ) {
		$gone = new WP_Error( 'wpbun_transfer_job', __( 'This export or import is not there any more. Start again.', 'wpbun-ai-builder' ), array( 'status' => 404 ) );
		if ( ! self::valid_id( $id ) || '' === self::root() ) {
			return $gone;
		}
		$file  = self::dir( $id ) . '/state.json';
		$state = is_file( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( ! is_array( $state ) || $kind !== ( $state['kind'] ?? '' ) || $id !== ( $state['id'] ?? '' ) ) {
			return $gone;
		}

		return $state;
	}

	/**
	 * Store a job's state.
	 *
	 * @param array $state The state, with `id`.
	 */
	public static function save( array $state ): void {
		if ( self::valid_id( $state['id'] ?? null ) ) {
			file_put_contents( self::dir( $state['id'] ) . '/state.json', (string) wp_json_encode( $state ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
	}

	/**
	 * Remove a job folder and what is in it. Only a folder of this plugin's working folder.
	 *
	 * @param string $id The job.
	 */
	public static function remove( string $id ): void {
		if ( ! self::valid_id( $id ) || '' === self::root() ) {
			return;
		}
		$dir = self::dir( $id );
		foreach ( is_dir( $dir ) ? (array) scandir( $dir ) : array() as $name ) {
			if ( is_string( $name ) && '.' !== $name && '..' !== $name && is_file( $dir . '/' . $name ) && ! is_link( $dir . '/' . $name ) ) {
				wp_delete_file( $dir . '/' . $name );
			}
		}
		if ( is_dir( $dir ) ) {
			@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
		}
	}

	/**
	 * Remove the zip of an export (after its download, or an hour after it was made).
	 *
	 * @param mixed $id The job.
	 */
	public static function expire( $id ): void {
		if ( self::valid_id( $id ) && is_file( self::dir( $id ) . '/site.zip' ) ) {
			wp_delete_file( self::dir( $id ) . '/site.zip' );
		}
	}

	/**
	 * Remove the job folders older than a day, and the export zips older than an hour.
	 */
	public static function sweep(): void {
		$root = self::root();
		foreach ( '' === $root ? array() : (array) scandir( $root ) as $name ) {
			if ( ! self::valid_id( $name ) ) {
				continue;
			}
			$made = (int) filemtime( $root . '/' . $name . '/index.php' );
			if ( $made > 0 && $made < time() - self::LIFE ) {
				self::remove( $name );
			} elseif ( is_file( $root . '/' . $name . '/site.zip' ) && filemtime( $root . '/' . $name . '/site.zip' ) < time() - self::ZIP_LIFE ) {
				self::expire( $name );
			}
		}
	}
}
