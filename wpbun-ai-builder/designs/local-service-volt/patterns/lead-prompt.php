<?php
/**
 * Volt: an invitation to write, without a form: a heading and a sentence beside a short list of what to send, and a button that opens an email.
 *
 * Content: {eyebrow?, title, text?, listTitle?, points?: [text], button: {label, href?}}. Without `button.href` the
 * button writes to the site's email address.
 * Astro counterpart: none. A section of the library. WordPress has no form block, so this asks for an email or a
 * call instead of showing fields that would not send.
 *
 * Styling: the dark card of ServiceInfo.astro with the glow of the starter's Cta.astro (`wpbun-volt-glow`); the
 * list is the ticked list of WhyUs.astro on a lighter inner card.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$points = array();
foreach ( $h->strings( 'points' ) as $point ) {
	$points[] = $h->esc( $point );
}
$email = (string) $h->site( 'email' );
$href  = '' !== $h->str( 'button.href' ) ? $h->str( 'button.href' ) : ( '' === $email ? '' : 'mailto:' . $email );

return $h->section(
	'wrap section',
	'Write to us',
	array(
		$h->group(
			'wpbun-volt-glow relative isolate grid gap-[var(--space-5)] overflow-hidden rounded-xl bg-night p-[var(--space-4)] text-surface lg:grid-cols-[minmax(0,6fr)_minmax(0,5fr)] lg:gap-[var(--space-6)] lg:p-[var(--space-5)]',
			array(
				$h->group(
					'self-center',
					array(
						$h->text( $h->str( 'eyebrow' ), 'eyebrow text-accent', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-3)]', 'title' ),
						$h->text( $h->str( 'text' ), 'mt-[var(--space-3)] max-w-[480px] text-lg leading-relaxed text-surface/80', 'text' ),
					)
				),
				$h->group(
					'rounded-lg border border-surface/20 bg-surface/15 p-[var(--space-4)]',
					array(
						$h->text( $h->str( 'listTitle' ), 'text-lg font-semibold', 'listTitle' ),
						$h->bullets( $points, 'wpbun-volt-ticks mt-[var(--space-3)] space-y-[var(--space-2)] text-surface/90' ),
						$h->buttons( array( array( $h->str( 'button.label' ), $href, 'btn-pair', 'button.label' ) ), 'mt-[var(--space-4)]' ),
					)
				),
			)
		),
	)
);
