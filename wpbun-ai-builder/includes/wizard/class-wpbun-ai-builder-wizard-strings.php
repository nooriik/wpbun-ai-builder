<?php
/**
 * The sentences of the setup wizard. Every sentence its script shows is written once here, by step, so it can be
 * translated.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The sentences of the setup wizard.
 */
final class WPBun_AI_Builder_Wizard_Strings {

	/**
	 * Every sentence, by the name the script asks for it. The groups keep the order they always had.
	 */
	public static function all(): array {
		$limits = WPBun_AI_Builder_Admin_Brief::data()['limits'];

		return array_merge(
			self::frame(),
			self::gallery(),
			self::business( $limits ),
			self::colours(),
			self::pages(),
			self::build(),
			self::design(),
			self::website(),
			self::website_clone(),
			self::done(),
			self::requests()
		);
	}

	/**
	 * The top bar: the step list and the theme.
	 */
	private static function frame(): array {
		return array(
			/* translators: 1: step number, 2: number of steps, 3: step name. */
			'stepOf'            => __( 'Step %1$d of %2$d: %3$s', 'wpbun-ai-builder' ),
			'stepDone'          => __( 'done', 'wpbun-ai-builder' ),
			'stepNow'           => __( 'current step', 'wpbun-ai-builder' ),
			'themeLight'        => __( 'Light theme', 'wpbun-ai-builder' ),
			'themeDark'         => __( 'Dark theme', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * The template gallery and the large preview.
	 */
	private static function gallery(): array {
		return array(
			'all'               => __( 'All', 'wpbun-ai-builder' ),
			'preview'           => __( 'Preview', 'wpbun-ai-builder' ),
			'selected'          => __( 'Selected', 'wpbun-ai-builder' ),
			/* translators: %s: who a template is for. */
			'madeFor'           => __( 'Best for: %s', 'wpbun-ai-builder' ),
			/* translators: %d: number of templates. */
			'templatesShown'    => __( '%d templates shown.', 'wpbun-ai-builder' ),
			'oneTemplateShown'  => __( '1 template shown.', 'wpbun-ai-builder' ),
			/* translators: %s: what was searched for. */
			'noMatch'           => __( 'No template matches “%s”', 'wpbun-ai-builder' ),
			'designMissing'     => __( 'Pick a template to go on.', 'wpbun-ai-builder' ),
			'noTemplates'       => __( 'No templates to show yet.', 'wpbun-ai-builder' ),
			'loadingTemplates'  => __( 'Loading templates from WPBun…', 'wpbun-ai-builder' ),
			'offline'           => __( 'WPBun cannot be reached right now, so only the templates already on this site are shown.', 'wpbun-ai-builder' ),
			'offlineNone'       => __( 'WPBun cannot be reached right now, so the templates cannot be shown.', 'wpbun-ai-builder' ),
			'tryAgain'          => __( 'Try again', 'wpbun-ai-builder' ),
			/* translators: 1: page number, 2: number of pages. */
			'pageOf'            => __( 'Page %1$d of %2$d', 'wpbun-ai-builder' ),
			'previousPage'      => __( 'Previous', 'wpbun-ai-builder' ),
			'nextPage'          => __( 'Next', 'wpbun-ai-builder' ),
			/* translators: %s: template name. */
			'downloading'       => __( 'Downloading %s…', 'wpbun-ai-builder' ),
			'noDesktop'         => __( 'No screenshot at this size yet.', 'wpbun-ai-builder' ),
			/* translators: %s: template name. */
			'shotAlt'           => __( 'The %s template, the whole home page', 'wpbun-ai-builder' ),
			'pagesTitle'        => __( 'Pages', 'wpbun-ai-builder' ),
			/* translators: %d: number of service pages. */
			'servicePages'      => __( '%d service pages', 'wpbun-ai-builder' ),
			'ownWords'          => __( 'A draft for you to write', 'wpbun-ai-builder' ),
			'useTemplate'       => __( 'Use this template', 'wpbun-ai-builder' ),
			'keepTemplate'      => __( 'Keep this template', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * The business step.
	 *
	 * @param array $limits The limits of the brief.
	 */
	private static function business( array $limits ): array {
		return array(
			'nameMissing'       => __( 'Give your website a name. You can change it later.', 'wpbun-ai-builder' ),
			/* translators: %d: number of characters. */
			'nameLong'          => sprintf( __( 'Keep the name under %d characters.', 'wpbun-ai-builder' ), $limits['name_max'] ),
			'businessMissing'   => __( 'Pick the kind of business.', 'wpbun-ai-builder' ),
			/* translators: %s: what the customer typed. */
			'businessUse'       => __( 'Use “%s”', 'wpbun-ai-builder' ),
			'descriptionMissing' => __( 'Describe your business first. A sentence is enough.', 'wpbun-ai-builder' ),
			/* translators: 1: characters typed, 2: the most. */
			'descriptionCount'  => __( '%1$d / %2$d', 'wpbun-ai-builder' ),
			/* translators: %s: a language name. */
			'languageRtl'       => __( '%s is written right to left. The templates are not adapted to that yet, so some parts will sit on the wrong side. Check every page after the build.', 'wpbun-ai-builder' ),
			/* translators: %s: a language name. */
			'languageFonts'     => __( 'The fonts of the templates may not have the letters of %s. Visitors then see a font of their own device.', 'wpbun-ai-builder' ),
			'emailLong'         => __( 'Keep the email address under 120 characters.', 'wpbun-ai-builder' ),
			'emailBad'          => __( 'That does not look like an email address. Check it, or leave it empty.', 'wpbun-ai-builder' ),
			'phoneLong'         => __( 'Keep the phone number under 30 characters.', 'wpbun-ai-builder' ),
			'phoneBad'          => __( 'That does not look like a phone number. Use digits, spaces and + ( ) - only, or leave it empty.', 'wpbun-ai-builder' ),
			'streetMissing'     => __( 'Add the street, or clear the address.', 'wpbun-ai-builder' ),
			'cityMissing'       => __( 'Add the town or city, or clear the address.', 'wpbun-ai-builder' ),
			'hoursLong'         => __( 'Keep the opening hours under 120 characters.', 'wpbun-ai-builder' ),
			'areaLong'          => __( 'Keep the area served under 160 characters.', 'wpbun-ai-builder' ),
			'logoMissing'       => __( 'Choose your logo from the media library, or pick another option.', 'wpbun-ai-builder' ),
			'logoNotImage'      => __( 'That file is not a picture. Choose a PNG, JPG or WebP file.', 'wpbun-ai-builder' ),
			'logoNoUpload'      => __( 'Your WordPress account is not allowed to upload files, so a logo cannot be added here. Ask an administrator, or pick No logo yet.', 'wpbun-ai-builder' ),
			'logoChoose'        => __( 'Choose a file', 'wpbun-ai-builder' ),
			'logoReplace'       => __( 'Replace the file', 'wpbun-ai-builder' ),
			'mediaTitle'        => __( 'Choose your logo', 'wpbun-ai-builder' ),
			'mediaButton'       => __( 'Use this logo', 'wpbun-ai-builder' ),
			'logoDesigning'     => __( 'WPBun is designing your logo…', 'wpbun-ai-builder' ),
			'logoAiFailed'      => __( 'WPBun could not design a logo this time, so your initials logo is used.', 'wpbun-ai-builder' ),
			'markFailed'        => __( 'The logo could not be drawn in this browser. Upload a logo of your own, or pick No logo yet.', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * The colours step.
	 */
	private static function colours(): array {
		return array(
			'primaryMissing'    => __( "Pick your main colour, or keep the template's colours.", 'wpbun-ai-builder' ),
			// Start from scratch has no template: its colours are the suggested ones of the clean design.
			'primaryMissingScratch' => __( 'Pick your main colour, or keep the suggested colours.', 'wpbun-ai-builder' ),
			'primaryBad'        => __( 'Write the main colour as a hex code, like #1a6fe0.', 'wpbun-ai-builder' ),
			'accentBad'         => __( 'Write the second colour as a hex code, like #fdd835, or leave it empty.', 'wpbun-ai-builder' ),
			'detectNoLogo'      => __( 'Upload a logo on the Business step first. Then its colours can be read.', 'wpbun-ai-builder' ),
			'detectNone'        => __( 'This logo is black, white or see-through only, so there is no colour to read. Pick your colours by hand.', 'wpbun-ai-builder' ),
			'detectBlocked'     => __( 'The colours of this logo could not be read, because the picture is stored at another address. Pick your colours by hand.', 'wpbun-ai-builder' ),
			'detectFailed'      => __( 'The logo could not be opened to read its colours. Pick your colours by hand.', 'wpbun-ai-builder' ),
			'detectDone'        => __( 'We read these from your logo. Change them if they are off.', 'wpbun-ai-builder' ),
			'contrastLight'     => __( 'This main colour is light. Links and buttons in it will be hard to see on a white page. Pick a darker shade.', 'wpbun-ai-builder' ),
			'contrastSame'      => __( 'Your two colours are almost the same. Pick a second colour that stands out, or leave it empty.', 'wpbun-ai-builder' ),
			'fontsOne'          => __( 'This template has one set of fonts, so there is nothing to pick there.', 'wpbun-ai-builder' ),
			'previewLoading'    => __( 'Drawing the preview…', 'wpbun-ai-builder' ),
			'previewFailed'     => __( 'The preview could not be drawn. Your colours are still kept; go on and build.', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * The pages step.
	 */
	private static function pages(): array {
		return array(
			'pagesMain'         => __( 'Main pages', 'wpbun-ai-builder' ),
			'pagesServices'     => __( 'Service pages', 'wpbun-ai-builder' ),
			'pagesServicesText' => __( 'One page for each service of the template. Rename them and change their words in the editor after the build.', 'wpbun-ai-builder' ),
			'pagesOwn'          => __( 'Pages you write yourself', 'wpbun-ai-builder' ),
			'pagesOwnText'      => __( 'Built as drafts with headings and prompts. They stay hidden from visitors until you write and publish them.', 'wpbun-ai-builder' ),
			'pageAlways'        => __( 'Always built', 'wpbun-ai-builder' ),
			/* translators: %s: page title. */
			'pageSwitch'        => __( 'Build the page %s', 'wpbun-ai-builder' ),
			/* translators: %d: number of sections. */
			'sectionsCount'     => __( '%d sections', 'wpbun-ai-builder' ),
			/* translators: 1: page titles that are off, 2: pages that link to them. */
			'pagesLinked'       => __( 'Left out: %1$s. %2$s link to it, so those links lead nowhere until you add the page or change the link in the editor.', 'wpbun-ai-builder' ),
			/* translators: %d: number of pages. */
			'pagesKept'         => __( '%d pages will be built.', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * The build.
	 */
	private static function build(): array {
		return array(
			'confirmTitle'      => __( 'This site is already in use', 'wpbun-ai-builder' ),
			'confirmText'       => __( 'The build changes the site name, the header, the footer, the menu and the colours, and publishes the new pages. Each change can be undone afterwards from the WPBun AI Builder overview. Build as drafts keeps the new pages hidden from visitors until you publish them.', 'wpbun-ai-builder' ),
			'confirmYes'        => __( 'Build and publish', 'wpbun-ai-builder' ),
			'confirmDrafts'     => __( 'Build as drafts instead', 'wpbun-ai-builder' ),
			'confirmNo'         => __( 'Not now', 'wpbun-ai-builder' ),
			'replaceTitle'      => __( 'Build this page again?', 'wpbun-ai-builder' ),
			/* translators: %s: page title. */
			'replaceText'       => __( 'The changes you made by hand to the page %s will be lost. You can get them back afterwards with Undo on the overview, or from the page’s revisions in the editor.', 'wpbun-ai-builder' ),
			'replaceYes'        => __( 'Yes, build it again', 'wpbun-ai-builder' ),
			'replaceNo'         => __( 'Keep my page', 'wpbun-ai-builder' ),
			'invalid'           => __( 'Some answers need another look. Each one is marked on its step.', 'wpbun-ai-builder' ),
			'building'          => __( 'Building your website', 'wpbun-ai-builder' ),
			/* translators: %s: what the build does now, in lower case. */
			'buildingNow'       => __( 'Now: %s', 'wpbun-ai-builder' ),
			'buildStopped'      => __( 'The build stopped at one step', 'wpbun-ai-builder' ),
			'buildStoppedText'  => __( 'Nothing after it was changed. Try the step again, or skip it.', 'wpbun-ai-builder' ),
			/* translators: %s: the step that failed, in lower case. */
			'stepFailed'        => __( 'This step failed: %s', 'wpbun-ai-builder' ),
			/* translators: 1: steps done, 2: all steps. */
			'stepsDone'         => __( '%1$d of %2$d steps done', 'wpbun-ai-builder' ),
			'stateDone'         => __( 'done', 'wpbun-ai-builder' ),
			'stateRunning'      => __( 'in progress', 'wpbun-ai-builder' ),
			'stateFailed'       => __( 'failed', 'wpbun-ai-builder' ),
			'stateWaiting'      => __( 'waiting', 'wpbun-ai-builder' ),
			'stateSkipped'      => __( 'skipped', 'wpbun-ai-builder' ),
			'skippedText'       => __( 'Skipped. Your page was left as it is.', 'wpbun-ai-builder' ),
			'stepRetry'         => __( 'Try again', 'wpbun-ai-builder' ),
			'copySample'        => __( 'Build with the sample text', 'wpbun-ai-builder' ),
			/* translators: %s: the owner's services, separated by commas. */
			'pagesOwnServices'  => __( 'One page for each of your services: %s. Change the list in the Services field on the Business step.', 'wpbun-ai-builder' ),
			'pagesNoServices'   => __( 'You named no services, so no service pages are built. Add them in the Services field on the Business step.', 'wpbun-ai-builder' ),
			'searchLanguages'   => __( 'Search languages', 'wpbun-ai-builder' ),
			'searchCountries'   => __( 'Search countries', 'wpbun-ai-builder' ),
			'searchKinds'       => __( 'Search, or type your own', 'wpbun-ai-builder' ),
			'nothingFound'      => __( 'Nothing found.', 'wpbun-ai-builder' ),
			'copyNoteScratch'   => __( 'Without WPBun’s AI, your pages use plain wording made from your description. Change any of it afterwards.', 'wpbun-ai-builder' ),
			'copyNoteScratchAi' => __( 'WPBun’s AI picks the sections of each page for your business and writes their words.', 'wpbun-ai-builder' ),
			'pageByAi'          => __( 'WPBun’s AI picks the sections for your business', 'wpbun-ai-builder' ),
			'pagePlain'         => __( 'Plain sections made from your description', 'wpbun-ai-builder' ),
			'pagesMaybe'        => __( 'Pages WPBun’s AI may add', 'wpbun-ai-builder' ),
			'pagesMaybeText'    => __( 'When your description gives enough for it, your site also gets a page your kind of business usually has: plans or prices, features, questions, a menu or a team page. Delete any page you do not want in WordPress afterwards.', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * Round 9, Start from a design.
	 */
	private static function design(): array {
		return array(
			'designTitle'       => __( 'Add your screenshot', 'wpbun-ai-builder' ),
			'designStep'        => __( 'Design', 'wpbun-ai-builder' ),
			'referenceMissing'  => __( 'Upload a screenshot to go on. To pick colours yourself, go back to the start and choose Start from scratch.', 'wpbun-ai-builder' ),
			'referenceSending'  => __( 'Uploading your screenshot…', 'wpbun-ai-builder' ),
			/* translators: 1: width in pixels, 2: height in pixels. */
			'referenceReady'    => __( 'Screenshot ready (%1$s × %2$s pixels).', 'wpbun-ai-builder' ),
			'referenceCut'      => __( 'The page is very long, so WPBun reads the top part of it.', 'wpbun-ai-builder' ),
			'referenceRead'     => __( 'WPBun has read your screenshot. Upload another one to change the design.', 'wpbun-ai-builder' ),
			'referenceBig'      => __( 'That picture is over 12 MB. Save a smaller copy, then upload it again.', 'wpbun-ai-builder' ),
			'referenceFailed'   => __( 'The screenshot could not be uploaded. Check your connection, then try again.', 'wpbun-ai-builder' ),
			'copyNoteDesign'    => __( 'WPBun’s AI reads your screenshot, lays out the home page in its order and writes every page for your business in the same look.', 'wpbun-ai-builder' ),
			'scratchFailed'     => __( 'The clean design could not be downloaded. Check the connection to WPBun, then try again.', 'wpbun-ai-builder' ),
			'copyNoteAi'        => __( 'WPBun’s AI writes the words of every page from your description, in one step at the start of the build. Your name, contact details, hours and areas go in exactly as you typed them.', 'wpbun-ai-builder' ),
			'copyNoteSample'    => __( 'Your pages get the template’s text in plain wording with your name, contact details, hours and areas. Nothing in it claims years, numbers or awards you did not give. Change any text afterwards.', 'wpbun-ai-builder' ),
			/* translators: %s: the kind of business the template's sample text is about, e.g. "electrician". */
			'sampleTradeNote'   => __( 'This template’s sample text is about an %s. Your pages get plain wording instead, and the photos stay the template’s.', 'wpbun-ai-builder' ),
			'stepSkip'          => __( 'Skip this page', 'wpbun-ai-builder' ),
			'stepReplace'       => __( 'Build over my edits', 'wpbun-ai-builder' ),
			'leaveWarning'      => __( 'The build is still running.', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * Round 11, Start from a website: the close copy.
	 */
	private static function website_clone(): array {
		return array(
			'cloneCapturing'   => __( 'Reading your home page in this browser', 'wpbun-ai-builder' ),
			'cloneDoneTitle'   => __( 'The other pages you chose', 'wpbun-ai-builder' ),
			'cloneList'        => WPBun_AI_Builder_Clone_Strings::all(),
			/* translators: %s: number of pages. */
			'cloneLeftTowns'    => __( '%s more town pages were found and are not on this list.', 'wpbun-ai-builder' ),
			/* translators: %s: number of posts. */
			'cloneLeftPosts'    => __( '%s blog posts were found. Posts are not copied.', 'wpbun-ai-builder' ),
			/* translators: %s: number of pages. */
			'cloneLeftOther'    => __( '%s other pages were found and are not on this list.', 'wpbun-ai-builder' ),
			'cloneLeftTownsOne' => __( '1 more town page was found and is not on this list.', 'wpbun-ai-builder' ),
			'cloneLeftPostsOne' => __( '1 blog post was found. Posts are not copied.', 'wpbun-ai-builder' ),
			'cloneLeftOtherOne' => __( '1 other page was found and is not on this list.', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * Round 10, Start from a website.
	 */
	private static function website(): array {
		return array(
			'websiteMissing'    => __( 'Paste the address of your website first, for example https://example.com.', 'wpbun-ai-builder' ),
			'websiteReading'    => __( 'Reading your website. This takes up to a minute.', 'wpbun-ai-builder' ),
			'websiteDone'       => __( 'Your website was read. The fields below are filled with what was found.', 'wpbun-ai-builder' ),
			'websiteFailed'     => __( 'Your website could not be read. Check the address, then try again.', 'wpbun-ai-builder' ),
			'websiteCheck'      => __( 'Check the fields below and correct anything that is wrong before you go on.', 'wpbun-ai-builder' ),
			'websiteName'       => __( 'Name:', 'wpbun-ai-builder' ),
			'websiteKind'       => __( 'Kind of business:', 'wpbun-ai-builder' ),
			'websiteContact'    => __( 'Contact:', 'wpbun-ai-builder' ),
			'websiteServices'   => __( 'Services:', 'wpbun-ai-builder' ),
			'websitePages'      => __( 'Pages found:', 'wpbun-ai-builder' ),
			'websiteAreas'      => __( 'Areas:', 'wpbun-ai-builder' ),
			/* translators: 1: number of regions, 2: number of towns. */
			'websiteAreasText'  => __( '%1$s regions get a page each, and %2$s towns get a page each.', 'wpbun-ai-builder' ),
			/* translators: %s: number of towns. */
			'websiteAreasLeft'  => __( '%s more towns are listed on their region’s page. Add a page for them later in Edit with AI.', 'wpbun-ai-builder' ),
			'pagesAreas'        => __( 'Area pages and Sitemap', 'wpbun-ai-builder' ),
			'pagesAlso'         => __( 'Also built', 'wpbun-ai-builder' ),
			'pagesRegionOne'    => __( '1 region page', 'wpbun-ai-builder' ),
			/* translators: %s: number of regions. */
			'pagesRegions'      => __( '%s region pages', 'wpbun-ai-builder' ),
			'pagesRegionsText'  => __( 'One page for each region, under Service areas. Each lists its towns.', 'wpbun-ai-builder' ),
			'pagesTownOne'      => __( '1 town page', 'wpbun-ai-builder' ),
			/* translators: %s: number of towns. */
			'pagesTowns'        => __( '%s town pages', 'wpbun-ai-builder' ),
			'pagesTownsText'    => __( 'One page for each town, under its region.', 'wpbun-ai-builder' ),
			/* translators: %s: number of towns. */
			'pagesTownsLeft'    => __( 'One page for each of these towns, under its region. %s more towns are listed on their region’s page without a page of their own.', 'wpbun-ai-builder' ),
			'pagesSitemap'      => __( 'Sitemap', 'wpbun-ai-builder' ),
			'pagesSitemapText'  => __( 'A page that lists every page of your site. The footer links to it.', 'wpbun-ai-builder' ),
			'websiteColours'    => __( 'Colours:', 'wpbun-ai-builder' ),
			'websiteSwatchPage' => __( 'Background', 'wpbun-ai-builder' ),
			'websiteSwatchText' => __( 'Text', 'wpbun-ai-builder' ),
			'websiteSwatchMain' => __( 'Main colour', 'wpbun-ai-builder' ),
			'websiteSwatchSecond' => __( 'Second colour', 'wpbun-ai-builder' ),
			'websiteCorners'    => __( 'Corners and buttons:', 'wpbun-ai-builder' ),
			/* translators: %s: a corner radius in pixels. */
			'websiteRadius'     => __( 'corners rounded by %s px', 'wpbun-ai-builder' ),
			'websiteSquare'     => __( 'square corners', 'wpbun-ai-builder' ),
			'websitePill'       => __( 'pill-shaped buttons', 'wpbun-ai-builder' ),
			'websiteRounded'    => __( 'rounded buttons', 'wpbun-ai-builder' ),
			'websiteSquareBtn'  => __( 'square buttons', 'wpbun-ai-builder' ),
			'websiteFonts'      => __( 'Fonts:', 'wpbun-ai-builder' ),
			/* translators: %s: font names. */
			'websiteFontsText'  => __( '%s. Your new website gets the closest fonts WPBun has.', 'wpbun-ai-builder' ),
			'websiteFontsNone'  => __( 'No font name was found. Your new website gets a font of the same kind.', 'wpbun-ai-builder' ),
			'websiteDark'       => __( 'dark background', 'wpbun-ai-builder' ),
			'websiteLookOn'     => __( 'Your new website follows this layout and look.', 'wpbun-ai-builder' ),
			'websiteLookOff'    => __( 'Your new website gets the plain look. Pick your colours and fonts on the next step.', 'wpbun-ai-builder' ),
			'websiteNoShot'     => __( 'WPBun read the look from your website’s code. No picture of the page was taken.', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * The done step.
	 */
	private static function done(): array {
		return array(
			'doneLive'          => __( 'Your pages are published and your home page is the first page visitors see.', 'wpbun-ai-builder' ),
			'doneDrafts'        => __( 'Your pages are drafts, so visitors do not see them yet. Publish them from the WPBun AI Builder overview.', 'wpbun-ai-builder' ),
			/* translators: %s: page titles. */
			'doneToWrite'       => __( 'Still for you to write: %s. They stay drafts until you publish them from the editor.', 'wpbun-ai-builder' ),
			/* translators: %s: page title. */
			'doneToWriteOne'    => __( 'Still for you to write: %s. It stays a draft until you publish it from the editor.', 'wpbun-ai-builder' ),
			'donePrivacy'       => __( 'Your privacy policy is published. It was written from your business details and from what this website collects. Read it once and change anything that is not right.', 'wpbun-ai-builder' ),
			/* translators: %d: number of pages. */
			'doneSkipped'       => __( 'Pages skipped: %d. They were left as they are.', 'wpbun-ai-builder' ),
			'nextSeo'           => __( 'Check how your pages show in search results', 'wpbun-ai-builder' ),
			'nextSeoText'       => __( 'In Edit with AI, under SEO.', 'wpbun-ai-builder' ),
			'nextBlog'          => __( 'Write your first blog post', 'wpbun-ai-builder' ),
			'nextBlogText'      => __( 'In the WordPress editor.', 'wpbun-ai-builder' ),
			'nextPages'         => __( 'See all your pages', 'wpbun-ai-builder' ),
			'nextPagesText'     => __( 'Edit any page in the block editor.', 'wpbun-ai-builder' ),
			'nextOverview'      => __( 'Open the WPBun AI Builder overview', 'wpbun-ai-builder' ),
			'nextOverviewText'  => __( 'Change the logo and colours, build a page again, or undo a change.', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * What a request that did not go through says.
	 */
	private static function requests(): array {
		return array(
			'offline'           => __( 'Your site could not be reached. Check your connection, then try again.', 'wpbun-ai-builder' ),
			'badAnswer'         => __( 'Your site did not answer as expected. Try again. If it fails again, reload the page.', 'wpbun-ai-builder' ),
			'saveFailed'        => __( 'Your answers could not be saved on the site just now. They are still on this page.', 'wpbun-ai-builder' ),
		);
	}
}
