<?php
/**
 * Base: common questions with their answers, each answer opening under its question. The heading sits on the left.
 *
 * Content: {eyebrow?, title, intro?, items: [{question, answer}]}
 *
 * Styling: a 4/8 grid from 1024px; the questions are core details blocks divided by hairlines, with a plus that
 * turns as one opens (`wpbun-base-faq`, the `questions` role: the SEO round reads these for the FAQ schema).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$questions = array();
foreach ( $h->items( 'items' ) as $item ) {
	$question = isset( $item['question'] ) && is_scalar( $item['question'] ) ? trim( (string) $item['question'] ) : '';
	$answer   = isset( $item['answer'] ) && is_scalar( $item['answer'] ) ? trim( (string) $item['answer'] ) : '';
	if ( '' !== $question && '' !== $answer ) {
		$questions[] = $h->details( $question, $answer );
	}
}

return $h->section(
	'wrap section',
	'Questions and answers',
	array(
		$h->group(
			'grid gap-[var(--space-4)] lg:grid-cols-12 lg:gap-[var(--space-6)]',
			array(
				$h->group(
					'lg:col-span-4',
					array(
						$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-3)]', 'title' ),
						$h->text( $h->str( 'intro' ), 'prose-muted mt-[var(--space-3)]', 'intro' ),
					)
				),
				$h->group( 'wpbun-base-faq lg:col-span-8', $questions ),
			)
		),
	)
);
