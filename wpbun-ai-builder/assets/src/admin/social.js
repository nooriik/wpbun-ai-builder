	// ------------------------------------------------------------------ social links (the rules of briefLogic.js)

	function networkOf( key ) {
		return ( cfg.networks || [] ).filter( function ( network ) {
			return network.key === key;
		} )[ 0 ] || null;
	}

	function hostIsNetwork( host ) {
		return ( cfg.networks || [] ).filter( function ( network ) {
			return new RegExp( network.match ).test( host );
		} )[ 0 ] || null;
	}

	/** The network an address belongs to: a key, `website` for any other address, '' for no address. */
	function detectNetwork( url ) {
		var match = /^https?:\/\/([^/?#]+)/i.exec( String( url || '' ).trim() );
		if ( ! match ) {
			return '';
		}
		var found = hostIsNetwork( match[ 1 ].toLowerCase().replace( /:\d+$/, '' ) );
		return found ? found.key : 'website';
	}

	/** What was typed for one profile, made into a full address. */
	function completeLink( typed, network ) {
		var text = String( typed || '' ).trim();
		if ( text === '' || /^[a-z][a-z0-9+.-]*:/i.test( text ) ) {
			return text;
		}
		var chosen = networkOf( network );
		var base = chosen ? chosen.base : null;
		if ( base && /^@?[A-Za-z0-9._-]+$/.test( text ) && ( text.charAt( 0 ) === '@' || ! hostIsNetwork( text.toLowerCase() ) ) ) {
			return base + text.replace( /^@/, '' );
		}
		if ( /^[a-z0-9.-]+\.[a-z]{2,}(\/|$)/i.test( text ) ) {
			return 'https://' + text;
		}
		return text;
	}

	/** Why an address cannot be used, or ''. */
	function linkError( url ) {
		var text = String( url || '' ).trim();
		if ( text === '' ) {
			return '';
		}
		if ( /^http:\/\//i.test( text ) ) {
			return S.linkHttp;
		}
		if ( text.length > 200 ) {
			return S.linkLong;
		}
		return /^https:\/\/[a-z0-9.-]+\.[a-z]{2,}(\/[^\s"'<>\\]*)?$/i.test( text ) ? '' : S.linkBad;
	}

	function emailError( email ) {
		return uiValidators.emailError( email, S.emailLong, S.emailBad );
	}

	function phoneError( phone ) {
		return uiValidators.phoneError( phone, S.phoneLong, S.phoneBad );
	}
