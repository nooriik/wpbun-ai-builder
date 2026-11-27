<?php
/**
 * The token endpoint and the revoke endpoint. A code is good once, for a minute, for the app and the address it
 * was made for, and only with the secret whose hash came with the request for approval (PKCE). A refresh token is
 * good once: each use gives a new pair, and a second showing of a used one ends the connection, because then two
 * parties hold it.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Codes and tokens.
 */
final class WPBun_AI_Builder_Mcp_Oauth_Token {

	const CODE = 'wpbun_ai_builder_mcp_c_';

	const CODE_LIFE = 60;

	/**
	 * Make a code for an approval.
	 *
	 * @param array $row `client`, `redirect`, `challenge`, `scopes`, `user`.
	 * @return string The code.
	 */
	public static function code( array $row ): string {
		$code = 'wpbm_o_' . bin2hex( random_bytes( 24 ) );
		set_transient( self::CODE . WPBun_AI_Builder_Mcp_Tokens::hash( $code ), $row + array( 'x' => time() + self::CODE_LIFE ), self::CODE_LIFE );

		return $code;
	}

	/**
	 * The hash of a PKCE secret, as a client sends it with its request for approval.
	 *
	 * @param string $verifier The secret.
	 */
	public static function challenge( string $verifier ): string {
		return rtrim( strtr( base64_encode( hash( 'sha256', $verifier, true ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- PKCE (RFC 7636).
	}

	/**
	 * Answer a request for tokens.
	 *
	 * @param array  $form The form fields.
	 * @param string $ip   The caller's address.
	 * @return array The reply.
	 */
	public static function token( array $form, string $ip ): array {
		$grant = (string) ( $form['grant_type'] ?? '' );
		if ( WPBun_AI_Builder_Mcp_Limits::blocked( $ip ) > 0 ) {
			return WPBun_AI_Builder_Mcp_Reply::oauth_error( 429, 'too_many_requests', 'Too many failed tries from this address. Wait ten minutes.' );
		}
		if ( 'authorization_code' === $grant ) {
			$answer = self::from_code( $form );
		} elseif ( 'refresh_token' === $grant ) {
			$answer = self::from_refresh( $form );
		} else {
			return WPBun_AI_Builder_Mcp_Reply::oauth_error( 400, 'unsupported_grant_type', 'Use authorization_code or refresh_token.' );
		}
		if ( is_string( $answer ) ) {
			WPBun_AI_Builder_Mcp_Limits::failed( $ip );

			return WPBun_AI_Builder_Mcp_Reply::oauth_error( 400, 'invalid_grant', $answer );
		}

		return WPBun_AI_Builder_Mcp_Reply::make( 200, $answer, array( 'Pragma' => 'no-cache' ) );
	}

	/**
	 * Whether a user may still hold a connection.
	 *
	 * @param int $user The user.
	 */
	private static function administrator( int $user ): bool {
		$found = get_userdata( $user );

		return $found && user_can( $found, 'manage_options' );
	}

	/**
	 * Tokens for a code.
	 *
	 * @param array $form The form fields.
	 * @return array|string The tokens, or why not.
	 */
	private static function from_code( array $form ) {
		$key = self::CODE . WPBun_AI_Builder_Mcp_Tokens::hash( (string) ( $form['code'] ?? '' ) );
		$row = get_transient( $key );
		delete_transient( $key ); // One use, whatever happens next.
		$bad = 'The code is not valid, was used, or does not belong to this request. Connect again.';
		if ( ! is_array( $row ) || (int) $row['x'] < time() || $row['client'] !== (string) ( $form['client_id'] ?? '' ) || $row['redirect'] !== (string) ( $form['redirect_uri'] ?? '' ) ) {
			return $bad;
		}
		$verifier = (string) ( $form['code_verifier'] ?? '' );
		if ( 1 !== preg_match( '/^[A-Za-z0-9._~-]{43,128}$/', $verifier ) || ! hash_equals( (string) $row['challenge'], self::challenge( $verifier ) ) ) {
			return $bad;
		}
		if ( isset( $form['resource'] ) && ! WPBun_AI_Builder_Mcp_Compat_Shape::same_resource( $form['resource'] ) ) {
			return 'The code was made for another address than the one asked for.';
		}
		$client = WPBun_AI_Builder_Mcp_Oauth_Clients::get( $row['client'] );
		if ( null === $client || ! self::administrator( (int) $row['user'] ) ) {
			return $bad;
		}
		// An app that connects again replaces its earlier connection.
		foreach ( WPBun_AI_Builder_Mcp_Connections::all() as $connection ) {
			if ( $connection['client'] === $row['client'] ) {
				WPBun_AI_Builder_Mcp_Connections::end( (string) $connection['id'] );
			}
		}
		$id    = 'c' . bin2hex( random_bytes( 8 ) );
		$added = WPBun_AI_Builder_Mcp_Connections::add(
			array(
				'id'     => $id,
				'client' => (string) $row['client'],
				'name'   => (string) $client['name'],
				'user'   => (int) $row['user'],
				'scopes' => (array) $row['scopes'],
			)
		);
		if ( ! $added ) {
			return 'This site has its most connections (' . WPBun_AI_Builder_Mcp_Connections::MAX . '). Disconnect one in ' . WPBun_AI_Builder_Mcp_Screen::PLACE . ', then connect again.';
		}

		return WPBun_AI_Builder_Mcp_Tokens::issue( $id, WPBun_AI_Builder_Mcp_Connections::get( $id )['scopes'] );
	}

	/**
	 * New tokens for a refresh token.
	 *
	 * @param array $form The form fields.
	 * @return array|string The tokens, or why not.
	 */
	private static function from_refresh( array $form ) {
		$bad        = 'The refresh token is not valid any more. Connect again.';
		$token      = (string) ( $form['refresh_token'] ?? '' );
		$owner      = WPBun_AI_Builder_Mcp_Tokens::owner( $token );
		$connection = '' === $owner ? null : WPBun_AI_Builder_Mcp_Connections::get( $owner );
		// The app is checked before the token is spent, so another app cannot use up someone's token.
		if ( null === $connection || $connection['client'] !== (string) ( $form['client_id'] ?? '' ) ) {
			return $bad;
		}
		if ( '' === WPBun_AI_Builder_Mcp_Tokens::spend( $token ) ) {
			return $bad;
		}
		if ( ! self::administrator( (int) $connection['user'] ) ) {
			WPBun_AI_Builder_Mcp_Connections::end( $owner );

			return $bad;
		}

		return WPBun_AI_Builder_Mcp_Tokens::issue( $owner, (array) $connection['scopes'] );
	}

	/**
	 * The REST route of the token endpoint.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response
	 */
	public static function token_route( $request ) {
		$read = WPBun_AI_Builder_Mcp::read( $request );

		return WPBun_AI_Builder_Mcp::answer( WPBun_AI_Builder_Mcp_Transport_Http::open( self::token( self::with_client( $read['form'], (string) ( $read['headers']['authorization'] ?? '' ) ), $read['ip'] ) ) );
	}

	/**
	 * The form with the app's id taken from HTTP Basic when the form has none: an app registered without a secret
	 * may still send its id that way (client_secret_basic with an empty secret). A secret is never needed.
	 *
	 * @param array  $form   The form fields.
	 * @param string $header The Authorization header.
	 */
	public static function with_client( array $form, string $header ): array {
		if ( isset( $form['client_id'] ) && '' !== $form['client_id'] ) {
			return $form;
		}
		if ( 1 === preg_match( '/^Basic\s+([A-Za-z0-9+\/=]+)$/', trim( $header ), $m ) ) {
			$pair = (string) base64_decode( $m[1], true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- HTTP Basic (RFC 6749, 2.3.1).
			$id   = rawurldecode( (string) strstr( $pair . ':', ':', true ) );
			if ( '' !== $id ) {
				$form['client_id'] = $id;
			}
		}

		return $form;
	}

	/**
	 * End the connection a token belongs to. The answer is the same whether there was one or not (RFC 7009).
	 *
	 * @param array $form The form fields.
	 * @return array The reply.
	 */
	public static function revoke( array $form ): array {
		$owner = WPBun_AI_Builder_Mcp_Tokens::owner( (string) ( $form['token'] ?? '' ) );
		if ( '' !== $owner ) {
			WPBun_AI_Builder_Mcp_Connections::end( $owner );
		}

		return WPBun_AI_Builder_Mcp_Reply::make( 200, new stdClass() );
	}

	/**
	 * The REST route of the revoke endpoint.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response
	 */
	public static function revoke_route( $request ) {
		return WPBun_AI_Builder_Mcp::answer( WPBun_AI_Builder_Mcp_Transport_Http::open( self::revoke( WPBun_AI_Builder_Mcp::read( $request )['form'] ) ) );
	}
}
