<?php
/**
 * The privacy policy a build publishes (round 7, docs/wordpress-builder/round-7.md), written from facts only.
 *
 * Who runs the site and how to reach them come from the brief (name, email, phone, address). What the site
 * collects comes from the site itself, at build time: comments only when they are open, a contact form only when
 * a known form plugin is active, visitor counting only when a known analytics plugin is active, and cookies only
 * for what WordPress itself sets (signing in; a commenter's details when comments are open). Nothing is made up:
 * a fact the brief does not give is left out, not guessed. The words are plain and short.
 *
 * It fills the design's `long-text` pattern (one page title, an opening line, headings with paragraphs and
 * points), with the section key `privacy.policy`, which makes the handler set it as the site's privacy policy page
 * (`wp_page_for_privacy_policy`). The terms page stays a draft for the owner to write.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The privacy policy, from facts.
 */
final class WPBun_AI_Builder_Privacy_Policy {

	/**
	 * The section key the handler knows the page by.
	 */
	const KEY = 'privacy.policy';

	/**
	 * The classes of a folder above that the policy asks (WPBun_AI_Builder_Build_Above). None is named here any
	 * more: the plugin's own contact form, asked whether the site has one, hands itself over when the plugin is
	 * loaded (WPBun_AI_Builder_Contact_Form::hand()).
	 */
	const ABOVE = array();

	/**
	 * Form plugins: plugin file => name.
	 */
	const FORMS = array(
		'contact-form-7/wp-contact-form-7.php'   => 'Contact Form 7',
		'wpforms-lite/wpforms.php'               => 'WPForms',
		'wpforms/wpforms.php'                    => 'WPForms',
		'gravityforms/gravityforms.php'          => 'Gravity Forms',
		'fluentform/fluentform.php'              => 'Fluent Forms',
		'ninja-forms/ninja-forms.php'            => 'Ninja Forms',
		'formidable/formidable.php'              => 'Formidable Forms',
		'forminator/forminator.php'              => 'Forminator',
	);

	/**
	 * Visitor counting plugins: plugin file => name.
	 */
	const ANALYTICS = array(
		'google-site-kit/google-site-kit.php'                             => 'Google Analytics (Site Kit)',
		'google-analytics-for-wordpress/googleanalytics.php'              => 'Google Analytics (MonsterInsights)',
		'google-analytics-dashboard-for-wp/gadwp.php'                     => 'Google Analytics (ExactMetrics)',
		'jetpack/jetpack.php'                                             => 'Jetpack Stats',
		'matomo/matomo.php'                                               => 'Matomo',
		'wp-statistics/wp-statistics.php'                                 => 'WP Statistics',
		'koko-analytics/koko-analytics.php'                               => 'Koko Analytics',
		'independent-analytics/iawp.php'                                  => 'Independent Analytics',
		'burst-statistics/burst.php'                                      => 'Burst Statistics',
	);

	/**
	 * The page's one section: the long-text pattern, filled.
	 *
	 * @param array $brief The checked brief.
	 * @return array[] One section: pattern, key, content.
	 */
	public static function sections( array $brief ): array {
		return array(
			array(
				'pattern' => 'long-text',
				'key'     => self::KEY,
				'content' => self::content( $brief, self::facts() ),
			),
		);
	}

	/**
	 * What this site collects, read from the site.
	 *
	 * @return array comments (bool), forms (names), analytics (names).
	 */
	public static function facts(): array {
		$form   = WPBun_AI_Builder_Build_Above::contact_form();
		$addons = WPBun_AI_Builder_Build_Above::addons();
		$active = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}

		return array(
			'comments'  => 'open' === get_option( 'default_comment_status' ),
			'forms'     => array_values( array_unique( array_intersect_key( self::FORMS, array_flip( $active ) ) ) ),
			'analytics' => array_values( array_unique( array_intersect_key( self::ANALYTICS, array_flip( $active ) ) ) ),
			// Round 8: the plugin's own contact form, on a page or in the design's contact page.
			'own_form'  => class_exists( $form ) && $form::on_site(),
			// Add-ons that are on: each says what it collects, in its own sentences (docs/wordpress-builder/addons.md).
			'addons'    => '' !== $addons && class_exists( $addons ) ? call_user_func( array( $addons, 'privacy_lines' ) ) : array(),
		);
	}

	/**
	 * The content of the long-text pattern.
	 *
	 * @param array $brief The checked brief.
	 * @param array $facts What facts() found.
	 */
	public static function content( array $brief, array $facts ): array {
		$contact = is_array( $brief['contact'] ?? null ) ? $brief['contact'] : array();
		$name    = trim( (string) ( $brief['name'] ?? '' ) );
		$name    = '' !== $name ? $name : (string) get_bloginfo( 'name' );
		$email   = sanitize_email( (string) ( $contact['email'] ?? '' ) );
		$phone   = trim( (string) ( $contact['phone'] ?? '' ) );
		$address = '' !== trim( (string) ( $contact['street'] ?? '' ) )
			? implode( ', ', array_filter( array_map( 'trim', array( (string) ( $contact['street'] ?? '' ), (string) ( $contact['city'] ?? '' ), (string) ( $contact['postcode'] ?? '' ), (string) ( $contact['country'] ?? '' ) ) ), 'strlen' ) )
			: '';
		$site    = (string) preg_replace( '#^https?://#', '', untrailingslashit( home_url() ) );
		$comments = ! empty( $facts['comments'] );
		$forms    = array_values( (array) ( $facts['forms'] ?? array() ) );
		$counts   = array_values( (array) ( $facts['analytics'] ?? array() ) );

		$sections = array(
			self::who( $name, $site, $email, $phone, $address ),
			self::collect( $facts, $forms, $comments ),
			self::why(),
			self::cookies( $comments ),
		);
		if ( array() !== $counts ) {
			$sections[] = self::counting( $counts );
		}
		$sections[] = self::rights( $email );
		$sections[] = self::changes();

		return array(
			'title'    => __( 'Privacy Policy', 'wpbun-ai-builder' ),
			/* translators: %s: business name. */
			'intro'    => sprintf( __( 'What %s learns about you when you use this website, and what we do with it.', 'wpbun-ai-builder' ), $name ),
			'level'    => 1,
			'sections' => $sections,
		);
	}

	/**
	 * Who we are, and how to reach us.
	 *
	 * @param string $name    The business name.
	 * @param string $site    The website's address, without https://.
	 * @param string $email   The email address, or ''.
	 * @param string $phone   The phone number, or ''.
	 * @param string $address The postal address, or ''.
	 * @return array `title`, `paragraphs`, `points`.
	 */
	private static function who( string $name, string $site, string $email, string $phone, string $address ): array {
		$reach = array();
		if ( '' !== $email ) {
			/* translators: %s: email address. */
			$reach[] = sprintf( __( 'Email: %s', 'wpbun-ai-builder' ), $email );
		}
		if ( '' !== $phone ) {
			/* translators: %s: phone number. */
			$reach[] = sprintf( __( 'Phone: %s', 'wpbun-ai-builder' ), $phone );
		}
		if ( '' !== $address ) {
			/* translators: %s: postal address. */
			$reach[] = sprintf( __( 'Post: %s', 'wpbun-ai-builder' ), $address );
		}

		return array(
			'title'      => __( 'Who we are', 'wpbun-ai-builder' ),
			'paragraphs' => array(
				/* translators: 1: business name, 2: website address. */
				sprintf( __( '%1$s runs this website, %2$s. When this page says “we”, it means %1$s.', 'wpbun-ai-builder' ), $name, $site ),
				array() !== $reach ? __( 'For any question about your personal details, contact us here:', 'wpbun-ai-builder' ) : __( 'For any question about your personal details, use the contact details on this website.', 'wpbun-ai-builder' ),
			),
			'points'     => $reach,
		);
	}

	/**
	 * What we collect: only what the site really does.
	 *
	 * @param array    $facts    What facts() found.
	 * @param string[] $forms    The form plugins that are active.
	 * @param bool     $comments Whether comments are open.
	 * @return array `title`, `paragraphs`, `points`.
	 */
	private static function collect( array $facts, array $forms, bool $comments ): array {
		$collect = array(
			__( 'If you call us or write to us, we get your phone number or email address and what you tell us.', 'wpbun-ai-builder' ),
		);
		if ( array() !== $forms ) {
			$collect[] = __( 'If you send the form on this website, we get what you type into it, such as your name, your email address or phone number, and your message.', 'wpbun-ai-builder' );
		}
		if ( ! empty( $facts['own_form'] ) ) {
			$collect[] = __( 'If you send the contact form on this website, we get your name, the email address or phone number you give, and your message. Each message is emailed to us and also kept on this website, so we can answer it. The form does not keep the address of your device.', 'wpbun-ai-builder' );
		}
		foreach ( (array) ( $facts['addons'] ?? array() ) as $line ) {
			if ( is_string( $line ) && '' !== trim( $line ) ) {
				$collect[] = trim( $line );
			}
		}
		if ( $comments ) {
			$collect[] = __( 'If you leave a comment, we keep your name, your email address, the website you give, your comment, and the address of your device (IP address) and your browser, to help catch spam.', 'wpbun-ai-builder' );
		}
		$collect[] = __( 'The server this website runs on may keep a short record of each visit, with the address of your device and your browser, to keep the site working and safe.', 'wpbun-ai-builder' );

		return array(
			'title'      => __( 'What we collect', 'wpbun-ai-builder' ),
			'paragraphs' => array( __( 'You can read this website without telling us who you are. We get personal details only in these cases:', 'wpbun-ai-builder' ) ),
			'points'     => $collect,
		);
	}

	/**
	 * Why we use it.
	 *
	 * @return array `title`, `paragraphs`.
	 */
	private static function why(): array {
		return array(
			'title'      => __( 'Why we use it', 'wpbun-ai-builder' ),
			'paragraphs' => array(
				__( 'We use your details to answer you and to do the work you ask us for. We keep them only as long as we need them for that and for our records.', 'wpbun-ai-builder' ),
			),
		);
	}

	/**
	 * Cookies: only what WordPress itself sets.
	 *
	 * @param bool $comments Whether comments are open.
	 * @return array `title`, `paragraphs`.
	 */
	private static function cookies( bool $comments ): array {
		$cookies = array(
			$comments
				? __( 'When you leave a comment, you can choose to have your name, email address and website saved in cookies, so you do not have to type them again. They last for one year.', 'wpbun-ai-builder' )
				: __( 'This website does not set cookies for visitors who read it.', 'wpbun-ai-builder' ),
			__( 'If you sign in to manage this website, WordPress sets cookies that keep you signed in.', 'wpbun-ai-builder' ),
		);

		return array(
			'title'      => __( 'Cookies', 'wpbun-ai-builder' ),
			'paragraphs' => $cookies,
		);
	}

	/**
	 * Visitor counting, written only when a tool for it is active.
	 *
	 * @param string[] $counts The names of the tools.
	 * @return array `title`, `paragraphs`.
	 */
	private static function counting( array $counts ): array {
		return array(
			'title'      => __( 'Counting visits', 'wpbun-ai-builder' ),
			'paragraphs' => array(
				/* translators: %s: names of the tools, separated by commas. */
				sprintf( __( 'We count visits to see which pages people read. For that this website uses %s. The tool may set cookies and records which pages you visit and how you found the site.', 'wpbun-ai-builder' ), implode( ', ', $counts ) ),
			),
		);
	}

	/**
	 * Your rights.
	 *
	 * @param string $email The email address, or ''.
	 * @return array `title`, `paragraphs`.
	 */
	private static function rights( string $email ): array {
		return array(
			'title'      => __( 'Your rights', 'wpbun-ai-builder' ),
			'paragraphs' => array(
				'' !== $email
					/* translators: %s: email address. */
					? sprintf( __( 'You can ask us which details we keep about you, and ask us to correct or delete them. Write to %s and we will answer you.', 'wpbun-ai-builder' ), $email )
					: __( 'You can ask us which details we keep about you, and ask us to correct or delete them. Contact us and we will answer you.', 'wpbun-ai-builder' ),
			),
		);
	}

	/**
	 * When it was written.
	 *
	 * @return array `title`, `paragraphs`.
	 */
	private static function changes(): array {
		return array(
			'title'      => __( 'Changes to this page', 'wpbun-ai-builder' ),
			'paragraphs' => array(
				/* translators: %s: date. */
				sprintf( __( 'If what we collect changes, we change this page. Last updated: %s.', 'wpbun-ai-builder' ), wp_date( (string) get_option( 'date_format', 'F j, Y' ) ) ),
			),
		);
	}
}
