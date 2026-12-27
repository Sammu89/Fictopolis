// Help: shows only the questions or the shortcodes that have all the words of the search.
( function () {
	const search = document.getElementById( 'fictop-help-search' );
	const simplify = ( text ) => text.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase();
	const items = [ ...document.querySelectorAll( '[data-fictop-help-item]' ) ].map( ( element ) => ( { element, text: simplify( element.textContent ) } ) );

	search.addEventListener( 'input', () => {
		const words = simplify( search.value ).split( /\s+/ );
		items.forEach( ( { element, text } ) => {
			element.hidden = ! words.every( ( word ) => text.includes( word ) );
		} );
		document.querySelectorAll( '[data-fictop-help-group]' ).forEach( ( group ) => {
			group.hidden = ! group.querySelector( '[data-fictop-help-item]:not([hidden])' );
		} );
		document.getElementById( 'fictop-help-empty' ).hidden = items.some( ( { element } ) => ! element.hidden );
	} );
}() );
