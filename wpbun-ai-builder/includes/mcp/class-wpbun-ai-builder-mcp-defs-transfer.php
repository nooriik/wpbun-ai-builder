<?php
/**
 * Moving a whole site (WPBun_AI_Builder_Mcp_Tools says what a row holds): export_site and import_site. Carried out by
 * WPBun_AI_Builder_Mcp_Tools_Transfer through the same code as Settings > Import and export (includes/transfer/).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * export_site, import_site.
 */
final class WPBun_AI_Builder_Mcp_Defs_Transfer {

	/**
	 * The rows.
	 *
	 * @return array[]
	 */
	public static function rows(): array {
		$s    = 'WPBun_AI_Builder_Mcp_Schema';
		$rows = array(
			'export_site' => array(
				'title'  => 'Export the whole site',
				'about'  => 'Pack the whole site into one .zip another WordPress site with this plugin can import: pages and posts (drafts and private ones too), header, footer, templates, menus, look and fonts, logo and site icon, popups, contact form settings, SEO and redirects, the plugin\'s and add-ons\' settings, and the photos (photos: false leaves them out; the new site then downloads them from this one while it is online). Never in it: users and passwords, keys, Claude connections, the version history, form messages, comments. Answers a download link for the owner: it works once and for one hour. A big site may need a second call with the "job" the first answered. Only an administrator of the site can export.',
				'scope'  => 'settings',
				'kind'   => 'read',
				'fields' => array(
					'photos' => $s::flag( 'Put the photos in the file (the default). False makes it much smaller.' ),
					'job'    => $s::text( 'The job an earlier export_site answered, to go on with it.', 40, 40 ),
				),
			),
			'import_site' => array(
				'title'  => 'Import a whole site',
				'about'  => 'Bring in a site file made by export_site or by Settings > Import and export. The file comes from an https address of the .zip (public addresses only, at most 128 MB), never a path on the server; the answer gives an "upload" id to use in the next calls. (An owner with the file on their computer imports it on Settings > Import and export.) Without confirm: true it only checks the file and answers the preview: what is added, what is replaced (the home page, the look, header and footer, the settings), pages with the same address, add-ons that are missing. Show the owner the preview and ask before you import. With confirm: true it imports; same says what happens to a page with the same address (replace, both, skip). Every page belongs to the user of this connection; no users are made. A big site needs more calls with the "upload" the answer gives. The owner can take the whole import back with "Undo import" on Settings > Import and export.',
				'scope'  => 'settings',
				'kind'   => 'destructive',
				'fields' => array(
					'upload'  => $s::text( 'The upload id an earlier import_site answered (40 letters and digits).', 40, 40 ),
					'url'     => $s::text( 'An https address of the site file, in place of upload.', 600, 8 ),
					'confirm' => $s::flag( 'True to import, after the owner saw the preview. Without it only the preview is answered.' ),
					'same'    => $s::choice( 'A page with the same address as one here: replace it (the default), keep both, or skip the file\'s.', WPBun_AI_Builder_Transfer_Import::SAME ),
				),
			),
		);
		foreach ( $rows as $name => $row ) {
			$rows[ $name ] = $row + array( 'run' => array( 'WPBun_AI_Builder_Mcp_Tools_Transfer', $name ) );
		}

		return $rows;
	}
}
