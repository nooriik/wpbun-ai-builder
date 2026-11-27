<?php
/**
 * Volt: the results of a search. Registered by the plugin as the template `search`.
 *
 * Content: {eyebrow?, label, placeholder?, button, empty_title, empty_text?, tips?: [text], primary?: {label, href}, secondary?: {label, href}}
 *
 * Styling: the blue block of page-header with what was searched for as the heading (WordPress writes it) and the
 * search field under it, so another search is one step away. The results are rows: picture, kind of page, title,
 * summary. When nothing is found: what to try next, and two buttons.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$top  = include dirname( __DIR__ ) . '/parts/page-top.php';
$card = include dirname( __DIR__ ) . '/parts/card.php';

$tips = array();
foreach ( $h->strings( 'tips' ) as $tip ) {
	$tips[] = $h->esc( $tip );
}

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
						$h->dynamic(
							'query-title',
							array(
								'type'  => 'search',
								'level' => 1,
							),
							'h-section mt-[var(--space-2)] max-w-[900px]'
						),
						$h->dynamic(
							'search',
							array(
								'label'       => $h->str( 'label' ),
								'showLabel'   => false,
								'placeholder' => $h->str( 'placeholder' ),
								'buttonText'  => $h->str( 'button' ),
							),
							'wpbun-volt-search mt-[var(--space-4)] max-w-[560px]'
						),
					)
				),
				$h->group(
					'wrap section',
					array(
						$h->query(
							array(
								'type'    => 'post',
								'count'   => 10,
								'inherit' => true,
								'id'      => 1,
							),
							array(
								$h->post_template(
									array(
										$card(
											$h,
											array(
												'layout'  => 'row',
												'level'   => 2,
												'excerpt' => 32,
											)
										),
									),
									'wpbun-posts grid gap-3'
								),
								$h->pagination( 'wpbun-volt-pages mt-[var(--space-5)]' ),
								$h->no_results(
									array(
										$h->group(
											'max-w-[640px] rounded-xl bg-soft p-[var(--space-4)] lg:p-[var(--space-5)]',
											array(
												$h->heading( $h->str( 'empty_title' ), 2, 'text-2xl leading-tight' ),
												$h->text( $h->str( 'empty_text' ), 'mt-[var(--space-2)] text-lg text-muted' ),
												$h->bullets( $tips, 'wpbun-volt-ticks mt-[var(--space-3)] space-y-2' ),
												$h->buttons(
													array(
														$h->cta( 'primary', 'btn-pair' ),
														$h->cta( 'secondary', 'inline-flex min-h-11 items-center rounded-pill border border-ink/15 px-5 text-sm font-semibold transition-colors hover:border-ink' ),
													),
													'mt-[var(--space-4)] flex flex-wrap items-center gap-2'
												),
											)
										),
									)
								),
							),
							'max-w-[920px]'
						),
					)
				),
			)
		),
		$h->dynamic( 'template-part', array( 'slug' => 'footer', 'tagName' => 'footer' ) ),
	)
);
