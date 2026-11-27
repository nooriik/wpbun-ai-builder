<?php
/**
 * Base: the header of every page, the logo, the site name, the menu and one button. Written into the theme's header part.
 *
 * Content: none; it reads the site facts (phone, headerCta).
 *
 * Styling: a light bar on the page colour with a hairline under it. The menu is WordPress's navigation block with
 * its own phone menu (`wpbun-base-nav`). The name may wrap onto a second line (`wpbun-base-brand`); the button keeps
 * its size (`wpbun-base-actions`). The phone number shows as words from 1024px, the button from 640px.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$phone = '' === $h->tel() ? '' : $h->html(
	$h->link( (string) $h->site( 'phone' ), $h->tel() ),
	'wpbun-base-links hidden text-sm font-medium tabular-nums text-ink lg:block'
);

return $h->group(
	'wpbun-section wpbun-base-header relative z-20 border-b border-line bg-cream text-ink',
	array(
		$h->group(
			'wrap flex min-h-[76px] items-center justify-between gap-[var(--space-4)] py-3',
			array(
				$h->group(
					'wpbun-base-brand inline-flex items-center gap-3 text-ink',
					array(
						$h->site_block( 'site-logo', array( 'width' => 36 ) ),
						$h->site_block( 'site-title', array( 'level' => 0, 'className' => 'text-lg font-semibold leading-tight tracking-tight' ) ),
					)
				),
				$h->site_block( 'navigation', array( 'overlayMenu' => 'mobile', 'className' => 'wpbun-base-nav max-lg:order-last max-lg:-mr-2' ) ),
				$h->group(
					'wpbun-base-actions flex items-center gap-[var(--space-4)] max-lg:ml-auto',
					array(
						$phone,
						$h->buttons( array( array( (string) $h->site( 'headerCta.label' ), (string) $h->site( 'headerCta.href' ), 'btn min-h-[44px] px-5 text-sm', '' ) ), 'hidden sm:flex' ),
					)
				),
			)
		),
	)
);
