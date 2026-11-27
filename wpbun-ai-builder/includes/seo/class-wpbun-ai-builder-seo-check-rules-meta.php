<?php
/**
 * The rules of the SEO check for the title and the meta description of a page: that it has its own, that it fits
 * in a search result, and that no other live page has the same. Pure: no WordPress function is called.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Check rules: title and description.
 */
final class WPBun_AI_Builder_Seo_Check_Rules_Meta {

	/**
	 * Add the six items of the group.
	 *
	 * @param WPBun_AI_Builder_Seo_Check_Items $items  The items of this check.
	 * @param array                            $page   What page_data() gives.
	 * @param array[]                          $others The other live pages of the site.
	 */
	public static function check( WPBun_AI_Builder_Seo_Check_Items $items, array $page, array $others ): void {
		$name  = (string) $page['name'];
		$title = (string) $page['seo_title'];
		self::title_present( $items, $page, $title, $name );
		self::title_length( $items, $page, $title, $name );
		$same = self::same( $title, 'title', $others );
		if ( array() === $same ) {
			$items->add( 'title_unique', 'good', 'No other page has this title.' );
		} else {
			$quoted = WPBun_AI_Builder_Seo_Check_Items::quoted( $same );
			$items->add( 'title_unique', 'problem', 'The same title is on ' . $quoted . '. Search engines cannot tell the pages apart. Give each page its own title.', null, 'The page "' . $name . '" has the same SEO title as ' . $quoted . '. Write a different title for "' . $name . '", at most 60 characters.' );
		}

		$description = (string) $page['description'];
		self::description_present( $items, $page, $description, $name );
		self::description_length( $items, $page, $description, $name );
		$same = self::same( $description, 'description', $others );
		if ( array() === $same ) {
			$items->add( 'description_unique', 'good', 'No other page has this description.' );
		} else {
			$quoted = WPBun_AI_Builder_Seo_Check_Items::quoted( $same );
			$items->add( 'description_unique', 'problem', 'The same description is on ' . $quoted . '. Write one for this page that says what is different here.', null, 'The page "' . $name . '" has the same meta description as ' . $quoted . '. Write a different one for "' . $name . '", at most 155 characters, from what the page says.' );
		}
	}

	/**
	 * The names of the other pages whose title or description is the same.
	 *
	 * @param string  $text   The title or description of this page.
	 * @param string  $field  `title` or `description`.
	 * @param array[] $others The other pages, each with that field folded.
	 * @return string[]
	 */
	private static function same( string $text, string $field, array $others ): array {
		$same = array();
		foreach ( $others as $other ) {
			if ( '' !== $text && $other[ $field ] === WPBun_AI_Builder_Seo_Text::fold( $text ) ) {
				$same[] = (string) $other['name'];
			}
		}

		return $same;
	}

	/**
	 * Whether the page has an SEO title of its own.
	 *
	 * @param WPBun_AI_Builder_Seo_Check_Items $items The items of this check.
	 * @param array                            $page  What page_data() gives.
	 * @param string                           $title The title search engines get.
	 * @param string                           $name  The page's name.
	 */
	private static function title_present( WPBun_AI_Builder_Seo_Check_Items $items, array $page, string $title, string $name ): void {
		$made = (string) ( $page['suggest']['title'] ?? '' );
		if ( 'field' === $page['title_source'] && '' !== $title ) {
			$items->add( 'title_present', 'good', 'The page has its own SEO title.' );

			return;
		}
		$items->add(
			'title_present',
			'improve',
			'This page has no SEO title of its own, so search engines get the automatic one: "' . $title . '". Write one that says what the page offers and where.',
			'' !== $made && $made !== $title ? array(
				'label'  => 'Use "' . $made . '"',
				'fields' => array( 'title' => $made ),
			) : null,
			'Write an SEO title for the page "' . $name . '": at most 60 characters, what the page offers and where, different from every other page.'
		);
	}

	/**
	 * Whether the title fits in a search result.
	 *
	 * @param WPBun_AI_Builder_Seo_Check_Items $items The items of this check.
	 * @param array                            $page  What page_data() gives.
	 * @param string                           $title The title search engines get.
	 * @param string                           $name  The page's name.
	 */
	private static function title_length( WPBun_AI_Builder_Seo_Check_Items $items, array $page, string $title, string $name ): void {
		$t      = 'WPBun_AI_Builder_Seo_Text';
		$chars  = WPBun_AI_Builder_Text::length( $title );
		$pixels = $t::pixels( $title, 20.0 );
		if ( '' === $title ) {
			$items->add( 'title_length', 'problem', 'The page has no title at all. Give the page a name.', null, 'Write an SEO title for the page "' . $name . '".' );
		} elseif ( $chars > $t::TITLE_CHARS || $pixels > $t::TITLE_PIXELS ) {
			$cut = $t::trim_words( $title, $t::TITLE_CHARS, '' );
			$items->add(
				'title_length',
				$chars > 70 ? 'problem' : 'improve',
				'The title is ' . $chars . ' characters (about ' . $pixels . ' pixels wide). A search result shows about 60 characters (' . $t::TITLE_PIXELS . ' pixels), so the end is cut off. Shorten it.',
				'field' === $page['title_source'] && $cut !== $title ? array(
					'label'  => 'Shorten to "' . $cut . '"',
					'fields' => array( 'title' => $cut ),
				) : null,
				'Shorten the SEO title of the page "' . $name . '" to at most 60 characters. It is now: "' . $title . '".'
			);
		} elseif ( $chars < 20 ) {
			$items->add( 'title_length', 'improve', 'The title is only ' . $chars . ' characters. There is room to say what the page offers and where: aim for 40 to 60.', null, 'Write a fuller SEO title for the page "' . $name . '", 40 to 60 characters. It is now: "' . $title . '".' );
		} else {
			$items->add( 'title_length', 'good', 'The title is ' . $chars . ' characters and fits in a search result.' );
		}
	}

	/**
	 * Whether the page has a meta description of its own.
	 *
	 * @param WPBun_AI_Builder_Seo_Check_Items $items       The items of this check.
	 * @param array                            $page        What page_data() gives.
	 * @param string                           $description The description search engines get.
	 * @param string                           $name        The page's name.
	 */
	private static function description_present( WPBun_AI_Builder_Seo_Check_Items $items, array $page, string $description, string $name ): void {
		$dmade = (string) ( $page['suggest']['description'] ?? '' );
		if ( 'field' === $page['description_source'] && '' !== $description ) {
			$items->add( 'description_present', 'good', 'The page has its own meta description.' );
		} elseif ( '' === $description ) {
			$items->add( 'description_present', 'problem', 'The page has no meta description and no text to make one from. Write one or two sentences that say what a visitor finds here.', null, 'Write a meta description for the page "' . $name . '": at most 155 characters, what a visitor finds on the page, no invented facts.' );
		} else {
			$items->add(
				'description_present',
				'improve',
				'This page has no meta description of its own, so search engines get the start of its text. Write one or two sentences that make someone want to click.',
				'' !== $dmade ? array(
					'label'  => 'Use the page\'s first paragraph',
					'fields' => array( 'description' => $dmade ),
				) : null,
				'Write a meta description for the page "' . $name . '": at most 155 characters, what a visitor finds on the page, no invented facts.'
			);
		}
	}

	/**
	 * Whether the description fits in a search result and uses the room.
	 *
	 * @param WPBun_AI_Builder_Seo_Check_Items $items       The items of this check.
	 * @param array                            $page        What page_data() gives.
	 * @param string                           $description The description search engines get.
	 * @param string                           $name        The page's name.
	 */
	private static function description_length( WPBun_AI_Builder_Seo_Check_Items $items, array $page, string $description, string $name ): void {
		$t      = 'WPBun_AI_Builder_Seo_Text';
		$dchars = WPBun_AI_Builder_Text::length( $description );
		if ( '' === $description ) {
			$items->add( 'description_length', 'problem', 'There is no description to measure.' );
		} elseif ( $dchars > $t::DESCRIPTION_CHARS + 5 ) {
			$cut = $t::trim_words( $description, $t::DESCRIPTION_CHARS );
			$items->add(
				'description_length',
				'improve',
				'The description is ' . $dchars . ' characters. A search result shows about 155 on a computer and fewer on a phone, so the end is cut off. Put the important words first, or shorten it.',
				'field' === $page['description_source'] ? array(
					'label'  => 'Cut at 155 characters',
					'fields' => array( 'description' => $cut ),
				) : null,
				'Shorten the meta description of the page "' . $name . '" to at most 155 characters, keeping its meaning. It is now: "' . $description . '".'
			);
		} elseif ( $dchars < $t::DESCRIPTION_MIN ) {
			$items->add( 'description_length', 'improve', 'The description is only ' . $dchars . ' characters. Use the room: 120 to 155 characters, in whole sentences.', null, 'Write a fuller meta description for the page "' . $name . '", 120 to 155 characters, no invented facts. It is now: "' . $description . '".' );
		} else {
			$items->add( 'description_length', 'good', 'The description is ' . $dchars . ' characters and fits in a search result.' );
		}
	}
}
