<?php
/**
 * Base: the top of an inner page, a small line, the page title and one sentence, on a soft panel.
 *
 * Content: {eyebrow?, title, text?, crumbs?: true, photo?: {src, alt}}
 * `photo` may carry `art` (1 to 3) beside or instead of a photo: the panel drawn when there is no photo.
 *
 * `crumbs` (true; the protocol may also pass the steps before this page as [{label, href}]) puts the breadcrumb
 * trail above the title: one paragraph bound to `wpbun-ai-builder/breadcrumbs`, drawn from the page's real parents
 * when shown. The words stored here are what shows without the plugin.
 *
 * Styling: a rounded panel in the soft tint of the brand colour (`wpbun-base-top`: the look's gradient made soft
 * on a site that follows a screenshot). `photo` (parts/picture.php: a photo, or the panel
 * in the site's colours) stands on the right from 1024px and as a low band under the words on a phone.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$crumbs = '';
if ( true === $h->get( 'crumbs' ) || is_array( $h->get( 'crumbs' ) ) ) {
	$crumb_class = 'wpbun-base-links flex flex-wrap items-center gap-2 text-sm text-muted';
	$crumb_words = $h->link( is_string( $h->site( 'labels.home' ) ) && '' !== trim( $h->site( 'labels.home' ) ) ? $h->site( 'labels.home' ) : 'Home', '/' );
	foreach ( is_array( $h->get( 'crumbs' ) ) ? $h->get( 'crumbs' ) : array() as $step ) {
		if ( is_array( $step ) && is_string( $step['label'] ?? null ) && '' !== trim( $step['label'] ) && is_string( $step['href'] ?? null ) ) {
			$crumb_words .= ' / ' . $h->link( $step['label'], $step['href'] );
		}
	}
	$crumb_words .= '' === $h->str( 'title' ) ? '' : ' / ' . $h->esc( $h->str( 'title' ) );
	$crumbs       = WPBun_AI_Builder_Blocks::open(
		'paragraph',
		array(
			'className' => $crumb_class,
			'metadata'  => array( 'bindings' => array( 'content' => array( 'source' => 'wpbun-ai-builder/breadcrumbs' ) ) ),
		)
	) . "\n" . '<p class="' . esc_attr( $crumb_class ) . '">' . $crumb_words . '</p>' . "\n" . WPBun_AI_Builder_Blocks::close( 'paragraph' );
}

$picture = include dirname( __DIR__ ) . '/parts/picture.php';
$photo   = $picture( $h, $h->get( 'photo' ), 'aspect-[4/3] rounded-xl max-lg:aspect-[16/7]' );
$words   = array(
	$crumbs,
	$h->text( $h->str( 'eyebrow' ), '' === $crumbs ? 'eyebrow' : 'eyebrow mt-[var(--space-4)]', 'eyebrow' ),
	$h->heading( $h->str( 'title' ), 1, 'h-display mt-[var(--space-3)] max-w-[880px]', 'title' ),
	$h->text( $h->str( 'text' ), 'mt-[var(--space-4)] max-w-[640px] text-lg leading-relaxed text-muted lg:text-xl', 'text' ),
);

return $h->section(
	'bleed mt-[var(--space-2)] wpbun-base-top text-ink',
	'Page header',
	array(
		'' === $photo
			? $h->group( 'wrap py-[clamp(56px,8vw,112px)]', $words )
			: $h->group(
				'wrap grid items-center gap-[var(--space-5)] py-[clamp(48px,7vw,88px)] lg:grid-cols-12 lg:gap-[var(--space-6)]',
				array(
					$h->group( 'lg:col-span-7', $words ),
					$h->group( 'lg:col-span-5', array( $photo ) ),
				)
			),
	)
);
