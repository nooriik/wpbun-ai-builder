<?php
/**
 * The check every PHP file of a downloaded design must pass before it is installed (and before WPBun packages it).
 *
 * A design's patterns, parts and templates are PHP files that return block markup built with the helper `$h`
 * (WPBun_AI_Builder_Pattern). A package is signed by WPBun, so the signature is what makes a package trusted; this
 * check is the second wall. It reads the file's tokens, runs nothing, and accepts only the small part of PHP a
 * pattern needs:
 *
 *   - `<?php`, then `defined( 'ABSPATH' ) || exit;` as the first statement (a file opened by its address does
 *     nothing), no closing tag, no HTML outside PHP;
 *   - calls to the functions on ALLOWED_FUNCTIONS only (string, array and escaping functions), methods of `$h`
 *     only, static calls to this plugin's own classes only;
 *   - closures, and calls of a variable only when the same file made it a closure or the result of an include;
 *   - `include dirname( __DIR__ ) . '/parts/<name>.php'` and no other include or require;
 *   - none of: eval, backticks, new, class, global, goto, declare, namespace, echo, print, variable variables,
 *     superglobals, `$this`, a string or an expression called as a function, a string handed to array_map or
 *     array_filter that names a function not on the list.
 *
 * This class keeps the lists and the SVG check. The tokens of a PHP file are read by
 * WPBun_AI_Builder_Pattern_Lint_Tokens.
 *
 * Pure PHP: uses no WordPress function, so WPBun's packager and the plugin's tests run it as it is.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Token-level allow list for the PHP of a design.
 */
final class WPBun_AI_Builder_Pattern_Lint {

	/**
	 * Functions a design file may call. Lower case.
	 */
	const ALLOWED_FUNCTIONS = array(
		'__', '_n', '_x', 'abs', 'array_chunk', 'array_column', 'array_combine', 'array_fill', 'array_filter', 'array_flip',
		'array_key_exists', 'array_key_first', 'array_key_last', 'array_keys', 'array_map', 'array_merge', 'array_pad',
		'array_replace', 'array_reverse', 'array_search', 'array_slice', 'array_sum', 'array_unique', 'array_values',
		'ceil', 'class_exists', 'count', 'defined', 'dirname', 'esc_attr', 'esc_attr__', 'esc_html', 'esc_html__',
		'esc_url', 'explode', 'floatval', 'floor', 'function_exists', 'get_bloginfo', 'home_url', 'htmlspecialchars',
		'implode', 'in_array', 'intval', 'is_array', 'is_bool', 'is_float', 'is_int', 'is_numeric', 'is_scalar',
		'is_string', 'lcfirst', 'ltrim', 'max', 'mb_strlen', 'mb_strtolower', 'mb_strtoupper', 'mb_substr', 'min',
		'number_format', 'preg_match', 'preg_quote', 'preg_replace', 'preg_split', 'range', 'rawurlencode', 'round',
		'rtrim', 'sanitize_key', 'sanitize_title', 'sprintf', 'str_contains', 'str_ends_with', 'str_pad', 'str_repeat',
		'str_replace', 'str_starts_with', 'stripos', 'strlen', 'strpos', 'strrpos', 'strtolower', 'strtoupper', 'strval',
		'substr', 'trim', 'ucfirst', 'ucwords', 'urlencode', 'wp_json_encode', 'wp_strip_all_tags',
	);

	/**
	 * The plugin's classes a design may call statically: helpers that read content and write markup.
	 */
	const ALLOWED_CLASSES = array( 'WPBun_AI_Builder_Blocks', 'WPBun_AI_Builder_Content', 'WPBun_AI_Builder_Admin_Brief', 'WPBun_AI_Builder_Colour', 'WPBun_AI_Builder_Brand_Palette' );

	/**
	 * Functions that take a callable, and which argument it is (0-based).
	 */
	const CALLABLE_ARGS = array(
		'array_map'    => 0,
		'array_filter' => 1,
	);

	/**
	 * Tokens a design file never holds. Looked up by name, so a token this PHP does not know is simply absent.
	 */
	const FORBIDDEN_TOKENS = array(
		'T_EVAL', 'T_INCLUDE_ONCE', 'T_REQUIRE', 'T_REQUIRE_ONCE', 'T_GLOBAL', 'T_GOTO', 'T_DECLARE', 'T_HALT_COMPILER',
		'T_CLASS', 'T_INTERFACE', 'T_TRAIT', 'T_ENUM', 'T_NEW', 'T_NAMESPACE', 'T_ECHO', 'T_PRINT', 'T_INLINE_HTML',
		'T_CLOSE_TAG', 'T_OPEN_TAG_WITH_ECHO', 'T_CURLY_OPEN', 'T_DOLLAR_OPEN_CURLY_BRACES', 'T_NAME_QUALIFIED',
		'T_NAME_RELATIVE', 'T_ATTRIBUTE', 'T_UNSET_CAST', 'T_OBJECT_CAST', 'T_YIELD', 'T_YIELD_FROM', 'T_CONST',
		'T_ABSTRACT', 'T_FINAL', 'T_PRIVATE', 'T_PROTECTED', 'T_PUBLIC', 'T_VAR', 'T_LIST',
	);

	const SUPERGLOBALS = array( '$GLOBALS', '$_SERVER', '$_GET', '$_POST', '$_FILES', '$_COOKIE', '$_SESSION', '$_REQUEST', '$_ENV', '$this', '$http_response_header' );

	/**
	 * The problems of one PHP file of a design; empty when it passes.
	 *
	 * @param string $code The file's contents.
	 * @param string $name The file's path in the design, for the messages.
	 * @return string[]
	 */
	public static function check( string $code, string $name = 'file' ): array {
		return ( new WPBun_AI_Builder_Pattern_Lint_Tokens( $name ) )->check( $code );
	}

	/**
	 * The problems of an SVG file of a design: no script, no event handler, no javascript: address, no embedded
	 * document, no reference to another host.
	 *
	 * @param string $svg  The file's contents.
	 * @param string $name The file's path in the design.
	 * @return string[]
	 */
	public static function check_svg( string $svg, string $name = 'file.svg' ): array {
		$errors = array();
		if ( 1 === preg_match( '/<\s*(script|foreignObject|iframe|embed|object|use\b[^>]*href\s*=\s*["\']?\s*(?!#))/i', $svg ) ) {
			$errors[] = $name . ': an SVG may not hold scripts, embedded documents or outside references.';
		}
		if ( 1 === preg_match( '/\son[a-z]+\s*=/i', $svg ) ) {
			$errors[] = $name . ': an SVG may not hold event handlers.';
		}
		if ( 1 === preg_match( '/(javascript|data|vbscript)\s*:/i', $svg ) || 1 === preg_match( '/(href|src)\s*=\s*["\']?\s*(https?:)?\/\//i', $svg ) ) {
			$errors[] = $name . ': an SVG may not point at another address.';
		}
		if ( 1 === preg_match( '/<!ENTITY|<!DOCTYPE/i', $svg ) ) {
			$errors[] = $name . ': an SVG may not declare entities.';
		}

		return $errors;
	}
}
