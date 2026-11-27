<?php
/**
 * Base: the towns or areas the business serves, as a list beside a heading and a sentence. For an "Areas we cover" page.
 *
 * Content: {eyebrow?, title, text?, note?}
 * The places are the owner's own list (the site fact `serviceArea`), never written by a model. `note` is a line
 * under the list ("Not on the list? Ask us.").
 *
 * Styling: a 5/7 grid from 1024px; the places in a white card with a hairline, two a row from 640px, each with a
 * pin in the brand colour (`wpbun-base-places`).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$places = array();
foreach ( is_array( $h->site( 'serviceArea' ) ) ? $h->site( 'serviceArea' ) : array() as $place ) {
	if ( is_string( $place ) && '' !== trim( $place ) ) {
		$places[] = $h->esc( trim( $place ) );
	}
}

return $h->section(
	// Half the bottom padding: the list is short, and a full padding above the next section's own read as a hole.
	'wrap section pb-[clamp(32px,4.5vw,64px)]',
	'Areas we cover',
	array(
		$h->group(
			'grid gap-[var(--space-4)] lg:grid-cols-12 lg:gap-[var(--space-6)]',
			array(
				$h->group(
					'lg:col-span-5',
					array(
						$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-3)]', 'title' ),
						$h->text( $h->str( 'text' ), 'prose-muted mt-[var(--space-3)] text-lg', 'text' ),
					)
				),
				$h->group(
					'lg:col-span-7',
					array(
						array() === $places ? '' : $h->group(
							'card p-[var(--space-4)] lg:p-[var(--space-5)]',
							array(
								$h->bullets( $places, 'wpbun-base-places grid gap-x-[var(--space-4)] text-lg font-medium sm:grid-cols-2' ),
							)
						),
						$h->text( $h->str( 'note' ), 'prose-muted mt-[var(--space-3)]', 'note' ),
					)
				),
			)
		),
	)
);
