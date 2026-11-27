<?php
/**
 * The approve screen: a page of wp-admin, so WordPress itself asks for the sign-in (and a second factor, when the
 * site has one) before anything is shown. An administrator sees which app asks, where they are sent afterwards
 * and what the app may do, and approves or cancels. Approving is a form post with a nonce, and the page cannot be
 * shown inside a frame.
 *
 * An app that is not known, or that asks to send the owner to an address it did not register, gets no redirect:
 * the fault is shown here.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The approve screen.
 */
final class WPBun_AI_Builder_Mcp_Oauth_Authorize {

	const NONCE = 'wpbun_ai_builder_mcp_approve';

	const FIELDS = array( 'client_id', 'redirect_uri', 'state', 'scope', 'code_challenge', 'code_challenge_method', 'response_type', 'resource' );

	/**
	 * Add the page. It is in no menu.
	 */
	public static function page(): void {
		$hook = (string) add_submenu_page( '', __( 'Approve an app', 'wpbun-ai-builder' ), '', 'read', WPBun_AI_Builder_Mcp::APPROVE_PAGE, array( __CLASS__, 'render' ) );
		if ( '' !== $hook ) {
			add_action( 'load-' . $hook, array( __CLASS__, 'load' ) );
			add_action( 'load-' . $hook, array( __CLASS__, 'look' ) );
		}
	}

	/**
	 * The look of the screen: the app's Tailwind (admin-tw.css, scoped to the .wbs the views wrap their markup in).
	 */
	public static function look(): void {
		// A page in no menu has no title of its own: the browser tab would say only the site's name.
		$GLOBALS['title'] = __( 'Connect an app', 'wpbun-ai-builder' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- wp-admin reads it for the tab's title.
		add_action(
			'admin_enqueue_scripts',
			static function (): void {
				wp_enqueue_style( 'wpbun-ai-builder-admin-tw', WPBun_AI_Builder_Assets::base() . '/admin-tw.css', array(), WPBun_AI_Builder_Assets::version( 'admin-tw.css' ) );
			}
		);
	}

	/**
	 * What the request asks, as texts.
	 *
	 * @return string[]
	 */
	private static function asked(): array {
		$from = 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ? $_POST : $_GET; // phpcs:ignore WordPress.Security.NonceVerification -- Read only; the nonce is checked in load() before anything is approved.
		$out  = array();
		foreach ( self::FIELDS as $field ) {
			$out[ $field ] = isset( $from[ $field ] ) && is_string( $from[ $field ] ) ? substr( wp_unslash( $from[ $field ] ), 0, 2000 ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Each field is matched or escaped where it is used.
		}

		return $out;
	}

	/**
	 * Why nothing can be approved, shown on the screen; '' when the request may go on.
	 *
	 * @param string[] $asked The request.
	 */
	public static function fault( array $asked ): string {
		if ( ! WPBun_AI_Builder_Mcp::enabled() ) {
			/* translators: %s: where the screen is, such as "WPBun AI Builder > MCP". */
			return sprintf( __( 'Connecting an app is switched off on this site. Switch it on in %s.', 'wpbun-ai-builder' ), WPBun_AI_Builder_Mcp_Screen::place() );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return __( 'Only an administrator of this site can connect an app. Sign in as one and try again.', 'wpbun-ai-builder' );
		}
		$client = WPBun_AI_Builder_Mcp_Oauth_Clients::get( $asked['client_id'] );
		if ( null === $client || ! WPBun_AI_Builder_Mcp_Oauth_Clients::redirect_matches( $asked['redirect_uri'], (array) $client['uris'] ) ) {
			return __( 'This app is not known to this site, or it asked to send you somewhere it did not register. Nothing was approved. Go back to the app (Claude, ChatGPT, Grok) and connect again.', 'wpbun-ai-builder' );
		}

		return '';
	}

	/**
	 * What is wrong with a request of a known app: an OAuth error it is told by redirect, or ''.
	 *
	 * @param string[] $asked The request.
	 */
	public static function refusal( array $asked ): string {
		if ( 'code' !== $asked['response_type'] ) {
			return 'unsupported_response_type';
		}
		if ( 'S256' !== $asked['code_challenge_method'] || 1 !== preg_match( '/^[A-Za-z0-9_-]{43}$/', $asked['code_challenge'] ) ) {
			return 'invalid_request';
		}
		if ( '' !== $asked['resource'] && ! WPBun_AI_Builder_Mcp_Compat_Shape::same_resource( $asked['resource'] ) ) {
			return 'invalid_target';
		}

		return '';
	}

	/**
	 * The address the owner is sent back to.
	 *
	 * @param string[] $asked The request.
	 * @param array    $more  `code`, or `error`.
	 */
	public static function back( array $asked, array $more ): string {
		$more += array_filter(
			array(
				'state' => $asked['state'],
				'iss'   => WPBun_AI_Builder_Mcp::issuer(),
			),
			'strlen'
		);

		return $asked['redirect_uri'] . ( false === strpos( $asked['redirect_uri'], '?' ) ? '?' : '&' ) . http_build_query( $more, '', '&', PHP_QUERY_RFC3986 );
	}

	/**
	 * Before the screen is drawn: forbid framing, and carry out a decision.
	 */
	public static function load(): void {
		header( 'X-Frame-Options: DENY' );
		header( "Content-Security-Policy: frame-ancestors 'none'" );
		header( 'Referrer-Policy: no-referrer' );
		nocache_headers();
		$asked = self::asked();
		if ( '' !== self::fault( $asked ) ) {
			return;
		}
		if ( '' !== self::refusal( $asked ) ) {
			// Shown on the screen, never answered by a redirect the owner did not choose (no open redirect).
			return;
		}
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			return;
		}
		if ( ! isset( $_POST['_wpnonce'] ) || 1 !== wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), self::NONCE . '|' . $asked['client_id'] ) ) {
			WPBun_AI_Builder_Mcp_Memory::now()->touched = array( 'expired' => true );

			return;
		}
		if ( 'approve' !== ( isset( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '' ) ) {
			self::leave( self::back( $asked, array( 'error' => 'access_denied' ) ) );
		}
		$ticked = isset( $_POST['scopes'] ) && is_array( $_POST['scopes'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['scopes'] ) ) : array();
		$code   = WPBun_AI_Builder_Mcp_Oauth_Token::code(
			array(
				'client'    => $asked['client_id'],
				'redirect'  => $asked['redirect_uri'],
				'challenge' => $asked['code_challenge'],
				'scopes'    => WPBun_AI_Builder_Mcp_Connections::clean_scopes( $ticked ),
				'user'      => get_current_user_id(),
			)
		);
		self::leave( self::back( $asked, array( 'code' => $code ) ) );
	}

	/**
	 * Send the owner to the app's address and stop.
	 *
	 * @param string $url The address, checked against the app's registration before.
	 */
	private static function leave( string $url ): void {
		wp_redirect( $url, 302, 'WPBun AI Builder' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- The address is one the app registered and the administrator sees on the screen.
		exit;
	}

	/**
	 * What the screen shows.
	 *
	 * @param string[] $asked The request.
	 */
	public static function view( array $asked ): array {
		$client = WPBun_AI_Builder_Mcp_Oauth_Clients::get( $asked['client_id'] );
		$who    = WPBun_AI_Builder_Mcp_Clients_Known::who( $asked['redirect_uri'], (string) ( $client['name'] ?? '' ) );
		$wanted = '' === trim( $asked['scope'] ) ? array( 'read', 'edit', 'build' ) : (array) preg_split( '/\s+/', trim( $asked['scope'] ) );
		$scopes = array();
		$words  = WPBun_AI_Builder_Mcp_Card::permissions();
		foreach ( WPBun_AI_Builder_Mcp_Connections::scope_labels() as $scope => $label ) {
			$scopes[] = array(
				'name'   => $scope,
				'label'  => $label,
				// The same name, sentence and badge as the permissions on the MCP screen.
				'title'  => (string) ( $words[ $scope ]['title'] ?? $label ),
				'line'   => (string) ( $words[ $scope ]['line'] ?? '' ),
				'big'    => ! empty( $words[ $scope ]['big'] ),
				'fixed'  => 'read' === $scope,
				// Settings and publishing are never ticked for the owner: they tick them.
				'ticked' => 'read' === $scope || ( in_array( $scope, array( 'edit', 'build' ), true ) && in_array( $scope, $wanted, true ) ),
			);
		}
		$hidden = array();
		foreach ( self::FIELDS as $field ) {
			if ( '' !== $asked[ $field ] ) {
				$hidden[ $field ] = $asked[ $field ];
			}
		}

		return array(
			'app'    => (string) ( $client['name'] ?? '' ),
			'known'  => $who['name'],
			'doubt'  => $who['doubt'],
			'site'   => wp_specialchars_decode( (string) get_option( 'blogname', '' ), ENT_QUOTES ),
			'user'   => (string) wp_get_current_user()->display_name,
			'host'   => $who['host'],
			'local'  => $who['local'],
			'scopes' => $scopes,
			'hidden' => $hidden,
			'nonce'  => wp_create_nonce( self::NONCE . '|' . $asked['client_id'] ),
			'action' => admin_url( 'admin.php?page=' . WPBun_AI_Builder_Mcp::APPROVE_PAGE ),
			'place'  => WPBun_AI_Builder_Mcp_Screen::place(),
		);
	}

	/**
	 * Draw the screen.
	 */
	public static function render(): void {
		$asked = self::asked();
		$fault = self::fault( $asked );
		$back  = '';
		if ( '' === $fault && '' !== self::refusal( $asked ) ) {
			$fault = self::refusal_text( self::refusal( $asked ) );
			// The owner may go back to the app, by a link that shows where it leads; never sent there unasked.
			$back = self::back( $asked, array( 'error' => self::refusal( $asked ) ) );
		}
		if ( '' === $fault && ! empty( WPBun_AI_Builder_Mcp_Memory::now()->touched['expired'] ) ) {
			$fault = __( 'This page was open too long. Go back to the app and connect again.', 'wpbun-ai-builder' );
		}
		$error = array(
			'message' => $fault,
			'back'    => $back,
			'host'    => strtolower( (string) wp_parse_url( $asked['redirect_uri'], PHP_URL_HOST ) ),
		);
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The views escape everything they print.
		echo '' !== $fault ? WPBun_AI_Builder_Mcp_Card::view( 'approve-error', $error ) : WPBun_AI_Builder_Mcp_Card::view( 'approve', self::view( $asked ) );
	}

	/**
	 * What a refusal means, in words for the owner.
	 *
	 * @param string $error An OAuth error of refusal().
	 */
	public static function refusal_text( string $error ): string {
		if ( 'invalid_target' === $error ) {
			/* translators: %s: where the screen is, such as "WPBun AI Builder > MCP". */
			return sprintf( __( 'The app asked to connect to another address than this site\'s. Nothing was approved. Copy the address from %s and add it again.', 'wpbun-ai-builder' ), WPBun_AI_Builder_Mcp_Screen::place() );
		}

		return __( 'The app sent a sign-in request this site does not accept (it needs the code flow with PKCE S256). Nothing was approved. Update the app, or tell its maker.', 'wpbun-ai-builder' );
	}
}
