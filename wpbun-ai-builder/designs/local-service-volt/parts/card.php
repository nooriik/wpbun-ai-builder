<?php
/**
 * Volt: one card of a list WordPress fills in (a blog post, an entry of a content type), shared by the listing
 * sections, the carousel of cards and the templates. Not a pattern: it returns a function the pattern files call.
 *
 *   $card = include dirname( __DIR__ ) . '/parts/card.php';
 *   $card( $h, array( 'layout' => 'grid', 'level' => 3, 'date' => true, 'terms' => 'category', 'fields' => array() ) )
 *
 * Options: `layout` grid (picture on top) or row (picture on the left), `level` of the title, `date`, `terms` (a
 * taxonomy, or ''), `fields` (up to two of {key, label, kind}), `ratio` of the picture, `excerpt` (words, 0 for none).
 *
 * Styling: the card of PostList.astro, as in post-list. The whole card is the title's link
 * (`wpbun-card-title`), so the picture's own link stays out of the way and the terms are plain words.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

return static function ( WPBun_AI_Builder_Pattern $h, array $opts = array() ): string {
	$row    = 'row' === ( $opts['layout'] ?? 'grid' );
	$level  = max( 2, min( 4, (int) ( $opts['level'] ?? 3 ) ) );
	$words  = (int) ( $opts['excerpt'] ?? 24 );
	$meta   = array();
	$fields = array();
	if ( ! empty( $opts['date'] ) ) {
		$meta[] = $h->post_date( 'text-sm text-muted' );
	}
	if ( is_string( $opts['terms'] ?? null ) && '' !== $opts['terms'] ) {
		$meta[] = $h->dynamic( 'post-terms', array( 'term' => $opts['terms'] ), 'wpbun-volt-topics text-sm font-semibold text-brand-dark' );
	}
	foreach ( array_slice( is_array( $opts['fields'] ?? null ) ? $opts['fields'] : array(), 0, 2 ) as $field ) {
		if ( ! is_array( $field ) || ! is_string( $field['key'] ?? null ) || 'link' === ( $field['kind'] ?? '' ) ) {
			continue;
		}
		$fields[] = $h->group(
			'wpbun-field flex items-baseline justify-between gap-[var(--space-3)] border-t border-ink/10 py-[var(--space-2)] text-sm',
			array(
				$h->text( is_scalar( $field['label'] ?? null ) ? (string) $field['label'] : '', 'text-muted' ),
				$h->field( $field['key'], 'font-semibold', 'date' === ( $field['kind'] ?? '' ) ? 'wpbun-ai-builder/date' : 'core/post-meta' ),
			)
		);
	}
	$body = array(
		array() === $meta ? '' : $h->group( 'flex flex-wrap items-center gap-x-[var(--space-3)] gap-y-1', $meta ),
		$h->dynamic(
			'post-title',
			array(
				'level'  => $level,
				'isLink' => true,
			),
			'wpbun-card-title mt-[var(--space-2)] leading-tight ' . ( $row ? 'text-2xl lg:text-3xl' : 'text-2xl' )
		),
		$words < 1 ? '' : $h->dynamic( 'post-excerpt', array( 'excerptLength' => max( 8, min( 55, $words ) ) ), 'mt-[var(--space-2)] flex-1 leading-relaxed text-muted' ),
		array() === $fields ? '' : $h->group( 'mt-[var(--space-3)]', $fields ),
	);
	$image = $h->dynamic(
		'post-featured-image',
		array(
			'isLink'      => true,
			'aspectRatio' => is_string( $opts['ratio'] ?? null ) && 1 === preg_match( '#^\d{1,2}/\d{1,2}$#', $opts['ratio'] ) ? $opts['ratio'] : '3/2',
		),
		$row ? 'w-full overflow-hidden rounded-lg md:w-[280px] md:flex-none' : 'mb-[var(--space-3)] w-full overflow-hidden rounded-lg'
	);
	if ( $row ) {
		return $h->group(
			'group relative flex flex-col gap-[var(--space-4)] rounded-xl bg-soft p-[var(--space-4)] transition-colors hover:bg-ink/[0.06] md:flex-row md:items-center',
			array( $image, $h->group( 'flex min-w-0 flex-1 flex-col', $body ) )
		);
	}

	return $h->group(
		'group relative flex h-full flex-col rounded-xl bg-soft p-[var(--space-4)] transition-colors hover:bg-ink/[0.06]',
		array_merge( array( $image ), $body )
	);
};
