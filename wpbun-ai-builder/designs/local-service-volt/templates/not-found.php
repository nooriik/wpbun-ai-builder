<?php
/**
 * Volt: the page for an address that does not exist. Registered by the plugin as the template `404`.
 *
 * Content: {eyebrow?, title, text, call?, primary: {label, href}}
 * Astro counterpart: src/pages/404.astro
 *
 * Styling: the classes of 404.astro: eyebrow, heading, a line that offers the phone number (left out without one),
 * the arrow button to the home page, then the pages of the menu in a row (`flex flex-wrap gap-x-[var(--space-4)]
 * gap-y-[var(--space-2)]`, each link `inline-flex min-h-11 items-center font-medium hover:underline`): here the
 * site's own menu, as the navigation block, so it follows the header.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$text = $h->esc( $h->str( 'text' ) );
if ( '' !== $h->tel() && '' !== $h->str( 'call' ) ) {
	$text .= ' ' . $h->esc( $h->str( 'call' ) ) . ' <a href="' . esc_url( $h->tel() ) . '">' . $h->esc( $h->site( 'phone' ) ) . '</a>';
}
$text .= '.';

return $h->join(
	array(
		$h->dynamic( 'template-part', array( 'slug' => 'header', 'tagName' => 'header' ) ),
		$h->main(
			'wpbun-section',
			array(
				$h->group(
					'wrap section',
					array(
						$h->text( $h->str( 'eyebrow' ), 'eyebrow' ),
						$h->heading( $h->str( 'title' ), 1, 'h-section mt-[var(--space-2)] max-w-3xl' ),
						$h->html( $text, 'wpbun-volt-fact-link prose-muted mt-[var(--space-3)] max-w-xl' ),
						$h->buttons( array( $h->cta( 'primary', 'btn-pair' ) ), 'mt-[var(--space-4)]' ),
						$h->group(
							'mt-[var(--space-6)] border-t border-ink/10 pt-[var(--space-4)]',
							array(
								$h->site_block(
									'navigation',
									array(
										'overlayMenu' => 'never',
										'className'   => 'wpbun-volt-pagelinks',
									)
								),
							)
						),
					)
				),
			)
		),
		$h->dynamic( 'template-part', array( 'slug' => 'footer', 'tagName' => 'footer' ) ),
	)
);
