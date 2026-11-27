<?php
/**
 * The rules of the SEO check for the pictures of a page: that each has a description, that none is a heavy file,
 * and that a shared link to the page shows a picture large enough. Pure: no WordPress function is called.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Check rules: pictures.
 */
final class WPBun_AI_Builder_Seo_Check_Rules_Media {

	/**
	 * Add the three items about pictures.
	 *
	 * @param WPBun_AI_Builder_Seo_Check_Items $items The items of this check.
	 * @param array                            $page  What page_data() gives.
	 */
	public static function check( WPBun_AI_Builder_Seo_Check_Items $items, array $page ): void {
		self::described( $items, $page );
		self::weight( $items, $page );
		self::shared( $items, $page );
	}

	/**
	 * Every picture a visitor sees has a description.
	 *
	 * @param WPBun_AI_Builder_Seo_Check_Items $items The items of this check.
	 * @param array                            $page  What page_data() gives.
	 */
	private static function described( WPBun_AI_Builder_Seo_Check_Items $items, array $page ): void {
		$name   = (string) $page['name'];
		$no_alt = 0;
		$total  = 0;
		foreach ( $page['outline']['images'] as $image ) {
			if ( $image['hidden'] ) {
				continue;
			}
			++$total;
			$no_alt += '' === $image['alt'] ? 1 : 0;
		}
		if ( 0 === $no_alt ) {
			$items->add( 'images_alt', 'good', 0 === $total ? 'The page has no pictures that need a description.' : 'Every picture has a description.' );
		} else {
			$items->add( 'images_alt', $no_alt === $total || $no_alt > 2 ? 'problem' : 'improve', $no_alt . ' of ' . $total . ' pictures have no description (alt text). Blind visitors and search engines cannot tell what they show. Describe each in a few words.', null, 'On the page "' . $name . '", ' . $no_alt . ' pictures have no description. Write a short description of what each one shows.' );
		}
	}

	/**
	 * No picture file is so large that it slows the page down.
	 *
	 * @param WPBun_AI_Builder_Seo_Check_Items $items The items of this check.
	 * @param array                            $page  What page_data() gives.
	 */
	private static function weight( WPBun_AI_Builder_Seo_Check_Items $items, array $page ): void {
		$heavy = array();
		$worst = 0;
		foreach ( (array) $page['image_files'] as $file ) {
			if ( (int) $file['bytes'] > WPBun_AI_Builder_Seo_Check_Items::HEAVY ) {
				$heavy[] = (string) $file['name'] . ' (' . round( (int) $file['bytes'] / 1000 ) . ' KB)';
				$worst   = max( $worst, (int) $file['bytes'] );
			}
		}
		if ( array() === $heavy ) {
			$items->add( 'images_weight', 'good', 'No picture is too heavy.' );
		} else {
			$items->add( 'images_weight', $worst > WPBun_AI_Builder_Seo_Check_Items::VERY_HEAVY ? 'problem' : 'improve', 'These pictures are large files and slow the page down: ' . implode( ', ', array_slice( $heavy, 0, 3 ) ) . '. Save them smaller (under 300 KB, as WebP or JPEG) and upload them again under Media.' );
		}
	}

	/**
	 * The picture a shared link to the page shows.
	 *
	 * @param WPBun_AI_Builder_Seo_Check_Items $items The items of this check.
	 * @param array                            $page  What page_data() gives.
	 */
	private static function shared( WPBun_AI_Builder_Seo_Check_Items $items, array $page ): void {
		$image = $page['image'];
		if ( ! is_array( $image ) ) {
			$items->add( 'social_image', 'improve', 'A link to this page has no picture when it is shared. Pick a social image for the page, or a default one in the SEO settings of the site.', null, '' );
		} elseif ( $image['width'] < 600 || $image['height'] < 315 ) {
			$items->add( 'social_image', 'improve', 'The picture shown when this page is shared is ' . $image['width'] . ' by ' . $image['height'] . ' pixels, which is too small for a large preview. Pick one of at least 1200 by 630.' );
		} elseif ( 'logo' === $page['image_source'] ) {
			$items->add( 'social_image', 'improve', 'A shared link to this page shows the logo. Pick a photo for the page, or a default social image in the SEO settings of the site.' );
		} elseif ( $image['width'] < 1200 || $image['height'] < 630 ) {
			$items->add( 'social_image', 'good', 'A shared link shows a picture (' . $image['width'] . ' by ' . $image['height'] . '). 1200 by 630 or larger looks sharpest.' );
		} else {
			$items->add( 'social_image', 'good', 'A shared link shows a picture that is large enough.' );
		}
	}
}
