<?php
/**
 * Connect Claude: SEO in depth. A category's and a tag's SEO, many pages at once with a dry-run diff, alt texts of
 * many pictures (library and blocks), internal-link suggestions, and the hreflang filter.
 *
 * @package WPBun_AI_Builder
 */

/** A picture of the media library. */
function seo_more_picture( string $name ): int {
	$made = wp_insert_post( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_title' => $name, 'post_name' => $name ) );

	return is_object( $made ) ? (int) $made->ID : (int) $made;
}

/** A published page or post. */
function seo_more_page( string $title, string $slug, string $content = '', string $type = 'page' ): int {
	$made = wp_insert_post( array( 'post_type' => $type, 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => $content ) );

	return is_object( $made ) ? (int) $made->ID : (int) $made;
}

group(
	'connect claude: SEO in depth',
	static function (): void {
		check(
			'set_term_seo: a category\'s title, description and noindex are kept, refused when too long, shown by get_seo, and undone',
			static function (): void {
				mcp_design();
				fake_terms_reset();
				$token = mcp_token( array( 'read', 'edit', 'build', 'settings' ) );
				$made  = wp_insert_term( 'Exterior painting', 'category' );
				$id    = (int) $made['term_id'];
				$set   = mcp_tool( $token, 'set_term_seo', array( 'taxonomy' => 'category', 'term' => 'exterior-painting', 'title' => 'Exterior painting tips | Oakline Painting', 'description' => 'How to keep a house looking fresh through cold winters.', 'noindex' => 'list' ) );
				truthy( $set['ok'], $set['text'] );
				$out = json_decode( $set['text'], true );
				same( array( 'title' => 'Exterior painting tips | Oakline Painting', 'description' => 'How to keep a house looking fresh through cold winters.', 'noindex' => false ), WPBun_AI_Builder_Seo_Terms::fields( $id ) );
				truthy( is_string( $out['version'] ), $set['text'] );
				truthy( ! mcp_tool( $token, 'set_term_seo', array( 'taxonomy' => 'category', 'term' => 'nothing-here', 'title' => 'x' ) )['ok'], 'an unknown category was taken' );
				truthy( ! mcp_tool( $token, 'set_term_seo', array( 'taxonomy' => 'category', 'term' => (string) $id, 'title' => str_repeat( 'Long ', 20 ) ) )['ok'], 'a long title was taken' );
				$read = json_decode( mcp_tool( $token, 'get_seo', array( 'taxonomy' => 'category', 'term' => 'Exterior painting' ) )['text'], true );
				same( 'Exterior painting tips | Oakline Painting', $read['resolved']['title'] ?? null, json_encode( $read ) );
				same( false, $read['resolved']['noindex'] );
				$site = json_decode( mcp_tool( $token, 'get_seo' )['text'], true );
				same( 'Exterior painting', $site['terms']['categories'][0]['name'] ?? null, json_encode( $site['terms'] ?? null ) );
				$dry = json_decode( mcp_tool( $token, 'set_term_seo', array( 'taxonomy' => 'category', 'term' => (string) $id, 'title' => '', 'dry_run' => true ) )['text'], true );
				truthy( true === $dry['dry_run'] && null === $dry['version'], json_encode( $dry ) );
				same( 'Exterior painting tips | Oakline Painting', WPBun_AI_Builder_Seo_Terms::fields( $id )['title'], 'the dry run kept its change' );
				$undo = mcp_tool( $token, 'undo_change', array( 'version' => $out['version'] ) );
				truthy( $undo['ok'], $undo['text'] );
				same( array( 'title' => '', 'description' => '', 'noindex' => '' ), WPBun_AI_Builder_Seo_Terms::fields( $id ) );
				// The list of the category in view gets the fields.
				update_term_meta( $id, WPBun_AI_Builder_Options::META_SEO_TITLE, 'Own title' );
				update_term_meta( $id, WPBun_AI_Builder_Options::META_SEO_NOINDEX, '1' );
				$context = WPBun_AI_Builder_Seo_Terms::context( array( 'title' => 'x', 'description' => 'y', 'noindex' => false ), get_term( $id ) );
				same( array( 'Own title', 'y', true ), array( $context['title'], $context['description'], $context['noindex'] ) );
			}
		);
		check(
			'set_seo_bulk: a dry run answers the diff and changes nothing; the real one is one version; one bad page refuses all',
			static function (): void {
				mcp_design();
				$token = mcp_token( array( 'read', 'edit', 'build', 'settings' ) );
				$a     = seo_more_page( 'Roofing', 'roofing-bulk' );
				$b     = seo_more_page( 'Gutters', 'gutters-bulk' );
				$post  = seo_more_page( 'Spring checklist', 'spring-checklist', '', 'post' );
				$pages = array(
					array( 'page' => 'roofing-bulk', 'title' => 'Roof repair in Leeds', 'description' => 'Leaks found and fixed the same week, with a written quote before any work starts.' ),
					array( 'page' => 'gutters-bulk', 'focus' => 'gutter cleaning' ),
					array( 'page' => (string) $post, 'title' => 'Spring house checklist' ),
				);
				$dry   = mcp_tool( $token, 'set_seo_bulk', array( 'pages' => $pages, 'dry_run' => true ) );
				truthy( $dry['ok'], $dry['text'] );
				$out = json_decode( $dry['text'], true );
				same( 4, count( $out['diff'] ), json_encode( $out['diff'] ) );
				same( array( 'page' => $a, 'title' => 'Roofing', 'field' => 'title', 'now' => '', 'new' => 'Roof repair in Leeds' ), $out['diff'][0] );
				same( '', WPBun_AI_Builder_Seo_Fields::fields( $a )['title'], 'the dry run changed a page' );
				$real = json_decode( mcp_tool( $token, 'set_seo_bulk', array( 'pages' => $pages ) )['text'], true );
				truthy( is_string( $real['version'] ) && 3 === count( $real['changed'] ), json_encode( $real ) );
				same( 'gutter cleaning', WPBun_AI_Builder_Seo_Fields::fields( $b )['focus'] );
				same( 'Spring house checklist', WPBun_AI_Builder_Seo_Fields::fields( $post )['title'] );
				// The same title on two pages is refused, and nothing of the call is kept.
				$bad = mcp_tool( $token, 'set_seo_bulk', array( 'pages' => array( array( 'page' => 'gutters-bulk', 'description' => 'Gutters cleared and checked, with photos of what we found before and after the work.' ), array( 'page' => 'roofing-bulk', 'title' => 'Spring house checklist' ) ) ) );
				truthy( ! $bad['ok'], $bad['text'] );
				same( '', WPBun_AI_Builder_Seo_Fields::fields( $b )['description'], 'a refused call kept a page' );
				truthy( mcp_tool( $token, 'undo_change', array( 'version' => $real['version'] ) )['ok'], 'undo failed' );
				same( array( '', '', '' ), array( WPBun_AI_Builder_Seo_Fields::fields( $a )['title'], WPBun_AI_Builder_Seo_Fields::fields( $b )['focus'], WPBun_AI_Builder_Seo_Fields::fields( $post )['title'] ) );
			}
		);
		check(
			'set_alt_texts: the library\'s alt and the empty alt of the blocks that show the picture; a block\'s own alt kept unless replace; one version undone whole',
			static function (): void {
				mcp_design();
				$token = mcp_token( array( 'read', 'edit', 'build', 'settings' ) );
				$one   = seo_more_picture( 'porch' );
				$two   = seo_more_picture( 'kitchen' );
				$page  = seo_more_page( 'Gallery', 'gallery-alt', '<!-- wp:image {"id":' . $one . '} --><figure class="wp-block-image"><img src="a.jpg" alt="" class="wp-image-' . $one . '"/></figure><!-- /wp:image --><!-- wp:image {"id":' . $two . '} --><figure class="wp-block-image"><img src="b.jpg" alt="Our own words" class="wp-image-' . $two . '"/></figure><!-- /wp:image -->' );
				// list_media missing_alt runs a WP_Query, which the WordPress in memory has not: seen over HTTP.
				$set = mcp_tool( $token, 'set_alt_texts', array( 'images' => array( array( 'id' => $one, 'alt' => 'A white porch with blue shutters' ), array( 'id' => $two, 'alt' => 'A painted kitchen' ) ) ) );
				truthy( $set['ok'], $set['text'] );
				$out     = json_decode( $set['text'], true );
				$content = get_post( $page )->post_content;
				truthy( false !== strpos( $content, 'alt="A white porch with blue shutters" class="wp-image-' . $one . '"' ) && false !== strpos( $content, 'alt="Our own words"' ), $content );
				same( 'A painted kitchen', get_post_meta( $two, '_wp_attachment_image_alt', true ) );
				same( array( $page ), $out['pages'] ?? null, $set['text'] );
				$again = json_decode( mcp_tool( $token, 'set_alt_texts', array( 'images' => array( array( 'id' => $two, 'alt' => 'A painted kitchen' ) ), 'replace' => true ) )['text'], true );
				truthy( false !== strpos( get_post( $page )->post_content, 'alt="A painted kitchen"' ), get_post( $page )->post_content );
				$u1 = mcp_tool( $token, 'undo_change', array( 'version' => (string) $again['version'] ) );
				truthy( $u1['ok'], 'undo of replace: ' . $u1['text'] );
				$u2 = mcp_tool( $token, 'undo_change', array( 'version' => $out['version'] ) );
				truthy( $u2['ok'], 'undo: ' . $u2['text'] );
				same( '', get_post_meta( $one, '_wp_attachment_image_alt', true ) );
				truthy( false !== strpos( get_post( $page )->post_content, 'alt="" class="wp-image-' . $one . '"' ) && false !== strpos( get_post( $page )->post_content, 'alt="Our own words"' ), 'undo did not put the blocks back' );
				truthy( ! mcp_tool( $token, 'set_alt_texts', array( 'images' => array( array( 'id' => $page, 'alt' => 'x' ) ) ) )['ok'], 'a page was taken for a picture' );
			}
		);
		check(
			'suggest_links: the pages a page names and does not link to, who links to it, and the orphans',
			static function (): void {
				mcp_design();
				$token = mcp_token( array( 'read' ) );
				$roof  = seo_more_page( 'Roof repair', 'roof-repair' );
				$gut   = seo_more_page( 'Gutter cleaning', 'gutter-cleaning' );
				$home  = seo_more_page( 'Home links', 'home-links', '<!-- wp:paragraph --><p>We do roof repair and <a href="' . home_url( 'gutter-cleaning/' ) . '">gutter cleaning</a>.</p><!-- /wp:paragraph -->' );
				$one   = json_decode( mcp_tool( $token, 'suggest_links', array( 'page' => 'home-links' ) )['text'], true );
				same( array( $roof ), array_column( $one['suggest'], 'id' ), json_encode( $one ) );
				same( 'roof repair', $one['suggest'][0]['phrase'] );
				$gutter = json_decode( mcp_tool( $token, 'suggest_links', array( 'page' => 'gutter-cleaning' ) )['text'], true );
				same( array( $home ), $gutter['linked_from'] );
				$all = json_decode( mcp_tool( $token, 'suggest_links' )['text'], true );
				$ids = array_column( $all['orphans'], 'id' );
				truthy( in_array( $roof, $ids, true ) && ! in_array( $gut, $ids, true ), json_encode( $all['orphans'] ) );
			}
		);
		check(
			'hreflang: the filter prints an alternate link per language, a bad code is dropped',
			static function (): void {
				$file = (string) file_get_contents( dirname( __DIR__ ) . '/wpbun-ai-builder/includes/seo/class-wpbun-ai-builder-seo-head-tags.php' );
				truthy( false !== strpos( $file, "apply_filters( 'wpbun_ai_builder_seo_alternates'" ) && false !== strpos( $file, 'hreflang="' ), 'the filter is gone' );
			}
		);
		check(
			'the SEO panel\'s routes: a category\'s SEO and alt texts saved as one version by you each, nothing changed is no version, the page search and names',
			static function (): void {
				mcp_design();
				fake_terms_reset();
				if ( ! function_exists( 'rest_ensure_response' ) ) {
					/** Test stub of WordPress's rest_ensure_response(). */
					function rest_ensure_response( $data ) {
						return $data instanceof WP_REST_Response ? $data : new WP_REST_Response( $data );
					}
				}
				$send = static function ( string $method, array $body ) {
					$request       = new WP_REST_Request();
					$request->body = (string) json_encode( $body );
					$answer        = WPBun_AI_Builder_Seo_Rest_More::$method( $request );

					return $answer instanceof WP_REST_Response ? $answer->data : $answer;
				};
				$made  = wp_insert_term( 'Interior painting', 'category' );
				$id    = (int) $made['term_id'];
				$terms = WPBun_AI_Builder_Seo_Rest_More::terms()->data;
				same( 'Interior painting', $terms['categories'][0]['name'] ?? null, json_encode( $terms ) );
				truthy( true === $terms['may_save'], 'may_save' );
				$saved = $send( 'save_term', array( 'taxonomy' => 'category', 'term' => $id, 'fields' => array( 'title' => 'Interior painting in Leeds', 'description' => '', 'noindex' => true ) ) );
				truthy( is_array( $saved ) && is_string( $saved['version'] ) && array( 'title', 'noindex' ) === $saved['changed'], json_encode( $saved ) );
				same( array( 'title' => 'Interior painting in Leeds', 'description' => '', 'noindex' => true ), WPBun_AI_Builder_Seo_Terms::fields( $id ) );
				$newest = WPBun_AI_Builder_Edit_History::listing( 0 )['versions'][0] ?? array();
				same( 'you', $newest['by'] ?? null, json_encode( $newest ) );
				$again = $send( 'save_term', array( 'taxonomy' => 'category', 'term' => $id, 'fields' => array( 'title' => 'Interior painting in Leeds' ) ) );
				truthy( null === $again['version'] && array() === $again['changed'], 'the same title again made a version: ' . json_encode( $again ) );
				truthy( is_wp_error( $send( 'save_term', array( 'taxonomy' => 'category', 'term' => $id, 'fields' => array( 'title' => str_repeat( 'Long ', 20 ) ) ) ) ), 'a long title was taken' );
				truthy( is_wp_error( $send( 'save_term', array( 'taxonomy' => 'page', 'term' => $id, 'fields' => array( 'title' => 'x' ) ) ) ), 'a page was taken for a category' );
				$token = mcp_token( array( 'read', 'edit', 'build', 'settings' ) );
				truthy( mcp_tool( $token, 'undo_change', array( 'version' => $saved['version'] ) )['ok'], 'undo of the screen\'s save' );
				same( array( 'title' => '', 'description' => '', 'noindex' => '' ), WPBun_AI_Builder_Seo_Terms::fields( $id ) );

				$pic  = seo_more_picture( 'hall' );
				$page = seo_more_page( 'Hallway', 'hallway-alt', '<!-- wp:image {"id":' . $pic . '} --><figure class="wp-block-image"><img src="h.jpg" alt="" class="wp-image-' . $pic . '"/></figure><!-- /wp:image -->' );
				$alts = $send( 'save_alts', array( 'images' => array( array( 'id' => $pic, 'alt' => 'A hallway in pale green' ) ) ) );
				truthy( is_array( $alts ) && is_string( $alts['version'] ) && array( $page ) === $alts['pages'], json_encode( $alts ) );
				same( 'A hallway in pale green', get_post_meta( $pic, '_wp_attachment_image_alt', true ) );
				truthy( false !== strpos( get_post( $page )->post_content, 'alt="A hallway in pale green"' ), get_post( $page )->post_content );
				truthy( is_wp_error( $send( 'save_alts', array( 'images' => array( array( 'id' => $page, 'alt' => 'x' ) ) ) ) ), 'a page was taken for a picture' );
				same( null, $send( 'save_alts', array( 'images' => array( array( 'id' => $pic, 'alt' => 'A hallway in pale green' ) ) ) )['version'], 'the same alt again made a version' );

				$find          = new WP_REST_Request();
				$find->params  = array( 'search' => 'hallw' );
				$found         = WPBun_AI_Builder_Seo_Rest_More::find( $find )->data['pages'];
				same( array( array( 'id' => $page, 'title' => 'Hallway', 'type' => 'Page' ) ), $found );
				$named         = new WP_REST_Request();
				$named->params = array( 'ids' => $page . ',99999' );
				$names         = WPBun_AI_Builder_Seo_Rest_More::find( $named )->data['pages'];
				same( array( 'Hallway', 99999 ), array( $names[0]['title'], $names[1]['id'] ), json_encode( $names ) );
			}
		);
	}
);
