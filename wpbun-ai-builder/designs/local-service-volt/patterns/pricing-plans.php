<?php
/**
 * Volt: two or three plans or packages side by side, each with a price, what it includes and a button. One plan can be the dark, highlighted card.
 *
 * Content: {eyebrow?, title, intro?, plans: [{name, text?, price, period?, features: [text], button, badge?, highlight?: true}]}
 * Astro counterpart: the starter's src/components/sections/Pricing.astro, redrawn in Volt's own classes.
 *
 * Styling: the centred heading of ReviewCards.astro, the light grey card of SplitCard.astro and, for the
 * highlighted plan, the dark card of ServiceInfo.astro. What a plan includes is the ticked list of WhyUs.astro.
 *
 * @package WPBun_AI_Builder
 * @var WPBun_AI_Builder_Pattern $h
 */

defined( 'ABSPATH' ) || exit;

$plans = $h->items( 'plans' );
$cards = array();
foreach ( $plans as $index => $plan ) {
	$dark     = ! empty( $plan['highlight'] ) && true === $plan['highlight'];
	$text     = static function ( string $field ) use ( $plan ): string {
		return isset( $plan[ $field ] ) && is_scalar( $plan[ $field ] ) ? trim( (string) $plan[ $field ] ) : '';
	};
	$features = array();
	foreach ( isset( $plan['features'] ) && is_array( $plan['features'] ) ? $plan['features'] : array() as $feature ) {
		if ( is_scalar( $feature ) && '' !== trim( (string) $feature ) ) {
			$features[] = $h->esc( trim( (string) $feature ) );
		}
	}
	$button  = isset( $plan['button'] ) && is_array( $plan['button'] ) ? $plan['button'] : array();
	$cards[] = $h->group(
		'flex flex-col rounded-xl p-[var(--space-4)] lg:p-[var(--space-5)] ' . ( $dark ? 'bg-night text-surface' : 'bg-soft' ),
		array(
			$h->text( $text( 'badge' ), 'mb-[var(--space-3)] self-start rounded-pill bg-accent px-3 py-1 text-xs font-semibold uppercase tracking-wide text-ink', 'plans.' . $index . '.badge' ),
			$h->heading( $text( 'name' ), 3, 'text-2xl leading-tight', 'plans.' . $index . '.name' ),
			$h->text( $text( 'text' ), 'mt-[var(--space-2)] leading-relaxed ' . ( $dark ? 'text-surface/80' : 'text-muted' ), 'plans.' . $index . '.text' ),
			$h->group(
				'mt-[var(--space-4)] flex flex-wrap items-baseline gap-2 border-b pb-[var(--space-4)] ' . ( $dark ? 'border-surface/20' : 'border-ink/10' ),
				array(
					$h->text( $text( 'price' ), 'h-sub font-semibold', 'plans.' . $index . '.price' ),
					$h->text( $text( 'period' ), 'text-sm ' . ( $dark ? 'text-surface/80' : 'text-muted' ), 'plans.' . $index . '.period' ),
				)
			),
			$h->bullets( $features, 'wpbun-volt-ticks mt-[var(--space-4)] flex-1 space-y-[var(--space-2)]' ),
			$h->buttons(
				array(
					array(
						isset( $button['label'] ) && is_scalar( $button['label'] ) ? (string) $button['label'] : '',
						isset( $button['href'] ) && is_string( $button['href'] ) ? $button['href'] : '',
						'btn-pair',
						'plans.' . $index . '.button.label',
					),
				),
				'mt-[var(--space-4)]'
			),
		)
	);
}

return $h->section(
	'wrap section',
	'Plans',
	array(
		$h->group(
			'text-center',
			array(
				$h->text( $h->str( 'eyebrow' ), 'eyebrow', 'eyebrow' ),
				$h->heading( $h->str( 'title' ), 2, 'h-sub mx-auto mt-[var(--space-3)] max-w-[720px]', 'title' ),
				$h->text( $h->str( 'intro' ), 'prose-muted mx-auto mt-[var(--space-3)] max-w-[560px] text-lg', 'intro' ),
			)
		),
		$h->group( 'mx-auto mt-[var(--space-5)] grid gap-3 md:grid-cols-2 ' . ( 2 === count( $plans ) ? 'max-w-[920px]' : 'lg:grid-cols-3' ), $cards ),
	)
);
