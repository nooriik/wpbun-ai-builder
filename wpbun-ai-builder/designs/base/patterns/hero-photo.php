<?php
/**
 * Base: the top of the home page with its words over a full-width picture: a small line, a large headline, a sentence, up to three short points and two buttons.
 *
 * Content: {eyebrow?, title, text?, chips?: [string], primary?: {label, href}, secondary?: {label, href}, photo?: {src, alt}}
 * `photo` (parts/picture.php) fills the whole section behind the words. With `art` (1 to 3) beside or instead of
 * it, the panel in the site's colours stands there where there is no photo, so the section is never a bare box.
 *
 * Styling: `wpbun-base-over` lays the picture behind the words and darkens it with the site's dark colour
 * (`--color-night`), stronger at the left where the words stand (`wpbun-base-over-side`); the words are the
 * light colour. The points are a list with a tick before each (`wpbun-base-chips`), at the left.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$picture = include dirname( __DIR__ ) . '/parts/picture.php';
$chips   = array();
foreach ( array_slice( $h->strings( 'chips' ), 0, 3 ) as $chip ) {
	$chips[] = $h->esc( $chip );
}

return $h->section(
	'bleed mt-[var(--space-2)] wpbun-base-over wpbun-base-over-side bg-night text-surface',
	'Hero over a photo',
	array(
		$picture( $h, $h->get( 'photo' ), 'wpbun-base-over-back' ),
		$h->group(
			'wrap wpbun-base-over-front py-[clamp(72px,10vw,152px)]',
			array(
				$h->group(
					'max-w-[680px]',
					array(
						$h->text( $h->str( 'eyebrow' ), 'eyebrow text-brand-soft', 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 1, 'h-display mt-[var(--space-3)]', 'title' ),
						$h->text( $h->str( 'text' ), 'mt-[var(--space-4)] max-w-[600px] text-lg leading-relaxed text-surface/85 lg:text-xl', 'text' ),
						$h->bullets( $chips, 'wpbun-base-chips wpbun-base-chips-start mt-[var(--space-4)]' ),
						$h->buttons(
							array(
								$h->cta( 'primary', 'btn' ),
								$h->cta( 'secondary', 'btn btn-ghost' ),
							),
							'mt-[var(--space-5)] flex flex-wrap gap-3'
						),
					)
				),
			)
		),
	)
);
