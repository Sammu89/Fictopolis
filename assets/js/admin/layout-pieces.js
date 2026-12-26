// The shortcodes with common names, in the + button of the block editor. Each one is a Shortcode block that is already written.
fictopPieces.forEach( function( piece ) {
	wp.blocks.registerBlockVariation( 'core/shortcode', {
		name: piece.name,
		title: piece.title,
		description: piece.description,
		category: piece.category,
		// The search also finds the name of the shortcode.
		keywords: [ piece.name ],
		icon: 'book',
		scope: [ 'inserter' ],
		attributes: { text: '[' + piece.name + ']' },
		isActive: function( attributes ) {
			const shortcode = ( attributes.text || '' ).match( /^\[([\w-]+)/ );
			return !! shortcode && shortcode[ 1 ] === piece.name;
		}
	} );
} );
