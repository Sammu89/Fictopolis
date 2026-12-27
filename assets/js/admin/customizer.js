/* global fictopCustomizer */
( function( $, api ) {
	// Put a value in the hidden field of a control. The Customizer reads it from there.
	const setValue = function( container, value ) {
		$( container ).find( '[data-customize-setting-link]' ).val( value ).trigger( 'change' );
	};

	$( document ).on( 'change', '.fictop-items [type="checkbox"]', function() {
		const items = this.closest( '.fictop-items' );
		setValue( items, Array.from( items.querySelectorAll( '[type="checkbox"]:not(:checked)' ), ( box ) => box.value ).join( ',' ) );
	} );

	const saveBlocks = function( list ) {
		setValue( list.parentElement, Array.from( list.querySelectorAll( '[type="checkbox"]' ), ( box ) => ( box.checked ? '' : '-' ) + box.value ).join( ',' ) );
	};
	$( document ).on( 'change', '.fictop-blocks [type="checkbox"]', function() {
		saveBlocks( this.closest( '.fictop-blocks' ) );
	} );
	$( document ).on( 'click', '.fictop-blocks [data-fictop-move]', function() {
		const item = this.closest( 'li' );
		if ( 'up' === this.dataset.fictopMove && item.previousElementSibling ) {
			item.previousElementSibling.before( item );
		} else if ( 'down' === this.dataset.fictopMove && item.nextElementSibling ) {
			item.nextElementSibling.after( item );
		}
		this.focus();
		saveBlocks( item.parentElement );
	} );

	$( document ).on( 'change', '.fictop-width select, .fictop-width [type="number"]', function() {
		const box = this.closest( '.fictop-width' );
		const unit = box.querySelector( 'select' ).value;
		const number = box.querySelector( '[type="number"]' );
		if ( 'SELECT' === this.tagName ) {
			number.value = '%' === unit ? 90 : 1200;
		}
		number.hidden = 'automatic' === unit;
		setValue( box, number.hidden ? unit : number.value + unit );
	} );

	// Each background has its own colors or image.
	const backgroundControls = {
		background_color: [ 'color', 'gradient' ],
		background_end: [ 'gradient' ],
		background_image: [ 'image' ],
		background_veil: [ 'image' ],
	};
	Object.keys( backgroundControls ).forEach( function( key ) {
		api( 'fictop_appearance[background]', function( setting ) {
			api.control( 'fictop_appearance[' + key + ']', function( control ) {
				const show = ( background ) => control.active.set( backgroundControls[ key ].includes( background ) );
				// The preview says which controls are active each time it loads.
				control.active.validate = () => backgroundControls[ key ].includes( setting.get() );
				setting.bind( show );
				show( setting.get() );
			} );
		} );
	} );

	// Each section shows its own page.
	api.bind( 'ready', function() {
		Object.keys( fictopCustomizer.pages ).forEach( function( id ) {
			api.section( id, function( section ) {
				const openPage = function( isOpen ) {
					if ( isOpen ) {
						api.previewer.previewUrl.set( fictopCustomizer.pages[ id ] );
					}
				};
				section.expanded.bind( openPage );
				openPage( section.expanded() );
			} );
		} );
	} );
}( jQuery, wp.customize ) );
