(function () {
	'use strict';

	var fileInput   = document.getElementById( 'fanfic_avatar_file' );
	var urlInput    = document.getElementById( 'fanfic_avatar_url' );
	var dropzone    = document.getElementById( 'fanfic_avatar_dropzone' );
	var placeholder = document.getElementById( 'fanfic-avatar-placeholder' );
	var preview     = document.getElementById( 'fanfic-avatar-preview' );
	var previewImg  = document.getElementById( 'fanfic-avatar-preview-img' );
	var removeBtn   = document.getElementById( 'fanfic-avatar-remove-btn' );

	if ( ! fileInput || ! dropzone ) { return; }

	function showPreview( src ) {
		previewImg.src            = src;
		preview.style.display     = 'block';
		placeholder.style.display = 'none';
	}

	function clearAvatar() {
		fileInput.value           = '';
		urlInput.value            = '';
		previewImg.src            = '';
		preview.style.display     = 'none';
		placeholder.style.display = '';
	}

	/* File chosen via file picker → preview with FileReader */
	fileInput.addEventListener( 'change', function () {
		var file = this.files[0];
		if ( ! file ) { return; }
		var reader = new FileReader();
		reader.onload = function ( e ) { showPreview( e.target.result ); };
		reader.readAsDataURL( file );
	} );

	/* Remove button: stop the click from bubbling to the <label> (would re-open picker) */
	removeBtn.addEventListener( 'click', function ( e ) {
		e.preventDefault();
		e.stopPropagation();
		clearAvatar();
	} );

	/* Drag-and-drop */
	dropzone.addEventListener( 'dragover', function ( e ) {
		e.preventDefault();
		this.classList.add( 'fanfic-dropzone-dragover' );
	} );
	dropzone.addEventListener( 'dragleave', function () {
		this.classList.remove( 'fanfic-dropzone-dragover' );
	} );
	dropzone.addEventListener( 'drop', function ( e ) {
		e.preventDefault();
		this.classList.remove( 'fanfic-dropzone-dragover' );
		var files = e.dataTransfer.files;
		if ( ! files.length || ! files[0].type.match( 'image.*' ) ) { return; }
		try {
			var dt = new DataTransfer();
			dt.items.add( files[0] );
			fileInput.files = dt.files;
			fileInput.dispatchEvent( new Event( 'change' ) );
		} catch ( _ ) {
			/* DataTransfer not supported – show preview from object URL only */
			showPreview( URL.createObjectURL( files[0] ) );
		}
	} );
}());
