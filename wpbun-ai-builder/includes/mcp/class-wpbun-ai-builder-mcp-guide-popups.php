<?php
/**
 * The guide's part "popups": the kinds, how a popup opens and how often, where it shows, the rules a popup must
 * keep, and a worked example of each common kind (each passes set_popup's checks: a test says so).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The guide to popups.
 */
final class WPBun_AI_Builder_Mcp_Guide_Popups {

	/**
	 * The part.
	 */
	public static function part(): array {
		return array(
			'what'      => 'A popup is kept with the site like the header and footer, and survives a change of design. The owner sees the same popups under WPBun AI Builder > Popups and edits them in the block editor. Make and change them with set_popup, read them with list_popups and get_popup.',
			'kinds'     => array(
				'modal'  => 'Centred over the page, the page dimmed and still. For a form or an offer the visitor asked for.',
				'corner' => 'A small box in a lower corner; the page stays usable. For a newsletter or a gentle reminder.',
				'top'    => 'A bar across the top; the page stays usable. For news.',
				'bottom' => 'A bar across the bottom; the page stays usable. For news, opening times, a sale.',
				'full'   => 'The whole screen. Rarely right: only for something the visitor opened on purpose.',
			),
			'opening'   => array(
				'link'      => 'Every popup opens from a link or button to "#popup-<name>" (a button in the header, a section\'s button). This is the best way: the visitor asked for it.',
				'delay'     => 'settings.delay: after so many seconds on the page.',
				'scroll'    => 'settings.scroll: when the visitor scrolled this far down, in per cent.',
				'exit'      => 'settings.exit: when the pointer leaves the top of the window (computers only; never on phones).',
				'load'      => 'settings.load: as soon as the page is there. At most one popup opens on load on a page.',
				'frequency' => 'settings.frequency: every (each page view), visit (once until the browser is closed, the default) or days (once every settings.days days). settings.stop_sent (default true): never again once its form was sent. All of it is kept in the visitor\'s browser only (localStorage and sessionStorage, no cookie, nothing sent to the site), so no cookie banner is needed for it.',
			),
			'where'     => 'settings.show: all (default), only or except, with settings.pages (paths or ids) and settings.kinds (front, pages, posts, blog, archives, search, notfound). settings.start and settings.end limit it to dates. settings.phone false: it never opens by itself on a phone.',
			'look'      => 'The popup draws the panel, the close button and the backdrop. The body is your markup with CSS on .section (one group around everything), or a ready-made design: ' . implode( ', ', array_keys( WPBun_AI_Builder_Popup_Designs::all() ) ) . '. settings.size small, medium or large; settings.padding none for a picture to the edges (then pad your own groups); settings.backdrop a colour; settings.close icon or text. Pictures by id get their sizes and lazy loading. The contact form block (wpbun/contact-form) and the compare slider work inside.',
			'rules'     => array(
				'One popup on load at most per page, and none that opens on load over the whole page on a phone: use a bar or a corner box there, or settings.phone false.',
				'A modal or full-screen popup has a heading (its name for screen readers; a bar or corner box is named by its title) and the close button the popup adds; Esc and a click on the backdrop close it too. Do not add a close button of your own.',
				'Ask for little: a form in a popup has two or three fields.',
				'Never hide the content behind a popup to force a sign-up, and never a countdown or "only 2 left" that is not true.',
				'A popup that only a link opens needs that link: put a button to "#popup-<name>" on a page or in the header (set_component, or set_text on a button).',
				'check_page lists the popups of a page and flags one without a heading, one nothing opens, and more than one on load.',
			),
			'forms'     => 'A ready-made estimate or newsletter popup takes its form from texts: fields, required, choices (the list to pick from), consent (a box to tick; add "consent" to fields), placeholders ("email: you@example.com; message: What needs doing?"), recipient (this form\'s own address) and button_colour. In your own markup the block is <!-- wp:wpbun/contact-form {...} /--> with the attributes showEmail, showPhone, showPlace, showTopic, showMessage, showConsent, requireEmail, requirePhone, requirePlace, requireTopic, topics (one per line), the words nameLabel, emailLabel, phoneLabel, placeLabel, topicLabel, messageLabel, submitLabel, successNote, privacyNote, consentLabel, the hints namePlaceholder, emailPlaceholder, phonePlaceholder, placePlaceholder, topicPlaceholder, messagePlaceholder, and recipient. Submissions are kept under WPBun AI Builder > Submissions with the popup\'s name.',
			'examples'  => self::examples(),
		);
	}

	/**
	 * A worked example of each common kind: the arguments of set_popup.
	 *
	 * @return array[]
	 */
	public static function examples(): array {
		return array(
			'estimate form opened by the header button' => array(
				'name'     => 'estimate',
				'design'   => 'estimate',
				'texts'    => array(
					'heading' => 'Get a free estimate',
					'text'    => 'Tell us about the job. We reply within one working day.',
				),
				'settings' => array( 'kind' => 'modal' ),
				'then'     => 'Point the header button at "#popup-estimate".',
			),
		) + self::form_examples() + array(
			'exit offer with a picture'                 => array(
				'name'     => 'spring-offer',
				'design'   => 'offer',
				'texts'    => array(
					'heading' => 'Before you go: 10% off in May',
					'text'    => 'Book any job this month and mention this offer.',
					'button'  => 'Book now',
					'link'    => '/contact/',
					'image'   => 0,
				),
				'settings' => array(
					'exit'      => true,
					'frequency' => 'days',
					'days'      => 14,
					'phone'     => false,
				),
				'then'     => 'texts.image is the id of a picture from list_media.',
			),
			'bottom bar'                                => array(
				'name'     => 'saturdays',
				'markup'   => "<!-- wp:group {\"className\":\"x-bar\"} -->\n<div class=\"wp-block-group x-bar\"><!-- wp:paragraph -->\n<p>Open on Saturdays this month, 9 to 1.</p>\n<!-- /wp:paragraph --></div>\n<!-- /wp:group -->",
				'css'      => '.section{text-align:center}.section p{margin:0;font-weight:500}',
				'settings' => array(
					'kind'      => 'bottom',
					'load'      => true,
					'frequency' => 'days',
					'days'      => 3,
				),
			),
		);
	}

	/**
	 * The worked examples of popup forms: the arguments of set_popup.
	 *
	 * @return array[]
	 */
	private static function form_examples(): array {
		return array(
			'callback form: name and phone only, phone required, in the brand colour' => array(
				'name'     => 'callback',
				'design'   => 'estimate',
				'texts'    => array(
					'heading'       => 'We call you back',
					'text'          => 'Leave your number and we ring you today.',
					'fields'        => 'phone',
					'required'      => 'phone',
					'button_colour' => '#1f6f43',
				),
				'settings' => array( 'kind' => 'modal' ),
				'then'     => 'texts.fields lists the fields after the name, from: email, phone, place, topic, message. texts.required names the ones that must be filled (not message). texts.button_colour is a colour like #1f6f43; leave it out for the site\'s button colour (set_look). Keep a popup form to two or three fields.',
			),
			'quote form: a list to pick from, hints, a consent box, its own recipient' => array(
				'name'     => 'quote',
				'design'   => 'estimate',
				'texts'    => array(
					'heading'      => 'Ask for a quote',
					'fields'       => 'email, topic, consent',
					'required'     => 'email, topic',
					'choices'      => 'Interior painting, Exterior painting, Wallpaper',
					'placeholders' => 'name: First and last name; email: you@example.com; topic: Pick a job',
					'consent'      => 'I agree that you contact me about this quote.',
					'recipient'    => 'quotes@example.com',
				),
				'settings' => array( 'kind' => 'modal' ),
				'then'     => 'texts.choices turns the list on; "Something else" is added last. The consent box is always required, and the Submissions screen and the CSV say it was ticked. texts.recipient sends this form\'s messages there instead of the site\'s address.',
			),
		);
	}
}
