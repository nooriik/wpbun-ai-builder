	// ------------------------------------------------------------------ Start from a website: the close copy (round 11)

	// When the pages of the link can be read without scripts, the site is built as a close copy of it: the same
	// sections, pictures and words. The card lists the pages that were found and the owner chooses: the home page
	// only (the default), the suggested pages, the whole site, or their own ticks. The build copies the home page;
	// the other chosen pages follow on the Done screen, a few at a time, in this browser.

	var cloneList = null;
	var cloneListFor = '';

	/** Whether this site is built as a close copy of the owner's website. */
	function websiteCloned() {
		return fromWebsite() && website.has && Boolean( website.clone && website.clone.ready );
	}

	/** What the clone's requests are sent with: its own nonce. */
	function clonePost( action, data ) {
		return uiAjax.ajax( { url: cfg.ajaxUrl, action: action, nonce: cfg.clone.nonce, data: data, lists: true, strings: { badAnswer: S.badAnswer, offline: S.offline } } );
	}

	function websiteClone() {
		// Asked for here, not above: the card is first drawn while the script of the website card runs, before this part.
		var cloneBox = root.querySelector( '[data-website-clone]' );
		var cloneOff = root.querySelector( '[data-website-clone-off]' );
		var plan = website.has ? website.clone : null;
		var ready = websiteCloned();
		show( cloneBox, ready );
		show( cloneOff, Boolean( fromWebsite() && plan && ! plan.ready && plan.note ) );
		cloneOff.textContent = plan && ! plan.ready ? plan.note : '';
		// A close copy brings its own look, words and pictures: what the card says about a similar site is hidden.
		all( root, '[data-website-similar]' ).forEach( function ( node ) {
			show( node, ! ready );
		} );
		if ( ! ready ) {
			return;
		}
		var left = [];
		if ( plan.left && plan.left.towns > 0 ) {
			left.push( plan.left.towns === 1 ? S.cloneLeftTownsOne : fmt( S.cloneLeftTowns, plan.left.towns ) );
		}
		if ( plan.left && plan.left.posts > 0 ) {
			left.push( plan.left.posts === 1 ? S.cloneLeftPostsOne : fmt( S.cloneLeftPosts, plan.left.posts ) );
		}
		if ( plan.left && plan.left.other > 0 ) {
			left.push( plan.left.other === 1 ? S.cloneLeftOtherOne : fmt( S.cloneLeftOther, plan.left.other ) );
		}
		var leftLine = cloneBox.querySelector( '[data-website-clone-left]' );
		leftLine.textContent = left.join( ' ' );
		show( leftLine, left.length > 0 );
		if ( cloneListFor !== website.url + '|' + plan.queue.pages.length ) {
			cloneListFor = website.url + '|' + plan.queue.pages.length;
			cloneList = uiCloneList.mount( cloneBox.querySelector( '[data-website-clone-list]' ), { state: plan.queue, strings: S.cloneList, post: clonePost, choose: true } );
		}
	}

	/** Before the step of a cloned page: read the page in this browser and hand the snapshot to the site. */
	function cloneCapture( step ) {
		return uiCloneFrame.capture( { path: step.id.slice( 'clone:/'.length ), post: clonePost, frame: cfg.clone.frame, widths: cfg.clone.widths, shares: 4, strings: S.cloneList } );
	}

	/** On the Done screen: the other pages the owner chose, copied a few at a time while the window stays open. */
	function cloneRest( view ) {
		var box = view.querySelector( '[data-done-clone]' );
		show( box, false );
		if ( ! websiteCloned() ) {
			return;
		}
		clonePost( 'wpbun_ai_builder_clone_state', {} ).then( function ( answer ) {
			if ( ! answer.ok || ! answer.data.ready || ! answer.data.todo.length ) {
				return;
			}
			show( box, true );
			window.addEventListener( 'beforeunload', cloneLeave );
			var list = uiCloneList.mount( box.querySelector( '[data-done-clone-list]' ), { state: answer.data, strings: S.cloneList, post: clonePost, frame: cfg.clone.frame, widths: cfg.clone.widths, onFinish: function () {
				window.removeEventListener( 'beforeunload', cloneLeave );
			} } );
			cloneLeave.list = list;
			list.start();
		} );
	}

	function cloneLeave( event ) {
		if ( cloneLeave.list && cloneLeave.list.busy() ) {
			event.preventDefault();
			event.returnValue = S.leaveWarning;
		}
	}

