jQuery( function( $ ) {
	// Does the action to each member, one request at a time, and then shows the list again.
	function run( members, data ) {
		const strings = window.fictopolisAdmin.strings;
		let problem = '';

		members.reduce( function( previous, member ) {
			return previous.then( function() {
				return $.post( window.ajaxurl, $.extend( { user_id: member.dataset.userId, nonce: member.dataset.nonce }, data ) ).then( function( response ) {
					if ( ! response.success ) {
						problem = response.data.message;
					}
				}, function() {
					problem = strings.actionError;
					return $.Deferred().resolve();
				} );
			} );
		}, $.Deferred().resolve() ).then( function() {
			if ( problem ) {
				window.alert( problem );
			}
			window.location.reload();
		} );
	}

	function start( members, action, label ) {
		if ( 'ban' === action ) {
			window.FictopAdminBanModal.open( function( reason ) {
				run( members, $.extend( { action: 'fictop_ban_user' }, reason ) );
			} );
			return;
		}

		const names = members.map( function( member ) {
			return member.dataset.name;
		} ).join( ', ' );
		if ( window.confirm( label + ': ' + names + '?' ) ) {
			run( members, 'unban' === action ? { action: 'fictop_unban_user' } : { action: 'fictop_change_role', change: action } );
		}
	}

	$( '[data-fictop-action]' ).on( 'click', function() {
		start( [ this.closest( '.fictop-member' ) ], this.dataset.fictopAction, this.textContent );
	} );

	// The bulk action works on the chosen people that can have it.
	$( '#fictop-members' ).on( 'click', '#doaction, #doaction2', function( event ) {
		event.preventDefault();
		const select = this.parentElement.querySelector( 'select' );
		const members = $( '.fictop-member' ).has( '[name="members[]"]:checked' ).get().filter( function( member ) {
			return member.dataset.actions.split( ' ' ).includes( select.value );
		} );
		if ( members.length ) {
			start( members, select.value, select.selectedOptions[ 0 ].textContent );
		}
	} );
} );
