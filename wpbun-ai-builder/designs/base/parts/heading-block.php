<?php
/**
 * Base: the heading block of a section, a small line, the title and an opening sentence, with an optional link
 * on the right (`all`). Not a pattern: it returns a function.
 *
 *   $top = include dirname( __DIR__ ) . '/parts/heading-block.php';
 *   $top( $h, 'two' )     'two': title left, intro right from 1024px; 'one': one column; 'centre': centred
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

return static function ( WPBun_AI_Builder_Pattern $h, string $layout = 'two' ): string {
	$all = '' === $h->str( 'all.label' ) || '' === $h->str( 'all.href' ) ? '' : $h->html( $h->link( $h->str( 'all.label' ), $h->str( 'all.href' ) ), 'text-link', 'all.label' );
	if ( 'centre' === $layout ) {
		return $h->group(
			'mx-auto max-w-[760px] text-center',
			array(
				$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-3)]', 'title' ),
				$h->text( $h->str( 'intro' ), 'prose-muted mt-[var(--space-3)] text-lg', 'intro' ),
				$all,
			)
		);
	}
	if ( 'one' === $layout ) {
		return $h->group(
			'max-w-[760px]',
			array(
				$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-3)]', 'title' ),
				$h->text( $h->str( 'intro' ), 'prose-muted mt-[var(--space-3)] text-lg', 'intro' ),
				$all,
			)
		);
	}

	return $h->group(
		'grid gap-[var(--space-3)] lg:grid-cols-12 lg:items-end lg:gap-[var(--space-5)]',
		array(
			$h->group(
				'lg:col-span-7',
				array(
					$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
					$h->heading( $h->str( 'title' ), 2, 'h-section mt-[var(--space-3)]', 'title' ),
				)
			),
			'' === $h->str( 'intro' ) && '' === $all ? '' : $h->group(
				'lg:col-span-5',
				array(
					$h->text( $h->str( 'intro' ), 'prose-muted text-lg', 'intro' ),
					$all,
				)
			),
		)
	);
};
