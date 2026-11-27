<?php
/**
 * Volt: questions and answers in one centred column, each question a row that opens, with a link for anything not answered.
 *
 * Content: {eyebrow?, title, intro?, items: [{question, answer}], more?: {label, href}}
 * Astro counterpart: none. A section of the library: the questions of ServiceInfo.astro as a section of their own.
 * (The starter's Faq.astro, two columns with cards, is the pattern `faq`.)
 *
 * Styling: the centred heading of ReviewCards.astro; the rows, their dividing lines and the turning chevron are
 * ServiceInfo.astro's (`wpbun-volt-faq`), the link under them MoreServices.astro's (`wpbun-volt-more`).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$questions = array();
foreach ( $h->items( 'items' ) as $item ) {
	$questions[] = $h->details(
		isset( $item['question'] ) && is_scalar( $item['question'] ) ? (string) $item['question'] : '',
		isset( $item['answer'] ) && is_scalar( $item['answer'] ) ? (string) $item['answer'] : ''
	);
}

return $h->section(
	'wrap section',
	'Questions and answers',
	array(
		$h->group(
			'mx-auto max-w-[820px]',
			array(
				$h->group(
					'text-center',
					array(
						$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 2, 'h-sub mt-[var(--space-3)]', 'title' ),
						$h->text( $h->str( 'intro' ), 'prose-muted mx-auto mt-[var(--space-3)] max-w-[560px] text-lg', 'intro' ),
					)
				),
				$h->group( 'wpbun-volt-faq mt-[var(--space-5)] border-y border-ink/10', $questions ),
				'' === $h->str( 'more.label' ) ? '' : $h->html( $h->link( $h->str( 'more.label' ), $h->str( 'more.href' ) ), 'wpbun-volt-more mt-[var(--space-3)] text-center font-semibold text-brand-dark', 'more.label' ),
			)
		),
	)
);
