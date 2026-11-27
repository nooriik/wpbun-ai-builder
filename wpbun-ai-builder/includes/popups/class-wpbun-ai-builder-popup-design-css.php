<?php
/**
 * The stylesheets of the ready-made popups (WPBun_AI_Builder_Popup_Designs). Section CSS as Claude writes it:
 * `.section` is the popup's group, the rest is scoped below it. Colours, radii and fonts come from the design's
 * tokens with WordPress's presets and plain values behind them.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stylesheets of the ready-made popups.
 */
final class WPBun_AI_Builder_Popup_Design_Css {

	/**
	 * What every design shares.
	 */
	const BASE = '.section h2{margin:0 0 8px;padding-right:40px;font-size:clamp(1.375rem,1.1rem + 1vw,1.75rem);line-height:1.2;color:var(--color-ink,var(--wp--preset--color--ink,#0f172a))}'
		. '.section p{margin:0 0 16px;color:var(--color-muted,var(--wp--preset--color--muted,#5b6472))}'
		. '.section .wp-block-button__link{background:var(--color-button,var(--wp--preset--color--button,var(--color-brand,var(--wp--preset--color--brand,#1a6fe0))));color:var(--color-button-ink,var(--wp--preset--color--button-ink,#fff));border-radius:var(--radius-pill,var(--wp--custom--radius--pill,999px));padding:12px 24px;text-decoration:none}';

	/**
	 * Each design's own lines.
	 */
	const OWN = array(
		'estimate'   => '',
		'newsletter' => '.section h2{font-size:1.25rem}',
		'offer'      => '.section{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);align-items:center}'
			. '.section .x-picture{margin:0;height:100%}'
			. '.section .x-picture img{display:block;width:100%;height:100%;min-height:240px;object-fit:cover}'
			. '.section .x-words{padding:clamp(24px,4vw,48px)}'
			. '@media (max-width:640px){.section{grid-template-columns:1fr}.section .x-picture img{min-height:160px;max-height:220px}}',
		'bar'        => '.section{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:12px 24px;text-align:center}'
			. '.section p{margin:0;color:inherit;font-weight:500}'
			. '.section .wp-block-buttons{margin:0}'
			. '.section .wp-block-button__link{padding:8px 18px}',
		'lightbox'   => '.section .x-picture{margin:0}'
			. '.section .x-picture img{display:block;width:100%;height:auto;max-height:calc(100dvh - 120px);object-fit:contain;background:#111827}'
			. '.section p{margin:0;padding:12px 20px;font-size:.9375rem}',
	);

	/**
	 * A design's stylesheet.
	 *
	 * @param string $design The design.
	 */
	public static function css( string $design ): string {
		return self::BASE . ( self::OWN[ $design ] ?? '' );
	}
}
