<?php
/**
 * What the screen WPBun AI Builder > MCP shows (WPBun_AI_Builder_Mcp_Screen): whether connecting is on, the
 * apps and their steps, the check, what an app may do, the site token, and the connected apps. It is drawn here, in
 * PHP, and drawn again by its REST routes after each action, so the script only sends the action and puts the answer
 * in place. The views are in views/card*.php.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The card.
 */
final class WPBun_AI_Builder_Mcp_Card {

	/**
	 * What a site token gets when the owner changes nothing: what the approve screen ticks for an app that asks for
	 * nothing in particular (WPBun_AI_Builder_Mcp_Oauth_Authorize).
	 */
	const PICKED = array( 'read', 'edit', 'build' );

	/**
	 * A view of this folder, drawn with what it is given.
	 *
	 * @param string $name The file in views/, without `.php`.
	 * @param array  $view What the view shows; the file reads nothing else.
	 * @throws Throwable What the view threw, after its output was thrown away.
	 */
	public static function view( string $name, array $view ): string {
		ob_start();
		try {
			require __DIR__ . '/views/' . $name . '.php';
		} catch ( Throwable $e ) {
			ob_end_clean();
			throw $e;
		}

		return (string) ob_get_clean();
	}

	/**
	 * How long ago something was, in words.
	 *
	 * @param int $time When; 0 for never.
	 */
	private static function ago( int $time ): string {
		if ( $time < 1 ) {
			return __( 'Never', 'wpbun-ai-builder' );
		}

		/* translators: %s: a time span such as "5 minutes". */
		return sprintf( __( '%s ago', 'wpbun-ai-builder' ), human_time_diff( $time, time() ) );
	}

	/**
	 * Each permission an app may have, in the order of WPBun_AI_Builder_Mcp::SCOPES, with a short name and one line.
	 * `big`: a bigger permission. `fixed`: always given.
	 *
	 * @return array[] By scope.
	 */
	public static function permissions(): array {
		$words = array(
			'read'     => array( __( 'Read', 'wpbun-ai-builder' ), __( 'See pages, the design, pictures and the version history. Always on.', 'wpbun-ai-builder' ) ),
			'edit'     => array( __( 'Edit', 'wpbun-ai-builder' ), __( 'Change pages, posts and SEO fields, and undo changes.', 'wpbun-ai-builder' ) ),
			'build'    => array( __( 'Build', 'wpbun-ai-builder' ), __( 'Start the site: the design, colours, new pages and the menu.', 'wpbun-ai-builder' ) ),
			'settings' => array( __( 'SEO settings', 'wpbun-ai-builder' ), __( 'Change the SEO settings of the whole site.', 'wpbun-ai-builder' ) ),
			'publish'  => array( __( 'Publish', 'wpbun-ai-builder' ), __( 'Put pages and posts live for visitors. Without it, what the app makes stays a draft.', 'wpbun-ai-builder' ) ),
			'addons'   => array( __( 'Add-ons', 'wpbun-ai-builder' ), __( 'Install WPBun add-ons, switch them on or off, and set up the shop and bookings.', 'wpbun-ai-builder' ) ),
		);
		$out   = array();
		foreach ( WPBun_AI_Builder_Mcp::SCOPES as $scope ) {
			$out[ $scope ] = array(
				'name'  => $scope,
				'title' => $words[ $scope ][0] ?? $scope,
				'line'  => $words[ $scope ][1] ?? WPBun_AI_Builder_Mcp_Connections::scope_label( $scope ),
				'big'   => in_array( $scope, array( 'publish', 'addons' ), true ),
				'fixed' => 'read' === $scope,
			);
		}

		return $out;
	}

	/**
	 * The connected apps as the screen lists them. No token, no address of the caller.
	 *
	 * @return array[]
	 */
	public static function connections(): array {
		$names = self::permissions();
		$rows  = array();
		foreach ( WPBun_AI_Builder_Mcp_Connections::all() as $connection ) {
			$user   = get_userdata( (int) $connection['user'] );
			$can    = array();
			foreach ( (array) $connection['scopes'] as $scope ) {
				$can[] = (string) ( $names[ $scope ]['title'] ?? $scope );
			}
			$site   = 'site' === $connection['kind'];
			$app    = $site ? trim( (string) ( $connection['app'] ?? '' ) ) : '';
			$app    = '' === $app ? '' : WPBun_AI_Builder_Mcp_Connections::app_label( $app );
			$rows[] = array(
				'id'      => (string) $connection['id'],
				'name'    => self::row_name( $connection, $app ),
				// For the questions and the card's head: "Let Site token publish?", "Connected: Site token, ChatGPT."
				'short'   => $site && '' === $app ? __( 'Site token', 'wpbun-ai-builder' ) : self::row_name( $connection, $app ),
				'app'     => $site ? $app : (string) $connection['name'],
				'version' => $site ? (string) ( $connection['app_version'] ?? '' ) : '',
				'site'    => $site,
				'unused'  => 0 === (int) $connection['used'],
				'by'      => $user ? (string) $user->display_name : '',
				'made'    => (string) date_i18n( (string) get_option( 'date_format', 'j M Y' ), (int) $connection['made'] ),
				'can'     => implode( ', ', $can ),
				'publish' => in_array( 'publish', (array) $connection['scopes'], true ),
				'used'    => self::ago( (int) $connection['used'] ),
			);
		}

		return $rows;
	}

	/**
	 * The name of a connection in the list: the app's own, and for the site token the app that last used it,
	 * "Claude Code (site token)", or "Site token, not used yet" before any app has.
	 *
	 * @param array  $connection The stored row.
	 * @param string $app        The app the site token's `initialize` named, or ''.
	 */
	private static function row_name( array $connection, string $app ): string {
		if ( 'site' !== $connection['kind'] ) {
			return (string) $connection['name'];
		}
		if ( '' !== $app ) {
			/* translators: %s: an app's name, such as "Claude Code". */
			return sprintf( __( '%s (site token)', 'wpbun-ai-builder' ), $app );
		}

		return 0 === (int) $connection['used'] ? __( 'Site token, not used yet', 'wpbun-ai-builder' ) : __( 'Site token', 'wpbun-ai-builder' );
	}

	/**
	 * Everything the screen shows.
	 *
	 * @param array $more `token` (shown once), `picked` (the permissions of the token), `test` (the self-test's
	 *                    line), `log` (rows of one connection), `message`.
	 */
	public static function state( array $more = array() ): array {
		$url   = WPBun_AI_Builder_Mcp::url();
		$local = WPBun_AI_Builder_Mcp::local();
		$https = 'https' === wp_parse_url( home_url(), PHP_URL_SCHEME );
		$rows  = self::connections();

		return $more + array(
			'enabled'     => WPBun_AI_Builder_Mcp::enabled(),
			'url'         => $url,
			'command'     => 'claude mcp add --transport http my-site ' . $url,
			'with_token'  => 'claude mcp add --transport http my-site ' . $url . ' --header "Authorization: Bearer YOUR-SITE-TOKEN"',
			'xai'         => (string) wp_json_encode(
				array(
					'type'          => 'mcp',
					'server_url'    => $url,
					'server_label'  => 'my_site',
					'authorization' => 'YOUR-SITE-TOKEN',
				),
				JSON_UNESCAPED_SLASHES
			),
			'local'       => $local,
			// claude.ai, Desktop, ChatGPT and Grok reach the site from the internet: public and HTTPS only.
			'remote'      => ! $local && $https,
			// Why they cannot, in one sentence, or ''.
			'unreachable' => $local
				? __( 'This site runs on your computer, so apps on the internet can\'t reach it. Claude Code on this computer can.', 'wpbun-ai-builder' )
				: ( $https ? '' : __( 'This site has no HTTPS, so apps on the internet won\'t connect to it. Add a certificate first.', 'wpbun-ai-builder' ) ),
			'rules'       => WPBun_AI_Builder_Mcp_Discovery_Root::rules(),
			'permalinks'  => admin_url( 'options-permalink.php' ),
			// Where a design the site does not have yet comes from: '' when nothing can add one (no request is made).
			'catalogue'   => (string) wp_parse_url( WPBun_AI_Builder_Design_Sources::catalogue( 0 )['endpoint'], PHP_URL_HOST ),
			'connections' => $rows,
			'has_token'   => null !== WPBun_AI_Builder_Mcp_Connections::get( WPBun_AI_Builder_Mcp_Connections::SITE ),
			'permissions' => self::permissions(),
			'picked'      => self::PICKED,
			'token'       => '',
			'test'        => null,
			'log'         => null,
			'message'     => '',
		);
	}

	/**
	 * The card as HTML.
	 *
	 * @param array $more See state().
	 */
	public static function html( array $more = array() ): string {
		return self::view( 'card', self::state( $more ) );
	}

	/**
	 * The logo files of the AI apps (assets/images/ai-apps/, from Lobe Icons, MIT), by the app's key.
	 */
	const LOGOS = array(
		'code'    => 'claude-code',
		'claude'  => 'claude',
		'chatgpt' => 'chatgpt',
		'grok'    => 'grok',
	);

	/**
	 * Which app a connection's name is, for its logo: the key of LOGOS, or '' for another app.
	 *
	 * @param string $name What the app calls itself.
	 */
	public static function app_of( string $name ): string {
		$name = strtolower( $name );
		$keys = array(
			'claude code' => 'code',
			'claude'      => 'claude',
			'chatgpt'     => 'chatgpt',
			'openai'      => 'chatgpt',
			'grok'        => 'grok',
		);
		foreach ( $keys as $word => $key ) {
			if ( false !== strpos( $name, $word ) ) {
				return $key;
			}
		}

		return '';
	}

	/**
	 * An app's logo in a 40 px tile: its file when the plugin has it, otherwise the first letter of its name on grey.
	 *
	 * @param string $key  The app's key (LOGOS), or ''.
	 * @param string $name The app's name.
	 */
	public static function logo_html( string $key, string $name ): string {
		$tile = 'flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-[#e5e7eb] bg-white';
		$file = isset( self::LOGOS[ $key ] ) ? 'assets/images/ai-apps/' . self::LOGOS[ $key ] . '.svg' : '';
		if ( '' !== $file && is_readable( WPBUN_AI_BUILDER_DIR . '/' . $file ) ) {
			return '<span class="' . esc_attr( $tile ) . '" aria-hidden="true" data-mcp-logo="file"><img class="h-6 w-6 object-contain" src="' . esc_url( plugins_url( $file, WPBUN_AI_BUILDER_FILE ) ) . '" alt="" width="24" height="24"></span>';
		}
		$letter = function_exists( 'mb_substr' ) ? mb_substr( trim( $name ), 0, 1 ) : substr( trim( $name ), 0, 1 );

		return '<span class="' . esc_attr( $tile . ' bg-[#f9fafb] text-base font-medium text-[#4b5563]' ) . '" aria-hidden="true" data-mcp-logo="letter">' . esc_html( strtoupper( $letter ) ) . '</span>';
	}

	/**
	 * The tile of a site token no app has named yet: a key, in the 40 px tile of logo_html().
	 */
	public static function key_html(): string {
		return '<span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-[#e5e7eb] bg-[#f9fafb] text-[#4b5563]" aria-hidden="true" data-mcp-logo="key">' . WPBun_AI_Builder_Ui::icon( 'key', 'h-5 w-5' ) . '</span>';
	}

	/**
	 * Something to copy (an address, a command, lines for the server) in a code block, with its Copy button.
	 *
	 * @param string $text  What is copied.
	 * @param string $label The button's name for a screen reader, or '' for "Copy".
	 */
	public static function copy_html( string $text, string $label = '' ): string {
		$button = WPBun_AI_Builder_Ui::button( __( 'Copy', 'wpbun-ai-builder' ), 'secondary', array( 'data-mcp' => 'copy', 'aria-label' => '' === $label ? null : $label ) );

		return '<div class="flex flex-col gap-2 sm:flex-row sm:items-start"><code class="' . esc_attr( WPBun_AI_Builder_Ui::CODE ) . '" data-mcp-text>' . esc_html( $text ) . '</code>' . $button . '</div>';
	}
}
