<?php
/**
 * Base: common questions in one centred column of cards, the first one already open.
 *
 * Content: {eyebrow?, title, intro?, items: [{question, answer}]}
 *
 * Styling: a white panel on the page colour. The questions are core details blocks (`wpbun-base-faq`, the
 * `questions` role); `wpbun-base-faq-cards` makes each a card, and the open one takes the look's soft colours.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$top       = include dirname( __DIR__ ) . '/parts/heading-block.php';
$questions = array();
foreach ( $h->items( 'items' ) as $item ) {
	$question = isset( $item['question'] ) && is_scalar( $item['question'] ) ? trim( (string) $item['question'] ) : '';
	$answer   = isset( $item['answer'] ) && is_scalar( $item['answer'] ) ? trim( (string) $item['answer'] ) : '';
	if ( '' === $question || '' === $answer ) {
		continue;
	}
	// The first question is open (the details block's own `showContent`), so the section never reads as a list of
	// closed doors.
	$questions[] = array() !== $questions ? $h->details( $question, $answer ) : WPBun_AI_Builder_Blocks::open( 'details', array( 'showContent' => true ) ) . "\n"
		. '<details class="wp-block-details" open><summary>' . esc_html( $question ) . '</summary>' . $h->text( $answer ) . '</details>' . "\n"
		. WPBun_AI_Builder_Blocks::close( 'details' );
}

return $h->section(
	'bleed bg-surface',
	'Questions, the first one open',
	array(
		$h->group(
			'wrap section',
			array(
				$top( $h, 'centre' ),
				$h->group( 'wpbun-base-faq wpbun-base-faq-cards mx-auto mt-[var(--space-5)] max-w-[760px]', $questions ),
			)
		),
	)
);
