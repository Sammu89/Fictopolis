jQuery( function( $ ) {
	const simplify = function( text ) {
		return text.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase();
	};

	// Search.
	const $rows = $( '[data-fictop-item]' );
	$( '#fictop-classification-search' ).on( 'input', function() {
		const words = simplify( this.value.trim() );
		$rows.each( function() {
			this.hidden = ! simplify( $( this ).find( '.fictop-option-text' ).text() ).includes( words );
		} );
		$( '[data-fictop-empty]' ).prop( 'hidden', $rows.is( ':not([hidden])' ) );
	} ).on( 'keydown', function( event ) {
		if ( 'Enter' === event.key ) {
			event.preventDefault();
		}
	} );

	// "Turn all on" and "Turn all off" only change the rows that show.
	$( '[data-fictop-all]' ).on( 'click', function() {
		$rows.not( '[hidden]' ).find( '.fictop-switch' ).prop( 'checked', '' !== this.dataset.fictopAll );
	} );

	// Servers refuse forms with too many fields, so only what changed goes.
	$( '.fictop-classification-list' ).on( 'submit', function() {
		$rows.each( function() {
			const button = this.querySelector( '.fictop-switch' );
			if ( button.checked === button.defaultChecked ) {
				$( this ).find( 'input' ).prop( 'disabled', true );
			}
		} );
	} );
	$( window ).on( 'pageshow', function() {
		$rows.find( 'input' ).prop( 'disabled', false );
	} );

	// Windows.
	let opener = null;
	const close = function() {
		$( '.fictop-admin-modal' ).attr( 'aria-hidden', 'true' );
		if ( opener ) {
			opener.focus();
			opener = null;
		}
	};
	$( '[data-fictop-open]' ).on( 'click', function() {
		const $modal = $( '#' + this.dataset.fictopOpen );
		$.each( JSON.parse( this.dataset.fictopFields || '{}' ), function( name, value ) {
			const $field = $modal.find( '[name="' + name + '"]' );
			if ( $field.is( ':checkbox' ) ) {
				$field.prop( 'checked', !! value );
			} else {
				$field.val( value );
			}
		} );
		opener = this;
		$modal.attr( 'aria-hidden', 'false' ).find( 'input:not([type="hidden"]), textarea' ).first().trigger( 'focus' );
	} );
	$( '[data-fictop-close]' ).on( 'click', close );
	$( document ).on( 'keydown', function( event ) {
		if ( 'Escape' === event.key ) {
			close();
		}
	} );
	$( '[data-fictop-confirm]' ).on( 'submit', function() {
		return window.confirm( this.dataset.fictopConfirm );
	} );

	// How the author sees the options only matters when they can choose several.
	const $kinds = $( '[name="taxonomy_selection_type"]' );
	const sync = function() {
		$( '#fictop-display-format' ).prop( 'hidden', 'multi' !== $kinds.filter( ':checked' ).val() );
	};
	$kinds.on( 'change', sync );
	sync();
} );
