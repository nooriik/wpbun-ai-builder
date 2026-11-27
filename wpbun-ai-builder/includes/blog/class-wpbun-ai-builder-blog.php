<?php
/**
 * The door to the blog's own classes: a post's extras, categories and tags, and comments, as the connection's tools
 * write them (WPBun_AI_Builder_Mcp_Tools_Blog). hand() gives the version history the three kinds of thing they are,
 * `post-extra`, `term` and `comment`, when the plugin is loaded, so undo_change and the History screen take them back.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The blog.
 */
final class WPBun_AI_Builder_Blog {

	/**
	 * Hand the history its kinds of thing.
	 */
	public static function hand(): void {
		$kinds = array(
			'post-extra' => 'WPBun_AI_Builder_Blog_Extra',
			'page-extra' => 'WPBun_AI_Builder_Page_Extra',
			'term'       => 'WPBun_AI_Builder_Blog_Terms',
			'comment'    => 'WPBun_AI_Builder_Blog_Comments',
		);
		foreach ( $kinds as $kind => $class ) {
			WPBun_AI_Builder_History_Above::kind_with( $kind, array( $class, 'state' ), array( $class, 'put' ), array( $class, 'label' ) );
		}
	}
}
