<?php
/**
 * Volt: one entry of a content type (a project, a team member, a location). Registered by the plugin as
 * `single-<type>` for every content type.
 *
 * Content: {type, taxonomy?, fields?: [{key, label, kind}], back?: {label, href}, details?, more_title?, more_empty?}
 *
 * Styling: the title and summary on top, the picture, then the text for reading (`wpbun-volt-prose`) beside a
 * card with the entry's fields (`wpbun-field`: a field without a value is left out when the page is shown). A
 * field that is a link is a button. Under it, three more entries of the same type.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$card     = include dirname( __DIR__ ) . '/parts/card.php';
$taxonomy = $h->str( 'taxonomy' );
$rows     = array();
$links    = array();
foreach ( $h->items( 'fields' ) as $field ) {
	$key   = isset( $field['key'] ) && is_string( $field['key'] ) ? $field['key'] : '';
	$label = isset( $field['label'] ) && is_scalar( $field['label'] ) ? (string) $field['label'] : '';
	$kind  = isset( $field['kind'] ) && is_string( $field['kind'] ) ? $field['kind'] : 'text';
	if ( '' === $key || '' === $label ) {
		continue;
	}
	if ( 'link' === $kind ) {
		$links[] = $h->group( 'wpbun-field mt-[var(--space-3)]', array( $h->field_button( $label, $key, 'btn' ) ) );
		continue;
	}
	$rows[] = $h->group(
		'wpbun-field flex items-baseline justify-between gap-[var(--space-3)] border-b border-ink/10 py-[var(--space-3)]',
		array(
			$h->text( $label, 'text-sm text-muted' ),
			$h->field( $key, 'text-right font-semibold', 'date' === $kind ? 'wpbun-ai-builder/date' : 'core/post-meta' ),
		)
	);
}
$details = array() === $rows && array() === $links ? '' : $h->group(
	'wpbun-volt-details rounded-xl bg-soft p-[var(--space-4)] lg:self-start',
	array_merge( array( $h->heading( $h->str( 'details' ), 2, 'text-xl leading-tight' ) ), $rows, $links )
);

return $h->join(
	array(
		$h->dynamic( 'template-part', array( 'slug' => 'header', 'tagName' => 'header' ) ),
		$h->main(
			'wpbun-section',
			array(
				$h->group(
					'wrap pt-[var(--space-5)] pb-[var(--space-6)]',
					array(
						$h->group(
							'max-w-[820px]',
							array(
								'' === $h->str( 'back.label' ) ? '' : $h->html( $h->link( $h->str( 'back.label' ), $h->str( 'back.href' ) ), 'wpbun-volt-back text-sm font-semibold text-brand-dark' ),
								'' === $taxonomy ? '' : $h->dynamic( 'post-terms', array( 'term' => $taxonomy ), 'wpbun-volt-topics eyebrow mt-[var(--space-4)]' ),
								$h->dynamic( 'post-title', array( 'level' => 1 ), 'h-display mt-[var(--space-2)]' ),
								$h->dynamic( 'post-excerpt', array( 'excerptLength' => 55 ), 'mt-[var(--space-3)] text-lg leading-snug text-muted lg:text-xl' ),
							)
						),
						$h->dynamic( 'post-featured-image', array( 'aspectRatio' => '16/9' ), 'mt-[var(--space-5)] w-full overflow-hidden rounded-xl' ),
						$h->group(
							'mt-[var(--space-5)] grid gap-[var(--space-5)] lg:grid-cols-[minmax(0,1fr)_340px]',
							array(
								$h->dynamic( 'post-content', array( 'layout' => array( 'type' => 'default' ) ), 'wpbun-volt-prose max-w-[720px] text-lg' ),
								$details,
							)
						),
					)
				),
				'' === $h->str( 'more_title' ) ? '' : $h->group(
					'wrap pb-[var(--space-6)]',
					array(
						$h->heading( $h->str( 'more_title' ), 2, 'h-sub' ),
						$h->query(
							array(
								'type'            => $h->str( 'type' ),
								'count'           => 3,
								'exclude_current' => true,
								'id'              => 2,
							),
							array(
								$h->post_template(
									array(
										$card(
											$h,
											array(
												'level' => 3,
												'terms' => $taxonomy,
												'ratio' => '4/3',
											)
										),
									),
									'wpbun-posts grid gap-3 md:grid-cols-2 lg:grid-cols-3'
								),
								$h->no_results( array( $h->text( $h->str( 'more_empty' ), 'text-lg text-muted' ) ) ),
							),
							'mt-[var(--space-4)]'
						),
					)
				),
			)
		),
		$h->dynamic( 'template-part', array( 'slug' => 'footer', 'tagName' => 'footer' ) ),
	)
);
