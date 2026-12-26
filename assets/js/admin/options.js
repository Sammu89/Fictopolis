jQuery( function( $ ) {
	const { __ } = wp.i18n;

	// Options that depend on another one only show while it is on.
	const rows = $( '[data-fictop-parent]' ).get();
	const getParents = ( row ) => $( '[name="fictop_settings[' + row.dataset.fictopParent + ']"], [name="' + row.dataset.fictopParent + '"]' ).get();
	const syncRows = function() {
		// In the order of the page, because a parent can depend on another option too.
		rows.forEach( ( row ) => {
			row.hidden = ! getParents( row ).some( ( field ) => field.checked && field.value === row.dataset.fictopParentValue && ! field.closest( '[data-fictop-parent][hidden]' ) );
		} );
	};
	rows.forEach( ( row ) => $( getParents( row ) ).on( 'change', syncRows ) );
	syncRows();

	$( '[data-fictop-all]' ).on( 'click', function() {
		$( this ).closest( 'form' ).find( '.fictop-switch' ).prop( 'checked', '' !== this.dataset.fictopAll );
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
