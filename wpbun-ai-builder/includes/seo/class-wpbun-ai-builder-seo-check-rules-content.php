<?php
/**
 * The rules of the SEO check for what a page says: its headings, how many words it has, whether another live page
 * says almost the same, and where its focus phrase appears. Pure: no WordPress function is called.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Check rules: headings, words, focus phrase.
 */
final class WPBun_AI_Builder_Seo_Check_Rules_Content {

	/**
	 * Add the items of the headings and the words, and of the focus phrase when the page has one.
	 *
	 * @param WPBun_AI_Builder_Seo_Check_Items $items  The items of this check.
	 * @param array                            $page   What page_data() gives.
	 * @param array[]                          $others The other live pages of the site.
	 */
	public static function check( WPBun_AI_Builder_Seo_Check_Items $items, array $page, array $others ): void {
		self::headings( $items, $page );
		self::words( $items, $page );
		self::duplicate( $items, $page, $others );
		self::focus( $items, $page );
	}

	/**
	 * One main heading, and no heading that skips a level.
	 *
	 * @param WPBun_AI_Builder_Seo_Check_Items $items The items of this check.
	 * @param array                            $page  What page_data() gives.
	 */
	private static function headings( WPBun_AI_Builder_Seo_Check_Items $items, array $page ): void {
		$outline = $page['outline'];
		$name    = (string) $page['name'];
		$h1      = (int) $page['template_h1'];
		foreach ( $outline['headings'] as $heading ) {
			$h1 += 1 === $heading['level'] ? 1 : 0;
		}
		if ( 1 === $h1 ) {
			$items->add( 'h1', 'good', 'The page has one main heading.' );
		} elseif ( 0 === $h1 ) {
			$items->add( 'h1', 'problem', 'The page has no main heading (h1). Make the first heading of the page the main one, in the editor: select it and set its level to H1.', null, 'The page "' . $name . '" has no main heading. Add a short heading at the top that says what the page is about.' );
		} else {
			$items->add( 'h1', 'problem', 'The page has ' . $h1 . ' main headings (h1). Keep one: open the page in the editor and set the others to H2.', null, 'The page "' . $name . '" has ' . $h1 . ' main headings. Tell me which one should stay the main heading.' );
		}
		$last  = $page['template_h1'] > 0 ? 1 : 0;
		$jumps = array();
		foreach ( $outline['headings'] as $heading ) {
			if ( $last > 0 && $heading['level'] > $last + 1 ) {
				$jumps[] = $heading['text'];
			}
			$last = $heading['level'];
		}
		if ( array() === $jumps ) {
			$items->add( 'heading_order', 'good', 'The headings go down one level at a time.' );
		} else {
			$items->add( 'heading_order', 'improve', 'A heading skips a level (for example from H2 straight to H4): ' . WPBun_AI_Builder_Seo_Check_Items::quoted( $jumps ) . '. Set it one level below the heading above it, in the editor.' );
		}
	}

	/**
	 * Enough words for a search engine to see what the page is about.
	 *
	 * @param WPBun_AI_Builder_Seo_Check_Items $items The items of this check.
	 * @param array                            $page  What page_data() gives.
	 */
	private static function words( WPBun_AI_Builder_Seo_Check_Items $items, array $page ): void {
		$name  = (string) $page['name'];
		$words = (int) $page['outline']['words'];
		if ( $words < WPBun_AI_Builder_Seo_Check_Items::THIN ) {
			$items->add( 'content_length', 'contact' === $page['schema'] ? 'improve' : 'problem', 'The page has ' . $words . ' words. That is too little for a search engine to see what it is about. Say what you offer, for whom, where and how it works.', null, 'The page "' . $name . '" has only ' . $words . ' words. Suggest sections that would make it more useful, using only facts the site already has, and ask me for what is missing.' );
		} elseif ( $words < WPBun_AI_Builder_Seo_Check_Items::SHORT ) {
			$items->add( 'content_length', 'improve', 'The page has ' . $words . ' words. A little more detail helps: answer the questions a customer asks before calling.', null, 'The page "' . $name . '" has ' . $words . ' words. Suggest one section that would answer a question customers ask, using only facts the site already has.' );
		} else {
			$items->add( 'content_length', 'good', 'The page has ' . $words . ' words.' );
		}
	}

	/**
	 * No other live page says almost the same.
	 *
	 * @param WPBun_AI_Builder_Seo_Check_Items $items  The items of this check.
	 * @param array                            $page   What page_data() gives.
	 * @param array[]                          $others The other live pages of the site.
	 */
	private static function duplicate( WPBun_AI_Builder_Seo_Check_Items $items, array $page, array $others ): void {
		$name = (string) $page['name'];
		$near = array();
		foreach ( $others as $other ) {
			if ( WPBun_AI_Builder_Seo_Text::similarity( (array) $page['shingles'], (array) $other['shingles'] ) >= WPBun_AI_Builder_Seo_Check_Items::NEAR ) {
				$near[] = (string) $other['name'];
			}
		}
		$quoted = WPBun_AI_Builder_Seo_Check_Items::quoted( $near );
		if ( array() === $near ) {
			$items->add( 'content_duplicate', 'good', 'The words of this page are its own.' );
		} elseif ( 'area' === $page['schema'] ) {
			$items->add( 'content_duplicate', 'problem', 'This area page says almost the same as ' . $quoted . ' with another place name. Search engines treat such pages as copies. Add what is true for this place only: the streets or districts you cover, the jobs you did there, how fast you get there.', null, 'The area page "' . $name . '" is almost the same as ' . $quoted . '. Ask me what is different about this area and rewrite the page from my answers. Do not invent facts.' );
		} else {
			$items->add( 'content_duplicate', 'problem', 'This page says almost the same as ' . $quoted . '. Rewrite one of them, or keep one and remove the other.', null, 'The page "' . $name . '" is almost the same as ' . $quoted . '. Tell me how they should differ, then rewrite "' . $name . '".' );
		}
	}

	/**
	 * The focus phrase in the title, the main heading, the first paragraph and the address. A page without a focus
	 * phrase gets none of these items.
	 *
	 * @param WPBun_AI_Builder_Seo_Check_Items $items The items of this check.
	 * @param array                            $page  What page_data() gives.
	 */
	private static function focus( WPBun_AI_Builder_Seo_Check_Items $items, array $page ): void {
		$t       = 'WPBun_AI_Builder_Seo_Text';
		$outline = $page['outline'];
		$name    = (string) $page['name'];
		$title   = (string) $page['seo_title'];
		$focus   = trim( (string) $page['focus'] );
		if ( '' === $focus ) {
			return;
		}
		$first_h1 = '';
		foreach ( $outline['headings'] as $heading ) {
			if ( 1 === $heading['level'] ) {
				$first_h1 = $heading['text'];
				break;
			}
		}
		if ( '' === $first_h1 && $page['template_h1'] > 0 ) {
			$first_h1 = $name;
		}
		$said = 'The focus phrase "' . $focus . '" ';
		$items->add( 'focus_title', $t::holds( $title, $focus ) ? 'good' : 'improve', $t::holds( $title, $focus ) ? $said . 'is in the title.' : $said . 'is not in the SEO title. Use it there once, near the start.', null, $t::holds( $title, $focus ) ? '' : 'Rewrite the SEO title of the page "' . $name . '" so it holds the phrase "' . $focus . '" once, at most 60 characters.' );
		$items->add( 'focus_h1', $t::holds( $first_h1, $focus ) ? 'good' : 'improve', $t::holds( $first_h1, $focus ) ? $said . 'is in the main heading.' : $said . 'is not in the main heading. Use it there if it reads naturally.', null, $t::holds( $first_h1, $focus ) ? '' : 'Rewrite the main heading of the page "' . $name . '" so it holds the phrase "' . $focus . '" and still reads naturally.' );
		$items->add( 'focus_intro', $t::holds( (string) $outline['first'], $focus ) ? 'good' : 'improve', $t::holds( (string) $outline['first'], $focus ) ? $said . 'is in the first paragraph.' : $said . 'is not in the first paragraph. Mention it once near the top. Once is enough.', null, $t::holds( (string) $outline['first'], $focus ) ? '' : 'Rewrite the first paragraph of the page "' . $name . '" so it mentions "' . $focus . '" once, naturally. Do not repeat it.' );
		$in_slug = $t::holds( str_replace( array( '-', '/' ), ' ', (string) $page['path'] ), $focus ) || (bool) $page['is_front'];
		$items->add( 'focus_slug', $in_slug ? 'good' : 'improve', $in_slug ? $said . 'is in the address.' : $said . 'is not in the page\'s address (/' . $page['path'] . '/). For a new page, use it in the address. For a page that is already found, leave the address as it is.' );
	}
}
