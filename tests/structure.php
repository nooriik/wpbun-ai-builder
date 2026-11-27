<?php
/**
 * The structure of the plugin, WPBun AI Builder (wpbun-ai-builder/): how long a file and a function may be, where a
 * file may sit, which folder may name classes of which, that the plugin names no class or file of WPBun AI Builder
 * Pro (Pro plugs in through hooks only), and that the generated files are fresh.
 *
 *   php tests/structure.php             check
 *   php tests/structure.php --update    tighten the baseline: drop what is now inside the limits, lower
 *                                                 what shrank. It never raises a number and never adds an entry.
 *   php tests/structure.php --seed      write the baseline from the files as they are. Only for the first
 *                                                 run and for a move of files with no other change; say so in review.
 *
 * tests/run.php runs this file as one of its groups. It needs no WordPress.
 *
 * The limits: 400 lines for a PHP or JavaScript source file, 300 for a stylesheet, 60 for a function or method.
 * Generated files are not counted. A script is written in parts (assets/src) that a tool joins (assets/build): a
 * part is held to the file limit, and its functions are measured where they are written: the parts of a bundle are
 * read one after the other, as the tool joins them, so a function that runs over the end of a part is seen too, and
 * each is reported under the part it starts in. The modules of assets/src/ui/ are shared: a bundle may use only the
 * ones it lists. The refactor is under way, so structure-baseline.json lists what is still over a
 * limit, with its size. A listed file or function may not grow, nothing new may go over a limit, and an entry that
 * no longer applies must be removed (`--update`). The baseline ends empty.
 */

if ( PHP_SAPI !== 'cli' ) {
	exit( 1 );
}

error_reporting( E_ALL );
ini_set( 'display_errors', '1' );
set_error_handler(
	static function ( int $level, string $message, string $file, int $line ): bool {
		throw new ErrorException( $message, 0, $level, $file, $line );
	}
);

require_once __DIR__ . '/lib/plugin.php';

const WPBUN_STRUCTURE_LIMITS = array(
	'php'      => 400,
	'js'       => 400,
	'css'      => 300,
	'function' => 60,
);

/** Generated files: not counted, and not held to the limits. */
const WPBUN_STRUCTURE_GENERATED = array(
	'#^includes/classmap\.php$#',
	'#^assets/build/#',
	'#^assets/data/admin-brief-data\.json$#',
	// The designs the plugin ships: copied from what the download path installs (tools/bundle-designs.php).
	'#^designs/#',
);

/** The parts of the scripts: their length is counted here, their functions bundle by bundle (see the measure). */
const WPBUN_STRUCTURE_PARTS = '#^assets/src/#';

/**
 * The plugin: its folder, what its paths start with here, its main file and its loader.
 */
const WPBUN_STRUCTURE_PLUGINS = array(
	'free' => array(
		'folder' => 'wpbun-ai-builder',
		'prefix' => '',
		'main'   => 'wpbun-ai-builder.php',
		'loader' => 'WPBun_AI_Builder_Autoload',
		'file'   => 'includes/core/class-wpbun-ai-builder-autoload.php',
	),
);

/**
 * The folders of includes/ of each plugin, each with its rank. A class may name classes of its own folder, of a
 * folder of its plugin with the same rank, or of a lower rank: never of a higher one. A class of Pro may name any
 * class of the free plugin; a file of the free plugin names no class of Pro.
 */
const WPBUN_STRUCTURE_FOLDERS = array(
	'free' => array(
		'core'         => 0,
		'support'      => 0,
		'design'       => 1,
		'instructions' => 2,
		'protocol2'    => 2,
		'build'        => 2,
		'clone'        => 2,
		'popups'       => 2,
		'edit'         => 3,
		'history'      => 3,
		'seo'          => 4,
		'blog'         => 4,
		'dynamic'      => 4,
		'contact-form' => 4,
		'settings'     => 4,
		'wizard'       => 5,
		'admin'        => 5,
		'mcp'          => 5,
		'transfer'     => 5,
		'rest'         => 6,
	),
);

/** The folder of one plugin. */
function wpbun_structure_root( string $plugin ): string {
	return 'free' === $plugin ? wpbun_plugin_dir() : wpbun_pro_dir();
}

/**
 * The classes of one plugin: class name => absolute file.
 *
 * @return array<string, string>
 */
function wpbun_structure_classmap( string $plugin ): array {
	return 'free' === $plugin ? wpbun_plugin_classmap_in( wpbun_plugin_dir() ) : wpbun_pro_classmap();
}

/**
 * Every file of the free plugin that names a class of WPBun AI Builder Pro (in code or in a string; comments do not
 * count). Pro plugs in through the free plugin's hooks, so the free plugin runs, and is published, alone.
 *
 * @return string[]
 */
function wpbun_structure_pro_names(): array {
	$root  = wpbun_plugin_dir();
	$pro   = wpbun_structure_classmap( 'pro' );
	$found = array();
	foreach ( wpbun_structure_files( 'free' ) as $relative ) {
		if ( '.php' !== substr( $relative, -4 ) || 0 === strpos( $relative, 'designs/' ) || 'includes/classmap.php' === $relative ) {
			continue;
		}
		preg_match_all( '/\bWPBun_AI_Builder_[A-Za-z0-9_]+\b/', wpbun_structure_code( $root . '/' . $relative ), $named );
		foreach ( array_unique( $named[0] ) as $class ) {
			if ( isset( $pro[ $class ] ) ) {
				$found[] = $relative . ' -> ' . $class;
			}
		}
	}
	// The scripts too: a part of the free plugin's assets names no bundle, handle or file of Pro.
	foreach ( wpbun_structure_files( 'free' ) as $relative ) {
		// The one exception: Tailwind reads Pro's files too, so admin-tw.css has the classes of Pro's screens.
		if ( 'assets/src/admin-tw/tailwind.config.js' === $relative ) {
			continue;
		}
		if ( 0 === strpos( $relative, 'assets/src/' ) && 1 === preg_match( '/wpbun-ai-builder-pro|settings-pro\.js|templates\.js|addons\.js/', (string) file_get_contents( $root . '/' . $relative ) ) ) {
			$found[] = $relative . ' names a file of Pro';
		}
	}

	return $found;
}

/** The PHP code of a file without its comments. */
function wpbun_structure_code( string $file ): string {
	$code = '';
	foreach ( token_get_all( (string) file_get_contents( $file ) ) as $token ) {
		$code .= is_array( $token ) ? ( in_array( $token[0], array( T_COMMENT, T_DOC_COMMENT ), true ) ? ' ' : $token[1] ) : $token;
	}

	return $code;
}

/** Where a file of a plugin may be. Anything else fails (a stray folder, a file dropped in the wrong place). */
function wpbun_structure_allowed( string $plugin ): array {
	$folders = implode( '|', array_map( 'preg_quote', array_keys( WPBUN_STRUCTURE_FOLDERS[ $plugin ] ) ) );
	$common  = array(
		'#^(' . preg_quote( WPBUN_STRUCTURE_PLUGINS[ $plugin ]['main'], '#' ) . '|uninstall\.php|readme\.txt)$#',
		'#^includes/classmap\.php$#',
		'#^includes/(' . $folders . ')/class-wpbun-ai-builder-[a-z0-9-]+\.php$#',
		'#^includes/(' . $folders . ')/views/[a-z0-9-]+\.php$#',
		'#^assets/src/[a-z0-9-]+/[a-z0-9-]+\.(js|css)$#',
		'#^assets/src/bundles\.json$#',
		'#^assets/build/[a-z0-9-]+\.(js|css)$#',
		'#^languages/[A-Za-z0-9_.-]+\.(pot|po|mo|json|php)$#',
	);
	if ( 'pro' === $plugin ) {
		return $common;
	}

	return array_merge(
		$common,
		array(
			'#^assets/src/admin-tw/tailwind\.config\.js$#',
			'#^assets/data/[a-z0-9-]+\.(json|svg)$#',
			'#^assets/fonts/[a-z0-9-]+\.(woff2|txt)$#',
			'#^assets/images/ai-apps/(claude|claude-code|chatgpt|grok)\.svg$#',
			'#^assets/images/wpbun\.svg$#',
			'#^assets/images/welcome-edit-with-ai\.webp$#',
			// The designs the plugin ships (tools/bundle-designs.php), and where their photos come from.
			'#^designs/CREDITS\.txt$#',
			'#^designs/(base|local-service-volt)/[A-Za-z0-9_./-]+\.(php|json|css|js|svg|jpg|webp|png|woff2|txt)$#',
		)
	);
}

/**
 * Every file of a plugin, relative to its folder. The repository's own folder (.git) is not part of the plugin.
 *
 * @return string[]
 */
function wpbun_structure_files( string $plugin ): array {
	$root = wpbun_structure_root( $plugin );
	$out  = array();
	$walk = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $walk as $file ) {
		$relative = str_replace( '\\', '/', substr( $file->getPathname(), strlen( $root ) + 1 ) );
		if ( $file->isFile() && 0 !== strpos( $relative, '.git/' ) && '.gitignore' !== $relative && '.DS_Store' !== basename( $relative ) ) {
			$out[] = $relative;
		}
	}
	sort( $out );

	return $out;
}

function wpbun_structure_generated( string $relative ): bool {
	foreach ( WPBUN_STRUCTURE_GENERATED as $pattern ) {
		if ( 1 === preg_match( $pattern, $relative ) ) {
			return true;
		}
	}

	return false;
}

/** The lines of a file: what `wc -l` counts, plus a last line without a line break. */
function wpbun_structure_lines( string $text ): int {
	return substr_count( $text, "\n" ) + ( '' !== $text && "\n" !== substr( $text, -1 ) ? 1 : 0 );
}

/**
 * The named functions and methods of a PHP file, each with the lines from its `function` to its closing brace.
 * A function inside a function (a closure, an anonymous class) is part of the one around it.
 *
 * @param string $code The source.
 * @return array<string, int> `Class::method` or `function` => lines.
 */
function wpbun_structure_php_functions( string $code ): array {
	$tokens = token_get_all( $code );
	$count  = count( $tokens );
	$out    = array();
	$class  = '';
	$open   = array( T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES );
	for ( $i = 0; $i < $count; $i++ ) {
		$token = $tokens[ $i ];
		if ( is_array( $token ) && in_array( $token[0], array( T_CLASS, T_INTERFACE, T_TRAIT ), true ) ) {
			$next = $i + 1;
			while ( $next < $count && is_array( $tokens[ $next ] ) && T_WHITESPACE === $tokens[ $next ][0] ) {
				++$next;
			}
			if ( $next < $count && is_array( $tokens[ $next ] ) && T_STRING === $tokens[ $next ][0] ) {
				$class = $tokens[ $next ][1];
			}
			continue;
		}
		if ( ! is_array( $token ) || T_FUNCTION !== $token[0] ) {
			continue;
		}
		$next = $i + 1;
		while ( $next < $count && ( ( is_array( $tokens[ $next ] ) && T_WHITESPACE === $tokens[ $next ][0] ) || '&' === $tokens[ $next ] || ( is_array( $tokens[ $next ] ) && '&' === $tokens[ $next ][1] ) ) ) {
			++$next;
		}
		if ( $next >= $count || ! is_array( $tokens[ $next ] ) || T_STRING !== $tokens[ $next ][0] ) {
			continue; // A closure.
		}
		$name  = ( '' === $class ? '' : $class . '::' ) . $tokens[ $next ][1];
		$start = $token[2];
		$line  = $start;
		$depth = 0;
		$body  = false;
		for ( $j = $next + 1; $j < $count; $j++ ) {
			$inner = $tokens[ $j ];
			if ( is_array( $inner ) ) {
				$line = $inner[2] + substr_count( $inner[1], "\n" );
				if ( in_array( $inner[0], $open, true ) ) {
					++$depth;
				}
				continue;
			}
			if ( ';' === $inner && ! $body ) {
				break; // An abstract or interface method: no body.
			}
			if ( '{' === $inner ) {
				++$depth;
				$body = true;
			} elseif ( '}' === $inner ) {
				--$depth;
				if ( $body && 0 === $depth ) {
					break;
				}
			}
		}
		if ( $body ) {
			$key = $name;
			for ( $n = 2; isset( $out[ $key ] ); $n++ ) {
				$key = $name . '#' . $n;
			}
			$out[ $key ] = $line - $start + 1;
			$i           = $j;
		}
	}

	return $out;
}

/**
 * The named functions of a JavaScript file, each with the lines from its `function` to its closing brace: a
 * declaration (`function name(`), or one given a name where it is written (`name = function (`, `name: function (`).
 * A function with no name (the file's own wrapper, a callback) is part of the one around it. Every named function is
 * counted, also one inside another.
 *
 * The scanner knows strings, template strings, comments and regular expressions well enough for the plugin's own
 * scripts; it is not a parser.
 *
 * @param string $code The source.
 * @return array<string, int> name => lines.
 */
function wpbun_structure_js_functions( string $code ): array {
	$out = array();
	foreach ( wpbun_structure_js_functions_at( $code ) as $found ) {
		$key = $found[0];
		for ( $n = 2; isset( $out[ $key ] ); $n++ ) {
			$key = $found[0] . '#' . $n;
		}
		$out[ $key ] = $found[2];
	}

	return $out;
}

/**
 * The same, with the line each function starts on, in the order they end.
 *
 * @param string $code The source.
 * @return array<int, array{0: string, 1: int, 2: int}> name, first line, lines.
 */
function wpbun_structure_js_functions_at( string $code ): array {
	$length = strlen( $code );
	$out    = array();
	$stack  = array(); // Open braces: null, or array( name, first line ) for the brace that opens a named function.
	$line   = 1;
	$last   = ''; // The last character of code that was not white space: tells a division from a regular expression.
	$word   = ''; // The last word of code.
	$wait   = null; // A named function whose `{` has not come yet.
	$parens = 0;
	$i      = 0;
	while ( $i < $length ) {
		$c = $code[ $i ];
		if ( "\n" === $c ) {
			++$line;
			++$i;
			continue;
		}
		if ( ' ' === $c || "\t" === $c || "\r" === $c ) {
			++$i;
			continue;
		}
		$two = substr( $code, $i, 2 );
		if ( '//' === $two ) {
			$end = strpos( $code, "\n", $i );
			$i   = false === $end ? $length : $end;
			continue;
		}
		if ( '/*' === $two ) {
			$end   = strpos( $code, '*/', $i + 2 );
			$end   = false === $end ? $length : $end + 2;
			$line += substr_count( $code, "\n", $i, $end - $i );
			$i     = $end;
			continue;
		}
		if ( '"' === $c || "'" === $c || '`' === $c ) {
			$j = $i + 1;
			while ( $j < $length && $code[ $j ] !== $c ) {
				if ( '\\' === $code[ $j ] ) {
					++$j;
				}
				if ( $j < $length && "\n" === $code[ $j ] ) {
					++$line;
				}
				++$j;
			}
			$i    = $j + 1;
			$last = $c;
			$word = '';
			continue;
		}
		if ( '/' === $c && ( '' === $last || false !== strpos( '(,=:[!&|?{};+-*%<>~^', $last ) || in_array( $word, array( 'return', 'typeof', 'case', 'in', 'of', 'void', 'delete', 'do', 'else' ), true ) ) ) {
			$j     = $i + 1;
			$class = false;
			while ( $j < $length && "\n" !== $code[ $j ] && ( '/' !== $code[ $j ] || $class ) ) {
				if ( '\\' === $code[ $j ] ) {
					++$j;
				} elseif ( '[' === $code[ $j ] ) {
					$class = true;
				} elseif ( ']' === $code[ $j ] ) {
					$class = false;
				}
				++$j;
			}
			$i    = $j + 1;
			$last = '/';
			$word = '';
			continue;
		}
		if ( 1 === preg_match( '/[A-Za-z0-9_$]/', $c ) ) {
			$j = $i;
			while ( $j < $length && 1 === preg_match( '/[A-Za-z0-9_$]/', $code[ $j ] ) ) {
				++$j;
			}
			$found = substr( $code, $i, $j - $i );
			if ( 'function' === $found ) {
				$name = '';
				if ( 1 === preg_match( '/\G\s*\*?\s*([A-Za-z_$][A-Za-z0-9_$]*)\s*\(/', $code, $m, 0, $j ) ) {
					$name = $m[1];
				} elseif ( 1 === preg_match( '/([A-Za-z_$][A-Za-z0-9_$.]*)\s*[=:]\s*(?:async\s+)?$/', substr( $code, max( 0, $i - 120 ), min( 120, $i ) ), $m ) ) {
					$name = $m[1];
				}
				if ( '' !== $name ) {
					$wait = array( $name, $line, $parens );
				}
			}
			$word = $found;
			$last = 'a';
			$i    = $j;
			continue;
		}
		if ( '(' === $c ) {
			++$parens;
		} elseif ( ')' === $c ) {
			--$parens;
		} elseif ( '{' === $c ) {
			if ( null !== $wait && $parens === $wait[2] ) {
				$stack[] = array( $wait[0], $wait[1] );
				$wait    = null;
			} else {
				$stack[] = null;
			}
		} elseif ( '}' === $c ) {
			$top = array_pop( $stack );
			if ( is_array( $top ) ) {
				$out[] = array( $top[0], $top[1], $line - $top[1] + 1 );
			}
		}
		$last = $c;
		$word = '';
		++$i;
	}

	return $out;
}

/**
 * The scripts of assets/src/bundles.json: `bundle => parts`, the parts relative to assets/src/.
 *
 * @return array<string, string[]>
 */
function wpbun_structure_scripts( string $plugin ): array {
	$manifest = json_decode( (string) file_get_contents( wpbun_structure_root( $plugin ) . '/assets/src/bundles.json' ), true );
	$out      = array();
	foreach ( is_array( $manifest ) ? $manifest : array() as $bundle => $parts ) {
		if ( '.js' === substr( (string) $bundle, -3 ) && is_array( $parts ) ) {
			$out[ $bundle ] = array_values( array_map( 'strval', $parts ) );
		}
	}

	return $out;
}

/**
 * The functions over the limit in the parts of the scripts. The parts of a bundle are read as one text, in the
 * order of the manifest, so a function that starts in one part and ends in another is measured whole; each function
 * is named under the part it starts in. A shared part (assets/src/ui/) gives the same entry from every bundle.
 *
 * A bundle of Pro may list the free plugin's shared modules (ui/): they are read from the free plugin.
 *
 * @return array<string, int> `assets/src/<part>::<name>` => lines, the part with its plugin's prefix.
 */
function wpbun_structure_script_functions( string $plugin ): array {
	$out = array();
	foreach ( wpbun_structure_scripts( $plugin ) as $parts ) {
		$code   = '';
		$starts = array(); // First line of each part in the joined text.
		$line   = 1;
		foreach ( $parts as $part ) {
			$text            = (string) @file_get_contents( wpbun_structure_part( $plugin, $part ) ); // phpcs:ignore
			$starts[ $part ] = $line;
			$line           += substr_count( $text, "\n" );
			$code           .= $text;
		}
		$seen = array();
		foreach ( wpbun_structure_js_functions_at( $code ) as $found ) {
			$in = '';
			foreach ( $starts as $part => $first ) {
				if ( $first <= $found[1] ) {
					$in = $part;
				}
			}
			$key = ( 0 === strpos( $in, 'ui/' ) ? '' : WPBUN_STRUCTURE_PLUGINS[ $plugin ]['prefix'] ) . 'assets/src/' . $in . '::' . $found[0];
			$n   = $seen[ $key ] = ( $seen[ $key ] ?? 0 ) + 1;
			if ( $found[2] > WPBUN_STRUCTURE_LIMITS['function'] ) {
				$out[ $key . ( $n > 1 ? '#' . $n : '' ) ] = $found[2];
			}
		}
	}

	return $out;
}

/** The file of one part of a bundle: the shared modules (ui/) are the free plugin's. */
function wpbun_structure_part( string $plugin, string $part ): string {
	return ( 0 === strpos( $part, 'ui/' ) ? wpbun_plugin_dir() : wpbun_structure_root( $plugin ) ) . '/assets/src/' . $part;
}

/**
 * What a bundle does with the shared modules of assets/src/ui/ that it should not. A module `ui/<name>.js` gives
 * one object, `ui<Name>` (`ui/dom.js` gives `uiDom`), and a bundle that lists a module is wrapped by `ui/open.js`
 * and `ui/close.js`, so the object stays the bundle's own. A bundle may name only the objects of the modules it
 * lists, lists none it does not name, and lists a module after the modules that module names.
 *
 * @return string[]
 */
function wpbun_structure_ui_problems(): array {
	$src      = wpbun_plugin_dir() . '/assets/src/';
	$bundles  = array();
	foreach ( array_keys( WPBUN_STRUCTURE_PLUGINS ) as $plugin ) {
		foreach ( wpbun_structure_scripts( $plugin ) as $bundle => $parts ) {
			$bundles[ WPBUN_STRUCTURE_PLUGINS[ $plugin ]['prefix'] . $bundle ] = array( $plugin, $parts );
		}
	}
	$problems = array();
	$objects  = array();
	$used     = array();
	foreach ( (array) glob( $src . 'ui/*.js' ) as $file ) {
		$name = basename( (string) $file, '.js' );
		if ( 'open' === $name || 'close' === $name ) {
			continue;
		}
		$object                     = 'ui' . str_replace( ' ', '', ucwords( str_replace( '-', ' ', $name ) ) );
		$objects[ 'ui/' . $name . '.js' ] = $object;
		if ( 1 !== preg_match( '/^var ' . $object . ' = \( function \(\) \{$/m', (string) file_get_contents( (string) $file ) ) ) {
			$problems[] = 'assets/src/ui/' . $name . '.js does not give `var ' . $object . ' = ( function () {`';
		}
	}
	foreach ( $bundles as $bundle => list( $plugin, $parts ) ) {
		$listed = array_values( array_filter( $parts, static fn ( string $part ): bool => 0 === strpos( $part, 'ui/' ) ) );
		$count  = count( $listed );
		if ( 0 === $count ) {
			$listed = array();
		} elseif ( 'ui/open.js' !== $parts[0] || 'ui/close.js' !== $parts[ count( $parts ) - 1 ] || array_slice( $parts, 0, $count - 1 ) !== array_slice( $listed, 0, $count - 1 ) ) {
			$problems[] = $bundle . ': the shared modules come first, after ui/open.js, and ui/close.js comes last';
		}
		$before = array();
		foreach ( $parts as $part ) {
			$code = (string) @file_get_contents( wpbun_structure_part( $plugin, $part ) ); // phpcs:ignore
			foreach ( $objects as $module => $object ) {
				if ( $module === $part || 1 !== preg_match( '/\b' . $object . '\./', $code ) ) {
					continue;
				}
				$used[ $bundle ][ $module ] = true;
				if ( ! in_array( $module, $before, true ) ) {
					$problems[] = $bundle . ': ' . $part . ' names ' . $object . ', and ' . $module . ' is not listed before it';
				}
			}
			$before[] = $part;
		}
		foreach ( $listed as $module ) {
			if ( isset( $objects[ $module ] ) && ! isset( $used[ $bundle ][ $module ] ) ) {
				$problems[] = $bundle . ' lists ' . $module . ' and never names ' . $objects[ $module ];
			}
		}
	}

	return $problems;
}

/**
 * What the files are today: the sizes over a limit, and the classes named against the direction of the folders.
 *
 * @return array `files`: path => lines. `functions`: `path::name` => lines. `direction`: `path -> Class` strings.
 *               `layout`: files that are where no file may be.
 */
function wpbun_structure_measure(): array {
	$files     = array();
	$functions = array();
	$layout    = array();
	foreach ( WPBUN_STRUCTURE_PLUGINS as $plugin => $about ) {
		$root    = wpbun_structure_root( $plugin );
		$allowed = wpbun_structure_allowed( $plugin );
		foreach ( wpbun_structure_files( $plugin ) as $relative ) {
			$fits = false;
			foreach ( $allowed as $pattern ) {
				$fits = $fits || 1 === preg_match( $pattern, $relative );
			}
			if ( ! $fits ) {
				$layout[] = $about['prefix'] . $relative;
			}
			$kind = strtolower( pathinfo( $relative, PATHINFO_EXTENSION ) );
			if ( ! isset( WPBUN_STRUCTURE_LIMITS[ $kind ] ) || wpbun_structure_generated( $relative ) ) {
				continue;
			}
			$code  = (string) file_get_contents( $root . '/' . $relative );
			$lines = wpbun_structure_lines( $code );
			if ( $lines > WPBUN_STRUCTURE_LIMITS[ $kind ] ) {
				$files[ $about['prefix'] . $relative ] = $lines;
			}
			$found = array();
			if ( 'php' === $kind ) {
				$found = wpbun_structure_php_functions( $code );
			} elseif ( 'js' === $kind && 1 !== preg_match( WPBUN_STRUCTURE_PARTS, $relative ) ) {
				$found = wpbun_structure_js_functions( $code );
			}
			foreach ( $found as $name => $size ) {
				if ( $size > WPBUN_STRUCTURE_LIMITS['function'] ) {
					$functions[ $about['prefix'] . $relative . '::' . $name ] = $size;
				}
			}
		}
		$functions += wpbun_structure_script_functions( $plugin );
	}

	// Direction: the plugin and folder of each class, and the classes its file names in code or in a string (a
	// callback, a class_exists). Comments do not count. A class of Pro naming one of the free plugin is no step
	// against the direction; the free plugin naming Pro is the check of its own (wpbun_structure_pro_names()).
	$where = array();
	foreach ( array_keys( WPBUN_STRUCTURE_PLUGINS ) as $plugin ) {
		$root = wpbun_structure_root( $plugin );
		foreach ( wpbun_structure_classmap( $plugin ) as $class => $file ) {
			$relative        = substr( $file, strlen( $root . '/includes/' ) );
			$where[ $class ] = array( $plugin, false === strpos( $relative, '/' ) ? '' : substr( $relative, 0, (int) strpos( $relative, '/' ) ), $file );
		}
	}
	$direction = array();
	foreach ( $where as $class => list( $plugin, $from, $file ) ) {
		$ranks = WPBUN_STRUCTURE_FOLDERS[ $plugin ];
		if ( ! isset( $ranks[ $from ] ) ) {
			continue; // A folder the layout check reports.
		}
		preg_match_all( '/\bWPBun_AI_Builder_[A-Za-z0-9_]+\b/', wpbun_structure_code( $file ), $named );
		foreach ( array_unique( $named[0] ) as $other ) {
			if ( ! isset( $where[ $other ] ) || $where[ $other ][0] !== $plugin ) {
				continue;
			}
			$to = $where[ $other ][1];
			if ( ! isset( $ranks[ $to ] ) || $to === $from ) {
				continue;
			}
			if ( $ranks[ $to ] > $ranks[ $from ] ) {
				$direction[] = WPBUN_STRUCTURE_PLUGINS[ $plugin ]['prefix'] . substr( $file, strlen( wpbun_structure_root( $plugin ) ) + 1 ) . ' -> ' . $other;
			}
		}
	}
	sort( $direction );
	ksort( $files );
	ksort( $functions );

	return array(
		'files'     => $files,
		'functions' => $functions,
		'direction' => $direction,
		'layout'    => $layout,
	);
}

$baseline_file = __DIR__ . '/structure-baseline.json';
$baseline      = array(
	'files'     => array(),
	'functions' => array(),
	'direction' => array(),
);
if ( is_file( $baseline_file ) ) {
	$read = json_decode( (string) file_get_contents( $baseline_file ), true );
	foreach ( array_keys( $baseline ) as $part ) {
		$baseline[ $part ] = is_array( $read[ $part ] ?? null ) ? $read[ $part ] : array();
	}
}
$now = wpbun_structure_measure();

$write = static function ( array $data ) use ( $baseline_file ): void {
	$out = array(
		'about'     => 'What is still over a limit of tests/structure.php (400 lines a PHP or JS file, 300 a stylesheet, 60 a function) or names a class against the direction of the folders. Nothing listed may grow and nothing may be added. Tighten with: php tests/structure.php --update',
		'files'     => $data['files'],
		'functions' => $data['functions'],
		'direction' => array_values( $data['direction'] ),
	);
	file_put_contents( $baseline_file, json_encode( $out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n" );
};

$mode = $argv[1] ?? '';
if ( '--seed' === $mode ) {
	$write( $now );
	echo 'Wrote structure-baseline.json: ' . count( $now['files'] ) . ' files, ' . count( $now['functions'] ) . ' functions, ' . count( $now['direction'] ) . " references against the direction.\n";
	exit( 0 );
}
if ( '--update' === $mode ) {
	$next = array(
		'files'     => array(),
		'functions' => array(),
		'direction' => array_values( array_intersect( $baseline['direction'], $now['direction'] ) ),
	);
	foreach ( array( 'files', 'functions' ) as $part ) {
		foreach ( $baseline[ $part ] as $name => $size ) {
			if ( isset( $now[ $part ][ $name ] ) ) {
				$next[ $part ][ $name ] = min( (int) $size, $now[ $part ][ $name ] );
			}
		}
	}
	$write( $next );
	echo 'Tightened structure-baseline.json: ' . count( $next['files'] ) . ' files, ' . count( $next['functions'] ) . ' functions, ' . count( $next['direction'] ) . " references against the direction.\n";
	exit( 0 );
}

// ---------------------------------------------------------------------- the checks

$passed = 0;
$failed = array();
function check( string $what, callable $test ): void {
	global $passed, $failed;
	try {
		$test();
		++$passed;
		echo "  ok    $what\n";
	} catch ( Throwable $e ) {
		$failed[] = $what;
		echo "  FAIL  $what\n        " . str_replace( "\n", "\n        ", $e->getMessage() ) . "\n";
	}
}
function none( array $problems, string $what ): void {
	if ( array() !== $problems ) {
		throw new RuntimeException( $what . ":\n  " . implode( "\n  ", array_slice( $problems, 0, 40 ) ) . ( count( $problems ) > 40 ? "\n  and " . ( count( $problems ) - 40 ) . ' more' : '' ) );
	}
}

echo "\nstructure: sizes, places, direction, generated files\n";

/** A size check of one kind: nothing new over the limit, nothing listed grown. */
$sizes = static function ( string $part, string $unit ) use ( $baseline, $now ): array {
	$problems = array();
	foreach ( $now[ $part ] as $name => $size ) {
		if ( ! isset( $baseline[ $part ][ $name ] ) ) {
			$problems[] = $name . ' is ' . $size . ' lines: ' . $unit;
		} elseif ( $size > (int) $baseline[ $part ][ $name ] ) {
			$problems[] = $name . ' grew from ' . $baseline[ $part ][ $name ] . ' to ' . $size . ' lines; it is on the list to be split, not to grow';
		}
	}

	return $problems;
};

check(
	'no PHP or JavaScript file is over ' . WPBUN_STRUCTURE_LIMITS['php'] . ' lines and no stylesheet over ' . WPBUN_STRUCTURE_LIMITS['css'] . ', but the ' . count( $baseline['files'] ) . ' still to be split, and none of those grew',
	static function () use ( $sizes ): void {
		none( $sizes( 'files', 'over the limit for a new file. Split it' ), 'files over the limit' );
	}
);
check(
	'no function or method is over ' . WPBUN_STRUCTURE_LIMITS['function'] . ' lines, but the ' . count( $baseline['functions'] ) . ' still to be split, and none of those grew',
	static function () use ( $sizes ): void {
		none( $sizes( 'functions', 'over the limit of ' . WPBUN_STRUCTURE_LIMITS['function'] . '. Split it' ), 'functions over the limit' );
	}
);
check(
	'the baseline lists nothing that is gone, inside its limit or smaller than listed',
	static function () use ( $baseline, $now ): void {
		$stale = array();
		foreach ( array( 'files', 'functions' ) as $part ) {
			foreach ( $baseline[ $part ] as $name => $size ) {
				if ( ! isset( $now[ $part ][ $name ] ) ) {
					$stale[] = $name . ' is no longer over the limit (or is gone)';
				} elseif ( $now[ $part ][ $name ] < (int) $size ) {
					$stale[] = $name . ' is ' . $now[ $part ][ $name ] . ' lines, the baseline says ' . $size;
				}
			}
		}
		foreach ( array_diff( $baseline['direction'], $now['direction'] ) as $gone ) {
			$stale[] = $gone . ' is no longer there';
		}
		none( $stale, 'tighten the baseline (php tests/structure.php --update)' );
	}
);
check(
	'every file of the plugin is where a file may be (' . count( wpbun_structure_files( 'free' ) ) . ')',
	static function () use ( $now ): void {
		none( $now['layout'], 'files outside the layout' );
	}
);
check(
	'a folder names classes of its own rank or lower only, but the ' . count( $baseline['direction'] ) . ' references still to be turned round',
	static function () use ( $baseline, $now ): void {
		none( array_values( array_diff( $now['direction'], $baseline['direction'] ) ), 'new references against the direction (free: core, support > design > instructions, protocol2, build, clone, popups > edit, history > seo, blog, dynamic, contact-form, settings > wizard, admin, mcp, transfer > rest; Pro: support > templates > addons, settings > admin, mcp > pro)' );
	}
);
check(
	'no script of the plugin names a file of WPBun AI Builder Pro\'s build; Pro plugs in through hooks',
	static function (): void {
		none( wpbun_structure_pro_names(), 'free files that name Pro (add a hook instead)' );
	}
);
check(
	'the classmap is the build of the class files (tools/build-classmap.php --check)',
	static function (): void {
		$output = array();
		$code   = 1;
		exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( dirname( __DIR__ ) . '/tools/build-classmap.php' ) . ' --check 2>&1', $output, $code );
		if ( 0 !== $code ) {
			throw new RuntimeException( implode( ' ', $output ) );
		}
	}
);
check(
	'the scripts and stylesheets a screen loads are the build of their parts (tools/build-plugin-assets.mjs --check)',
	static function (): void {
		$output = array();
		$code   = 1;
		exec( 'node ' . escapeshellarg( dirname( __DIR__ ) . '/tools/build-plugin-assets.mjs' ) . ' --check 2>&1', $output, $code );
		if ( 0 !== $code ) {
			throw new RuntimeException( 127 === $code ? 'node was not found: the build of the assets cannot be checked' : implode( "\n", $output ) );
		}
	}
);
check(
	'a script names only the shared modules (assets/src/ui/) its bundle lists, and lists none it does not use',
	static function (): void {
		none( wpbun_structure_ui_problems(), 'shared modules' );
	}
);
check(
	'every built script and stylesheet starts with the line that says it is generated, and every part is in a screen\'s folder',
	static function (): void {
		$problems = array();
		$free     = json_decode( (string) file_get_contents( wpbun_plugin_dir() . '/assets/src/bundles.json' ), true );
		// admin-tw.css is no bundle of the manifest: tools/build-admin-tw.mjs builds it with Tailwind.
		$free_built = ( is_array( $free ) ? $free : array() ) + array( 'admin-tw.css' => array() );
		foreach ( WPBUN_STRUCTURE_PLUGINS as $plugin => $about ) {
			$root     = wpbun_structure_root( $plugin );
			$manifest = json_decode( (string) file_get_contents( $root . '/assets/src/bundles.json' ), true );
			if ( ! is_array( $manifest ) || array() === $manifest ) {
				$problems[] = $about['prefix'] . 'assets/src/bundles.json lists no bundle';
				continue;
			}
			if ( 'free' === $plugin ) {
				$tw = (string) strtok( (string) file_get_contents( $root . '/assets/build/admin-tw.css' ), "\n" );
				if ( 0 !== strpos( $tw, '/* GENERATED by wordpress/tools/build-admin-tw.mjs ' ) || ' */' !== substr( $tw, -3 ) ) {
					$problems[] = 'assets/build/admin-tw.css does not start with the generated line';
				}
				if ( filesize( $root . '/assets/build/admin-tw.css' ) > 200 * 1024 ) {
					$problems[] = 'assets/build/admin-tw.css is over 200 KB: the content globs of assets/src/admin-tw/tailwind.config.js reach too far';
				}
			}
			foreach ( $manifest as $bundle => $parts ) {
				if ( 'pro' === $plugin && isset( $free_built[ $bundle ] ) ) {
					$problems[] = $about['prefix'] . 'assets/build/' . $bundle . ' has the name of a bundle of the free plugin';
				}
				$first = (string) strtok( (string) file_get_contents( $root . '/assets/build/' . $bundle ), "\n" );
				if ( 0 !== strpos( $first, '/* GENERATED by wordpress/tools/build-plugin-assets.mjs ' ) || ' */' !== substr( $first, -3 ) || false !== strpos( substr( $first, 2, -2 ), '*/' ) ) {
					$problems[] = $about['prefix'] . 'assets/build/' . $bundle . ' does not start with the generated line';
				}
				if ( wpbun_plugin_asset( $bundle ) !== $root . '/assets/build/' . $bundle ) {
					$problems[] = 'the tests look for ' . $bundle . ' somewhere else';
				}
			}
		}
		$assets = (string) file_get_contents( wpbun_plugin_class_file( 'assets' ) );
		if ( false === strpos( $assets, "const FOLDER = 'assets/build';" ) || false === strpos( $assets, "const DATA = 'assets/data';" ) ) {
			$problems[] = 'WPBun_AI_Builder_Assets does not serve assets/build and assets/data';
		}
		// Assets::base() is the address of the free plugin's assets/build/: a file that is no bundle of it (the icon,
		// the data) is asked by name, and Pro asks its own bundles from WPBun_AI_Builder_Pro_Assets.
		foreach ( WPBUN_STRUCTURE_PLUGINS as $plugin => $about ) {
			foreach ( wpbun_structure_files( $plugin ) as $relative ) {
				$code = '.php' === substr( $relative, -4 ) ? (string) file_get_contents( wpbun_structure_root( $plugin ) . '/' . $relative ) : '';
				if ( false === strpos( $code, 'WPBun_AI_Builder_Assets::base()' ) ) {
					continue;
				}
				preg_match_all( '#\$base\s*\.\s*\'/([^\'?]+)#', $code, $found );
				foreach ( $found[1] as $name ) {
					if ( ! isset( $free_built[ $name ] ) ) {
						$problems[] = $about['prefix'] . $relative . ' asks for ' . $name . ' in the free plugin\'s assets/build/, which is no bundle of it: use WPBun_AI_Builder_Assets::url() or WPBun_AI_Builder_Pro_Assets::url()';
					}
				}
			}
		}
		none( $problems, 'built assets' );
	}
);
foreach ( WPBUN_STRUCTURE_PLUGINS as $wpbun_plugin => $wpbun_about ) {
	check(
		'the loader of ' . $wpbun_about['folder'] . ' finds every class of its classmap, whatever the case of its name, and no other',
		static function () use ( $wpbun_plugin, $wpbun_about ): void {
			// The loader is asked in a PHP of its own: its file ends the process without ABSPATH.
			$loader = $wpbun_about['loader'];
			$code   = 'define( "ABSPATH", "/" ); require $argv[1]; $out = array(); foreach ( array_slice( $argv, 2 ) as $name ) { $out[ $name ] = ' . $loader . '::file( $name ); } ' . $loader . '::load( "Some_Other_Class" ); ' . $loader . '::load( "WPBun_AI_Builder_../x" ); echo json_encode( $out );';
			$map    = wpbun_structure_classmap( $wpbun_plugin );
			$other  = wpbun_structure_classmap( 'free' === $wpbun_plugin ? 'pro' : 'free' );
			$names  = array_keys( $map );
			// A class of the other plugin is not this loader's: it answers no file for it.
			$foreign = array_slice( array_keys( $other ), 0, 3 );
			$none    = array_merge( array( 'WPBun_AI_Builder_No_Such_Class', 'WPBun_AI_Builder_No_Such_Addon', 'Some_Other_Class' ), $foreign );
			$asked   = array_merge( $names, array_map( 'strtolower', $names ), $none );
			$output  = array();
			$status  = 1;
			$root    = wpbun_structure_root( $wpbun_plugin );
			exec( escapeshellarg( PHP_BINARY ) . ' -r ' . escapeshellarg( $code ) . ' ' . escapeshellarg( $root . '/' . $wpbun_about['file'] ) . ' ' . implode( ' ', array_map( 'escapeshellarg', $asked ) ) . ' 2>&1', $output, $status );
			$found = json_decode( implode( '', $output ), true );
			if ( 0 !== $status || ! is_array( $found ) ) {
				throw new RuntimeException( 'the loader did not run: ' . implode( ' ', $output ) );
			}
			$wrong = array();
			foreach ( $names as $class ) {
				if ( realpath( (string) $found[ $class ] ) !== realpath( $map[ $class ] ) || realpath( (string) $found[ strtolower( $class ) ] ) !== realpath( $map[ $class ] ) ) {
					$wrong[] = $class;
				}
			}
			none( $wrong, 'classes the loader does not find where the classmap says' );
			foreach ( $none as $class ) {
				if ( null !== $found[ $class ] ) {
					throw new RuntimeException( 'the loader answers a file for ' . $class );
				}
			}
			$main = (string) file_get_contents( $root . '/' . $wpbun_about['main'] );
			if ( false === strpos( $main, "/" . basename( $wpbun_about['file'] ) . "';\n" . $loader . '::register();' ) ) {
				throw new RuntimeException( $wpbun_about['main'] . ' does not load and register the loader' );
			}
		}
	);
}
check(
	'every class file is loaded through the classmap: the plugin has no require of a class file of its own',
	static function (): void {
		$found = array();
		foreach ( WPBUN_STRUCTURE_PLUGINS as $plugin => $about ) {
			foreach ( wpbun_structure_files( $plugin ) as $relative ) {
				if ( 'php' !== pathinfo( $relative, PATHINFO_EXTENSION ) ) {
					continue;
				}
				$code = wpbun_structure_code( wpbun_structure_root( $plugin ) . '/' . $relative );
				// The one allowed: the main file loads the autoloader, which cannot load itself.
				$code = str_replace( "require_once __DIR__ . '/" . $about['file'] . "';", '', $code );
				if ( 1 === preg_match( '/\b(require|include)(_once)?\b[^;]*class-wpbun-ai-builder-/', $code ) ) {
					$found[] = $about['prefix'] . $relative;
				}
			}
		}
		none( $found, 'files that require a class file by its path' );
	}
);
echo "\n" . str_repeat( '-', 60 ) . "\n";
echo $passed . ' passed, ' . count( $failed ) . ' failed' . "\n";
exit( array() === $failed ? 0 : 1 );
