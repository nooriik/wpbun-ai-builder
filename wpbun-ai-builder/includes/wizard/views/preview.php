<?php
/**
 * The page the Colours step shows in its frame: the first sections of the home page of the picked template, in the
 * chosen colours, under a plain header. Drawn by WPBun_AI_Builder_Wizard_Preview::html(), which gives it `$view`:
 *
 *   language    the language of the site
 *   label       the name in the header and the title
 *   styles      the addresses of the stylesheets
 *   vars        the colours, as custom properties
 *   button, button_ink   the two colours of the button
 *   slug        the template
 *   logo        the address of the logo, or ''
 *   initials    up to two capital letters of the name, shown without a logo
 *   body_html   the sections, rendered by WordPress (HTML)
 *
 * Markup only: it reads nothing but `$view` and escapes what it prints. The white space is the page's, as it
 * always was.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html lang="<?php echo esc_attr( $view['language'] ); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?php echo esc_html( $view['label'] ); ?></title>
		<?php foreach ( $view['styles'] as $style ) : ?>
<link rel="stylesheet" href="<?php echo esc_url( $style ); ?>">
		<?php endforeach; ?>
<style>
:root{<?php echo esc_html( $view['vars'] ); ?>}
html,body{margin:0;background:#fff;}
body{font-family:var(--wp--preset--font-family--body,"Inter Variable",system-ui,sans-serif);color:var(--wp--preset--color--ink,#0f172a);}
.wwzp-head{display:flex;align-items:center;gap:12px;padding:16px 24px;border-bottom:1px solid rgba(15,23,42,.08);background:var(--wp--preset--color--surface,#fff);}
.wwzp-mark{width:36px;height:36px;border-radius:8px;display:grid;place-items:center;font-weight:700;font-size:14px;background:var(--wp--preset--color--brand,#1a6fe0);color:#fff;overflow:hidden;}
.wwzp-mark img{width:100%;height:100%;object-fit:contain;background:#fff;}
.wwzp-name{font-weight:700;font-size:17px;}
.wwzp-links{margin-left:auto;display:flex;gap:20px;font-size:14px;color:var(--wp--preset--color--muted,#5b6472);}
.wwzp-cta{padding:9px 16px;border-radius:8px;font-size:14px;font-weight:600;background:<?php echo esc_html( $view['button'] ); ?>;color:<?php echo esc_html( $view['button_ink'] ); ?>;}
@media (max-width:700px){.wwzp-links{display:none}.wwzp-cta{margin-left:auto}}
a{pointer-events:none;}
</style>
</head>
<body class="wpbun-design-<?php echo esc_attr( $view['slug'] ); ?> wwzp">
<header class="wwzp-head" aria-hidden="true">
	<span class="wwzp-mark"><?php if ( '' !== $view['logo'] ) : ?><img src="<?php echo esc_url( $view['logo'] ); ?>" alt=""><?php else : ?><?php echo esc_html( $view['initials'] ); ?><?php endif; ?></span>
	<span class="wwzp-name"><?php echo esc_html( $view['label'] ); ?></span>
	<span class="wwzp-links"><span><?php esc_html_e( 'Services', 'wpbun-ai-builder' ); ?></span><span><?php esc_html_e( 'About', 'wpbun-ai-builder' ); ?></span><span><?php esc_html_e( 'Contact', 'wpbun-ai-builder' ); ?></span></span>
	<span class="wwzp-cta"><?php esc_html_e( 'Get a quote', 'wpbun-ai-builder' ); ?></span>
</header>
<main class="wp-site-blocks">
		<?php
		// The design's own patterns, rendered by WordPress's block renderer: the same markup the build saves.
		echo $view['body_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The design's own pattern markup, rendered by do_blocks.
		?>
</main>
</body>
</html>
		<?php
// The white space before this tag ends the markup, as it always did.
