<?php
/**
 * Volt: one blog post. Registered by the plugin as the template `single-post`.
 *
 * Content: {back?: {label, href}, tags?, previous?, next?, more_title?, more_empty?, all?: {label, href}}
 *
 * Styling: one column for reading (`wpbun-volt-prose`, 720 pixels wide, as long-text), the title in the size of a
 * page's first heading, the picture wider than the words. Under the post: its tags, the post before and after,
 * and three more posts in the cards of post-list (the post in view is left out).
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$card = include dirname( __DIR__ ) . '/parts/card.php';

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
							'mx-auto max-w-[720px]',
							array(
								'' === $h->str( 'back.label' ) ? '' : $h->html( $h->link( $h->str( 'back.label' ), $h->str( 'back.href' ) ), 'wpbun-volt-back text-sm font-semibold text-brand-dark' ),
								$h->dynamic( 'post-terms', array( 'term' => 'category' ), 'wpbun-volt-topics eyebrow mt-[var(--space-4)]' ),
								$h->dynamic( 'post-title', array( 'level' => 1 ), 'h-display mt-[var(--space-2)]' ),
								$h->group(
									'mt-[var(--space-3)] flex flex-wrap items-center gap-x-[var(--space-3)] gap-y-1 text-sm text-muted',
									array(
										$h->post_date(),
										$h->dynamic( 'post-author-name', array(), 'wpbun-volt-byline' ),
									)
								),
							)
						),
						$h->dynamic( 'post-featured-image', array( 'aspectRatio' => '16/9' ), 'mx-auto mt-[var(--space-5)] w-full max-w-[1040px] overflow-hidden rounded-xl' ),
						$h->dynamic( 'post-content', array( 'layout' => array( 'type' => 'default' ) ), 'wpbun-volt-prose mx-auto mt-[var(--space-5)] max-w-[720px] text-lg' ),
						$h->group(
							'mx-auto mt-[var(--space-5)] max-w-[720px]',
							array(
								$h->dynamic( 'post-terms', array( 'term' => 'post_tag', 'prefix' => '' === $h->str( 'tags' ) ? '' : $h->str( 'tags' ) . ' ' ), 'wpbun-volt-topics text-sm text-muted' ),
								$h->group(
									'wpbun-volt-nextprev mt-[var(--space-4)] grid gap-3 border-t border-ink/10 pt-[var(--space-4)] sm:grid-cols-2',
									array(
										$h->dynamic(
											'post-navigation-link',
											array(
												'type'      => 'previous',
												'label'     => $h->str( 'previous' ),
												'showTitle' => true,
											)
										),
										$h->dynamic(
											'post-navigation-link',
											array(
												'label'     => $h->str( 'next' ),
												'showTitle' => true,
											),
											'sm:text-right'
										),
									)
								),
							)
						),
					)
				),
				'' === $h->str( 'more_title' ) ? '' : $h->group(
					'wrap pb-[var(--space-6)]',
					array(
						$h->group(
							'flex flex-wrap items-end justify-between gap-[var(--space-3)]',
							array(
								$h->heading( $h->str( 'more_title' ), 2, 'h-sub' ),
								'' === $h->str( 'all.label' ) ? '' : $h->html( $h->link( $h->str( 'all.label' ), $h->str( 'all.href' ) ), 'wpbun-volt-more font-semibold text-brand-dark' ),
							)
						),
						$h->query(
							array(
								'type'            => 'post',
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
												'date'  => true,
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
