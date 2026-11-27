/**
 * The contact form block, in the browser (round 8, docs/wordpress-builder/round-8-contact-form.md).
 *
 * The form works without this script: it posts to admin-post.php and the page comes back with the answer. With
 * it, the form is sent with fetch to the plugin's REST route and the answer is shown in place: the success at the
 * top of the form (focused, read out by screen readers through role=status), or each error under its field with
 * the first wrong field focused. It also records how long the visitor took (`_elapsed`), and asks for a new form
 * token when the page was drawn more than an hour ago (a cached page).
 */
( function () {
	'use strict';

	var STALE = 3600;

	function formId( c ) {
		var parts = c.token.value.split( '.' );
		return parts.length === 4 ? parts[ 2 ] : '';
	}

	// A page drawn long ago (a cached copy) gets a new token before the visitor sends it. The token address is
	// the send address with /token (a site without pretty permalinks has the route in ?rest_route=).
	function refresh( c ) {
		var tokenEndpoint = c.endpoint.replace( /(contact-form)(?=$|&|#)/, '$1/token' );
		var issued = parseInt( c.form.getAttribute( 'data-issued' ), 10 ) || 0;
		if ( c.refreshed || ! issued || Date.now() / 1000 - issued < STALE ) {
			return;
		}
		c.refreshed = true;
		fetch( tokenEndpoint + ( tokenEndpoint.indexOf( '?' ) === -1 ? '?' : '&' ) + 'form=' + encodeURIComponent( formId( c ) ), { credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.ok ? r.json() : null;
			} )
			.then( function ( body ) {
				if ( body && typeof body.token === 'string' ) {
					c.token.value = body.token;
				}
			} )
			.catch( function () {} );
	}

	function fields( c ) {
		return Array.prototype.slice.call( c.form.querySelectorAll( '.wpbun-form__input' ) );
	}

	function errorOf( input ) {
		var id = input.getAttribute( 'data-error' );
		return id ? document.getElementById( id ) : null;
	}

	function describe( input, on ) {
		var error = errorOf( input );
		var ids = ( input.getAttribute( 'aria-describedby' ) || '' ).split( /\s+/ ).filter( function ( id ) {
			return id && ( ! error || id !== error.id );
		} );
		if ( on && error ) {
			ids.push( error.id );
		}
		if ( ids.length ) {
			input.setAttribute( 'aria-describedby', ids.join( ' ' ) );
		} else {
			input.removeAttribute( 'aria-describedby' );
		}
	}

	function clear( c ) {
		fields( c ).forEach( function ( input ) {
			var error = errorOf( input );
			input.removeAttribute( 'aria-invalid' );
			describe( input, false );
			if ( error ) {
				error.textContent = '';
				error.hidden = true;
			}
		} );
		if ( c.failed ) {
			c.failed.hidden = true;
			c.failed.textContent = '';
		}
	}

	function showErrors( c, errors, message ) {
		var first = null;
		fields( c ).forEach( function ( input ) {
			var text = errors[ input.name ];
			var error = errorOf( input );
			if ( ! text || ! error ) {
				return;
			}
			error.textContent = text;
			error.hidden = false;
			input.setAttribute( 'aria-invalid', 'true' );
			describe( input, true );
			first = first || input;
		} );
		if ( c.failed && message ) {
			c.failed.textContent = message;
			c.failed.hidden = false;
		}
		if ( first ) {
			first.focus();
		} else if ( c.failed && message ) {
			c.failed.setAttribute( 'tabindex', '-1' );
			c.failed.focus();
		}
	}

	// The checks a browser can make before sending, in the same words the site uses.
	function local( c ) {
		var errors = {};
		fields( c ).forEach( function ( input ) {
			var empty = input.type === 'checkbox' ? ! input.checked : input.value.trim() === '';
			if ( input.required && empty && input.getAttribute( 'data-required-message' ) ) {
				errors[ input.name ] = input.getAttribute( 'data-required-message' );
			}
		} );
		return errors;
	}

	function busy( c, on ) {
		c.sending = on;
		if ( c.button ) {
			if ( on ) {
				c.button.setAttribute( 'aria-disabled', 'true' );
			} else {
				c.button.removeAttribute( 'aria-disabled' );
			}
		}
		c.form.setAttribute( 'aria-busy', on ? 'true' : 'false' );
	}

	/** What the site answered: the message is sent, or each field says what is wrong with it. */
	function answered( c, answer ) {
		busy( c, false );
		if ( ! answer || typeof answer !== 'object' ) {
			// The site did not answer with JSON: send it the old way, so nothing is lost.
			c.form.noValidate = false;
			HTMLFormElement.prototype.submit.call( c.form );
			return;
		}
		if ( typeof answer.token === 'string' ) {
			c.token.value = answer.token;
			c.started = Date.now();
		}
		if ( answer.ok ) {
			c.form.reset();
			c.started = Date.now();
			// The fields go; the thanks stays. A popup around it adds a Close button.
			c.form.classList.add( 'is-sent' );
			// A popup around the form (popup.js) remembers that it was sent.
			c.form.dispatchEvent( new CustomEvent( 'wpbun-form-sent', { bubbles: true } ) );
			if ( c.sent ) {
				c.sent.textContent = answer.message || c.sent.textContent;
				c.sent.hidden = false;
				c.sent.focus();
			}
			return;
		}
		showErrors( c, answer.errors || {}, answer.message || '' );
	}

	/**
	 * Sends the form to the plugin's REST route. Not ui/rest: a visitor's form goes as a form (urlencoded), with
	 * no WordPress nonce, and this script is the only one on the public page.
	 */
	function send( c ) {
		var body = new URLSearchParams();
		Array.prototype.forEach.call( c.form.elements, function ( el ) {
			if ( el.name && ! el.disabled && el.name !== 'action' && ( el.type !== 'checkbox' || el.checked ) ) {
				body.append( el.name, el.value );
			}
		} );
		fetch( c.endpoint, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8', Accept: 'application/json' },
			body: body.toString(),
		} )
			.then( function ( r ) {
				return r.json().catch( function () {
					return null;
				} );
			} )
			.then( function ( answer ) {
				answered( c, answer );
			} )
			.catch( function () {
				busy( c, false );
				// No answer at all (offline, blocked): the old way still works when the network comes back.
				showErrors( c, {}, c.form.getAttribute( 'data-offline' ) || 'Your message was not sent. Check your connection, then send it again.' );
			} );
	}

	function submitted( c, event ) {
		event.preventDefault();
		if ( c.sending ) {
			return;
		}
		clear( c );
		if ( c.sent ) {
			c.sent.hidden = true;
		}
		var mine = local( c );
		if ( Object.keys( mine ).length ) {
			showErrors( c, mine, '' );
			return;
		}
		c.elapsed.value = String( Date.now() - c.started );
		busy( c, true );
		send( c );
	}

	function ready( form ) {
		var c = {
			form: form,
			started: Date.now(),
			sending: false,
			refreshed: false,
			endpoint: form.getAttribute( 'data-endpoint' ),
			token: form.querySelector( 'input[name="_wpbun_form"]' ),
			elapsed: form.querySelector( '[data-wpbun-elapsed]' ),
			sent: form.querySelector( '[data-wpbun-form-sent]' ),
			failed: form.querySelector( '[data-wpbun-form-failed]' ),
			button: form.querySelector( 'button[type="submit"]' ),
		};
		if ( ! c.endpoint || ! c.token || ! window.fetch || ! window.URLSearchParams ) {
			return;
		}
		// From here on this script checks the fields and says what is wrong, in the form's own words.
		form.noValidate = true;
		form.addEventListener( 'focusin', function () {
			refresh( c );
		} );
		form.addEventListener( 'submit', function ( event ) {
			submitted( c, event );
		} );
	}

	function start() {
		Array.prototype.forEach.call( document.querySelectorAll( 'form[data-wpbun-form]' ), ready );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
