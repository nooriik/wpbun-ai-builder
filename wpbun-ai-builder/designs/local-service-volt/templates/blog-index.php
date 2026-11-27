<?php
/**
 * Volt: the blog, the page that lists the posts. Registered by the plugin as the template `home`.
 *
 * Content: {eyebrow?, title, intro?, topics?, empty_title, empty_text?}
 *
 * Styling: the blue block of page-header on top, then the cards of post-list in a grid of three, with the page
 * links under them. The row of topics is WordPress's list of categories (`wpbun-volt-filter`): each one links to
 * its own archive, so filtering needs no script.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$top  = include dirname( __DIR__ ) . '/parts/page-top.php';
$card = include dirname( __DIR__ ) . '/parts/card.php';

return $h->join(
	array(
		$h->dynamic( 'template-part', array( 'slug' => 'header', 'tagName' => 'header' ) ),
		$h->main(
			'wpbun-section',
			array(
				$top(
					$h,
					array(
						$h->text( $h->str( 'eyebrow' ), 'eyebrow text-accent' ),
						$h->heading( $h->str( 'title' ), 1, 'h-display mt-[var(--space-2)] max-w-[760px]' ),
						$h->text( $h->str( 'intro' ), 'mt-[var(--space-3)] max-w-[620px] text-lg leading-snug text-surface/90 lg:text-xl' ),
					)
				),
				$h->group(
					'wrap section',
					array(
						$h->group(
							'flex flex-wrap items-center gap-[var(--space-3)]',
							array(
								$h->text( $h->str( 'topics' ), 'text-sm font-semibold text-muted' ),
								$h->dynamic( 'categories', array( 'showEmpty' => false ), 'wpbun-volt-filter' ),
							)
						),
						$h->query(
							array(
								'type'    => 'post',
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
												'level' => 2,
												'date'  => true,
												'terms' => 'category',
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
							'mt-[var(--space-4)]'
						),
					)
				),
			)
		),
		$h->dynamic( 'template-part', array( 'slug' => 'footer', 'tagName' => 'footer' ) ),
	)
);
