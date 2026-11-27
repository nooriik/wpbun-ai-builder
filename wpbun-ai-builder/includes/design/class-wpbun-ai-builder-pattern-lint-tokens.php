<?php
/**
 * The tokens of one PHP file of a design, read against the lists of WPBun_AI_Builder_Pattern_Lint: the first
 * statement, the tokens a design never holds, and what is called. One object is one check of one file; it runs
 * nothing of the file.
 *
 * Pure PHP: uses no WordPress function.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * One check of a design's PHP file.
 */
final class WPBun_AI_Builder_Pattern_Lint_Tokens {

	/**
	 * The file's path in the design, for the messages.
	 *
	 * @var string
	 */
	private $name;

	/**
	 * The problems found, 20 at most.
	 *
	 * @var string[]
	 */
	private $errors = array();

	/**
	 * The tokens without white space and comments, each array( kind, text, line ).
	 *
	 * @var array[]
	 */
	private $t = array();

	/**
	 * The variables the file may call: name => true.
	 *
	 * @var array
	 */
	private $closures = array();

	/**
	 * Set up the check of one file.
	 *
	 * @param string $name The file's path in the design, for the messages.
	 */
	public function __construct( string $name = 'file' ) {
		$this->name = $name;
	}

	/**
	 * The problems of the file; empty when it passes.
	 *
	 * @param string $code The file's contents.
	 * @return string[]
	 */
	public function check( string $code ): array {
		if ( 0 !== strpos( $code, '<?php' ) ) {
			return array( $this->name . ': must start with <?php.' );
		}
		try {
			$raw = token_get_all( $code, defined( 'TOKEN_PARSE' ) ? TOKEN_PARSE : 0 );
		} catch ( Throwable $e ) {
			return array( $this->name . ': is not valid PHP: ' . $e->getMessage() );
		}

		$line = 1;
		foreach ( $raw as $token ) {
			if ( is_array( $token ) ) {
				$line = $token[2];
				if ( in_array( $token[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
					continue;
				}
				$this->t[] = array( token_name( $token[0] ), $token[1], $line );
			} else {
				$this->t[] = array( $token, $token, $line );
			}
		}

		$this->guard();
		$this->closures = self::closure_variables( $this->t );
		$count          = count( $this->t );
		for ( $i = 1; $i < $count; $i++ ) {
			if ( ! $this->construct( $i ) && '(' === ( $this->t[ $i + 1 ] ?? array( '' ) )[0] ) {
				$this->call( $i );
			}
		}

		return $this->errors;
	}

	/**
	 * Note a problem. After 20 no more are kept.
	 *
	 * @param string $why  What is wrong.
	 * @param int    $line The line.
	 */
	private function fail( string $why, int $line ): void {
		if ( count( $this->errors ) < 20 ) {
			$this->errors[] = $this->name . ':' . $line . ': ' . $why;
		}
	}

	/**
	 * The guard: <?php defined ( 'ABSPATH' ) || exit ;
	 */
	private function guard(): void {
		$guard = array( 'T_OPEN_TAG', 'defined', '(', "'ABSPATH'", ')', '||', 'exit', ';' );
		foreach ( $guard as $at => $want ) {
			$have = $this->t[ $at ] ?? null;
			$ok   = null !== $have && ( 0 === $at ? 'T_OPEN_TAG' === $have[0] : ( $want === $have[1] || ( 'exit' === $want && 'T_EXIT' === $have[0] && 'exit' === strtolower( $have[1] ) ) ) );
			if ( ! $ok ) {
				$this->fail( "the first statement must be defined( 'ABSPATH' ) || exit;", null === $have ? 1 : $have[2] );
				break;
			}
		}
	}

	/**
	 * The token at $i as a construct a design may not hold, or may hold in one form only: a forbidden token,
	 * backticks, a variable variable, a superglobal, an include, a destructuring, a method call, a static call.
	 *
	 * @param int $i The token.
	 * @return bool True when the token was one of these, so it is not looked at as a call.
	 */
	private function construct( int $i ): bool {
		list( $kind, $text, $at ) = $this->t[ $i ];
		$prev                     = $this->t[ $i - 1 ];
		$next                     = $this->t[ $i + 1 ] ?? array( '', '', $at );

		if ( in_array( $kind, WPBun_AI_Builder_Pattern_Lint::FORBIDDEN_TOKENS, true ) ) {
			$this->fail( 'not allowed in a design: ' . $kind . ' ' . trim( substr( $text, 0, 30 ) ), $at );
		} elseif ( '`' === $kind ) {
			$this->fail( 'backticks run a shell command', $at );
		} elseif ( '$' === $kind ) {
			$this->fail( 'variable variables are not allowed', $at );
		} elseif ( 'T_VARIABLE' === $kind && in_array( $text, WPBun_AI_Builder_Pattern_Lint::SUPERGLOBALS, true ) ) {
			$this->fail( $text . ' is not allowed', $at );
		} elseif ( 'T_INCLUDE' === $kind ) {
			if ( ! self::is_part_include( $this->t, $i ) ) {
				$this->fail( "include is only allowed as include dirname( __DIR__ ) . '/parts/<name>.php'", $at );
			}
		} elseif ( ']' === $kind && '=' === $next[0] && self::is_destructuring( $this->t, $i ) ) {
			$this->fail( 'destructuring assignments are not allowed', $at );
		} elseif ( '[' === $kind && 'T_AS' === $prev[0] ) {
			$this->fail( 'destructuring in foreach is not allowed', $at );
		} elseif ( 'T_OBJECT_OPERATOR' === $kind || 'T_NULLSAFE_OBJECT_OPERATOR' === $kind ) {
			if ( 'T_VARIABLE' !== $prev[0] || '$h' !== $prev[1] ) {
				$this->fail( 'only methods of $h may be called', $at );
			}
		} elseif ( 'T_DOUBLE_COLON' === $kind ) {
			$class = 'T_STRING' === $prev[0] || 'T_NAME_FULLY_QUALIFIED' === $prev[0] ? ltrim( $prev[1], '\\' ) : '';
			if ( ! in_array( $class, WPBun_AI_Builder_Pattern_Lint::ALLOWED_CLASSES, true ) || 'T_STRING' !== $next[0] ) {
				$this->fail( 'static calls are only allowed on ' . implode( ', ', WPBun_AI_Builder_Pattern_Lint::ALLOWED_CLASSES ), $at );
			}
		} else {
			return false;
		}

		return true;
	}

	/**
	 * The token at $i comes right before "(": it is being called.
	 *
	 * @param int $i The token.
	 */
	private function call( int $i ): void {
		list( $kind, $text, $at ) = $this->t[ $i ];
		$prev                     = $this->t[ $i - 1 ];
		$member                   = in_array( $prev[0], array( 'T_OBJECT_OPERATOR', 'T_NULLSAFE_OBJECT_OPERATOR', 'T_DOUBLE_COLON' ), true );

		if ( 'T_STRING' === $kind || 'T_NAME_FULLY_QUALIFIED' === $kind ) {
			if ( 'T_FUNCTION' === $prev[0] ) {
				$this->fail( 'a design may not declare a function, only closures', $at );

				return;
			}
			if ( $member ) {
				return;
			}
			$function = strtolower( ltrim( $text, '\\' ) );
			if ( ! in_array( $function, WPBun_AI_Builder_Pattern_Lint::ALLOWED_FUNCTIONS, true ) ) {
				$this->fail( 'the function ' . $text . '() is not on the list a design may call', $at );

				return;
			}
			if ( isset( WPBun_AI_Builder_Pattern_Lint::CALLABLE_ARGS[ $function ] ) ) {
				$arg = self::argument( $this->t, $i + 1, WPBun_AI_Builder_Pattern_Lint::CALLABLE_ARGS[ $function ] );
				if ( null !== $arg && ! self::is_safe_callable( $arg, $this->closures ) ) {
					$this->fail( $text . '() must be given a closure or a function on the list', $at );
				}
			}

			return;
		}
		if ( 'T_VARIABLE' === $kind ) {
			if ( ! $member && ! isset( $this->closures[ $text ] ) ) {
				$this->fail( $text . '() is called, but this file did not make it a closure', $at );
			}

			return;
		}
		if ( in_array( $kind, array( 'T_CONSTANT_ENCAPSED_STRING', ')', ']', '}', 'T_ENCAPSED_AND_WHITESPACE', '"' ), true ) ) {
			$this->fail( 'an expression is called as a function', $at );
		}
	}

	/**
	 * The variables a file may call: every assignment to them in the file is a closure (`= static function`,
	 * `= function`, `= fn`) or the closure a part returns (`= include ...`). A variable that is also assigned
	 * anything else, taken by reference, used as a foreach value or handed to a function that writes into its
	 * argument (preg_match, preg_replace) is never callable, wherever that happens in the file.
	 *
	 * @param array $t The tokens.
	 * @return array name => true
	 */
	private static function closure_variables( array $t ): array {
		$closure = array();
		$tainted = array();
		$count   = count( $t );
		for ( $i = 1; $i < $count; $i++ ) {
			if ( 'T_VARIABLE' !== $t[ $i ][0] ) {
				if ( in_array( strtolower( (string) $t[ $i ][1] ), array( 'preg_match', 'preg_match_all', 'preg_replace' ), true ) && '(' === ( $t[ $i + 1 ] ?? array( '' ) )[0] ) {
					for ( $n = 2; $n < 5; $n++ ) {
						foreach ( (array) self::argument( $t, $i + 1, $n ) as $token ) {
							if ( 'T_VARIABLE' === $token[0] ) {
								$tainted[ $token[1] ] = true;
							}
						}
					}
				}
				continue;
			}
			$name = $t[ $i ][1];
			$prev = $t[ $i - 1 ][0];
			$next = ( $t[ $i + 1 ] ?? array( '' ) )[0];
			if ( '=' === $next ) {
				$value = ( $t[ $i + 2 ] ?? array( '' ) )[0];
				$after = ( $t[ $i + 3 ] ?? array( '' ) )[0];
				if ( in_array( $value, array( 'T_FUNCTION', 'T_FN', 'T_INCLUDE' ), true ) || ( 'T_STATIC' === $value && in_array( $after, array( 'T_FUNCTION', 'T_FN' ), true ) ) ) {
					$closure[ $name ] = true;
				} else {
					$tainted[ $name ] = true;
				}
			} elseif ( '&' === $prev || 'T_AS' === $prev || 'T_DOUBLE_ARROW' === $prev || ( is_string( $next ) && 1 === preg_match( '/^T_[A-Z_]*_EQUAL$/', $next ) && 'T_IS_EQUAL' !== $next && 'T_IS_NOT_EQUAL' !== $next && 'T_IS_SMALLER_OR_EQUAL' !== $next && 'T_IS_GREATER_OR_EQUAL' !== $next ) ) {
				$tainted[ $name ] = true;
			}
		}

		return array_diff_key( $closure, $tainted );
	}

	/**
	 * Whether the "]" at $i, followed by "=", closes a destructuring list rather than an index (`$a['x'] =`).
	 *
	 * @param array $t The tokens.
	 * @param int   $i The "]".
	 */
	private static function is_destructuring( array $t, int $i ): bool {
		$depth = 0;
		for ( $j = $i; $j > 0; $j-- ) {
			if ( ']' === $t[ $j ][0] ) {
				++$depth;
			} elseif ( '[' === $t[ $j ][0] ) {
				--$depth;
				if ( 0 === $depth ) {
					return ! in_array( $t[ $j - 1 ][0], array( 'T_VARIABLE', ']', ')', '}', 'T_STRING', 'T_CONSTANT_ENCAPSED_STRING' ), true );
				}
			}
		}

		return true;
	}

	/**
	 * Whether the include at $i is exactly `include dirname( __DIR__ ) . '/parts/<name>.php'` followed by `;`.
	 *
	 * @param array $t The tokens.
	 * @param int   $i The include.
	 */
	private static function is_part_include( array $t, int $i ): bool {
		$want = array( 'dirname', '(', '__DIR__', ')', '.' );
		foreach ( $want as $n => $text ) {
			$have = $t[ $i + 1 + $n ] ?? null;
			if ( null === $have || strtolower( $have[1] ) !== strtolower( $text ) ) {
				return false;
			}
		}
		$path = $t[ $i + 6 ] ?? null;
		$end  = $t[ $i + 7 ] ?? null;

		return null !== $path && 'T_CONSTANT_ENCAPSED_STRING' === $path[0] && 1 === preg_match( "#^'/parts/[a-z0-9][a-z0-9-]{0,60}\.php'$#", $path[1] )
			&& null !== $end && ';' === $end[0];
	}

	/**
	 * The tokens of one argument of the call whose "(" is at $open, or null when there is no such argument.
	 *
	 * @param array $t     The tokens.
	 * @param int   $open  The "(".
	 * @param int   $which 0-based.
	 * @return array|null
	 */
	private static function argument( array $t, int $open, int $which ) {
		$depth = 0;
		$index = 0;
		$out   = array();
		$count = count( $t );
		for ( $i = $open + 1; $i < $count; $i++ ) {
			$kind = $t[ $i ][0];
			if ( in_array( $kind, array( '(', '[', '{', 'T_CURLY_OPEN' ), true ) ) {
				++$depth;
			} elseif ( in_array( $kind, array( ')', ']', '}' ), true ) ) {
				if ( 0 === $depth ) {
					return $index === $which && array() !== $out ? $out : null;
				}
				--$depth;
			} elseif ( ',' === $kind && 0 === $depth ) {
				if ( $index === $which ) {
					return $out;
				}
				++$index;
				continue;
			}
			if ( $index === $which ) {
				$out[] = $t[ $i ];
			}
		}

		return null;
	}

	/**
	 * Whether the tokens of an argument are a closure, a known closure variable, or the name of an allowed function.
	 *
	 * @param array $arg      The tokens.
	 * @param array $closures Known closure variables.
	 */
	private static function is_safe_callable( array $arg, array $closures ): bool {
		$first = $arg[0];
		if ( in_array( $first[0], array( 'T_FUNCTION', 'T_FN' ), true ) || ( 'T_STATIC' === $first[0] && in_array( ( $arg[1] ?? array( '' ) )[0], array( 'T_FUNCTION', 'T_FN' ), true ) ) ) {
			return true;
		}
		if ( 1 === count( $arg ) && 'T_VARIABLE' === $first[0] ) {
			return isset( $closures[ $first[1] ] );
		}
		if ( 1 === count( $arg ) && 'T_CONSTANT_ENCAPSED_STRING' === $first[0] ) {
			return in_array( strtolower( substr( $first[1], 1, -1 ) ), WPBun_AI_Builder_Pattern_Lint::ALLOWED_FUNCTIONS, true );
		}

		return false;
	}
}
