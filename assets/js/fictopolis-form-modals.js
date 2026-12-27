(function() {
	const { __ } = wp.i18n;

	// Texts shared by the story and chapter forms
	window.FictopFormLabels = {
		deleteChapterLastWarning: __('If this is the last visible chapter, prologue, or epilogue, deleting it will hide your story from readers.', 'fictopolis'),
		deleteChapterTitle: __('Delete Chapter', 'fictopolis'),
		deleteChapterWarning: __('Are you sure you want to delete this chapter? This will permanently delete the chapter.', 'fictopolis'),
		hideChapterLastWarning: __('If this is the last visible chapter, prologue, or epilogue, hiding it will hide your story from readers.', 'fictopolis'),
		hideChapterAutoDraftAlert: __('Chapter hidden. Your story has been hidden because it no longer has any visible chapters, prologues, or epilogues.', 'fictopolis'),
		deleteChapterSuccess: __('Chapter deleted successfully.', 'fictopolis'),
		deleteChapterAutoDraftAlert: __('Chapter deleted. Your story has been hidden because it no longer has any visible chapters, prologues, or epilogues.', 'fictopolis'),
		errorCheckingLastChapter: __('Error checking if this is the last chapter. Please try again.', 'fictopolis'),
		errorDeletingChapter: __('An error occurred while deleting the chapter.', 'fictopolis'),
		errorHidingChapter: __('An error occurred while hiding the chapter.', 'fictopolis'),
		errorPublishingChapter: __('An error occurred while making the chapter visible.', 'fictopolis'),
		deleting: __('Deleting...', 'fictopolis'),
		hiding: __('Hiding...', 'fictopolis'),
		publishing: __('Making visible...', 'fictopolis'),
		delete: __('Delete', 'fictopolis'),
		hide: __('Hide', 'fictopolis'),
		publish: __('Make Visible', 'fictopolis'),
		clickEditToFix: __('Click Edit to correct these issues.', 'fictopolis')
	};

	// Notice of a blocked story or chapter, after its author saves a correction
	window.FictopBlockNotice = {
		replace: function(html) {
			var notice = document.getElementById('fictop-block-notice');
			if (notice) {
				notice.outerHTML = html;
			}
		}
	};

	document.addEventListener('submit', function(e) {
		var updateButton = document.querySelector('#update-button, #update-chapter-button');
		if (e.target.matches('.fictop-request-review') && updateButton && !updateButton.disabled) {
			e.preventDefault();
			window.FictopMessages.show('error', __('Save your changes before you ask for a new review.', 'fictopolis'));
		}
	});

	/**
	 * What changed in a form since it was saved. The browser warns before the page closes
	 * with changes that would be lost.
	 */
	window.FictopFormChanges = {
		/**
		 * @param {HTMLFormElement} form
		 * @param {function(boolean)} onCheck - Runs after each check, with whether there are changes
		 * @return {{check: function(), getState: function(), reset: function(Object)}} After a save,
		 *         reset() takes the state that was sent, so what was written meanwhile still counts.
		 */
		watch: function(form, onCheck) {
			// Fields that the form sends for itself, and that a save can change
			var ownFields = /nonce$|^_wp|_submit$|^fictop_(story|chapter)_id$/;
			var saved;

			function getState() {
				var hasEditors = typeof tinymce !== 'undefined';
				var state = { fields: [], editors: {} };
				var editorNames = [];

				if (hasEditors) {
					form.querySelectorAll('textarea.wp-editor-area').forEach(function(textarea) {
						var editor = tinymce.get(textarea.id);
						editorNames.push(textarea.name);
						if (editor && editor.initialized) {
							state.editors[textarea.id] = editor.getContent();
						}
					});
				}

				new FormData(form).forEach(function(value, name) {
					if (typeof value === 'string' && !ownFields.test(name) && editorNames.indexOf(name) === -1) {
						state.fields.push(JSON.stringify([name, value]));
					}
				});
				// The order of the co-authors or fandoms chosen does not count.
				state.fields = state.fields.sort().join();
				return state;
			}

			function hasChanges() {
				var current = getState();
				return current.fields !== saved.fields || Object.keys(saved.editors).some(function(id) {
					return id in current.editors && current.editors[id] !== saved.editors[id];
				});
			}

			function check() {
				onCheck(hasChanges());
			}

			function reset(state) {
				saved = state || getState();
				check();
			}

			function watchEditor(editor) {
				if (!editor || !form.contains(document.getElementById(editor.id))) {
					return;
				}
				var start = function() {
					// The editor rewrites the HTML that it receives, so its own version is the one to compare.
					saved.editors[editor.id] = editor.getContent();
					editor.on('change keyup input undo redo', check);
				};
				if (editor.initialized) {
					start();
				} else {
					editor.on('init', start);
				}
			}

			form.addEventListener('input', check);
			form.addEventListener('change', check);
			// Fandoms, tags and co-authors are added and removed without an event of the form.
			new MutationObserver(function(mutations) {
				if (mutations.some(function(mutation) {
					return !mutation.target.closest('.fictop-form-actions, .wp-editor-wrap');
				})) {
					check();
				}
			}).observe(form, { childList: true, subtree: true });

			window.addEventListener('beforeunload', function(event) {
				if (hasChanges()) {
					event.preventDefault();
					event.returnValue = '';
				}
			});

			reset();
			if (typeof tinymce !== 'undefined') {
				tinymce.on('AddEditor', function(event) {
					watchEditor(event.editor);
				});
				form.querySelectorAll('textarea.wp-editor-area').forEach(function(textarea) {
					watchEditor(tinymce.get(textarea.id));
				});
			}

			return { check: check, getState: getState, reset: reset };
		}
	};
})();
