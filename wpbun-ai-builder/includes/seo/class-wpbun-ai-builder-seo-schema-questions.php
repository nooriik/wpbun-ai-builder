<?php
/**
 * The questions and answers a page shows (FAQ), read from its blocks for the FAQPage structured data. Only what a
 * visitor can read on the page is given.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The questions of a page.
 */
final class WPBun_AI_Builder_Seo_Schema_Questions {

	/**
	 * The questions and answers a page shows: every question (a details block) inside a group whose class says it
	 * is a list of questions (any class that ends in `faq` or `questions`, or one a design names as its `questions`
	 * role in design.json). Only what a visitor can read on the page is given.
	 *
	 * @param string $content Block markup.
	 * @return array[] Each: `question`, `answer` (plain words).
	 */
	public static function questions( string $content ): array {
		if ( false === strpos( $content, '<!-- wp:details' ) ) {
			return array();
		}
		$out   = array();
		$named = WPBun_AI_Builder_Seo_Text::role( 'questions' );
		$walk  = static function ( array $blocks, bool $inside ) use ( &$walk, &$out, $named ): void {
			foreach ( $blocks as $block ) {
				$name  = (string) ( $block['blockName'] ?? '' );
				$class = is_string( $block['attrs']['className'] ?? null ) ? $block['attrs']['className'] : '';
				$here  = $inside || 1 === preg_match( '/(^|[\s_-])(faq|faqs|questions)(\s|$)/i', $class ) || array() !== array_intersect( preg_split( '/\s+/', $class ), $named );
				if ( 'core/details' === $name && $here ) {
					$html     = (string) ( $block['innerHTML'] ?? '' );
					$question = 1 === preg_match( '/<summary[^>]*>(.*?)<\/summary>/is', $html, $found ) ? WPBun_AI_Builder_Text::plain( $found[1] ) : '';
					$answer   = '';
					foreach ( (array) ( $block['innerBlocks'] ?? array() ) as $inner ) {
						$answer .= ' ' . WPBun_AI_Builder_Text::plain( serialize_block( $inner ) );
					}
					$answer = trim( $answer );
					if ( '' !== $question && '' !== $answer ) {
						$out[] = array(
							'question' => $question,
							'answer'   => $answer,
						);
					}
					continue;
				}
				if ( ! empty( $block['innerBlocks'] ) ) {
					$walk( $block['innerBlocks'], $here );
				}
			}
		};
		$walk( parse_blocks( $content ), false );

		return array_slice( $out, 0, 40 );
	}

	/**
	 * The questions as the `mainEntity` of a FAQPage.
	 *
	 * @param array[] $questions What questions() gave.
	 * @return array[]
	 */
	public static function main_entity( array $questions ): array {
		$out = array();
		foreach ( $questions as $one ) {
			$out[] = array(
				'@type'          => 'Question',
				'name'           => $one['question'],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $one['answer'],
				),
			);
		}

		return $out;
	}
}
