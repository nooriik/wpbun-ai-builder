#!/usr/bin/env node
/**
 * Builds the zip that a site installs (Plugins > Add New > Upload): wpbun-ai-builder-<version>.zip, with one folder,
 * wpbun-ai-builder/, holding only what a site runs.
 *
 *   node tools/package-plugin.mjs --out=<folder>     the zip into <folder> (outside the repository)
 *   node tools/package-plugin.mjs --list             print the files that would go in, write nothing
 *
 * What goes in (an allow list; anything else under the plugin's folder is left out and counted):
 *
 *     wpbun-ai-builder.php, uninstall.php, readme.txt, and a licence file when there is one
 *     includes/**.php            the classes and the generated classmap
 *     assets/build/**            the built scripts and stylesheets a screen loads
 *     assets/data/**             the data files and pictures the screens read
 *     assets/fonts/**            the admin screens' font (Inter) and its licence
 *     assets/images/ai-apps/**   the AI apps' logos on the MCP screen (SVG only)
 *     assets/images/*.svg|webp   the top bar's wordmark and the welcome banner's picture
 *     languages/**               the translations, when there are any
 *     designs/**                 the designs the plugin ships (Base and Volt) and their credits
 *
 * Left out: assets/src/ (the parts the bundles are built from), tests, tools, dot files and .git. The zip must hold
 * nothing of WPBun AI Builder Pro (no template repository, add-ons, account, signature check): the tool stops if it
 * would.
 *
 * Before anything is written the generated things are checked, and a stale one stops the tool with exit 1:
 * `php tools/build-classmap.php --check` and `node tools/build-plugin-assets.mjs --check`. The version in the
 * plugin's header, its constant and readme.txt's Stable tag must agree. A zip is refused inside the repository
 * (exit 2): a build is not a source file.
 *
 * The same files give the same zip: the entries are sorted and their dates are set to the date of the plugin's
 * main file, so two runs can be compared.
 */
import { execFileSync } from 'node:child_process';
import { copyFileSync, existsSync, mkdirSync, mkdtempSync, readFileSync, readdirSync, renameSync, statSync, utimesSync } from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const tools = path.dirname(fileURLToPath(import.meta.url));
const repository = path.resolve(tools, '..');
const wordpress = repository;

const args = process.argv.slice(2);
const listOnly = args.includes('--list');
const outArg = (args.find((a) => a.startsWith('--out=')) || '').slice(6);
const pluginArg = (args.find((a) => a.startsWith('--plugin=')) || '--plugin=free').slice(9);

const LICENCES = ['license.txt', 'LICENSE', 'LICENSE.txt'];
const PLUGINS = {
	free: {
		slug: 'wpbun-ai-builder',
		main: 'wpbun-ai-builder.php',
		constant: 'WPBUN_AI_BUILDER_VERSION',
		folders: [
			{ folder: 'includes', keep: (file) => file.endsWith('.php') },
			{ folder: 'assets/build', keep: () => true },
			{ folder: 'assets/data', keep: () => true },
			{ folder: 'assets/fonts', keep: (file) => /\.(woff2|txt)$/.test(file) },
			{ folder: 'assets/images/ai-apps', keep: (file) => file.endsWith('.svg') },
			// The screens' own pictures next to it: the wordmark of the top bar, the welcome banner's picture.
			{ folder: 'assets/images', keep: (file) => /^assets\/images\/[^/]+\.(svg|webp)$/.test(file) },
			{ folder: 'languages', keep: (file) => /\.(pot|po|mo|json|php)$/.test(file) },
			{ folder: 'designs', keep: () => true },
		],
	},
};

if (pluginArg !== 'free') {
	stop(2, 'usage: package-plugin.mjs [--plugin=free] --out=<folder outside the repository> | --list');
}
const chosen = ['free'];

/** Every file under a folder of a plugin, as paths from the plugin's folder, without dot files. */
function walk(root, folder) {
	const from = path.join(root, folder);
	if (!existsSync(from)) {
		return [];
	}
	const out = [];
	for (const name of readdirSync(from).sort()) {
		if (name.startsWith('.')) {
			continue;
		}
		const relative = `${folder}/${name}`;
		if (statSync(path.join(root, relative)).isDirectory()) {
			out.push(...walk(root, relative));
		} else {
			out.push(relative);
		}
	}
	return out;
}

function stop(code, message) {
	console.error(message);
	process.exit(code);
}

/** Run one of the checks; its own words are shown when it fails. */
function check(command, commandArgs, what) {
	try {
		execFileSync(command, commandArgs, { cwd: repository, stdio: ['ignore', 'pipe', 'pipe'] });
	} catch (error) {
		stop(1, `${what} is stale, so no zip was made:\n${String(error.stdout || '')}${String(error.stderr || '')}`);
	}
}

/** A field of a plugin header. */
function field(text, name) {
	const quoted = name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
	return (text.match(new RegExp(`^[ \\t\\/*#@]*${quoted}:\\s*(\\S+)\\s*$`, 'mi')) || [])[1];
}

/** The files of one plugin, its version, and what is left out; stops on a version that does not agree. */
function read(key) {
	const about = PLUGINS[key];
	const root = path.join(wordpress, about.slug);
	const files = [
		...[about.main, 'uninstall.php', 'readme.txt', ...LICENCES].filter((file) => existsSync(path.join(root, file))),
		...about.folders.flatMap(({ folder, keep }) => walk(root, folder).filter(keep)),
	].sort();
	const all = [...readdirSync(root).filter((name) => !name.startsWith('.') && statSync(path.join(root, name)).isFile()), ...walk(root, 'includes'), ...walk(root, 'assets'), ...walk(root, 'languages')];
	const leftOut = all.filter((file) => !files.includes(file));

	const main = readFileSync(path.join(root, about.main), 'utf8');
	const version = field(main, 'Version');
	const constant = (main.match(new RegExp(`define\\( '${about.constant}', '([^']+)' \\)`)) || [])[1];
	const stable = field(readFileSync(path.join(root, 'readme.txt'), 'utf8'), 'Stable tag');
	if (!version || !/^\d+\.\d+\.\d+$/.test(version) || version !== constant || version !== stable) {
		stop(1, `${about.slug}: the version is not one X.Y.Z in its header (${version}), its constant (${constant}) and readme.txt (${stable}).`);
	}
	{
		// Nothing of Pro in the free plugin's zip.
		const pro = files.filter((file) => /^includes\/(templates|addons|pro)\//.test(file) || /class-wpbun-ai-builder-(signature|package|account-connect|settings-connection|ai-key)\.php$/.test(file) || /^assets\/build\/(templates|addons|settings-pro)\.js$|^assets\/build\/addon-sections\.css$/.test(file));
		const signing = files.filter((file) => file.endsWith('.php') && /sodium_crypto_sign_verify_detached/.test(readFileSync(path.join(root, file), 'utf8')));
		if (pro.length || signing.length) {
			stop(1, `The free plugin's zip would hold parts of Pro: ${[...pro, ...signing].join(', ')}`);
		}
	}
	const bytes = files.reduce((sum, file) => sum + statSync(path.join(root, file)).size, 0);
	return { key, about, root, files, leftOut, version, bytes };
}

const plugins = chosen.map(read);

if (listOnly) {
	for (const { about, files, leftOut, version, bytes } of plugins) {
		console.log(`== ${about.slug} ${version}`);
		console.log(files.map((file) => `${about.slug}/${file}`).join('\n'));
		console.log(`\n${about.slug}: ${files.length} files in (${bytes} bytes before compression), ${leftOut.length} left out (assets/src and what is on no list).\n`);
	}
	process.exit(0);
}
if (!outArg) {
	stop(2, 'usage: package-plugin.mjs [--plugin=free] --out=<folder outside the repository> | --list');
}
const out = path.resolve(outArg);
if (out === repository || out.startsWith(repository + path.sep)) {
	stop(2, `${out} is inside the repository. Give a folder outside it: a build is not a source file.`);
}

check('php', [path.join(tools, 'build-classmap.php'), '--check'], 'includes/classmap.php');
check('node', [path.join(tools, 'build-plugin-assets.mjs'), '--check'], 'assets/build/');
for (const { root, files, about } of plugins) {
	for (const file of files.filter((name) => name.endsWith('.php'))) {
		try {
			execFileSync('php', ['-l', path.join(root, file)], { stdio: ['ignore', 'pipe', 'pipe'] });
		} catch (error) {
			stop(1, `${about.slug}/${file} does not parse, so no zip was made:\n${String(error.stdout || '')}${String(error.stderr || '')}`);
		}
	}
}

mkdirSync(out, { recursive: true });
for (const { about, root, files, leftOut, version } of plugins) {
	const SLUG = about.slug;
	// The files are copied into a folder of their own, so the zip holds one folder named after the plugin.
	const stage = mkdtempSync(path.join(os.tmpdir(), `${SLUG}-package-`));
	const date = statSync(path.join(root, about.main)).mtime;
	for (const file of files) {
		const to = path.join(stage, SLUG, file);
		mkdirSync(path.dirname(to), { recursive: true });
		copyFileSync(path.join(root, file), to);
		utimesSync(to, date, date);
	}
	const zip = path.join(out, `${SLUG}-${version}.zip`);
	const fresh = path.join(stage, `${SLUG}.zip`);
	// -X: no extra fields (owner, times of access); -@: the names come sorted on standard input.
	execFileSync('zip', ['-X', '-q', '-@', fresh], { cwd: stage, input: files.map((file) => `${SLUG}/${file}`).join('\n') + '\n' });
	if (existsSync(zip)) {
		renameSync(zip, `${zip}.before-${Date.now()}`);
	}
	copyFileSync(fresh, zip);

	const listed = execFileSync('unzip', ['-Z1', zip], { encoding: 'utf8' }).split('\n').filter((line) => line && !line.endsWith('/'));
	const wrong = listed.filter((name) => !name.startsWith(`${SLUG}/`) || /(^|\/)\.|assets\/src\/|(^|\/)(tests?|tools|node_modules)\//.test(name));
	if (listed.length !== files.length || wrong.length) {
		stop(1, `${SLUG}: the zip does not hold what was asked for (${listed.length} of ${files.length} files; not allowed: ${wrong.join(', ') || 'none'}).`);
	}
	console.log(`${zip}`);
	console.log(`${files.length} files (${leftOut.length} left out), ${statSync(zip).size} bytes, version ${version}.`);
	console.log(`The staging copy is in ${stage}.`);
}
