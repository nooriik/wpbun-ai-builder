<?php
/**
 * Volt: the body of one service page, what the job includes (or what changes its price), the questions customers ask, and a dark card with the places served, the opening hours, the phone and the request button.
 *
 * Content: {includedTitle, included: [text], faqTitle, faq: [{question, answer}], asideTitle, asideText, hoursLabel?, button?}
 * Round 8: the card shows the site's opening hours under `hoursLabel` when the site has hours; the button is left
 * out when it has no label (a service page has its own closing call to action).
 * Astro counterpart: src/components/sections/ServiceInfo.astro
 *
 * Styling: the blocks carry the classes of ServiceInfo.astro. A point's card and check (`wpbun-volt-ticks-cards`)
 * and a question's summary row and chevron (`wpbun-volt-faq`) are on parts a core block gives no class to.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

// PhonePill.astro: the paragraph is the pill, its link the two lines of words. Left out without a phone number.
$phone = '' === $h->tel() ? '' : $h->html(
	'<a href="' . esc_url( $h->tel() ) . '"><span class="text-xs leading-none font-medium text-muted">' . $h->esc( $h->site( 'phoneLabel' ) ) . '</span><span class="mt-1 text-sm font-bold tracking-tight">' . $h->esc( $h->site( 'phone' ) ) . '</span></a>',
	'wpbun-volt-phone inline-flex h-11 items-center gap-2.5 rounded-pill bg-surface py-1 pl-1.5 pr-4 text-ink transition-colors hover:bg-soft'
);

$included = array();
foreach ( $h->strings( 'included' ) as $point ) {
	$included[] = $h->esc( $point );
}

$main = array(
	$h->heading( $h->str( 'includedTitle' ), 2, 'h-sub', 'includedTitle' ),
	$h->bullets( $included, 'wpbun-volt-ticks wpbun-volt-ticks-cards mt-[var(--space-4)] grid gap-[var(--space-3)] sm:grid-cols-2' ),
);
$faq  = array();
foreach ( $h->items( 'faq' ) as $item ) {
	$faq[] = $h->details(
		isset( $item['question'] ) && is_scalar( $item['question'] ) ? (string) $item['question'] : '',
		isset( $item['answer'] ) && is_scalar( $item['answer'] ) ? (string) $item['answer'] : ''
	);
}
if ( array() !== $faq ) {
	$main[] = $h->heading( $h->str( 'faqTitle' ), 2, 'h-sub mt-[var(--space-6)]', 'faqTitle' );
	$main[] = $h->group( 'wpbun-volt-faq mt-[var(--space-4)] border-y border-ink/10', $faq );
}

return $h->section(
	'wrap section',
	'About this service',
	array(
		$h->group(
			'grid gap-[var(--space-5)] lg:grid-cols-[minmax(0,7fr)_minmax(0,4fr)] lg:gap-[var(--space-7)]',
			array(
				$h->group( '', $main ),
				$h->group(
					'self-start rounded-xl bg-night p-[var(--space-4)] text-surface lg:sticky lg:top-[var(--space-4)] lg:p-[var(--space-5)]',
					array(
						$h->heading( $h->str( 'asideTitle' ), 2, 'text-2xl', 'asideTitle' ),
						$h->text( $h->str( 'asideText' ), 'mt-[var(--space-2)] leading-relaxed text-surface/80', 'asideText' ),
						'' === (string) $h->site( 'hours' ) || '' === $h->str( 'hoursLabel' ) ? '' : $h->html( '<strong class="block text-xs font-semibold uppercase tracking-[0.14em] text-accent">' . $h->esc( $h->str( 'hoursLabel' ) ) . '</strong>' . $h->esc( $h->site( 'hours' ) ), 'mt-[var(--space-3)] leading-relaxed text-surface' ),
						$h->group(
							'mt-[var(--space-4)] flex flex-col items-start gap-[var(--space-3)]',
							array(
								$phone,
								$h->buttons( array( $h->cta( 'button', 'btn-pair' ) ) ),
							)
						),
					)
				),
			)
		),
	)
);
