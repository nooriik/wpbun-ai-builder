<?php
/**
 * The tools for popups: set_popup, list_popups, get_popup and remove_popup. The same popups the owner makes under
 * WPBun AI Builder > Popups in WordPress (includes/popups/).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The definitions of the popup tools.
 */
final class WPBun_AI_Builder_Mcp_Defs_Popups {

	/**
	 * The tools.
	 *
	 * @return array[]
	 */
	public static function rows(): array {
		$s    = 'WPBun_AI_Builder_Mcp_Schema';
		$name = $s::text( 'The popup\'s name: lower-case letters, digits and hyphens ("estimate"). A link or button to "#popup-<name>" opens it.', 40, 1 );
		$rows = array(
			'list_popups'  => array(
				'title'  => 'List the popups',
				'about'  => 'Every popup of the site (made here or by the owner in WordPress): name, title, kind, whether it is on, how it opens, where it shows, and its numbers (shown, closed, form sent).',
				'scope'  => 'read',
				'kind'   => 'read',
				'fields' => array(),
			),
			'get_popup'    => array(
				'title'  => 'Read a popup',
				'about'  => 'One popup whole: its settings and its body as block markup with its CSS. Read it before changing the body with set_popup.',
				'scope'  => 'read',
				'kind'   => 'read',
				'fields' => array( 'name' => $name ),
				'needs'  => array( 'name' ),
			),
			'set_popup'    => self::set_row( $name ),
			'remove_popup' => array(
				'title'  => 'Remove a popup',
				'about'  => 'Move a popup to the bin: it no longer shows anywhere. Needs the permission to publish. undo_change brings it back as it was.',
				'scope'  => 'publish',
				'kind'   => 'destructive',
				'fields' => array(
					'name'    => $name,
					'dry_run' => $s::flag( 'true: check only, change nothing.' ),
				),
				'needs'  => array( 'name' ),
			),
		);
		foreach ( $rows as $tool => $row ) {
			$rows[ $tool ] = $row + array( 'run' => array( 'WPBun_AI_Builder_Mcp_Tools_Popups', $tool ) );
		}

		return $rows;
	}

	/**
	 * set_popup.
	 *
	 * @param array $name The schema of the name.
	 */
	private static function set_row( array $name ): array {
		$s = 'WPBun_AI_Builder_Mcp_Schema';

		return array(
			'title'  => 'Make or change a popup',
			'about'  => 'Make a popup (a modal, a box in a corner, a bar at the top or bottom, or the whole screen) or change one: send only what changes. The body is a ready-made "design" with your "texts", or "markup" and "css" by the rules of a custom section (get_design_guide part "custom"; leave out the close button, the popup adds it); it may hold pictures, buttons, the compare slider and the contact form block. Open it with a link or button to "#popup-<name>" (put one in the header or a section), or by itself with settings delay, scroll, exit or load. get_design_guide part "popups" has the settings, examples and rules: one popup on load at most, never one that blocks the page on a phone. A new popup is on when this connection may publish, otherwise off until the owner turns it on. undo_change takes it back.',
			'scope'  => 'build',
			'kind'   => 'write',
			'again'  => true,
			'fields' => array(
				'name'     => $name,
				'title'    => $s::text( 'What the owner sees in the list of popups.', 80 ),
				'design'   => $s::choice( 'A ready-made popup to start from (new popups, or to start a popup over): ' . self::designs() . '.', array_keys( WPBun_AI_Builder_Popup_Designs::all() ) ),
				'texts'    => $s::fields(
					array(
						'heading' => $s::text( 'The heading.', 120 ),
						'text'    => $s::text( 'The line under it (the caption of a lightbox).', 300 ),
						'button'  => $s::text( 'The button\'s words (the form\'s button for estimate and newsletter).', 40 ),
						'link'    => $s::text( 'Where the button goes (offer, bar).', 300 ),
						'image'   => $s::number( 'A picture\'s id in the media library (offer, lightbox).', 1, PHP_INT_MAX ),
						'fields'  => $s::text( 'The form\'s fields besides the name (estimate, newsletter), like "phone, email, message"; from email, phone, place, topic, message, consent (a box to tick, always required). Default: estimate email, phone, message; newsletter email.', 80 ),
						'required' => $s::text( 'Which of those must be filled, like "phone".', 80 ),
						'choices'  => $s::text( 'The topics a visitor picks from, like "Painting, Roofing, Gutters" (turns topic on; "Something else" is added last). Leave out: the site\'s services.', 600 ),
						'consent'  => $s::text( 'The words beside the consent box, like "I agree that you contact me about my request."', 200 ),
						'placeholders' => $s::text( 'Hints inside the empty fields: "email: you@example.com; message: What needs doing?"; from name, email, phone, place, topic, message.', 600 ),
						'recipient' => $s::text( 'Where this form\'s messages go, like office@example.com. Leave out: the site\'s address (Submissions screen).', 200 ),
						'button_colour' => $s::text( 'The button\'s colour, like #2f92fa. Leave out: the site\'s button colour from set_look.', 7, 7 ),
					),
					array(),
					'The words of the ready-made design.'
				),
				'markup'   => $s::text( 'The body as block markup, one group block around everything (instead of a design).', WPBun_AI_Builder_Protocol2_Custom::BYTES, 20 ),
				'css'      => $s::text( 'CSS for the body. Every selector starts with .section.', WPBun_AI_Builder_Protocol2_Custom_Css::BYTES ),
				'settings' => self::settings(),
				'on'       => $s::flag( 'true: it shows on the site (needs the permission to publish). false: it is kept but off.' ),
				'dry_run'  => $s::flag( 'true: check only, change nothing.' ),
			),
			'needs'  => array( 'name' ),
		);
	}

	/**
	 * The ready-made designs in a few words.
	 */
	private static function designs(): string {
		$out = array();
		foreach ( WPBun_AI_Builder_Popup_Designs::all() as $key => $design ) {
			$out[] = $key . ' (' . strtolower( $design['about'] ) . ')';
		}

		return implode( ', ', $out );
	}

	/**
	 * The settings field.
	 */
	private static function settings(): array {
		$s = 'WPBun_AI_Builder_Mcp_Schema';
		$c = WPBun_AI_Builder_Popup_Settings::CHOICES;

		return $s::fields(
			array(
				'kind'      => $s::choice( 'modal (centred, the page dimmed), corner (a box in a lower corner), top or bottom (a bar), full (the whole screen).', $c['kind'] ),
				'size'      => $s::choice( 'The width of a modal or corner box.', $c['size'] ),
				'corner'    => $s::choice( 'Which lower corner.', $c['corner'] ),
				'padding'   => $s::choice( 'none: the body reaches the edges (a picture to the edge; give your groups their own padding).', $c['padding'] ),
				'backdrop'  => $s::text( 'The colour behind a modal, like "#111827"; "none" for none; "" for the default.', 7 ),
				'close'     => $s::choice( 'The close button: icon (×) or text ("Close").', $c['close'] ),
				'delay'     => $s::number( 'Open by itself after so many seconds; 0: not by time.', 0, 600 ),
				'scroll'    => $s::number( 'Open by itself when the visitor scrolled this far down, in per cent; 0: not.', 0, 100 ),
				'exit'      => $s::flag( 'Open when the pointer leaves the window (computers only).' ),
				'load'      => $s::flag( 'Open as soon as the page is there.' ),
				'frequency' => $s::choice( 'How often it opens by itself: every page view, once a visit, or once every "days" days. Kept in the visitor\'s browser only.', $c['frequency'] ),
				'days'      => $s::number( 'For frequency days.', 1, 365 ),
				'stop_sent' => $s::flag( 'Never again by itself once its form was sent (default true).' ),
				'show'      => $s::choice( 'Where it shows: all pages, only the pages and kinds listed, or all except them.', $c['show'] ),
				'pages'     => $s::rows( 'Pages by path ("contact") or id, for show only or except.', $s::text( 'A path or an id.', 200, 1 ), 0, 100 ),
				'kinds'     => $s::rows( 'Kinds of page for show only or except.', $s::choice( 'A kind.', WPBun_AI_Builder_Popup_Settings::KINDS ), 0, 7 ),
				'phone'     => $s::flag( 'false: it does not open by itself on a phone (a link still opens it).' ),
				'start'     => $s::text( 'First day it shows, YYYY-MM-DD; "" for no limit.', 10 ),
				'end'       => $s::text( 'Last day it shows, YYYY-MM-DD; "" for no limit.', 10 ),
			),
			array(),
			'Only the settings to change.'
		);
	}
}
