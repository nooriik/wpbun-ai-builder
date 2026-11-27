<?php
/**
 * Connect Claude: the rest of group A. upload_image's checks (the bytes are kept by the clone's media keeper, which
 * needs a real WordPress: seen over HTTP).
 *
 * @package WPBun_AI_Builder
 */

group(
	'connect claude: the site beside its sections',
	static function (): void {
		check(
			'upload_image: one of data or url; data needs a file name, real base64, at most 6 MB and a picture\'s first bytes; a dry run keeps nothing',
			static function (): void {
				mcp_design();
				$token = mcp_token( array( 'read', 'edit' ) );
				$png   = base64_encode( "\x89PNG\r\n\x1a\n" . str_repeat( "\0", 40 ) );
				$tries = array(
					'both or none'  => array( array(), 'one of the two' ),
					'no file name'  => array( array( 'data' => $png ), 'filename' ),
					'not base64'    => array( array( 'data' => 'not base64 at all!', 'filename' => 'a.png' ), 'not base64' ),
					'not a picture' => array( array( 'data' => base64_encode( '<svg xmlns="http://www.w3.org/2000/svg"/>' ), 'filename' => 'a.svg' ), 'not a JPEG' ),
				);
				foreach ( $tries as $what => $try ) {
					$out = mcp_tool( $token, 'upload_image', $try[0] );
					truthy( ! $out['ok'] && false !== strpos( $out['text'], $try[1] ), $what . ': ' . $out['text'] );
				}
				// Past the endpoint's limit for one request: the tool itself refuses more than 6 MB.
				$big = WPBun_AI_Builder_Mcp_Tools_Site::upload_image( array( 'data' => base64_encode( "\xFF\xD8\xFF" . str_repeat( 'a', 6000001 ) ), 'filename' => 'a.jpg' ) );
				truthy( is_wp_error( $big ) && false !== strpos( $big->get_error_message(), '6 MB' ), 'a picture over 6 MB was taken' );
				truthy( false !== strpos( WPBun_AI_Builder_Mcp_Tools::get( 'upload_image' )['about'], WPBun_AI_Builder_Mcp_Defs_Site::sent_most() ), 'the description does not say what one request holds' );
				$dry = mcp_tool( $token, 'upload_image', array( 'data' => 'data:image/png;base64,' . $png, 'filename' => 'porch.png', 'alt' => 'A porch', 'dry_run' => true ) );
				truthy( $dry['ok'], $dry['text'] );
				same( array(), get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => -1 ) ) );
				truthy( ! mcp_tool( $token, 'upload_image', array( 'url' => 'http://127.0.0.1/a.png' ) )['ok'], 'a local address was fetched' );
				// One request holds 1 MB, but 8.5 MB for upload_image, so a picture of 6 MB fits as base64.
				$two  = base64_encode( "\x89PNG\r\n\x1a\n" . str_repeat( "\0", 1500000 ) );
				$sent = mcp_send( 'tools/call', array( 'name' => 'upload_image', 'arguments' => array( 'data' => $two, 'filename' => 'big.png', 'dry_run' => true ) ), array( 'token' => $token ) );
				same( 200, $sent['status'], 'a 2 MB upload_image request was refused at the door' );
				$other = mcp_send( 'tools/call', array( 'name' => 'set_alt_texts', 'arguments' => array( 'pictures' => array( array( 'id' => 1, 'alt' => $two ) ) ) ), array( 'token' => $token ) );
				same( 413, $other['status'], 'a 2 MB request of another tool passed' );
				$nine = mcp_send( 'tools/call', array( 'name' => 'upload_image', 'arguments' => array( 'data' => str_repeat( 'A', 9000000 ), 'filename' => 'huge.png' ) ), array( 'token' => $token ) );
				same( 413, $nine['status'], 'a 9 MB request passed' );
				same( '6 MB', WPBun_AI_Builder_Mcp_Defs_Site::sent_most() );
			}
		);
	}
);
