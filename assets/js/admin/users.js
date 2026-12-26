jQuery( function( $ ) {
	const { _n, sprintf } = wp.i18n;
	const $members = $( '.fictop-member' );
	const $chosen = $( '.fictop-members-chosen' );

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

	$( '.fictop-member-manage' ).on( 'click', function() {
		const open = 'true' !== this.getAttribute( 'aria-expanded' );
		$( '.fictop-member-manage' ).attr( 'aria-expanded', 'false' );
		$( '.fictop-member-actions' ).prop( 'hidden', true );
		this.setAttribute( 'aria-expanded', String( open ) );
		$( this ).next().prop( 'hidden', ! open );
	} );

	$( '[data-fictop-action]' ).on( 'click', function() {
		start( [ this.closest( '.fictop-member' ) ], this.dataset.fictopAction, $( this ).find( 'strong' ).text() );
	} );

	function getChosen() {
		return $members.has( '.fictop-member-choose:checked' ).get();
	}

	function filterByAction( members, action ) {
		return members.filter( function( member ) {
			return member.dataset.actions.split( ' ' ).includes( action );
		} );
	}

	// Each button works on the chosen people that can have that action.
	function showChosen() {
		const members = getChosen();
		$chosen.find( 'strong' ).text( sprintf(
			/* translators: %d: number of people */
			_n( '%d person chosen', '%d people chosen', members.length, 'fictopolis' ),
			members.length
		) );
		$( '[data-fictop-several]' ).each( function() {
			this.disabled = ! filterByAction( members, this.dataset.fictopSeveral ).length;
		} );
	}

	$( '.fictop-members-several' ).on( 'click', function() {
		const choosing = $chosen.prop( 'hidden' );
		$chosen.prop( 'hidden', ! choosing );
		$( '.fictop-members-several' ).first().parent().prop( 'hidden', choosing );
		$( '.fictop-member-choose' ).prop( { hidden: ! choosing, checked: false } );
		showChosen();
		$( choosing ? '.fictop-member-choose' : '.fictop-members-several' ).first().trigger( 'focus' );
	} );

	$( '.fictop-member-choose' ).on( 'change', showChosen );

	$( '[data-fictop-several]' ).on( 'click', function() {
		start( filterByAction( getChosen(), this.dataset.fictopSeveral ), this.dataset.fictopSeveral, this.textContent );
	} );
} );
