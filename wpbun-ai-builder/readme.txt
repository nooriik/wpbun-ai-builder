=== WPBun AI Builder ===
Contributors: nooriik
Tags: ai, mcp, website builder, block patterns, full site editing
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let Claude and other AI apps build and edit your WordPress site over MCP. Includes a setup wizard and Edit with AI with your own Claude key.

== Description ==

WPBun AI Builder lets an AI app work on your WordPress site, and gives you two AI tools inside wp-admin.

**Connect an AI app (MCP).** The plugin adds an MCP server to your site. Add your site as a connector in Claude (claude.ai, Claude Desktop, Claude Code), ChatGPT or Grok, approve it once as an administrator, and ask the AI to make pages, change text and pictures, set colours, write SEO titles or set up a blog. The AI app talks to your site directly. Nothing goes through WPBun.

**Setup wizard.** Answer five short steps (your business, contact details, a design, logo and colours, a review) and press "Build my website". You can build with your own words, or let AI write the texts.

**Edit with AI.** Open a page, say what to change, and the AI changes it. You see each change and can undo it.

The AI in the wizard and in Edit with AI uses your own Claude API key. You add it under WPBun AI Builder > Settings > AI.

What you get:

* Pages made of core blocks. You can edit every heading, text, photo and button in the block editor.
* Two designs in the plugin: Base and Volt. No download is needed.
* A history of changes. Changes made by the plugin, the wizard, Edit with AI or an AI app can be undone.
* SEO titles and descriptions, popups and a contact form with a list of messages.
* A page you made yourself, or with a page builder, is never changed.
* Turn the plugin off and your pages, menu, colours and photos stay.

The designs need the Hello WPBun theme. The build switches to it, and asks first on a site that is already in use.

WPBun AI Builder Pro is a separate plugin. It adds every other template, the add-ons and a WPBun account. It is not needed for anything described here.

== External services ==

This plugin connects to WPBun (https://app.wpbun.com) only for the AI in the setup wizard and in Edit with AI. Nothing is sent to WPBun until you save your Claude API key under Settings > AI. The card says what is sent before you save.

What is sent, and when:

* When you save your Claude API key for the first time, the plugin registers your site with WPBun. It sends your site's address and its name. WPBun sends back a site ID and a site key. They sign the later requests. No WPBun account is made.
* When you use AI in the setup wizard, the plugin sends the details you typed in the wizard: business name, kind of business, description, services, language, contact details (phone, email, address, opening hours) and notes. If you start from an existing website, it also sends the text and pictures the plugin read from that website.
* When you use Edit with AI, the plugin sends your message, the text and structure of the page you are editing, the header and footer, and facts about the site: its name and tagline, contact details, colours, the list of pages and posts, and the menu.
* When you press "Test connection", the plugin sends a test request.
* Each of these requests carries your Claude API key in a header. WPBun uses it to send that one request to Anthropic's Claude API and does not keep it.

Your Claude API key is stored on your site, encrypted with a key made from your site's WordPress salts.

WPBun: [Terms of Service](https://wpbun.com/terms), [Privacy Policy](https://wpbun.com/privacy).
Anthropic (the Claude API, used with your key): [Commercial Terms](https://www.anthropic.com/legal/commercial-terms), [Privacy Policy](https://www.anthropic.com/legal/privacy).

Other requests, each started by you or by an AI app you connected:

* "Start from a website" in the wizard, and the MCP tools that read a website or import a picture, fetch the web address you or the AI app give. The request goes to that website only.
* The Volt design's footer can show "Ask ChatGPT, Claude, Gemini or Perplexity about us" links. They are plain links that open in a new tab when a visitor clicks one. Nothing is loaded from those sites.

The MCP server only answers requests. It does not send anything out.

== Installation ==

1. Install and activate the Hello WPBun theme (the designs need it).
2. Install and activate WPBun AI Builder from Plugins > Add New, or upload the zip.
3. The setup wizard opens once. Follow it, or close it and open it later from the WPBun AI Builder menu.

To use AI in the wizard and in Edit with AI:

1. Create a Claude API key at https://console.anthropic.com.
2. Open WPBun AI Builder > Settings > AI, read what is sent, paste the key and save.

To connect an AI app:

1. Open WPBun AI Builder > MCP and switch on "Allow Claude to connect".
2. Copy the address it shows and add it as a connector in your AI app. The screen has the steps for Claude, Claude Code, ChatGPT and Grok.
3. Approve the app when your site asks, signed in as an administrator.

== Frequently Asked Questions ==

= Do I need a WPBun account? =

No. The MCP server works without any account. The AI in the wizard and in Edit with AI needs your own Claude API key, and registers your site with WPBun when you save the key. No account is made.

= Does the MCP server send my content to WPBun? =

No. The AI app you connect talks to your site directly. WPBun is not involved.

= Who pays for the AI? =

You do, through your own Claude API key. Anthropic bills your Anthropic account for what the wizard and Edit with AI use.

= Can I remove my key? =

Yes. Settings > AI has a Remove button. The key is deleted from your site. Deleting the plugin also deletes the key and the site's registration.

= What happens to my pages if I delete the plugin? =

They stay. Pages are normal WordPress pages made of core blocks. Sliders and tabs become plain rows and lists, because the small script and stylesheet for them belong to the plugin.

= Does it work with another theme or a page builder? =

The designs are made for Hello WPBun. On another theme the plugin does not apply a design and tells you why. Pages built with Elementor, Divi, Beaver Builder, WPBakery, Bricks, Oxygen or Breakdance are left alone.

= Where are the photos and fonts from? =

The photos are from Pexels and the fonts are under the SIL Open Font License. The list is in designs/CREDITS.txt.

== Changelog ==

= 0.3.0 =
* Runs on its own: the Base and Volt designs ship inside the plugin, and the AI works with your own Claude key. Every other template, the add-ons and the WPBun account are in WPBun AI Builder Pro, a plugin of its own.

= 0.2.0 =
* Designs are no longer inside the plugin. The one you pick is downloaded from WPBun, checked (signature, hashes, files) and kept at its version until you update it.

= 0.1.0 =
* First version: the Volt design for local services, instruction protocol 1, the WPBun AI Builder screen.
