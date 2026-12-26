jQuery( function( $ ) {
	const { __ } = wp.i18n;

	// Options that depend on another one only show while it is on.
	$( '[data-fictop-parent]' ).each( function() {
		const row = this;
		const name = row.dataset.fictopParent;
		const parents = $( '[name="fictop_settings[' + name + ']"], [name="' + name + '"]' ).get();
		const sync = function() {
			row.hidden = ! parents.some( ( field ) => field.checked && field.value === row.dataset.fictopParentValue );
		};
		$( parents ).on( 'change', sync );
		sync();
	} );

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
