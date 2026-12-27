/**
 * Google reCAPTCHA: the boxes of the forms, and the check before a vote or a report.
 *
 * The script of Google only loads when a form or an action needs it.
 */
window.FictopRecaptcha = ( function( config ) {
	const isVisible = 'visible' === config.type;
	let loading = null;
	let widget = null;
	let popup = null;
	let pending = null;

	const load = function() {
		if ( ! loading ) {
			loading = new Promise( function( resolve, reject ) {
				const script = document.createElement( 'script' );
				window.fictopRecaptchaReady = resolve;
				script.src = 'https://www.google.com/recaptcha/api.js?onload=fictopRecaptchaReady&render=explicit';
				script.async = true;
				script.onerror = function() {
					loading = null;
					reject( new Error( config.strings.loadFailed ) );
				};
				document.head.appendChild( script );
			} );
		}
		return loading;
	};

	const finish = function( token, message ) {
		if ( ! pending ) {
			return;
		}
		const current = pending;
		pending = null;
		clearTimeout( current.timer );
		if ( popup ) {
			popup.style.display = 'none';
			popup.setAttribute( 'aria-hidden', 'true' );
			if ( current.opener ) {
				current.opener.focus();
			}
		}
		if ( token ) {
			current.resolve( token );
		} else {
			current.reject( new Error( message || config.strings.required ) );
		}
	};

	const createPopup = function() {
		popup = document.createElement( 'div' );
		popup.className = 'fictop-modal fictop-recaptcha-modal';
		popup.setAttribute( 'role', 'dialog' );
		popup.setAttribute( 'aria-modal', 'true' );
		popup.setAttribute( 'aria-label', config.strings.title );
		popup.innerHTML = '<div class="fictop-modal-overlay"></div><div class="fictop-modal-content"><button type="button" class="fictop-modal-close">&times;</button><h2></h2><div></div></div>';
		popup.querySelector( 'h2' ).textContent = config.strings.title;
		popup.querySelector( 'button' ).setAttribute( 'aria-label', config.strings.close );
		popup.addEventListener( 'click', function( event ) {
			if ( event.target.matches( '.fictop-modal-overlay, .fictop-modal-close' ) ) {
				finish( '' );
			}
		} );
		popup.addEventListener( 'keydown', function( event ) {
			if ( 'Escape' === event.key ) {
				finish( '' );
			}
		} );
		document.body.appendChild( popup );
		return popup.querySelector( 'h2 + div' );
	};

	/**
	 * Ask Google about the person. Rejects when the person closes the window.
	 *
	 * @return {Promise<string>} Answer to send to the site, which works once.
	 */
	const getToken = function() {
		finish( '' );
		return load().then( function() {
			return new Promise( function( resolve, reject ) {
				pending = { resolve: resolve, reject: reject, opener: document.activeElement };
				if ( null === widget ) {
					const container = isVisible ? createPopup() : document.body.appendChild( document.createElement( 'div' ) );
					widget = window.grecaptcha.render( container, {
						sitekey: config.siteKey,
						size: isVisible ? 'normal' : 'invisible',
						callback: finish,
						'error-callback': function() {
							finish( '', config.strings.loadFailed );
						}
					} );
				} else {
					window.grecaptcha.reset( widget );
				}
				if ( isVisible ) {
					popup.style.display = 'flex';
					popup.setAttribute( 'aria-hidden', 'false' );
					popup.querySelector( 'button' ).focus();
				} else {
					// Google does not say when the person closes its window with the pictures.
					pending.timer = setTimeout( finish, 120000 );
					window.grecaptcha.execute( widget );
				}
			} );
		} );
	};

	const prepareForm = function( box ) {
		const form = box.closest( 'form' );
		let submitter = null;
		const id = window.grecaptcha.render( box, {
			sitekey: config.siteKey,
			size: isVisible ? box.dataset.fictopRecaptcha : 'invisible',
			callback: function() {
				if ( ! isVisible ) {
					form.requestSubmit( submitter );
				}
			}
		} );
		if ( isVisible ) {
			return;
		}
		form.addEventListener( 'submit', function( event ) {
			if ( ! window.grecaptcha.getResponse( id ) ) {
				event.preventDefault();
				event.stopImmediatePropagation();
				submitter = event.submitter;
				window.grecaptcha.execute( id );
			}
		}, true );
	};

	const boxes = document.querySelectorAll( '[data-fictop-recaptcha]' );
	if ( boxes.length ) {
		load().then( function() {
			boxes.forEach( prepareForm );
		} ).catch( function( error ) {
			boxes.forEach( function( box ) {
				box.textContent = error.message;
			} );
		} );
	}

	return { getToken: getToken };
}( window.fictopRecaptcha ) );
