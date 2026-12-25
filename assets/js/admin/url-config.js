( function() {
	const { __ } = wp.i18n;
	const folder = document.getElementById( 'fictop_use_base_slug' );
	const form = document.getElementById( 'fictop-url-config-form' );
	const startedInFolder = folder.checked;

	// The same cleaning as the server, close enough for an example.
	const clean = function( key ) {
		return document.getElementById( 'fictop_slug_' + key ).value.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' )
			.toLowerCase().replace( /[^a-z0-9]+/g, '-' ).replace( /^-|-$/g, '' );
	};

	const showExamples = function() {
		document.querySelectorAll( '[data-fictop-preview]' ).forEach( function( example ) {
			const key = example.dataset.fictopKey;
			example.textContent = '';
			example.dataset.fictopPreview.split( /[{}]/ ).forEach( function( part, index ) {
				if ( index % 2 === 0 ) {
					example.append( part );
				} else if ( 'home' === part ) {
					example.append( fictopUrlConfig.home + ( folder.checked ? clean( 'base' ) + '/' : '' ) );
				} else {
					const word = document.createElement( part === key ? 'strong' : 'span' );
					word.textContent = clean( part );
					example.append( word );
				}
			} );
		} );
	};

	document.querySelectorAll( '[name^="fictop_slugs"]' ).forEach( function( input ) {
		input.addEventListener( 'input', showExamples );
	} );
	folder.addEventListener( 'change', showExamples );

	if ( form ) {
		form.addEventListener( 'submit', function( event ) {
			if ( folder.checked !== startedInFolder && ! window.confirm( __( 'This changes the address of every page of the stories, and links that people saved may stop working. Continue?', 'fictopolis' ) ) ) {
				event.preventDefault();
			}
		} );
	}
}() );
