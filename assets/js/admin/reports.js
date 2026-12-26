jQuery( function( $ ) {
	const { __, _n, sprintf } = wp.i18n;
	const strings = window.fictopolisAdmin.strings;

	// The form only searches and filters, so its address does not need them.
	$( '#fictop-reports-form' ).find( '[name="_wpnonce"], [name="_wp_http_referer"]' ).remove();

	function post( data, done ) {
		$.post( window.ajaxurl, data ).then( function( response ) {
			if ( response.success ) {
				done();
			} else {
				window.alert( response.data.message );
			}
		}, function( request ) {
			const answer = request.responseJSON;
			window.alert( ( answer && answer.data && answer.data.message ) || strings.actionError );
		} );
	}

	function decide( rows, decision, extra ) {
		post( $.extend( {
			action: 'fictop_decide_reports',
			nonce: window.fictopolisAdmin.moderationNonce,
			decision: decision,
			contents: rows.map( function( row ) {
				return row.dataset.key;
			} ),
		}, extra ), function() {
			window.location.reload();
		} );
	}

	// The reports and the forms of a content are in the row after it.
	function getRow( element ) {
		const row = element.closest( 'tr' );
		return row.dataset.key ? row : row.previousElementSibling;
	}

	function showPanel( row, name ) {
		const $more = $( row ).next();
		$( '.fictop-report-more' ).not( $more ).prop( 'hidden', true );
		$( '[data-fictop-panel]' ).attr( 'aria-expanded', 'false' );
		$more.prop( 'hidden', ! name ).children().children( '[data-panel]' ).each( function() {
			this.hidden = this.dataset.panel !== name;
		} );
		if ( name ) {
			$( row ).find( '[data-fictop-panel="' + name + '"]' ).attr( 'aria-expanded', 'true' );
			$more.find( '[data-panel="' + name + '"]' ).find( 'select, textarea' ).first().trigger( 'focus' );
		}
	}

	$( '[data-fictop-panel]' ).on( 'click', function() {
		showPanel( getRow( this ), 'true' === this.getAttribute( 'aria-expanded' ) ? '' : this.dataset.fictopPanel );
	} );

	$( '[data-fictop-close]' ).on( 'click', function() {
		showPanel( getRow( this ), '' );
	} );

	$( '[data-fictop-do]' ).on( 'click', function() {
		const row = getRow( this );
		const $form = $( this ).closest( '[data-panel]' );
		const label = this.textContent.trim();

		if ( $form.length || window.confirm( label + ': ' + row.dataset.title + '?' ) ) {
			decide( [ row ], this.dataset.fictopDo, {
				block_reason: $form.find( '[data-name="block_reason"]' ).val() || '',
				author_message: $form.find( '[data-name="author_message"]' ).val() || '',
				internal_note: $form.find( '[data-name="internal_note"]' ).val() || '',
			} );
		}
	} );

	$( '[data-fictop-send]' ).on( 'click', function() {
		const row = getRow( this );
		const $panel = $( this ).closest( '[data-panel]' );
		post( {
			action: 'fictop_send_moderation_message',
			nonce: window.fictopolisAdmin.nonce,
			target_type: 'user',
			target_id: $panel.data( 'author' ),
			thread_context: 'direct_profile',
			message: $panel.find( 'textarea' ).val(),
		}, function() {
			showPanel( row, '' );
			window.alert( __( 'Message sent.', 'fictopolis' ) );
		} );
	} );

	// Actions for several rows. The search and the filters send the form as usual.
	$( '#doaction, #doaction2' ).on( 'click', function( event ) {
		const $select = $( this ).prevAll( 'select' ).first();
		const rows = $( '.fictop-report-row' ).has( '[name="reports[]"]:checked' ).get();
		event.preventDefault();

		if ( '-1' === $select.val() || ! rows.length ) {
			window.alert( __( 'Choose an action and at least one row.', 'fictopolis' ) );
			return;
		}

		const count = sprintf(
			/* translators: %d: number of rows */
			_n( '%d row', '%d rows', rows.length, 'fictopolis' ),
			rows.length
		);
		if ( window.confirm( $select.find( ':selected' ).text().trim() + ': ' + count + '?' ) ) {
			decide( rows, $select.val(), {} );
		}
	} );
} );
