/**
 * The Tailwind stylesheet of the plugin's light wp-admin screens: runs a Tailwind 3 CLI (node_modules/tailwindcss in
 * this repository or in the folder above it, or the folder named by WPBUN_TAILWIND3; nothing is installed here) on
 * wpbun-ai-builder/assets/src/admin-tw/base.css with assets/src/admin-tw/tailwind.config.js, and gives the CSS back.
 * build-plugin-assets.mjs calls it and writes, or with --check compares, assets/build/admin-tw.css like any bundle.
 *
 * Not minified, so no line is long and a diff stays readable. The same markup always gives the same file.
 */
import { execFileSync } from 'node:child_process';
import { existsSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const folder = path.resolve(here, '..', 'wpbun-ai-builder', 'assets', 'src', 'admin-tw');
const candidates = [
	process.env.WPBUN_TAILWIND3 ? path.resolve(process.env.WPBUN_TAILWIND3, 'node_modules', 'tailwindcss', 'lib', 'cli.js') : '',
	path.resolve(here, '..', 'node_modules', 'tailwindcss', 'lib', 'cli.js'),
	path.resolve(here, '..', '..', 'node_modules', 'tailwindcss', 'lib', 'cli.js'),
].filter(Boolean);
const cli = candidates.find((file) => existsSync(file)) || candidates[candidates.length - 1];

/** The bundle's name in assets/build/, and the files of assets/src/admin-tw/ that are its input (no parts). */
export const ADMIN_TW_BUNDLE = 'admin-tw.css';
export const ADMIN_TW_INPUTS = ['admin-tw/base.css', 'admin-tw/tailwind.config.js'];

/** The built CSS, or an Error that says what is missing. */
export function buildAdminTw() {
	if (!existsSync(cli)) {
		const error = new Error('Tailwind 3 is not installed (node_modules/tailwindcss, or set WPBUN_TAILWIND3); nothing is installed from here');
		error.code = 'NO_TAILWIND';
		throw error;
	}
	const css = execFileSync(
		process.execPath,
		[cli, '--config', path.join(folder, 'tailwind.config.js'), '--input', path.join(folder, 'base.css')],
		{ cwd: folder, encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'], maxBuffer: 64 * 1024 * 1024 },
	);
	return css.endsWith('\n') ? css : css + '\n';
}
