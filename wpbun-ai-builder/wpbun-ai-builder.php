<?php
/**
 * Plugin Name:       WPBun AI Builder
 * Plugin URI:        https://wpbun.com
 * Description:       Build and edit this site with AI: an MCP server for Claude and other AI apps, a setup wizard, Edit with AI with your own Claude key, and two bundled designs.
 * Version:           0.3.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            WPBun
 * Author URI:        https://wpbun.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wpbun-ai-builder
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

define( 'WPBUN_AI_BUILDER_VERSION', '0.3.0' );
define( 'WPBUN_AI_BUILDER_FILE', __FILE__ );
define( 'WPBUN_AI_BUILDER_DIR', __DIR__ );
// The version of the add-on contract this plugin speaks (docs/wordpress-builder/addons.md).
define( 'WPBUN_AI_BUILDER_ADDON_API', 1 );

/**
 * Classes are loaded from the generated classmap (includes/classmap.php), so a class file may sit in any folder under
 * includes/. Only names that start with the plugin's prefix are looked at.
 */
require_once __DIR__ . '/includes/core/class-wpbun-ai-builder-autoload.php';
WPBun_AI_Builder_Autoload::register();

add_action( 'plugins_loaded', array( 'WPBun_AI_Builder_Plugin', 'boot' ) );

// The SEO classes are handed to protocol 2, to the version history and to "Edit with AI" as soon as the plugin is
// loaded, not at `plugins_loaded`: in the request that activates the plugin that hook has already run, and the status
// of the site, which that request may ask for, reads the SEO of its pages. "Edit with AI" hands the page, its outline
// and what the AI is told about the site to protocol 2 the same way. Nothing is hooked and nothing is read here.
WPBun_AI_Builder_Seo::hand();
// The blog hands the version history its kinds of thing: a post's extras, categories and tags, comments.
WPBun_AI_Builder_Blog::hand();
WPBun_AI_Builder_Editor_Ai::hand();
// The contact form hands itself to a build (its privacy policy asks whether the site has a form) and to "Edit with
// AI" (the words of a form typed over in the preview) the same way.
WPBun_AI_Builder_Contact_Form::hand();

// The designs hand the patterns of the inserter and the design's stylesheet to the bootstrap, which does not name
// them. A design and the template repository are handed the four classes of the folders above them that they ask
// for: the menu of a build, what the owner's content leaves out, and the setup wizard with its requests.
WPBun_AI_Builder_Designs::hand();
WPBun_AI_Builder_Design_Above::hand( 'menu', 'WPBun_AI_Builder_Menu' );
WPBun_AI_Builder_Design_Above::hand( 'own_content', 'WPBun_AI_Builder_Own_Content' );
WPBun_AI_Builder_Design_Above::hand( 'wizard', 'WPBun_AI_Builder_Wizard' );
WPBun_AI_Builder_Design_Above::hand( 'wizard_ajax', 'WPBun_AI_Builder_Wizard_Ajax' );

// The top of the folders hands down what the folders below ask for and do not name: what starts every part of the
// plugin, the screen in wp-admin, the REST routes, the settings, the content types and the dynamic parts of a site.
WPBun_AI_Builder_Bootstrap::hand();

// WPBun AI Builder Pro (a plugin of its own: the template repository, the add-ons, the WPBun account) plugs in
// through this plugin's hooks only, from its own main file. This plugin names none of its classes and runs alone.

// Round 5: activating the plugin opens the setup wizard once (WPBun_AI_Builder_Wizard::activated has the rules).
register_activation_hook( __FILE__, array( 'WPBun_AI_Builder_Wizard', 'activated' ) );
// The person who activated the plugin sees one notice about Pro on the Plugins screen, until they close it.
register_activation_hook( __FILE__, array( 'WPBun_AI_Builder_Pro_Notice', 'activated' ) );
