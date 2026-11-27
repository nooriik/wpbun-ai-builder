<?php
/**
 * Where the plugins' files are, for tests and tools. Nothing outside this file knows a folder of a plugin, so a
 * class file can move under includes/ (and an asset under assets/) without a test changing.
 *
 * Two plugins sit side by side: wpbun-ai-builder/ (the free plugin) and wpbun-ai-builder-pro/ (WPBun AI Builder
 * Pro, which needs the free one). Their class names share one prefix, so a test asks for a class by name and gets it
 * from whichever plugin holds it.
 *
 *   wpbun_plugin_class_file( 'brand-palette' )   the file of WPBun_AI_Builder_Brand_Palette
 *   wpbun_plugin_require( array( 'colour', 'blocks' ) )
 *   wpbun_plugin_shared()                        the shared services every list of classes needs first
 *   wpbun_plugin_source( 'handler' )             that file's source, for the checks that read code as text
 *   wpbun_plugin_asset( 'wizard.js' )            a script, stylesheet or data file a screen loads (the built bundle)
 *   wpbun_plugin_asset_parts( 'wizard.js' )      the source parts of that bundle, in order
 *   wpbun_test_with_pro()                        whether this process loads Pro's classes too
 *
 * The free plugin's tests run with the free plugin alone: with WPBUN_TEST_PLUGINS=free in the environment (what
 * tests/run.php sets for its first phase) only the free plugin's classmap is known here, so a test that asks for a
 * class of Pro fails with "no class file named". Without it (or WPBUN_TEST_PLUGINS=pro) both maps are known.
 *
 * A class is named the way its file is: `brand-palette` for class-wpbun-ai-builder-brand-palette.php.
 * The places come from the plugins' generated classmaps (includes/classmap.php of each,
 * tools/build-classmap.php). They are read as text, not included: the file ends the process when ABSPATH is
 * not defined, and a tool may ask before it has defined anything.
 *
 * Plain PHP 7.4, no WordPress, no Composer. Used by tests/, tools/ and the Pest support files.
 */

require_once __DIR__ . '/phases.php';

if ( ! function_exists( 'wpbun_plugin_dir' ) ) {

	/** The free plugin's folder. */
	function wpbun_plugin_dir(): string {
		return dirname( __DIR__, 2 ) . '/wpbun-ai-builder';
	}

	/** WPBun AI Builder Pro's folder. */
	function wpbun_pro_dir(): string {
		return dirname( __DIR__, 2 ) . '/wpbun-ai-builder-pro';
	}

	/** Whether this process knows Pro's classes: not when WPBUN_TEST_PLUGINS is `free`. */
	function wpbun_test_with_pro(): bool {
		return 'free' !== getenv( 'WPBUN_TEST_PLUGINS' ) && is_dir( wpbun_pro_dir() );
	}

	/**
	 * The classes of one plugin's classmap: class name => absolute file.
	 *
	 * @param string $dir The plugin's folder.
	 * @return array<string, string>
	 */
	function wpbun_plugin_classmap_in( string $dir ): array {
		$file = $dir . '/includes/classmap.php';
		if ( ! is_file( $file ) ) {
			throw new RuntimeException( basename( $dir ) . ' has no includes/classmap.php. Run: php tools/build-classmap.php' );
		}
		preg_match_all( "/^\t'(WPBun_AI_Builder_[A-Za-z0-9_]+)' => '([a-z0-9\/-]+\.php)',$/m", (string) file_get_contents( $file ), $found, PREG_SET_ORDER );
		$map = array();
		foreach ( $found as $line ) {
			$map[ $line[1] ] = $dir . '/includes/' . $line[2];
		}
		if ( array() === $map ) {
			throw new RuntimeException( basename( $dir ) . '/includes/classmap.php names no class. Run: php tools/build-classmap.php' );
		}

		return $map;
	}

	/**
	 * Every class of Pro: class name => absolute file, whatever this process loads.
	 *
	 * @return array<string, string>
	 */
	function wpbun_pro_classmap(): array {
		static $map = null;

		// Pro is not part of this repository: without its folder it has no classes.
		return $map ?? ( $map = is_dir( wpbun_pro_dir() ) ? wpbun_plugin_classmap_in( wpbun_pro_dir() ) : array() );
	}

	/**
	 * Every class this process may load: the free plugin's, and Pro's unless the free plugin runs alone.
	 *
	 * @return array<string, string>
	 */
	function wpbun_plugin_classmap(): array {
		static $map = null;
		if ( null !== $map ) {
			return $map;
		}
		$map = wpbun_plugin_classmap_in( wpbun_plugin_dir() );
		if ( wpbun_test_with_pro() ) {
			$map += wpbun_pro_classmap();
		}

		return $map;
	}

	/**
	 * Whether a class (as wpbun_plugin_class_file() takes it) is one of Pro's.
	 *
	 * @param string $name `template-store`, or the class name itself.
	 */
	function wpbun_plugin_is_pro( string $name ): bool {
		// Without Pro's folder, a class the free plugin does not have is Pro's.
		if ( ! is_dir( wpbun_pro_dir() ) ) {
			foreach ( array_keys( wpbun_plugin_classmap_in( wpbun_plugin_dir() ) ) as $class ) {
				if ( $class === $name || wpbun_plugin_class_name( $class ) === $name ) {
					return false;
				}
			}

			return true;
		}
		foreach ( array_keys( wpbun_pro_classmap() ) as $class ) {
			if ( $class === $name || wpbun_plugin_class_name( $class ) === $name ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * The file of a class of either plugin, whatever this process loads: for a check that reads a file's date or
	 * text and loads nothing.
	 *
	 * @param string $name `template-installer`, or the class name itself.
	 */
	function wpbun_plugin_any_class_file( string $name ): string {
		$map = wpbun_plugin_classmap_in( wpbun_plugin_dir() ) + wpbun_pro_classmap();
		foreach ( $map as $class => $file ) {
			if ( $class === $name || wpbun_plugin_class_name( $class ) === $name ) {
				return $file;
			}
		}
		throw new RuntimeException( 'Neither plugin has a class file named ' . $name . '. Is the classmap up to date?' );
	}

	/**
	 * The name tests use for a class: the file's own, `brand-palette` for WPBun_AI_Builder_Brand_Palette.
	 *
	 * @param string $class The class.
	 */
	function wpbun_plugin_class_name( string $class ): string {
		return strtolower( str_replace( '_', '-', substr( $class, strlen( 'WPBun_AI_Builder_' ) ) ) );
	}

	/**
	 * The file of a class.
	 *
	 * @param string $name `brand-palette`, or the class name itself.
	 */
	function wpbun_plugin_class_file( string $name ): string {
		static $by_name = null;
		if ( null === $by_name ) {
			$by_name = array();
			foreach ( wpbun_plugin_classmap() as $class => $file ) {
				$by_name[ wpbun_plugin_class_name( $class ) ] = $file;
			}
		}
		$key = 0 === strpos( $name, 'WPBun_AI_Builder_' ) ? wpbun_plugin_class_name( $name ) : $name;
		if ( ! isset( $by_name[ $key ] ) ) {
			throw new RuntimeException( 'The plugin has no class file named ' . $name . ' (includes/classmap.php). Is the classmap up to date?' );
		}

		return $by_name[ $key ];
	}

	/**
	 * Load the shared services, once each: the small classes that any other class of the plugin may call (text and
	 * answers, the HTTP seam, the names of what is stored, the ajax guard, the uninstaller, the undo list, the header
	 * and footer), and the classes the two instruction protocols, the version history, the SEO tools, a build, "Edit with AI", the contact form, the dynamic parts of a site, the designs and the template repository are split into. A test
	 * loads its classes by hand, so it calls this before its own list; a class added to the shared services is added
	 * here and nowhere else. Loading them calls nothing of WordPress.
	 */
	function wpbun_plugin_shared(): void {
		foreach ( array( 'options', 'text', 'result', 'http', 'ajax-guard', 'undo-log', 'site-parts' ) as $name ) {
			require_once wpbun_plugin_class_file( $name );
		}
		// What `instructions` (the protocol check) and `handler` (the door to protocol 1) are made of: a test that
		// lists one of those two gets the classes they hand on to from here. The interface comes first.
		$protocol_1 = array(
			'instruction',
			'instruction-check-helpers',
			'instruction-checks-design',
			'instruction-checks-content',
			'instruction-checks-site',
			'instruction-runner',
			'instruction-apply-design',
			'instruction-set-brand',
			'instruction-set-look',
			'instruction-set-site',
			'page-target',
			'instruction-create-page',
			'instruction-update-block-text',
			'instruction-set-menu',
			'instruction-publish-site',
			'site-unpublisher',
			'instruction-undo',
			'undo-restorer',
		);
		foreach ( $protocol_1 as $name ) {
			require_once wpbun_plugin_class_file( $name );
		}
		// What `protocol2`, `protocol2-dynamic` and `protocol2-seo` (the doors to protocol 2) are made of. A test
		// still lists the doors it needs itself; the classes they hand on to come from here.
		$protocol_2 = array(
			'protocol2-above',
			'protocol2-workspace',
			'protocol2-locator',
			'protocol2-request',
			'protocol2-turn-end',
			'protocol2-reads',
			'protocol2-text-ops',
			'protocol2-section-ops',
			'protocol2-post-ops',
			'protocol2-blog-setup',
			'protocol2-legacy-bridge',
			'protocol2-dynamic-support',
			'protocol2-dynamic-blog-settings',
			'protocol2-dynamic-types',
			'protocol2-dynamic-entries',
			'protocol2-dynamic-listing-content',
			'protocol2-dynamic-listings',
			'protocol2-dynamic-carousels',
			'protocol2-dynamic-search',
			'protocol2-dynamic-pillar-plan',
			'protocol2-dynamic-pillar',
			'protocol2-seo-reads',
			'protocol2-seo-writes',
			'protocol2-seo-similarity',
			'protocol2-seo-page-input',
			'protocol2-seo-page-sections',
			'protocol2-seo-create-page',
			'protocol2-seo-status',
		);
		foreach ( $protocol_2 as $name ) {
			require_once wpbun_plugin_class_file( $name );
		}
		// What `edit-history` (the door to the version history) is made of. A test still lists the door itself.
		$history = array(
			'history-memory',
			'history-above',
			'history-pins',
			'history-state',
			'history-labels',
			'history-store',
			'history-recorder',
			'history-capture',
			'history-listing',
			'history-apply',
			'history-restore',
			'history-undo',
		);
		foreach ( $history as $name ) {
			require_once wpbun_plugin_class_file( $name );
		}
		// What `seo`, `seo-check`, `seo-head`, `seo-text`, `seo-blocks` and `seo-rest` (the doors to the SEO tools) are
		// made of. A test still lists the doors it needs itself, and calls WPBun_AI_Builder_Seo::hand() when it does not
		// boot the plugin: that hands the SEO classes to protocol 2 and to the version history.
		$seo = array(
			'seo-memory',
			'seo-fields',
			'seo-settings',
			'seo-business',
			'seo-resolver',
			'seo-suggest',
			'seo-redirects',
			'seo-history',
			'seo-editor-assets',
			'seo-other-plugin',
			'seo-terms',
			'seo-alt',
			'seo-text-outline',
			'seo-check-items',
			'seo-check-score',
			'seo-check-graph',
			'seo-check-rules-meta',
			'seo-check-rules-content',
			'seo-check-rules-media',
			'seo-check-rules-links',
			'seo-check-rules-engines',
			'seo-check-index',
			'seo-check-page-data',
			'seo-check-site',
			'seo-head-context',
			'seo-head-tags',
			'seo-robots',
			'seo-sitemap',
			'seo-schema-trail',
			'seo-schema-questions',
			'seo-schema-business',
			'seo-schema-graph',
			'seo-rest-page',
			'seo-rest-site',
		);
		foreach ( $seo as $name ) {
			require_once wpbun_plugin_class_file( $name );
		}
		// What `admin-brief`, `own-content`, `scratch`, `admin-plan`, `menu` and `ai-copy` (the doors to a build) are
		// made of. A test still lists the doors it needs itself.
		$build = array(
			'build-memory',
			'build-above',
			'brief-data',
			'brief-validators',
			'brief-social',
			'brief-brand',
			'brief-business',
			'brief-cleaner',
			'brief-store',
			'own-content-facts',
			'own-content-paths',
			'own-content-photos',
			'own-content-claims',
			'own-content-omit',
			'own-content-plan',
			'website-store',
			'website',
			'website-design',
			// Round 11, the site clone: a build asks whether it is one, and the website's state carries its plan.
			'clone-state',
			'clone-check',
			'clone-media',
			'clone-pages',
			'clone-report',
			'clone-step',
			'clone-build',
			// The clone in the owner's browser and site: the guarded fetch, the page as the frame gets it, the
			// converter, the pages by kind and the list of pages to copy.
			'clone-guard',
			'clone-fetch',
			'clone-sheets',
			'clone-html',
			'clone-html-static',
			'clone-frame',
			'clone-site',
			'clone-css',
			'clone-snapshot-parts',
			'clone-snapshot',
			'clone-style-book',
			'clone-media-book',
			'clone-link-map',
			'clone-font-plan',
			'clone-markup',
			'clone-shapes',
			'clone-folds',
			'clone-slider',
			'clone-nav-block',
			'clone-logo',
			'clone-block-writer',
			'clone-block-extras',
			'clone-converter',
			'clone-plan',
			'clone-queue',
			'clone-links',
			'reference',
			'site-map',
			'scratch-areas',
			'scratch-offline',
			'scratch-words',
			'scratch-trade',
			'scratch-plan',
			'scratch-pictures',
			'scratch-links',
			'scratch-sections',
			'scratch-targets',
			'scratch-assembler',
			'build-steps',
			'build-instructions',
			'build-runner',
			'build-status',
			'built-pages',
			'menu-markup',
			'ai-copy-cleaner',
		);
		foreach ( $build as $name ) {
			require_once wpbun_plugin_class_file( $name );
		}
		// What `editor-ai`, `edit-inline` and `page-outline` (the doors to "Edit with AI") are made of, with the routes
		// of the version history. A test still lists the doors it needs itself, and calls
		// WPBun_AI_Builder_Editor_Ai::hand() when it runs protocol 2 without booting the plugin: that hands the page,
		// its outline and the site's context to protocol 2.
		$edit = array(
			'edit-memory',
			'edit-above',
			'outline-index',
			'outline-describe',
			'outline-edits',
			'inline-texts',
			'inline-links',
			'inline-sanitizer',
			'inline-store',
			'inline-save',
			'edit-permission',
			'edit-state',
			'edit-chat-turn',
			'edit-chat',
			'edit-direct',
			'edit-page-actions',
			'edit-routes',
			'history-rest',
		);
		foreach ( $edit as $name ) {
			require_once wpbun_plugin_class_file( $name );
		}
		// What `contact-form`, `contact-form-check`, `contact-form-send` and `contact-messages` (the doors to the
		// contact form) and `content-types` and `dynamic` (the doors to the dynamic parts of a site) are made of. A test
		// still lists the doors it needs itself. The form's markup is a view, includes/contact-form/views/form.php,
		// which WPBun_AI_Builder_Form_Renderer includes when a form is drawn.
		$forms = array(
			'contact-form-memory',
			'contact-form-above',
			'form-settings',
			'form-choices',
			'form-locator',
			'form-preview',
			'form-renderer',
			'form-field-checks',
			'form-rate-limit',
			'form-mailer',
			'form-submission',
			'form-rest',
			'form-switches',
			'messages-store',
			'messages-menu',
			'messages-screen',
			'messages-bulk',
			'messages-one',
			'messages-rows',
			'messages-inbox',
			'messages-privacy',
			'content-type-cleaner',
			'content-type-registrar',
			'dynamic-templates',
			'dynamic-bindings',
		);
		foreach ( $forms as $name ) {
			require_once wpbun_plugin_class_file( $name );
		}
		// What `pattern`, `design`, `designs`, `look`, `pattern-lint` (the doors of design/), `package`, `catalogue`,
		// `template-installer` (the doors of templates/) and `plugin` hand on to. A test still lists the doors it needs
		// itself. A design and the template repository ask WPBun_AI_Builder_Design_Above for four classes of the
		// folders above them, and the bootstrap asks WPBun_AI_Builder_Core_Above for two of design/: the plugin's main
		// file hands them over when the plugin is loaded, and a test gets the same names here. A name is only called
		// when the test has loaded its class, as before.
		$design = array(
			'core-above',
			'design-memory',
			'design-above',
			'pattern-content',
			'pattern-layout',
			'pattern-text',
			'pattern-links',
			'pattern-media',
			'pattern-query',
			'pattern-fields',
			'design-patterns',
			'design-plan',
			'design-samples',
			'design-preview',
			'design-assets',
			'pattern-registrar',
			'look-check',
			'pattern-lint-tokens',
			'package-zip',
			'template-store',
			'template-remote',
			'template-files',
			'template-updates',
			'template-restore',
			'catalogue-cards',
			'catalogue-local',
			'catalogue-remote',
		);
		foreach ( $design as $name ) {
			// The template repository's classes are Pro's: loaded only when this process knows Pro.
			if ( wpbun_test_with_pro() || ! wpbun_plugin_is_pro( $name ) ) {
				require_once wpbun_plugin_class_file( $name );
			}
		}
		// What `wizard`, `wizard-screen`, `wizard-preview` (the doors of wizard/), `admin`, `admin-ajax`, `admin-flow`,
		// `admin-status` (the doors of admin/), `settings`, `settings-page`, `settings-rest` (the doors of settings/) and
		// `rest` hand on to. A test still lists the doors it needs itself. Their markup is in views, includes/wizard/views
		// and includes/admin/views, which WPBun_AI_Builder_Wizard_Parts and WPBun_AI_Builder_Admin_Views include.
		$screens = array(
			'wizard-memory',
			'wizard-activation',
			'wizard-state',
			'wizard-script-data',
			'wizard-strings',
			'wizard-icons',
			'wizard-parts',
			'wizard-steps',
			'wizard-business',
			'admin-memory',
			'admin-notice',
			'admin-views',
			'admin-strings',
			'admin-script-data',
			'brand-fields',
			'ajax-reply',
			'ajax-build',
			'ajax-brand',
			'ajax-site',
			'settings-memory',
			'settings-above',
			'settings-cleaner',
			'settings-transfer',
			'account-connect',
			'rest-memory',
			'bootstrap',
		);
		foreach ( $screens as $name ) {
			// Account_Connect is Pro's: loaded only when this process knows Pro.
			if ( wpbun_test_with_pro() || ! wpbun_plugin_is_pro( $name ) ) {
				require_once wpbun_plugin_class_file( $name );
			}
		}
		// What WPBun_AI_Builder_Bootstrap::hand() hands down when the plugin is loaded: the names only, as the tables
		// named ABOVE gave them before. A name is only called when the test has loaded its class. A test that loads
		// the settings and wants the version history or a build to follow them calls WPBun_AI_Builder_Settings::hand().
		WPBun_AI_Builder_Core_Above::hand( 'designs', 'WPBun_AI_Builder_Designs' );
		WPBun_AI_Builder_Core_Above::hand( 'handler', 'WPBun_AI_Builder_Handler' );
		WPBun_AI_Builder_Core_Above::hand( 'bootstrap', 'WPBun_AI_Builder_Bootstrap' );
		WPBun_AI_Builder_Edit_Above::hand( 'admin', 'WPBun_AI_Builder_Admin' );
		WPBun_AI_Builder_Edit_Above::hand( 'rest', 'WPBun_AI_Builder_Rest' );
		WPBun_AI_Builder_Edit_Above::hand( 'settings', 'WPBun_AI_Builder_Settings' );
		WPBun_AI_Builder_Edit_Above::hand( 'dynamic', 'WPBun_AI_Builder_Dynamic' );
		WPBun_AI_Builder_Contact_Form_Above::hand( 'admin', 'WPBun_AI_Builder_Admin' );
		WPBun_AI_Builder_Contact_Form_Above::hand( 'rest', 'WPBun_AI_Builder_Rest' );
		WPBun_AI_Builder_Build_Above::hand( 'rest', 'WPBun_AI_Builder_Rest' );
		WPBun_AI_Builder_Build_Above::hand( 'settings', 'WPBun_AI_Builder_Settings' );
		WPBun_AI_Builder_Settings_Above::hand( 'admin', 'WPBun_AI_Builder_Admin' );
		WPBun_AI_Builder_Settings_Above::hand( 'wizard', 'WPBun_AI_Builder_Wizard' );
		WPBun_AI_Builder_Protocol2_Above::hand( 'types', 'WPBun_AI_Builder_Content_Types' );
		WPBun_AI_Builder_Protocol2_Above::hand( 'dynamic', 'WPBun_AI_Builder_Dynamic' );
		WPBun_AI_Builder_Core_Above::hand( 'patterns', 'WPBun_AI_Builder_Pattern_Registrar' );
		WPBun_AI_Builder_Core_Above::hand( 'design_assets', 'WPBun_AI_Builder_Design_Assets' );
		WPBun_AI_Builder_Design_Above::hand( 'menu', 'WPBun_AI_Builder_Menu' );
		WPBun_AI_Builder_Design_Above::hand( 'own_content', 'WPBun_AI_Builder_Own_Content' );
		WPBun_AI_Builder_Design_Above::hand( 'wizard', 'WPBun_AI_Builder_Wizard' );
		WPBun_AI_Builder_Design_Above::hand( 'wizard_ajax', 'WPBun_AI_Builder_Wizard_Ajax' );
	}

	/**
	 * Load class files, once each, in the order given, after the shared services.
	 *
	 * @param string|string[] $names Class names as wpbun_plugin_class_file() takes them.
	 */
	function wpbun_plugin_require( $names ): void {
		wpbun_plugin_shared();
		foreach ( (array) $names as $name ) {
			require_once wpbun_plugin_class_file( (string) $name );
		}
	}

	/**
	 * Load class files, once each, in the order given, leaving out Pro's when the free plugin runs alone (for the
	 * setup of a file whose groups test both plugins). The shared services are not loaded here.
	 *
	 * @param string[] $names Class names as wpbun_plugin_class_file() takes them.
	 */
	function wpbun_plugin_require_present( array $names ): void {
		foreach ( $names as $name ) {
			if ( wpbun_test_with_pro() || ! wpbun_plugin_is_pro( (string) $name ) ) {
				require_once wpbun_plugin_class_file( (string) $name );
			}
		}
	}

	/**
	 * The source of a class file, for a check that reads code as text.
	 *
	 * @param string $name A class name as wpbun_plugin_class_file() takes it.
	 */
	function wpbun_plugin_source( string $name ): string {
		return (string) file_get_contents( wpbun_plugin_class_file( $name ) );
	}

	/**
	 * Every class file this process may load (wpbun_plugin_classmap()), sorted by file name whatever folder each is in.
	 *
	 * @return string[]
	 */
	function wpbun_plugin_class_files(): array {
		$files = array_values( wpbun_plugin_classmap() );
		usort(
			$files,
			static function ( string $a, string $b ): int {
				return strcmp( basename( $a ), basename( $b ) );
			}
		);

		return $files;
	}

	/**
	 * A file a screen or the site loads: `wizard.js`, `blocks-adapter.css`, `admin-brief-data.json`. A script or a
	 * stylesheet is the built bundle (assets/build, tools/build-plugin-assets.mjs): what a browser gets,
	 * with its first line, the comment that says it is generated. Anything else is in assets/data. A bundle of Pro
	 * (`templates.js`) is in Pro's assets/build.
	 *
	 * @param string $file The file's name.
	 */
	function wpbun_plugin_asset( string $file ): string {
		$built = in_array( strtolower( (string) pathinfo( $file, PATHINFO_EXTENSION ) ), array( 'js', 'css' ), true );
		$free  = wpbun_plugin_dir() . '/assets/' . ( $built ? 'build' : 'data' ) . '/' . $file;
		$pro   = wpbun_pro_dir() . '/assets/build/' . $file;

		return $built && ! is_file( $free ) && is_file( $pro ) ? $pro : $free;
	}

	/**
	 * The parts a bundle is built from, in order, as files (assets/src/bundles.json of the plugin that has the
	 * bundle). A shared module of Pro's bundle (ui/) is the free plugin's.
	 *
	 * @param string $bundle `wizard.js`.
	 * @return string[]
	 */
	function wpbun_plugin_asset_parts( string $bundle ): array {
		foreach ( array( wpbun_plugin_dir(), wpbun_pro_dir() ) as $dir ) {
			$manifest = json_decode( (string) file_get_contents( $dir . '/assets/src/bundles.json' ), true );
			if ( ! is_array( $manifest ) || ! isset( $manifest[ $bundle ] ) || ! is_array( $manifest[ $bundle ] ) ) {
				continue;
			}
			$files = array();
			foreach ( $manifest[ $bundle ] as $part ) {
				$files[] = ( 0 === strpos( (string) $part, 'ui/' ) ? wpbun_plugin_dir() : $dir ) . '/assets/src/' . $part;
			}

			return $files;
		}
		throw new RuntimeException( 'Neither plugin\'s assets/src/bundles.json has a bundle named ' . $bundle );
	}

	/**
	 * Load the plugin's classes on demand, the way the plugin itself does. A test that loads its classes by hand
	 * (most do, to prove a class is pure) does not call this: with it, `class_exists( 'WPBun_AI_Builder_…' )` is true
	 * for every class, which changes what the guarded code paths do.
	 */
	function wpbun_plugin_autoload(): void {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;
		spl_autoload_register(
			static function ( $class ): void {
				$map = wpbun_plugin_classmap();
				if ( is_string( $class ) && isset( $map[ $class ] ) ) {
					require_once $map[ $class ];
				}
			}
		);
	}
}
