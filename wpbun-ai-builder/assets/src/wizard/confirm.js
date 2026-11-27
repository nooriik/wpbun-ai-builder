	// ------------------------------------------------------------------ the dialog before a build

	var confirmBox = root.querySelector( '[data-confirm-dialog]' );
	function ask( options ) {
		var parts = {
			title: confirmBox.querySelector( '[data-confirm-title]' ),
			text: confirmBox.querySelector( '[data-confirm-text]' ),
			list: confirmBox.querySelector( '[data-confirm-list]' ),
			yes: confirmBox.querySelector( '[data-confirm-yes]' ),
			no: confirmBox.querySelector( '[data-confirm-no]' ),
			other: confirmBox.querySelector( '[data-confirm-other]' ),
		};
		return uiDialog.ask( parts, options, uiDialogBox.shell( confirmBox ) );
	}
	trap( confirmBox, function () {} );

