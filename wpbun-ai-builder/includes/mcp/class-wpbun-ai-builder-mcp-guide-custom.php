<?php
/**
 * get_design_guide, part "custom": how to write a custom section, a header or a footer. The rules that are checked
 * (WPBun_AI_Builder_Protocol2_Custom, WPBun_AI_Builder_Protocol2_Custom_Css), the design's own colours, fonts and
 * sizes as CSS variables so custom work follows the look, and two examples that pass the check.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The guide for free-form work.
 */
final class WPBun_AI_Builder_Mcp_Guide_Custom {

	/**
	 * The rules, in the order a writer meets them.
	 */
	const RULES = array(
		'Use a section of the design when one can show what is asked. Write a custom section for what none of them can: a layout, a badge, a bar, a detail of a website or screenshot you are matching.',
		'Send it as section "custom" with content {"markup", "css", "name"} to add_section or replace_section, or as one of the sections of create_page (a page may mix them with the design\'s). add_section puts it at the end, "position": "first" at the top, "after" or "before" a key next to another section. For the header or footer: set_component with "markup" and "css".',
		'markup: WordPress block markup with one group block around everything. Write each block as the block editor saves it (the comment, then the matching HTML with its wp-block-… class), or the editor will call it invalid. Give blocks your own class names with "className" and style them in "css".',
		'Width: a section as wide as the window has "align":"full" on its group block (and the class alignfull on its div), with "layout":{"type":"constrained"} to keep what is inside at the page\'s width. Without it the whole section is as narrow as text (about 720 px), whatever your CSS says: a band, a hero, a gallery or a before-and-after picture wants "align":"full" on the root and a max-width of its own inside.',
		'css: plain CSS. Every selector starts with .section, which stands for this section itself: ".section{…}", ".section .badge{…}". @media with min-width or max-width in px is allowed, and @keyframes named section-<name>. No @import, no @font-face, no position fixed or sticky, no url() except a picture of this site\'s media library.',
		'The cascade: your rules are printed heavier than the design\'s own, so a plain rule wins: ".section .wrap{max-width:none}" or ".section .btn{border-radius:999px}" changes a class of the design inside your section without !important (!important is allowed). Rules of two custom sections never meet.',
		'Class names: the design styles its own classes wherever they stand ("design_classes" below), so a block of yours with such a class takes that styling. Use one on purpose to look like the design; otherwise give your classes a prefix of your own, such as "x-badge". The answer to a write warns when a class of yours is one of the design\'s.',
		'A button with two lines: write the label as "Get Free Estimate<br><em>Color Consultation</em>" and style the em in your CSS (display:block, a smaller size, font-style:normal).',
		'Use the design\'s variables ("tokens" below) for colours, fonts and sizes, so the section follows the look and changes with set_look. Check the contrast of text on its background yourself: nothing checks it for you.',
		'Pictures: only from this site\'s media library. Bring one in with import_image, then use the address from list_media in an image block or in url().',
		'Icons: put the classes "wpbun-i wpbun-i-<name>" in "className" of a paragraph, heading, button or list (on a list every item gets the icon), names under "icons". The icon stands in front of the text in the text\'s colour and size; change it with --wpbun-i-color and --wpbun-i-size in your CSS. "wpbun-stars" draws five stars in front of a text: only beside a real rating. Inline SVG is not allowed; any other drawing is a picture of the media library.',
		'Things that move: you cannot write JavaScript, but the plugin has behaviours of its own that a class switches on ("behaviours" below): a before-and-after picture to drag, tabs, a carousel with previous, next and dots, a bar that sticks to the bottom of the window. Each works with keyboard and touch and shows a plain layout without the script. CSS transition, transform and animation are yours to use. An animation of your own is "@keyframes section-<name>{from{…}to{…}}" at the top level of the CSS, used as "animation: section-<name> .6s ease both". Visitors who asked for less motion get none: that is added for you.',
		'Not possible here: script, iframe, form fields, event attributes, PHP. A contact form is the block wpbun/contact-form; a video is the block embed with a YouTube or Vimeo address. A map, a booking calendar, a shop or anything that needs code is not built through this server: say so to the owner (bookings and a shop come as WPBun add-ons).',
		'A header of your own (set_component): keep the navigation block, <!-- wp:navigation /--> or with the attributes get_component shows. It draws the site\'s menu from set_menu, with its dropdowns ("children") and the phone menu, so never write the menu as plain links. Style it from your CSS (".section .wp-block-navigation a{…}", ".section .wp-block-navigation__submenu-container{…}"). set_header_footer sticky_header keeps such a header at the top too; logo_width and top_bar do not reach it: write them in the markup.',
		'Nothing here sees the page: check_page reads the outline, the pictures and the CSS risks, not how it looks. After a custom section, a header or a new look, ask the owner to open the page on a computer and a phone and say what is off, or look at a screenshot if your client can take one.',
		'A refusal names the line and the reason and changes nothing: fix that and send it again.',
		'To change a section that exists, any block, class or style of it: get_page with detail "markup" and its key, edit, send back with replace_section section "custom". Texts and pictures of a section of the design are still changed fastest with set_text and set_image.',
		'Facts stay facts: a rating, a count or a review appears only when the owner or the source website states it.',
	);

	/**
	 * The plugin's icons (assets/src/kit/icons.css): the class is wpbun-i-<name>.
	 */
	const ICONS = array( 'phone', 'mail', 'check', 'check-circle', 'star', 'shield', 'arrow', 'calendar', 'map-pin', 'clock', 'home', 'brush', 'document', 'chat', 'user', 'tag' );

	/**
	 * A top section over a photo: small points, headline, text, a rating badge at the left; buttons and ticks at the right.
	 */
	const HERO = array(
		'<!-- wp:group {"align":"full","className":"hero","layout":{"type":"constrained"}} -->',
		'<div class="wp-block-group alignfull hero"><!-- wp:columns {"verticalAlignment":"bottom"} -->',
		'<div class="wp-block-columns are-vertically-aligned-bottom"><!-- wp:column {"verticalAlignment":"bottom","width":"62%"} -->',
		'<div class="wp-block-column is-vertically-aligned-bottom" style="flex-basis:62%"><!-- wp:paragraph {"className":"points"} -->',
		'<p class="points">Local • Family-Owned • Fully Insured</p>',
		'<!-- /wp:paragraph -->',
		'<!-- wp:heading {"level":1} -->',
		'<h1 class="wp-block-heading">House Painters You Can Trust</h1>',
		'<!-- /wp:heading -->',
		'<!-- wp:paragraph {"className":"lead"} -->',
		'<p class="lead">One or two sentences from the owner\'s own facts.</p>',
		'<!-- /wp:paragraph -->',
		'<!-- wp:paragraph {"className":"badge wpbun-stars"} -->',
		'<p class="badge wpbun-stars"><a href="/reviews/"><strong>5.0</strong> · 76 Google reviews</a></p>',
		'<!-- /wp:paragraph --></div>',
		'<!-- /wp:column -->',
		'<!-- wp:column {"verticalAlignment":"bottom","width":"38%"} -->',
		'<div class="wp-block-column is-vertically-aligned-bottom" style="flex-basis:38%"><!-- wp:buttons {"className":"actions"} -->',
		'<div class="wp-block-buttons actions"><!-- wp:button {"className":"main"} -->',
		'<div class="wp-block-button main"><a class="wp-block-button__link wp-element-button" href="/contact/">Free Estimate</a></div>',
		'<!-- /wp:button -->',
		'<!-- wp:button {"className":"second"} -->',
		'<div class="wp-block-button second"><a class="wp-block-button__link wp-element-button" href="tel:+15550100">Call Now</a></div>',
		'<!-- /wp:button --></div>',
		'<!-- /wp:buttons -->',
		'<!-- wp:list {"className":"ticks wpbun-i wpbun-i-check"} -->',
		'<ul class="wp-block-list ticks wpbun-i wpbun-i-check"><!-- wp:list-item -->',
		'<li>Written proposal</li>',
		'<!-- /wp:list-item -->',
		'<!-- wp:list-item -->',
		'<li>No obligation</li>',
		'<!-- /wp:list-item --></ul>',
		'<!-- /wp:list --></div>',
		'<!-- /wp:column --></div>',
		'<!-- /wp:columns --></div>',
		'<!-- /wp:group -->',
	);

	/**
	 * The stylesheet of HERO. PHOTO stands for a picture's address in the media library.
	 */
	const HERO_CSS = array(
		'.section{padding:120px 24px 56px;color:#fff;background:linear-gradient(rgba(7,38,74,.78),rgba(7,38,74,.78)),url("PHOTO") center/cover}',
		'.section > .wp-block-columns{max-width:1200px}',
		'.section .points{font-size:14px;letter-spacing:.04em;margin:0 0 12px}',
		'.section h1{color:#fff;font-weight:300;font-size:clamp(34px,5vw,56px);line-height:1.1;margin:0 0 16px}',
		'.section .lead{max-width:56ch;margin:0 0 24px}',
		'.section .badge{display:inline-block;margin:0;padding:10px 16px;border-radius:12px;background:rgba(0,0,0,.45)}',
		'.section .badge a{color:#fff;text-decoration:none}',
		'.section .actions{flex-direction:column;align-items:flex-end;gap:12px}',
		'.section .main .wp-block-button__link{border-radius:999px;background:var(--wp--preset--color--button,#1d4ed8);color:var(--wp--preset--color--button-ink,#fff)}',
		'.section .second .wp-block-button__link{border-radius:999px;background:#fff;color:#0b1b2e}',
		'.section .ticks{margin:16px 0 0;display:grid;grid-template-columns:1fr 1fr;gap:6px 16px;font-size:14px}',
		'@media (max-width:781px){.section{padding:88px 20px 40px}.section .actions{align-items:flex-start}}',
	);

	/**
	 * A bar for the top of a header: a line at the left, phone and email at the right. In set_component it goes inside
	 * the one group block, above the row that holds the logo and the navigation block read with get_component.
	 */
	const BAR = array(
		'<!-- wp:group {"className":"bar","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->',
		'<div class="wp-block-group bar"><!-- wp:paragraph -->',
		'<p>Fully licensed and insured</p>',
		'<!-- /wp:paragraph -->',
		'<!-- wp:group {"className":"reach","layout":{"type":"flex","flexWrap":"nowrap"}} -->',
		'<div class="wp-block-group reach"><!-- wp:paragraph {"className":"wpbun-i wpbun-i-phone"} -->',
		'<p class="wpbun-i wpbun-i-phone"><a href="tel:+15550100">Call: (555) 0100</a></p>',
		'<!-- /wp:paragraph -->',
		'<!-- wp:paragraph {"className":"wpbun-i wpbun-i-mail"} -->',
		'<p class="wpbun-i wpbun-i-mail"><a href="mailto:hello@example.com">hello@example.com</a></p>',
		'<!-- /wp:paragraph --></div>',
		'<!-- /wp:group --></div>',
		'<!-- /wp:group -->',
	);

	/**
	 * The stylesheet of BAR.
	 */
	const BAR_CSS = array(
		'.section .bar{padding:8px 24px;font-size:13px;color:#fff;background:#0b1b2e}',
		'.section .bar p{margin:0}',
		'.section .bar a{color:#fff;text-decoration:none}',
		'.section .bar .reach{gap:20px}',
		'@media (max-width:600px){.section .bar{justify-content:center}}',
	);

	/**
	 * The part of the guide.
	 *
	 * @return array
	 */
	public static function part(): array {
		return array(
			'rules'    => self::RULES,
			'blocks'   => array_merge( WPBun_AI_Builder_Clone_Check::BLOCKS, WPBun_AI_Builder_Protocol2_Custom::MORE ),
			'limits'   => array(
				'markup_bytes' => WPBun_AI_Builder_Protocol2_Custom::BYTES,
				'css_bytes'    => WPBun_AI_Builder_Protocol2_Custom_Css::BYTES,
			),
			'media'    => WPBun_AI_Builder_Protocol2_Custom_Css::uploads(),
			'icons'    => self::ICONS,
			'design_classes' => WPBun_AI_Builder_Mcp_Tools_Custom::design_classes(),
			'behaviours' => WPBun_AI_Builder_Mcp_Guide_Behave::all(),
			'tokens'   => self::tokens(),
			'examples' => array(
				array(
					'what'   => 'A top section over a photo: a row of small points, the headline, a text and a rating badge at the left; two buttons in a column and ticked points at the right. Replace PHOTO with a picture address from list_media, and every word and number with the owner\'s own.',
					'markup' => implode( "\n", self::HERO ),
					'css'    => implode( "\n", self::HERO_CSS ),
				),
				array(
					'what'   => 'A bar across the top of the header. For set_component: one group block around this bar and the row with the site-logo and navigation blocks from get_component.',
					'markup' => implode( "\n", self::BAR ),
					'css'    => implode( "\n", self::BAR_CSS ),
				),
			),
		);
	}

	/**
	 * The design's colours, fonts, font sizes and spacing as CSS variables.
	 *
	 * @return array kind => array of "var(--wp--preset--…)" => value or name
	 */
	private static function tokens(): array {
		$kinds = array(
			'color'       => array( array( 'color', 'palette' ), 'color' ),
			'font-family' => array( array( 'typography', 'fontFamilies' ), 'name' ),
			'font-size'   => array( array( 'typography', 'fontSizes' ), 'size' ),
			'spacing'     => array( array( 'spacing', 'spacingSizes' ), 'size' ),
		);
		$out   = array();
		foreach ( $kinds as $kind => $how ) {
			$rows = function_exists( 'wp_get_global_settings' ) ? wp_get_global_settings( $how[0] ) : array();
			$rows = is_array( $rows ) && ! isset( $rows[0] ) ? ( $rows['custom'] ?? $rows['theme'] ?? array() ) : $rows;
			foreach ( array_slice( is_array( $rows ) ? $rows : array(), 0, 40 ) as $row ) {
				if ( is_array( $row ) && is_string( $row['slug'] ?? null ) ) {
					$slug = function_exists( '_wp_to_kebab_case' ) ? _wp_to_kebab_case( $row['slug'] ) : $row['slug'];
					$out[ $kind ][ 'var(--wp--preset--' . $kind . '--' . $slug . ')' ] = (string) ( $row[ $how[1] ] ?? '' );
				}
			}
		}

		return $out;
	}
}
