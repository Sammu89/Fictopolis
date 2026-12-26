jQuery( function( $ ) {
	const { __ } = wp.i18n;

	// Options that depend on another one only show while it is on.
	$( '[data-fictop-parent]' ).each( function() {
		const row = this;
		const parent = document.getElementById( row.dataset.fictopParent );
		const sync = function() {
			row.hidden = ! parent.checked;
		};
		parent.addEventListener( 'change', sync );
		sync();
	} );

	$( '[data-fictop-copy]' ).on( 'click', function() {
		const button = this;
		const code = $( button ).prev().find( 'code' )[ 0 ];
		// Sites without HTTPS have no clipboard: the code stays selected, ready to copy.
		if ( ! navigator.clipboard ) {
			window.getSelection().selectAllChildren( code );
			return;
		}
		navigator.clipboard.writeText( button.dataset.fictopCopy ).then( function() {
			const label = button.textContent;
			button.textContent = __( 'Copied', 'fictopolis' );
			window.setTimeout( function() {
				button.textContent = label;
			}, 2000 );
		} );
	} );

	const coauthors = document.getElementById( 'enable_coauthors' );
	if ( coauthors && coauthors.checked ) {
		$( coauthors ).on( 'change', function() {
			if ( ! this.checked && ! window.confirm( __( 'Warning: Turning off co-authors will remove all co-author access to their stories. Every affected author and co-author will receive a notification. Co-author data will be preserved and can be restored by re-enabling this feature.', 'fictopolis' ) ) ) {
				this.checked = true;
			}
		} );
	}
} );
