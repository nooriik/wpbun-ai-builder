<?php
/**
 * Connect Claude: the site icon. A square picture is used, a wide one is refused with the ways to make it square,
 * remove takes it away, undo puts the one before back, get_site and check_site say what there is.
 *
 * @package WPBun_AI_Builder
 */

/** A picture of the media library of a size. */
function mcp_icon_picture( int $width, int $height ): int {
	$id = wp_insert_post( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_title' => 'pic', 'post_name' => 'pic-' . $width ) );
	update_post_meta( $id, '_wp_attachment_metadata', array( 'width' => $width, 'height' => $height ) );

	return $id;
}

group(
	'connect claude: the site icon',
	static function (): void {
		check(
			'set_site_icon: a square picture of 512 or more is the icon, a wide or small one is refused with crop and pad named, remove and undo work',
			static function (): void {
				mcp_design();
				$token  = mcp_token( array( 'read', 'edit', 'build' ) );
				$square = mcp_icon_picture( 600, 600 );
				$wide   = mcp_icon_picture( 878, 150 );
				$small  = mcp_icon_picture( 100, 100 );
				$check  = mcp_tool( $token, 'check_site' );
				truthy( false !== strpos( implode( ' ', (array) ( json_decode( $check['text'], true )['site'] ?? array() ) ), 'no site icon' ), $check['text'] );
				$set = mcp_tool( $token, 'set_site_icon', array( 'image' => $square ) );
				truthy( $set['ok'], $set['text'] );
				same( $square, (int) get_option( 'site_icon' ) );
				$gs = mcp_tool( $token, 'get_site' ); truthy( false !== strpos( $gs['text'], '600 by 600' ), substr( $gs['text'], 0, 300 ) );
				foreach ( array( $wide, $small ) as $bad ) {
					$out = mcp_tool( $token, 'set_site_icon', array( 'image' => $bad ) );
					truthy( ! $out['ok'] && false !== strpos( $out['text'], '512' ) && false !== strpos( $out['text'], 'crop' ) && false !== strpos( $out['text'], 'pad' ), $out['text'] );
				}
				same( $square, (int) get_option( 'site_icon' ), 'a refused picture changed the icon' );
				$gone = mcp_tool( $token, 'set_site_icon', array( 'remove' => true ) );
				truthy( $gone['ok'] && 0 === (int) get_option( 'site_icon', 0 ), $gone['text'] );
				$undo = mcp_tool( $token, 'undo_change', array( 'version' => json_decode( $gone['text'], true )['version'] ) );
				truthy( $undo['ok'], $undo['text'] );
				same( $square, (int) get_option( 'site_icon' ), 'undo did not put the icon back' );
				truthy( ! mcp_tool( mcp_token( array( 'read', 'edit' ) ), 'set_site_icon', array( 'image' => $square ) )['ok'], 'a connection without build set the icon' );
				truthy( ! mcp_tool( $token, 'set_site_icon', array( 'image' => $wide, 'pad' => array( 'colour' => 'white' ) ) )['ok'], 'a wrong colour was taken' );
			}
		);
		check(
			'the icon maker: "auto" finds the mark left of the name, "trim" drops plain edges, a rectangle goes on a see-through or coloured square at 512',
			static function (): void {
				$file = sys_get_temp_dir() . '/wpbun-icon-test-' . getmypid() . '.png';
				$img  = imagecreatetruecolor( 878, 150 );
				imagealphablending( $img, false );
				imagesavealpha( $img, true );
				imagefilledrectangle( $img, 0, 0, 877, 149, imagecolorallocatealpha( $img, 0, 0, 0, 127 ) );
				imagefilledrectangle( $img, 10, 12, 129, 139, imagecolorallocate( $img, 30, 90, 160 ) );
				imagefilledrectangle( $img, 160, 40, 860, 110, imagecolorallocate( $img, 20, 20, 20 ) );
				imagepng( $img, $file );
				$warn = array();
				$auto = WPBun_AI_Builder_Mcp_Icon_Maker::make( $file, array( 'mode' => 'auto' ), array( 'colour' => 'transparent', 'margin' => 8 ), $warn );
				truthy( is_array( $auto ), is_wp_error( $auto ) ? $auto->get_error_message() : '' );
				truthy( abs( $auto['box']['x'] - 10 ) <= 2 && abs( $auto['box']['w'] - 120 ) <= 3 && abs( $auto['box']['y'] - 12 ) <= 2 && abs( $auto['box']['h'] - 128 ) <= 3, json_encode( $auto['box'] ) );
				same( 512, imagesx( $auto['image'] ) );
				same( 127, imagecolorsforindex( $auto['image'], imagecolorat( $auto['image'], 2, 2 ) )['alpha'], 'the padding is not see-through' );
				same( 0, imagecolorsforindex( $auto['image'], imagecolorat( $auto['image'], 256, 256 ) )['alpha'], 'the mark is not in the middle' );
				$trim = WPBun_AI_Builder_Mcp_Icon_Maker::make( $file, array( 'mode' => 'trim' ), array( 'colour' => '#ffffff' ), $warn );
				truthy( abs( $trim['box']['x'] - 10 ) <= 2 && abs( $trim['box']['w'] - 851 ) <= 3, json_encode( $trim['box'] ) );
				same( array( 'red' => 255, 'green' => 255, 'blue' => 255, 'alpha' => 0 ), imagecolorsforindex( $trim['image'], imagecolorat( $trim['image'], 2, 2 ) ) );
				$rect = WPBun_AI_Builder_Mcp_Icon_Maker::make( $file, array( 'x' => 0, 'y' => 0, 'w' => 17, 'h' => 100 ), null, $warn );
				same( array( 'x' => 0, 'y' => 0, 'w' => 149, 'h' => 150 ), $rect['box'] );
				truthy( is_wp_error( WPBun_AI_Builder_Mcp_Icon_Maker::make( $file, null, array( 'colour' => 'white' ), $warn ) ), 'a wrong colour was taken' );
				unlink( $file );
			}
		);
	}
);
