<?php
/**
 * TEST. Helpers for custom sections sent through a connection (markup and CSS that pass or are refused), used by
 * the groups of tests/mcp.php.
 */

/** A custom section that passes, with `$inside` in the middle of it. */
function mcp_custom( string $inside = '' ): string {
	return "<!-- wp:group {\"className\":\"promo\"} -->\n<div class=\"wp-block-group promo\"><!-- wp:heading -->\n<h2 class=\"wp-block-heading\">Spring offer</h2>\n<!-- /wp:heading -->\n" . $inside . "</div>\n<!-- /wp:group -->";
}

/** Why the plugin refuses this markup and CSS; '' when it keeps it. */
function mcp_custom_why( string $markup, string $css = '' ): string {
	$built = WPBun_AI_Builder_Protocol2_Custom::build(
		array(
			'markup' => $markup,
			'css'    => $css,
		),
		'home.custom'
	);

	return is_wp_error( $built ) ? $built->get_error_message() : '';
}

