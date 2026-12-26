// The form of an email: the words that fill themselves in, the preview and the test.
jQuery( function( $ ) {
	const { __ } = wp.i18n;
	const form = document.getElementById( 'fictop-email' );
	const subject = document.getElementById( 'fictop-email-subject' );
	const body = document.getElementById( 'fictop_email_body' );
	const status = document.getElementById( 'fictop-email-status' );
	const preview = document.getElementById( 'fictop-email-preview' );
	let isInSubject = false;

	// Each word goes to the field where the person was writing.
	subject.addEventListener( 'focus', function() {
		isInSubject = true;
	} );
	body.addEventListener( 'focus', function() {
		isInSubject = false;
	} );
	$( document ).on( 'tinymce-editor-init', function( event, editor ) {
		editor.on( 'focus', function() {
			isInSubject = false;
		} );
	} );

	const makeWord = function( button ) {
		const word = document.createElement( 'span' );
		word.className = 'fictop-word';
		word.contentEditable = 'false';
		word.dataset.fictopWord = button.dataset.fictopInsert;
		word.textContent = button.textContent;
		return word;
	};

	const insertInSubject = function( word ) {
		const selection = window.getSelection();
		if ( ! selection.rangeCount || ! subject.contains( selection.anchorNode ) ) {
			subject.append( word );
			return;
		}
		const range = selection.getRangeAt( 0 );
		range.deleteContents();
		range.insertNode( word );
		range.setStartAfter( word );
		range.collapse( true );
		selection.removeAllRanges();
		selection.addRange( range );
	};

	$( '[data-fictop-insert]' ).on( 'mousedown', function( event ) {
		// The cursor stays where it was.
		event.preventDefault();
	} ).on( 'click', function() {
		const editor = window.tinymce && window.tinymce.get( body.id );
		if ( isInSubject ) {
			insertInSubject( makeWord( this ) );
		} else if ( editor ) {
			editor.insertContent( makeWord( this ).outerHTML );
		} else {
			body.setRangeText( '{{' + this.dataset.fictopInsert + '}}' );
		}
	} );

	// The subject is one line of text, without formats.
	subject.addEventListener( 'keydown', function( event ) {
		if ( 'Enter' === event.key ) {
			event.preventDefault();
		}
	} );
	subject.addEventListener( 'paste', function( event ) {
		event.preventDefault();
		insertInSubject( document.createTextNode( event.clipboardData.getData( 'text/plain' ).replace( /\s+/g, ' ' ) ) );
	} );

	const fillFields = function() {
		const text = subject.cloneNode( true );
		text.querySelectorAll( '[data-fictop-word]' ).forEach( function( word ) {
			word.replaceWith( '{{' + word.dataset.fictopWord + '}}' );
		} );
		form.elements.fictop_subject.value = text.textContent;
		if ( window.tinymce ) {
			window.tinymce.triggerSave();
		}
	};

	form.addEventListener( 'submit', function( event ) {
		if ( event.submitter && 'fictop_reset' === event.submitter.name && ! window.confirm( __( 'Go back to the original text? The one that is saved is deleted.', 'fictopolis' ) ) ) {
			event.preventDefault();
			return;
		}
		fillFields();
	} );

	$( '[data-fictop-try]' ).on( 'click', function() {
		const button = this;
		const isTest = 'send' === button.dataset.fictopTry;
		fillFields();
		const data = new FormData( form );
		data.set( 'action', 'fictop_try_email' );
		if ( isTest ) {
			data.set( 'fictop_send', '1' );
		}
		button.disabled = true;
		status.textContent = '';
		$.ajax( { url: ajaxurl, type: 'POST', data: data, processData: false, contentType: false } ).done( function( response ) {
			if ( isTest || ! response.success ) {
				status.textContent = response.data.message;
				return;
			}
			preview.querySelector( 'p' ).textContent = response.data.subject;
			preview.querySelector( 'iframe' ).srcdoc = response.data.body;
			preview.hidden = false;
			preview.scrollIntoView( { behavior: 'smooth' } );
		} ).fail( function() {
			status.textContent = __( 'Something went wrong. Reload the page and try again.', 'fictopolis' );
		} ).always( function() {
			button.disabled = false;
		} );
	} );
} );
