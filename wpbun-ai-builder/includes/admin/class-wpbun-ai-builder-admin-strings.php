<?php
/**
 * The sentences of the one-page form and the overview. Every sentence the script (admin.js) shows is written once
 * here, by step, next to the PHP ones, so it can be translated.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The sentences of the one-page form and the overview.
 */
final class WPBun_AI_Builder_Admin_Strings {

	/**
	 * Every sentence, by the name the script asks for it. The groups keep the order they always had.
	 */
	public static function all(): array {
		$limits = WPBun_AI_Builder_Admin_Brief::data()['limits'];

		return array_merge(
			self::business( $limits ),
			self::contact( $limits ),
			self::design(),
			self::brand(),
			self::review(),
			self::build(),
			self::requests()
		);
	}

	/**
	 * The business step.
	 *
	 * @param array $limits The limits of the brief.
	 */
	private static function business( array $limits ): array {
		return array(
			'nameMissing'        => __( 'Give your website a name. You can change it later.', 'wpbun-ai-builder' ),
			/* translators: %d: number of characters. */
			'nameLong'           => sprintf( __( 'Keep the name under %d characters.', 'wpbun-ai-builder' ), $limits['name_max'] ),
			'businessMissing'    => __( 'Pick the kind of business.', 'wpbun-ai-builder' ),
			/* translators: %s: what the customer typed as their kind of business. */
			'businessUse'        => __( 'Use “%s”', 'wpbun-ai-builder' ),
			/* translators: %d: number of kinds of business in the list. */
			'businessCountAll'   => __( '%d kinds of business in the list. Type to search.', 'wpbun-ai-builder' ),
			/* translators: %d: number of kinds of business that match, 2 or more. */
			'businessCountSome'  => __( '%d kinds match.', 'wpbun-ai-builder' ),
			'businessCountOne'   => __( '1 kind matches.', 'wpbun-ai-builder' ),
			'businessCountNone'  => __( 'Nothing in the list matches. Press Enter to keep your own words.', 'wpbun-ai-builder' ),
			'descriptionMissing' => __( 'Describe your business first. A sentence is enough.', 'wpbun-ai-builder' ),
			/* translators: %s: a language name. */
			'languageRtl'        => __( '%s is written right to left. The designs are not adapted to that yet, so some parts will sit on the wrong side. Check every page in the preview.', 'wpbun-ai-builder' ),
			/* translators: %s: a language name. */
			'languageFonts'      => __( 'The fonts of the designs may not have the letters of %s. Visitors then see a font of their own device.', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * The contact step.
	 *
	 * @param array $limits The limits of the brief.
	 */
	private static function contact( array $limits ): array {
		return array(
			'emailLong'          => __( 'Keep the email address under 120 characters.', 'wpbun-ai-builder' ),
			'emailBad'           => __( 'That does not look like an email address. Check it, or leave it empty.', 'wpbun-ai-builder' ),
			'phoneLong'          => __( 'Keep the phone number under 30 characters.', 'wpbun-ai-builder' ),
			'phoneBad'           => __( 'That does not look like a phone number. Use digits, spaces and + ( ) - only, or leave it empty.', 'wpbun-ai-builder' ),
			'streetMissing'      => __( 'Add the street, or clear the address.', 'wpbun-ai-builder' ),
			'cityMissing'        => __( 'Add the town or city, or clear the address.', 'wpbun-ai-builder' ),
			'linkHttp'           => __( 'Use the https address of the profile.', 'wpbun-ai-builder' ),
			'linkLong'           => __( 'That link is too long. Paste the address of the profile only.', 'wpbun-ai-builder' ),
			'linkBad'            => __( 'Paste the full address of the profile, starting with https://.', 'wpbun-ai-builder' ),
			/* translators: %d: number of links. */
			'linksMany'          => sprintf( __( 'Add at most %d links.', 'wpbun-ai-builder' ), $limits['social_max'] ),
			/* translators: %d: number of links. */
			'linksFull'          => sprintf( __( 'That is the most links a website shows: %d.', 'wpbun-ai-builder' ), $limits['social_max'] ),
			/* translators: %d: the row's number. */
			'linkNetwork'        => __( 'Network of link %d', 'wpbun-ai-builder' ),
			/* translators: %d: the row's number. */
			'linkAddress'        => __( 'Address of link %d', 'wpbun-ai-builder' ),
			/* translators: %d: the row's number. */
			'linkRemove'         => __( 'Remove link %d', 'wpbun-ai-builder' ),
			/* translators: %s: business name. */
			'contactTitle'       => __( 'How can people get in touch with %s?', 'wpbun-ai-builder' ),
			/* translators: %s: business name. */
			'logoTitle'          => __( 'Does %s have a logo?', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * The design step.
	 */
	private static function design(): array {
		return array(
			'designMissing'      => __( 'Pick a design.', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * Logo and colours.
	 */
	private static function brand(): array {
		return array(
			'logoMissing'        => __( 'Choose your logo from the media library, or pick another option above.', 'wpbun-ai-builder' ),
			'logoNotImage'       => __( 'That file is not a picture. Choose a PNG, JPG or WebP file.', 'wpbun-ai-builder' ),
			'logoNoUpload'       => __( 'Your WordPress account is not allowed to upload files, so a logo cannot be added here. Ask an administrator, or pick No logo yet.', 'wpbun-ai-builder' ),
			'logoChoose'         => __( 'Choose a file', 'wpbun-ai-builder' ),
			'logoReplace'        => __( 'Replace the file', 'wpbun-ai-builder' ),
			'mediaTitle'         => __( 'Choose your logo', 'wpbun-ai-builder' ),
			'mediaButton'        => __( 'Use this logo', 'wpbun-ai-builder' ),
			'markFailed'         => __( 'The logo could not be drawn in this browser. Upload a logo of your own, or pick No logo yet.', 'wpbun-ai-builder' ),
			'primaryMissing'     => __( "Pick your main colour, or keep the design's colours.", 'wpbun-ai-builder' ),
			'primaryBad'         => __( 'Write the main colour as a hex code, like #1a6fe0.', 'wpbun-ai-builder' ),
			'accentBad'          => __( 'Write the second colour as a hex code, like #fdd835, or leave it empty.', 'wpbun-ai-builder' ),
			'detectNoLogo'       => __( 'Add a logo above first. Then its colours can be read.', 'wpbun-ai-builder' ),
			'detectNone'         => __( 'This logo is black, white or see-through only, so there is no colour to read. Pick your colours by hand.', 'wpbun-ai-builder' ),
			'detectBlocked'      => __( 'The colours of this logo could not be read, because the picture is stored at another address. Pick your colours by hand.', 'wpbun-ai-builder' ),
			'detectFailed'       => __( 'The logo could not be opened to read its colours. Pick your colours by hand.', 'wpbun-ai-builder' ),
			'detectDone'         => __( 'We read these from your logo. Change them if they are off.', 'wpbun-ai-builder' ),
			'contrastLight'      => __( 'This main colour is light. Links and buttons in it will be hard to see on a white page. Pick a darker shade.', 'wpbun-ai-builder' ),
			'contrastSame'       => __( 'Your two colours are almost the same. Pick a second colour that stands out, or leave it empty.', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * The review.
	 */
	private static function review(): array {
		return array(
			'summaryName'        => __( 'Website name', 'wpbun-ai-builder' ),
			'summaryBusiness'    => __( 'Kind of business', 'wpbun-ai-builder' ),
			'summaryLanguage'    => __( 'Language', 'wpbun-ai-builder' ),
			'summaryContact'     => __( 'Contact details', 'wpbun-ai-builder' ),
			'summaryDesign'      => __( 'Design', 'wpbun-ai-builder' ),
			'summaryBrand'       => __( 'Logo and colours', 'wpbun-ai-builder' ),
			'summaryPages'       => __( 'Pages', 'wpbun-ai-builder' ),
			'summaryNone'        => __( 'None yet', 'wpbun-ai-builder' ),
			'summaryEmail'       => __( 'email', 'wpbun-ai-builder' ),
			'summaryPhone'       => __( 'phone', 'wpbun-ai-builder' ),
			'summaryAddress'     => __( 'address', 'wpbun-ai-builder' ),
			'summaryOneLink'     => __( '1 link', 'wpbun-ai-builder' ),
			/* translators: %d: number of links. */
			'summaryLinks'       => __( '%d links', 'wpbun-ai-builder' ),
			'summaryAnd'         => __( 'and', 'wpbun-ai-builder' ),
			'summaryLogoOwn'     => __( 'Your logo', 'wpbun-ai-builder' ),
			'summaryLogoMade'    => __( 'A logo made from your initials', 'wpbun-ai-builder' ),
			'summaryLogoNone'    => __( 'No logo yet', 'wpbun-ai-builder' ),
			'summaryColoursTwo'  => __( 'your two colours', 'wpbun-ai-builder' ),
			'summaryColoursOne'  => __( 'your colour', 'wpbun-ai-builder' ),
			'summaryColoursNone' => __( "the design's colours", 'wpbun-ai-builder' ),
			/* translators: %d: number of pages. */
			'summaryPublished'   => __( '%d pages, published when the build ends:', 'wpbun-ai-builder' ),
			/* translators: %s: page titles. */
			'summaryToWrite'     => __( 'Built as drafts for you to write: %s.', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * The build, and the buttons of the overview.
	 */
	private static function build(): array {
		return array(
			'confirmTitle'       => __( 'This site is already in use', 'wpbun-ai-builder' ),
			'confirmText'        => __( 'The build changes the site name, the header, the footer, the menu and the colours, and publishes the new pages. Each of these can be undone afterwards from this screen. Build as drafts keeps the new pages hidden from visitors until you publish them.', 'wpbun-ai-builder' ),
			'confirmYes'         => __( 'Build and publish', 'wpbun-ai-builder' ),
			'confirmDrafts'      => __( 'Build as drafts instead', 'wpbun-ai-builder' ),
			'confirmNo'          => __( 'Not now', 'wpbun-ai-builder' ),
			'replaceTitle'       => __( 'Build this page again?', 'wpbun-ai-builder' ),
			/* translators: %s: page title. */
			'replaceText'        => __( 'The changes you made by hand to the page %s will be lost. You can get them back afterwards with Undo on this screen, or from the page\'s revisions in the editor.', 'wpbun-ai-builder' ),
			'replaceYes'         => __( 'Yes, build it again', 'wpbun-ai-builder' ),
			'replaceNo'          => __( 'Keep my page', 'wpbun-ai-builder' ),
			'stepWaiting'        => __( 'Waiting', 'wpbun-ai-builder' ),
			'stepRunning'        => __( 'Working on it', 'wpbun-ai-builder' ),
			'stepSkipped'        => __( 'Skipped. Your page was left as it is.', 'wpbun-ai-builder' ),
			'stepRetry'          => __( 'Try this step again', 'wpbun-ai-builder' ),
			'stepSkip'           => __( 'Skip this page', 'wpbun-ai-builder' ),
			'stepReplace'        => __( 'Build over my edits', 'wpbun-ai-builder' ),
			/* translators: 1: step number, 2: number of steps. */
			'stepCount'          => __( 'Step %1$d of %2$d', 'wpbun-ai-builder' ),
			'building'           => __( 'Building your website', 'wpbun-ai-builder' ),
			'buildStopped'       => __( 'The build stopped at one step. Nothing after it was changed. See the step below.', 'wpbun-ai-builder' ),
			'buildDone'          => __( 'Your website is built', 'wpbun-ai-builder' ),
			'buildDoneLive'      => __( 'Your website is online. Visitors see the home page first. Change any page in the editor; Unpublish my website on the overview takes it offline again.', 'wpbun-ai-builder' ),
			'buildDoneText'      => __( 'The pages are drafts, so visitors do not see them yet. Look at them, change what you like in the editor, then press Publish my website.', 'wpbun-ai-builder' ),
			/* translators: %s: page titles. */
			'buildToWrite'       => __( 'Still for you to write: %s. They stay drafts until you publish them from the editor.', 'wpbun-ai-builder' ),
			/* translators: %d: number of pages. */
			'buildSkipped'       => __( 'Pages skipped: %d. They were left as they are.', 'wpbun-ai-builder' ),
			'linkPreview'        => __( 'Preview the home page', 'wpbun-ai-builder' ),
			'linkSite'           => __( 'View your website', 'wpbun-ai-builder' ),
			'publishButton'      => __( 'Publish my website', 'wpbun-ai-builder' ),
			'publishTitle'       => __( 'Publish your website?', 'wpbun-ai-builder' ),
			'publishText'        => __( 'Visitors can see these pages straight away. You can undo this under Recent changes.', 'wpbun-ai-builder' ),
			'publishYes'         => __( 'Yes, publish it', 'wpbun-ai-builder' ),
			'publishNo'          => __( 'Not now', 'wpbun-ai-builder' ),
			'unpublishTitle'     => __( 'Take your website offline?', 'wpbun-ai-builder' ),
			'unpublishText'      => __( 'Nothing is deleted. Visitors stop seeing these pages until you publish again. You can undo this under Recent changes.', 'wpbun-ai-builder' ),
			'unpublishYes'       => __( 'Yes, back to drafts', 'wpbun-ai-builder' ),
			'unpublishNo'        => __( 'Keep it online', 'wpbun-ai-builder' ),
			'linkPages'          => __( 'See all pages', 'wpbun-ai-builder' ),
			'linkOverview'       => __( 'Go to the overview', 'wpbun-ai-builder' ),
			'linkEdit'           => __( 'Edit', 'wpbun-ai-builder' ),
			'linkEditAi'         => __( 'Edit with AI', 'wpbun-ai-builder' ),
			'linkView'           => __( 'Preview', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * What a request that did not go through says, and the undo.
	 */
	private static function requests(): array {
		return array(
			'offline'            => __( 'Your site could not be reached. Check your connection, then try again.', 'wpbun-ai-builder' ),
			'badAnswer'          => __( 'Your site did not answer as expected. Try again. If it fails again, reload the page.', 'wpbun-ai-builder' ),
			'undoTitle'          => __( 'Undo this change?', 'wpbun-ai-builder' ),
			'undoText'           => __( 'The site goes back to how it was before this change. A page that was newly built moves to the Trash, where you can restore it.', 'wpbun-ai-builder' ),
			'undoYes'            => __( 'Yes, undo it', 'wpbun-ai-builder' ),
			'undoNo'             => __( 'Keep it', 'wpbun-ai-builder' ),
		);
	}
}
