<?php
/**
 * Volt: the contact page. The words and the ways to reach the business on the left, the contact form on the right,
 * as the Astro page lays them out.
 *
 * Content: {eyebrow?, title, intro?, level?: 2, submitLabel?, successNote?, privacyNote?, labels?: {name, email, phone, place, topic, message}, directionsLabel?}
 * and the site facts (phone, email, address, hours). The title is the page's h1 unless level is 2: the Astro page
 * has a hidden h1 above the form, and here the section opens the page.
 * Astro counterpart: the starter's src/components/sections/ContactForm.astro
 *
 * Styling: the blocks carry the classes of the starter's ContactForm.astro. Under the intro, the cards with the
 * address, hours, phone and email (a card is a paragraph that starts with a `strong`, the small label; its round
 * icon is drawn, `wpbun-volt-fact-…`); the address card links to a map. The form is the plugin's contact form block
 * (`wpbun/contact-form`, round 8), drawn by the plugin from the design's tokens: name, email and message, as in
 * Astro; the owner can add phone, postcode or town and a list of services in the editor. Its words come from the
 * content (AI copy fills them like any other text). A site whose plugin has no form block shows the left column only.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$email = (string) $h->site( 'email' );
$place = (string) $h->site( 'address' );
$card  = 'py-[var(--space-3)] pr-[var(--space-3)] rounded-lg bg-surface ring-1 ring-ink/5 font-medium wpbun-volt-fact wpbun-volt-fact-';
$ways  = array();
if ( '' !== $place ) {
	$label  = '' !== $h->str( 'directionsLabel' ) ? $h->str( 'directionsLabel' ) : 'Get directions';
	$ways[] = $h->html( '<strong>Visit</strong>' . $h->esc( $place ) . '<br>' . $h->link( $label, 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $place ) ), $card . 'pin' );
}
if ( '' !== (string) $h->site( 'hours' ) ) {
	$ways[] = $h->html( '<strong>Open</strong>' . $h->esc( $h->site( 'hours' ) ), $card . 'clock' );
}
if ( '' !== $h->tel() ) {
	$ways[] = $h->html( '<strong>Call</strong>' . $h->link( (string) $h->site( 'phone' ), $h->tel() ), $card . 'phone' );
}
if ( '' !== $email ) {
	$ways[] = $h->html( '<strong>Email</strong>' . $h->link( $email, 'mailto:' . $email ), $card . 'mail break-words' );
}

// The form's words: only what the content gives; the plugin has plain words for the rest.
$form  = array();
$words = array(
	'submitLabel'  => 'submitLabel',
	'successNote'  => 'successNote',
	'privacyNote'  => 'privacyNote',
	'nameLabel'    => 'labels.name',
	'emailLabel'   => 'labels.email',
	'phoneLabel'   => 'labels.phone',
	'placeLabel'   => 'labels.place',
	'topicLabel'   => 'labels.topic',
	'messageLabel' => 'labels.message',
);
foreach ( $words as $attr => $path ) {
	if ( '' !== $h->str( $path ) ) {
		$form[ $attr ] = $h->str( $path );
	}
}

$text = $h->group(
	'',
	array(
		$h->text( $h->str( 'eyebrow' ), 'mb-[var(--space-3)] text-[0.8125rem] font-semibold uppercase tracking-[0.14em] text-brand-dark', 'eyebrow' ),
		$h->heading( $h->str( 'title' ), 2 === (int) $h->get( 'level', 1 ) ? 2 : 1, 'text-[length:var(--text-title,clamp(2rem,1.45rem_+_2.4vw,3.5rem))] leading-[1.06] tracking-[-0.03em]', 'title' ),
		$h->text( $h->str( 'intro' ), 'mt-[var(--space-3)] max-w-[30rem] text-[length:var(--text-lede,1.125rem)] leading-relaxed text-muted', 'intro' ),
		array() === $ways ? '' : $h->group( 'mt-[var(--space-5)] grid gap-[12px] sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2', $ways ),
	)
);

return $h->section(
	'pb-[clamp(48px,7vw,var(--space-6))] pt-[var(--space-5)] md:pt-[var(--space-6)]',
	'Contact',
	array(
		$h->group(
			'mx-auto grid w-full max-w-[1320px] gap-[var(--space-5)] px-[clamp(20px,4vw,48px)] lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)] lg:gap-[var(--space-6)]',
			array(
				$text,
				WPBun_AI_Builder_Blocks::open( 'wpbun/contact-form', $form, true ),
			)
		),
	)
);
