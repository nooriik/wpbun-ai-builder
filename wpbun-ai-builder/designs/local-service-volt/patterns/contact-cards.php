<?php
/**
 * Volt: the ways to reach the business on the dark block: a heading and a button beside cards for the phone, the email, the address and the hours.
 *
 * Content: {eyebrow?, title, text?, button?, labels?: {phone, email, address, hours}}. The details are the site's
 * own (phone, email, address, hours); a card is left out when the site has no such detail.
 * Astro counterpart: none. A section of the library: the contact details of the starter's ContactForm.astro as a
 * section for any page, with an h2. (The pattern `contact-form` is the contact page's own top.)
 *
 * Styling: the rounded dark block of ServiceHero.astro; a card is a contact detail of ContactForm.astro
 * (`wpbun-volt-fact`, a round icon in front of a small label and a value) on the dark background.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$email = (string) $h->site( 'email' );
$label = static function ( string $name, string $fallback ) use ( $h ): string {
	return '' === $h->str( 'labels.' . $name ) ? $fallback : $h->str( 'labels.' . $name );
};
$card  = static function ( string $icon, string $name, string $fallback, string $value, bool $link = false ) use ( $h, $label ): string {
	return $h->group(
		'wpbun-volt-fact wpbun-volt-fact-' . $icon . ' rounded-lg border border-surface/20 bg-surface/15 py-[var(--space-3)] pr-[var(--space-3)]',
		array(
			$h->text( $label( $name, $fallback ), 'text-sm text-surface/80', 'labels.' . $name ),
			// A card with a link is one target: the link covers the card, as a service card's title does.
			$h->html( $value, 'break-words font-medium' . ( $link ? ' wpbun-card-title' : '' ) ),
		)
	);
};

$cards = array();
if ( '' !== $h->tel() ) {
	$cards[] = $card( 'phone', 'phone', 'Call', $h->link( (string) $h->site( 'phone' ), $h->tel() ), true );
}
if ( '' !== $email ) {
	$cards[] = $card( 'mail', 'email', 'Email', $h->link( $email, 'mailto:' . $email ), true );
}
if ( '' !== (string) $h->site( 'address' ) ) {
	$cards[] = $card( 'pin', 'address', 'Visit', $h->esc( $h->site( 'address' ) ) );
}
if ( '' !== (string) $h->site( 'hours' ) ) {
	$cards[] = $card( 'clock', 'hours', 'Open', $h->esc( $h->site( 'hours' ) ) );
}

return $h->section(
	'bleed bg-night text-surface',
	'Contact details',
	array(
		$h->group(
			'wrap grid gap-[var(--space-5)] py-[clamp(56px,7vw,96px)] lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:gap-[var(--space-7)]',
			array(
				$h->group(
					'self-center',
					array(
						$h->text( $h->str( 'eyebrow' ), 'eyebrow text-accent', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-3)]', 'title' ),
						$h->text( $h->str( 'text' ), 'mt-[var(--space-3)] max-w-[480px] text-lg leading-relaxed text-surface/80', 'text' ),
						$h->buttons( array( $h->cta( 'button', 'btn-pair' ) ), 'mt-[var(--space-4)]' ),
					)
				),
				$h->group( 'grid gap-3 self-center sm:grid-cols-2', $cards ),
			)
		),
	)
);
