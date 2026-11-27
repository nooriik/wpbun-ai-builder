<?php
/**
 * The connections: one row per approved app, which the owner can end at any time. A row says which app, which
 * WordPress user it acts as, what it may do, when it was made and last used. The site token is a connection like
 * any other, with the fixed id `site`.
 *
 * A connection only works while its user exists and is an administrator: otherwise it is ended on its next use.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * MCP connections.
 */
final class WPBun_AI_Builder_Mcp_Connections {

	const OPTION = WPBun_AI_Builder_Options::MCP_CONNECTIONS;

	const MAX = 20;

	const SITE = 'site';

	/**
	 * What each permission is called on the approve screen and in the list.
	 */
	public static function scope_labels(): array {
		return array(
			'read'     => __( 'Read the site: pages, design, pictures, history', 'wpbun-ai-builder' ),
			'edit'     => __( 'Change pages and posts, SEO fields, and undo changes', 'wpbun-ai-builder' ),
			'build'    => __( 'Start the site: design, colours, new pages, menu', 'wpbun-ai-builder' ),
			'settings' => __( 'Change site-wide SEO settings', 'wpbun-ai-builder' ),
			'publish'  => __( 'Publish: put pages and posts live for visitors', 'wpbun-ai-builder' ),
			'addons'   => __( 'Add-ons: install WPBun add-ons, switch them on or off, and set up the shop and bookings', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * The name of one permission.
	 *
	 * @param string $scope The permission.
	 */
	public static function scope_label( string $scope ): string {
		return (string) ( self::scope_labels()[ $scope ] ?? $scope );
	}

	/**
	 * The permissions among what was asked for, `read` always first.
	 *
	 * @param mixed $asked A list of names.
	 * @return string[]
	 */
	public static function clean_scopes( $asked ): array {
		$asked = is_array( $asked ) ? $asked : array();

		return array_values( array_unique( array_merge( array( 'read' ), array_values( array_intersect( WPBun_AI_Builder_Mcp::SCOPES, $asked ) ) ) ) );
	}

	/**
	 * Every connection, by id.
	 *
	 * @return array[]
	 */
	public static function all(): array {
		$rows = get_option( self::OPTION, array() );

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * One connection.
	 *
	 * @param string $id Its id.
	 * @return array|null
	 */
	public static function get( string $id ) {
		$row = self::all()[ $id ] ?? null;

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Add or replace a connection.
	 *
	 * @param array $row `id`, `client`, `name`, `user`, `scopes`, `kind` (`oauth` or `site`).
	 * @return bool False when the list is full.
	 */
	public static function add( array $row ): bool {
		$rows = self::all();
		if ( ! isset( $rows[ $row['id'] ] ) && count( $rows ) >= self::MAX ) {
			return false;
		}
		$rows[ $row['id'] ] = array(
			'id'     => (string) $row['id'],
			'client' => (string) ( $row['client'] ?? '' ),
			'name'   => (string) $row['name'],
			'user'   => (int) $row['user'],
			'scopes' => self::clean_scopes( $row['scopes'] ?? array() ),
			'kind'   => 'site' === ( $row['kind'] ?? '' ) ? 'site' : 'oauth',
			'made'   => time(),
			'used'   => 0,
			'ip'     => '',
		);
		update_option( self::OPTION, $rows, false );

		return true;
	}

	/**
	 * End a connection: its row and every token of it.
	 *
	 * @param string $id Its id.
	 * @return bool Whether there was one.
	 */
	public static function end( string $id ): bool {
		$rows = self::all();
		WPBun_AI_Builder_Mcp_Tokens::save( WPBun_AI_Builder_Mcp_Tokens::without( $id ) );
		if ( ! isset( $rows[ $id ] ) ) {
			return false;
		}
		unset( $rows[ $id ] );
		update_option( self::OPTION, $rows, false );

		return true;
	}

	/**
	 * Allow or forbid publishing for a connection.
	 *
	 * @param string $id  Its id.
	 * @param bool   $may Whether it may publish.
	 */
	public static function set_publish( string $id, bool $may ): bool {
		$rows = self::all();
		if ( ! isset( $rows[ $id ] ) ) {
			return false;
		}
		$scopes               = array_diff( (array) $rows[ $id ]['scopes'], array( 'publish' ) );
		$rows[ $id ]['scopes'] = self::clean_scopes( $may ? array_merge( $scopes, array( 'publish' ) ) : $scopes );
		update_option( self::OPTION, $rows, false );

		return true;
	}

	/**
	 * Note that a connection was used: at most one write a minute.
	 *
	 * @param string $id Its id.
	 * @param string $ip The caller's address.
	 */
	public static function touch( string $id, string $ip ): void {
		$rows = self::all();
		if ( ! isset( $rows[ $id ] ) || time() - (int) $rows[ $id ]['used'] < 60 ) {
			return;
		}
		$rows[ $id ]['used'] = time();
		$rows[ $id ]['ip']   = substr( (string) preg_replace( '/[^0-9a-fA-F:.]/', '', $ip ), 0, 45 );
		update_option( self::OPTION, $rows, false );
	}

	/**
	 * Note which app uses the site token: the name and version it gives in `clientInfo` of MCP's `initialize`,
	 * cleaned (plain text, one line, at most 60 and 20 characters). A name that looks like a key or a token (a long
	 * run of letters and digits) is not kept. Written only when it changed. A new site token starts without one.
	 *
	 * @param string $id   The connection.
	 * @param mixed  $info `clientInfo` as the app sent it.
	 */
	public static function note_app( string $id, $info ): void {
		$rows = self::all();
		if ( ! isset( $rows[ $id ] ) || 'site' !== ( $rows[ $id ]['kind'] ?? '' ) || ! is_array( $info ) ) {
			return;
		}
		$name    = self::app_name( $info['name'] ?? '' );
		$version = is_string( $info['version'] ?? null ) ? substr( (string) preg_replace( '/[^0-9A-Za-z.+_-]/', '', $info['version'] ), 0, 20 ) : '';
		if ( '' === $name || ( ( $rows[ $id ]['app'] ?? '' ) === $name && ( $rows[ $id ]['app_version'] ?? '' ) === $version ) ) {
			return;
		}
		$rows[ $id ]['app']         = $name;
		$rows[ $id ]['app_version'] = $version;
		update_option( self::OPTION, $rows, false );
	}

	/**
	 * An app's name as `clientInfo` gives it, made safe to keep and show: plain text on one line, at most 60
	 * characters, '' when it looks like a secret (24 or more letters and digits in a row).
	 *
	 * @param mixed $name What the app sent.
	 */
	public static function app_name( $name ): string {
		if ( ! is_string( $name ) ) {
			return '';
		}
		$name = trim( (string) preg_replace( '/[\x00-\x1F\x7F\s]+/u', ' ', wp_strip_all_tags( $name ) ) );
		$name = function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 60, 'UTF-8' ) : substr( $name, 0, 60 );

		return 1 === preg_match( '/[A-Za-z0-9_-]{24,}/', $name ) ? '' : trim( $name );
	}

	/**
	 * The name to show for an app the site token's `initialize` named: the stored name as it is when it reads like a
	 * name, else made one ("claude-code" is "Claude Code", "openai-mcp" is "ChatGPT").
	 *
	 * @param string $name The stored name.
	 */
	public static function app_label( string $name ): string {
		$known = array(
			'claude-code' => 'Claude Code',
			'claude-ai'   => 'Claude',
			'openai-mcp'  => 'ChatGPT',
			'chatgpt'     => 'ChatGPT',
		);
		$key   = strtolower( trim( $name ) );
		if ( isset( $known[ $key ] ) ) {
			return $known[ $key ];
		}

		return 1 === preg_match( '/^[a-z0-9]+([-_][a-z0-9]+)*$/', $name ) ? ucwords( str_replace( array( '-', '_' ), ' ', $name ) ) : $name;
	}

	/**
	 * The connection an Authorization header signs in as, when its token is good and its user still is an
	 * administrator of this site. A connection whose user is gone or was demoted is ended.
	 *
	 * @param string $header The Authorization header.
	 * @return array|null
	 */
	public static function signed_in( string $header ) {
		$row = WPBun_AI_Builder_Mcp_Tokens::find( WPBun_AI_Builder_Mcp_Tokens::bearer( $header ) );
		if ( null === $row ) {
			return null;
		}
		$connection = self::get( (string) $row['c'] );
		if ( null === $connection ) {
			return null;
		}
		$user = get_userdata( (int) $connection['user'] );
		if ( ! $user || ! user_can( $user, 'manage_options' ) ) {
			self::end( (string) $connection['id'] );

			return null;
		}

		return $connection;
	}

	/**
	 * Make the site token: a connection with the id `site`, acting as the administrator who made it.
	 *
	 * @param string[] $scopes What it may do.
	 * @param int      $user   The administrator.
	 * @return string The token, to show once; '' when the list is full.
	 */
	public static function site_token( array $scopes, int $user ): string {
		$added = self::add(
			array(
				'id'     => self::SITE,
				'name'   => __( 'Site token', 'wpbun-ai-builder' ),
				'user'   => $user,
				'scopes' => $scopes,
				'kind'   => 'site',
			)
		);

		return $added ? WPBun_AI_Builder_Mcp_Tokens::site( self::SITE ) : '';
	}
}
