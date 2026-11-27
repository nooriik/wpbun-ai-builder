<?php
/**
 * What GET /status says about SEO: the instructions of protocol 2, the fields, who prints the tags, the limits.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The SEO part of the status.
 */
final class WPBun_AI_Builder_Protocol2_Seo_Status {

	/**
	 * What GET /status says about SEO: the instructions, the fields, who prints the tags.
	 *
	 * @return array
	 */
	public static function status(): array {
		$seo      = WPBun_AI_Builder_Protocol2_Above::seo();
		$seo_text = WPBun_AI_Builder_Protocol2_Above::seo_text();

		return array(
			'instructions' => array_keys( WPBun_AI_Builder_Protocol2_Seo::FIELDS ),
			'fields'       => array_keys( $seo::FIELDS ),
			'handled_by'   => '' === $seo::other_plugin() ? 'wpbun' : $seo::other_plugin(),
			'limits'       => array(
				'title'       => $seo_text::TITLE_CHARS,
				'description' => $seo_text::DESCRIPTION_CHARS,
			),
		);
	}
}
