// ---------------------------------------------------------------------- ui/clone-pool: several pages at a time

/*
 * Round 11: the pages of a clone after the home page. A few are captured and written at a time (each in its own
 * hidden frame), a page under another page only after that one. `stop()` lets the pages that run finish and
 * starts no more; what is left stays on the list for the next time.
 */
var uiClonePool = ( function () {
	function above( path ) {
		return path.indexOf( '/' ) < 0 ? '' : path.slice( 0, path.lastIndexOf( '/' ) );
	}

	/** Write a captured page; a page with many pictures answers "again" and goes on. */
	function write( P, path, turns ) {
		return P.o.write( path ).then( function ( answer ) {
			return answer.ok && answer.data && answer.data.again && turns < 40 ? write( P, path, turns + 1 ) : answer;
		} );
	}

	function one( P, path ) {
		P.running++;
		P.o.on( path, 'running', {} );
		P.o.capture( path ).then( function ( captured ) {
			return captured.ok ? write( P, path, 0 ) : captured;
		} ).then( function ( answer ) {
			P.running--;
			if ( answer.ok ) {
				P.have[ path ] = true;
				P.count.done++;
			} else {
				P.failed[ path ] = true;
				P.count.failed++;
			}
			P.o.on( path, answer.ok ? 'done' : 'failed', answer.data || {} );
			next( P );
		} );
	}

	/** Start as many pages as there is room for; finish when nothing runs and nothing can start. */
	function next( P ) {
		for ( var i = 0; i < P.waiting.length && P.running < P.o.atOnce && ! P.stopped; i++ ) {
			var path = P.waiting[ i ];
			if ( P.have[ above( path ) ] ) {
				P.waiting.splice( i--, 1 );
				one( P, path );
			} else if ( P.failed[ above( path ) ] ) {
				// The page above could not be copied, so this one has no place yet.
				P.waiting.splice( i--, 1 );
				P.failed[ path ] = true;
				P.count.failed++;
				P.o.on( path, 'failed', { above: true } );
			}
		}
		var can = P.waiting.some( function ( path ) {
			return P.have[ above( path ) ];
		} );
		if ( P.running === 0 && ( P.stopped || ! can ) ) {
			P.finish( { done: P.count.done, failed: P.count.failed, left: P.waiting.length } );
		}
	}

	/**
	 * @param {Object} o `paths` (parents first), `atOnce`, `capture( path )` and `write( path )` (each resolves
	 *                   { ok, data }; write may answer `data.again`), `done` (paths already on the site),
	 *                   `on( path, state, data )` with state `running`, `done` or `failed`.
	 * @return {Object} `finished` (a promise of { done, failed, left }), `stop()`.
	 */
	function run( o ) {
		var P = { o: o, have: { '': true }, waiting: o.paths.slice(), failed: {}, running: 0, stopped: false, count: { done: 0, failed: 0 } };
		( o.done || [] ).forEach( function ( path ) {
			P.have[ path ] = true;
		} );
		var finished = new Promise( function ( done ) {
			P.finish = done;
		} );
		next( P );
		return {
			finished: finished,
			stop: function () {
				P.stopped = true;
				if ( P.running === 0 ) {
					next( P );
				}
			},
		};
	}

	return { run: run };
} )();

