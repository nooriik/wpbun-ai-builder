<?php
/**
 * Volt: every entry of a content type (Projects, Team, Locations), and the entries of one of its categories.
 * Registered by the plugin as `archive-<type>` and `taxonomy-<type>_category` for every content type.
 *
 * Content: {type, plural, taxonomy?, fields?: [{key, label, kind}], all?: {label, href}, empty_title, empty_text?}
 *
 * Styling: as the blog page: the blue block with the name of what is listed, the row of categories that link to
 * their own lists, cards in a grid of three with up to two fields each, page links.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$top      = include dirname( __DIR__ ) . '/parts/page-top.php';
$card     = include dirname( __DIR__ ) . '/parts/card.php';
$taxonomy = $h->str( 'taxonomy' );

return $h->join(
	array(
		$h->dynamic( 'template-part', array( 'slug' => 'header', 'tagName' => 'header' ) ),
		$h->main(
			'wpbun-section',
			array(
				$top(
					$h,
					array(
						$h->dynamic(
							'query-title',
							array(
								'type'       => 'archive',
								'level'      => 1,
								'showPrefix' => false,
							),
							'h-display max-w-[760px]'
						),
						'' === $taxonomy ? '' : $h->dynamic( 'term-description', array(), 'mt-[var(--space-3)] max-w-[620px] text-lg leading-snug text-surface/90 lg:text-xl' ),
					)
				),
				$h->group(
					'wrap section',
					array(
						'' === $taxonomy ? '' : $h->group(
							'flex flex-wrap items-center gap-[var(--space-3)]',
							array(
								'' === $h->str( 'all.label' ) ? '' : $h->html( $h->link( $h->str( 'all.label' ), $h->str( 'all.href' ) ), 'wpbun-volt-back text-sm font-semibold text-brand-dark' ),
								$h->dynamic(
									'categories',
									array(
										'taxonomy'  => $taxonomy,
										'showEmpty' => false,
									),
									'wpbun-volt-filter'
								),
							)
						),
						$h->query(
							array(
								'type'    => $h->str( 'type' ),
								'count'   => 9,
								'inherit' => true,
								'id'      => 1,
							),
							array(
								$h->post_template(
									array(
										$card(
											$h,
											array(
												'level'  => 2,
												'terms'  => $taxonomy,
												'fields' => $h->items( 'fields' ),
												'ratio'  => '4/3',
											)
										),
									),
									'wpbun-posts grid gap-3 md:grid-cols-2 lg:grid-cols-3'
								),
								$h->pagination( 'wpbun-volt-pages mt-[var(--space-5)]' ),
								$h->no_results(
									array(
										$h->group(
											'max-w-[600px] rounded-xl bg-soft p-[var(--space-4)] lg:p-[var(--space-5)]',
											array(
												$h->heading( $h->str( 'empty_title' ), 2, 'text-2xl leading-tight' ),
												$h->text( $h->str( 'empty_text' ), 'mt-[var(--space-2)] text-lg text-muted' ),
											)
										),
									)
								),
							),
							'' === $taxonomy ? '' : 'mt-[var(--space-4)]'
						),
					)
				),
			)
		),
		$h->dynamic( 'template-part', array( 'slug' => 'footer', 'tagName' => 'footer' ) ),
	)
);
