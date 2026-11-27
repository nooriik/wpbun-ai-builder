<?php
/**
 * Base: the body of the contact page. A heading and a sentence over the owner's address (with a map link), phone,
 * email and hours on the left; the contact form on the right.
 *
 * Content: {eyebrow?, title, text?, map?, areas?: {text, link?: {label, href}}, submitLabel?, successNote?, privacyNote?}
 * The rows are the owner's own details from the site facts. `areas` stands in the row of the areas when the site
 * has a page for each area: a short line (how many, the first names) and a link to the page that lists them all,
 * in place of a long list of names. `map` is the words of the map link under the address
 * ("Open in maps"); the link opens a map search for the address. The form is the plugin's contact form block
 * (`wpbun/contact-form`, round 8): name, email and message; the owner adds phone, postcode or town and a topic in
 * the editor. `submitLabel` (the button) and `successNote` (what it says after sending) are words of the plan; the
 * plugin has plain words for the rest. Its look comes from the design's form_* roles (tailwind.css).
 *
 * Styling: 5/7 columns from 1024px, the rows in a white card under the heading; one column below.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$rows  = include dirname( __DIR__ ) . '/parts/fact-rows.php';
$areas = '' === $h->str( 'areas.text' ) ? '' : $h->esc( $h->str( 'areas.text' ) ) . ( '' === $h->str( 'areas.link.label' ) || '' === $h->str( 'areas.link.href' ) ? '' : '<br>' . $h->link( $h->str( 'areas.link.label' ), $h->str( 'areas.link.href' ) ) );
$facts = $rows( $h, array( 'address', 'phone', 'email', 'hours', 'area' ), $h->str( 'map' ), $areas );

// The form's words: only what the content gives.
$form = array();
foreach ( array( 'submitLabel', 'successNote', 'privacyNote' ) as $attr ) {
	if ( '' !== $h->str( $attr ) ) {
		$form[ $attr ] = $h->str( $attr );
	}
}

return $h->section(
	'wrap section',
	'Contact details',
	array(
		$h->group(
			'grid gap-[var(--space-5)] lg:grid-cols-12 lg:gap-[var(--space-6)]',
			array(
				$h->group(
					'lg:col-span-5',
					array(
						$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-3)]', 'title' ),
						$h->text( $h->str( 'text' ), 'prose-muted mt-[var(--space-3)] max-w-[520px] text-lg', 'text' ),
						array() === $facts ? '' : $h->group( 'card wpbun-base-facts mt-[var(--space-5)] px-[var(--space-4)] py-[var(--space-2)] leading-relaxed', $facts ),
					)
				),
				$h->group( 'lg:col-span-7', array( WPBun_AI_Builder_Blocks::open( 'wpbun/contact-form', $form, true ) ) ),
			)
		),
	)
);
