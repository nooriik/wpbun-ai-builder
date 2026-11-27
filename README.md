# WPBun AI Builder

A WordPress plugin that lets Claude and other AI apps build and edit a WordPress site.

- **MCP server.** Add your site as a connector in Claude (claude.ai, Claude Desktop, Claude Code), ChatGPT or Grok.
  Approve it once as an administrator. The AI can then make pages, change text and pictures, set colours, write
  SEO titles and set up a blog. The AI app talks to your site directly.
- **Setup wizard.** Five short steps (business, contact details, design, logo and colours, review), then
  "Build my website".
- **Edit with AI.** Open a page, say what to change, and see the change. Every change can be undone.
- **Your own Claude API key.** The wizard and Edit with AI use your key. No WPBun account is needed.
- **Two designs in the plugin:** Base and Volt. Pages are made of core blocks, so everything stays editable in the
  block editor.
- **Works best with the Hello WPBun theme.** The designs need it.

WPBun AI Builder Pro adds every other template, the add-ons and a WPBun account: [Get WPBun AI Builder Pro](https://app.wpbun.com/wordpress/pro).

## Requirements

- WordPress 6.6 or later
- PHP 7.4 or later, with the sodium extension (to store your Claude key encrypted)
- The Hello WPBun theme, for the designs

## Install

1. Download `wpbun-ai-builder-<version>.zip` from the [Releases](../../releases) page. Each release has a
   `.sha256` file next to the zip.
2. In wp-admin, go to Plugins > Add New > Upload Plugin, choose the zip and activate it.
3. The setup wizard opens once. Follow it, or close it and open it later from the WPBun AI Builder menu.

## Connect Claude (MCP)

1. Open **WPBun AI Builder > MCP** and switch on "Allow Claude to connect".
2. Copy the address it shows. It looks like `https://your-site.example/wp-json/wpbun-ai-builder/v1/mcp`.
3. Add it to your AI app:
   - **claude.ai or Claude Desktop:** Settings > Connectors > Add custom connector. Paste the address, then
     Connect.
   - **Claude Code:** `claude mcp add --transport http my-site <address>`
   - **ChatGPT:** Settings > Apps > Advanced settings, turn on Developer mode, then Create. Choose OAuth.
   - **Grok:** Connectors > New Connector > Custom.
4. Your site opens and asks you to approve the app. Approve it as an administrator.

The MCP screen has the same steps, and lists the apps that are connected. You can disconnect any of them there.

`tools/mcp-client.mjs` is a small MCP client (plain Node 18+) for trying a site by hand:

```
WPBUN_MCP_TOKEN=<site token> node tools/mcp-client.mjs tools --url=<address>
node tools/mcp-client.mjs discover --url=<address>
```

## Use AI in the wizard and in Edit with AI

1. Create a Claude API key at [console.anthropic.com](https://console.anthropic.com).
2. Open **WPBun AI Builder > Settings > AI**. Read what is sent, paste the key and save.

The key is stored on your site, encrypted with a key made from your WordPress salts. It is shown only as its last
four characters. Remove it at any time from the same card.

## External service: WPBun

The wizard and Edit with AI send their requests through WPBun (`https://app.wpbun.com`). WPBun runs the request
on Anthropic's Claude API with your key. The MCP server does not use WPBun.

Nothing is sent to WPBun until you save your Claude API key and agree to the notice on the Settings > AI card.

| When | What is sent |
| --- | --- |
| You save your Claude key the first time | Your site's address and name. WPBun answers with a site ID and site key that sign later requests. No account is made. |
| You use AI in the setup wizard | What you typed in the wizard: business name, kind, description, services, language, contact details, notes. If you start from a website, the text and pictures read from it. |
| You use Edit with AI | Your message, the page you are editing, the header and footer, and site facts (name, tagline, contact details, colours, pages, posts, menu). |
| You press "Test connection" | A test request. |

Each request carries your Claude key in a header. WPBun uses it for that one request and does not keep it.

- WPBun [Terms of Service](https://wpbun.com/terms) and [Privacy Policy](https://wpbun.com/privacy)
- Anthropic [Commercial Terms](https://www.anthropic.com/legal/commercial-terms) and
  [Privacy Policy](https://www.anthropic.com/legal/privacy)

Other outgoing requests are started by you or by an AI app you connected: reading a website or importing a picture
from an address you give. Those go to that address only.

## Build from source

The plugin needs no build on a site. The files a site loads are committed. After a change, rebuild them:

```
php tools/build-classmap.php            # after adding, moving or removing a class file
node tools/build-plugin-assets.mjs      # after changing a file in wpbun-ai-builder/assets/src/
```

Add `--check` to either one to compare without writing.

- `assets/build/*.js` and `*.css` are the files of `assets/src/` joined in the order of `assets/src/bundles.json`.
  Nothing is minified.
- `assets/build/admin-tw.css` is built with Tailwind CSS 3 from `assets/src/admin-tw/`. The tool looks for
  `node_modules/tailwindcss` in this folder or the one above it, or in the folder named by `WPBUN_TAILWIND3`.
  Without it, the file is left as it is and the tool says so. The committed file also has the classes of
  WPBun AI Builder Pro's screens, which load the same stylesheet, so a build here gives a slightly smaller file.
- `designs/*/design.css` is built with Tailwind CSS 4 when a design is made. It is not minified.

To make the zip a site installs:

```
node tools/package-plugin.mjs --list               # what goes in
node tools/package-plugin.mjs --out=../dist        # the zip, outside this folder
```

The zip holds one folder, `wpbun-ai-builder/`, without `assets/src/`, tests or tools.

## Tests

```
php tests/run.php               # every check that needs no WordPress
php tests/run.php mcp           # only the groups with "mcp" in the name
php tests/structure.php         # file sizes, places and the generated files
```

The tests are plain PHP. They need no Composer, no WordPress, no database and no network. The WordPress functions
the plugin calls are stand-ins in `tests/stubs.php` and a WordPress in memory in `tests/lib/fake-wordpress.php`.
Node is needed for the check of the built assets.

A few checks read files that are not in this repository (the Hello WPBun theme, the source of the designs). They
print `skip` and are not counted.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). To report a security problem, see [SECURITY.md](SECURITY.md).

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

The photos in the designs are from Pexels and the fonts are under the SIL Open Font License. The list is in
[wpbun-ai-builder/designs/CREDITS.txt](wpbun-ai-builder/designs/CREDITS.txt). The AI app logos on the MCP screen are
from Lobe Icons (MIT) and are trademarks of their owners.
