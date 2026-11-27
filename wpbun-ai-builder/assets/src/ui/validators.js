// ---------------------------------------------------------------------- ui/validators: the checks of a typed field

var uiValidators = ( function () {
	/** '' or the sentence that says what is wrong with an e-mail address: `tooLong` or `bad`. */
	function emailError( email, tooLong, bad ) {
		if ( email === '' ) {
			return '';
		}
		if ( email.length > 120 ) {
			return tooLong;
		}
		return /^[^\s"'<>\\@,;]+@[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}$/i.test( email ) ? '' : bad;
	}

	/** '' or the sentence that says what is wrong with a phone number: `tooLong` or `bad`. */
	function phoneError( phone, tooLong, bad ) {
		var text = phone.replace( /\s+/g, ' ' );
		if ( text === '' ) {
			return '';
		}
		if ( text.length > 30 ) {
			return tooLong;
		}
		if ( ! /^\+?[\d\s()./-]+(?:\s*(?:ext\.?|x)\s*\d{1,6})?$/i.test( text ) ) {
			return bad;
		}
		var digits = text.replace( /\s*(?:ext\.?|x)\s*\d{1,6}$/i, '' ).replace( /\D/g, '' ).length;
		return digits >= 5 && digits <= 15 ? '' : bad;
	}

	return { emailError: emailError, phoneError: phoneError };
} )();

