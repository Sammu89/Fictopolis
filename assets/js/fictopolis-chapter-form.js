(function() {
	const { __ } = wp.i18n;

	document.addEventListener('DOMContentLoaded', function() {
		var form = document.querySelector('.fictop-create-chapter-form, .fictop-edit-chapter-form');
		if (!form) return;

		var chapterTypeField = document.getElementById('fictop_chapter_type');
		var chapterNumberField = document.querySelector('.fictop-chapter-number-field');
		var chapterNumberInput = document.getElementById('fictop_chapter_number');
		var formWrapper = document.querySelector('.fictop-chapter-form-create, .fictop-chapter-form-edit');

		// Get available chapter numbers from data attribute
		var availableNumbersJson = formWrapper ? formWrapper.getAttribute('data-available-chapter-numbers') : '[]';
		var availableNumbers = [];
		try {
			availableNumbers = JSON.parse(availableNumbersJson);
		} catch(e) {
			availableNumbers = [];
		}

		function toggleChapterNumberField() {
			if (chapterTypeField.value === 'chapter') {
				chapterNumberField.style.display = '';
				if (chapterNumberInput) {
					chapterNumberInput.removeAttribute('disabled');

					// Auto-fill chapter number if empty and in create mode
					if (!chapterNumberInput.value && availableNumbers.length > 0) {
						var minNumber = Math.min.apply(null, availableNumbers);
						chapterNumberInput.value = minNumber;
					} else if (!chapterNumberInput.value && availableNumbers.length === 0) {
						chapterNumberInput.value = '1';
					}
				}
			} else {
				chapterNumberField.style.display = 'none';
				if (chapterNumberInput) {
					chapterNumberInput.setAttribute('disabled', 'disabled');
					// Clear value when field is hidden (not a regular chapter)
					chapterNumberInput.value = '';
				}
			}
		}

		// Toggle chapter number field on page load
		toggleChapterNumberField();

		// Listen for chapter type changes
		chapterTypeField.addEventListener('change', toggleChapterNumberField);

		// Form validation for chapter content (TinyMCE editor)
		var chapterForm = document.querySelector('.fictop-create-chapter-form, .fictop-edit-chapter-form');
		if (chapterForm) {
			var chapterAjaxUrl = fictopChapterForm.ajaxUrl;
			var updateButton = document.getElementById('update-chapter-button');
			var publishButton = document.getElementById('make-chapter-visible-button');
			var changes = window.FictopFormChanges.watch(chapterForm, function(hasChanges) {
				updateButton.disabled = !hasChanges;
			});

			function moveChapterFormToEditMode(chapterId, editNonce) {
				var createSubmitInput = chapterForm.querySelector('input[name="fictop_create_chapter_submit"]');
				if (createSubmitInput) {
					createSubmitInput.remove();
				}

				var editSubmitInput = chapterForm.querySelector('input[name="fictop_edit_chapter_submit"]');
				if (!editSubmitInput) {
					editSubmitInput = document.createElement('input');
					editSubmitInput.type = 'hidden';
					editSubmitInput.name = 'fictop_edit_chapter_submit';
					editSubmitInput.value = '1';
					chapterForm.appendChild(editSubmitInput);
				}

				var chapterIdInput = chapterForm.querySelector('input[name="fictop_chapter_id"]');
				if (!chapterIdInput) {
					chapterIdInput = document.createElement('input');
					chapterIdInput.type = 'hidden';
					chapterIdInput.name = 'fictop_chapter_id';
					chapterForm.appendChild(chapterIdInput);
				}
				chapterIdInput.value = String(chapterId);

				var createNonceInput = chapterForm.querySelector('input[name="fictop_create_chapter_nonce"]');
				if (createNonceInput) {
					createNonceInput.name = 'fictop_edit_chapter_nonce';
				}

				var editNonceInput = chapterForm.querySelector('input[name="fictop_edit_chapter_nonce"]');
				if (!editNonceInput) {
					editNonceInput = document.createElement('input');
					editNonceInput.type = 'hidden';
					editNonceInput.name = 'fictop_edit_chapter_nonce';
					chapterForm.appendChild(editNonceInput);
				}
				if (editNonce) {
					editNonceInput.value = editNonce;
				}
			}

			function getChapterButtonMarkup(label, iconClass) {
				return '<span class="fictop-button-icon" aria-hidden="true"><span class="dashicons ' + iconClass + '"></span></span><span class="fictop-button-text">' + label + '</span>';
			}

			// The button schedules the chapter when the date is in the future.
			function syncPublishButton() {
				var dateField = document.getElementById('fictop_chapter_publish_date');
				// Both are times of the site, so the timezone of the browser does not matter.
				var isFuture = !!dateField && Date.parse(dateField.value + 'Z') > Date.parse(dateField.getAttribute('data-site-time') + 'Z') + performance.now();
				var firstChapterNote = document.getElementById('first-chapter-note');
				publishButton.innerHTML = isFuture
					? getChapterButtonMarkup(__('Schedule', 'fictopolis'), 'dashicons-clock')
					: getChapterButtonMarkup(__('Publish', 'fictopolis'), 'dashicons-yes-alt');
				if (firstChapterNote) {
					firstChapterNote.classList.toggle('screen-reader-text', isFuture);
				}
			}

			var schedulingDateField = document.getElementById('fictop_chapter_publish_date');
			if (schedulingDateField) {
				schedulingDateField.addEventListener('input', syncPublishButton);
				syncPublishButton();
			}

			// Each button says in which states of the chapter it shows
			function showChapterActions(status, chapterId, editUrl) {
				chapterForm.querySelectorAll('[data-chapter-status]').forEach(function(element) {
					element.hidden = element.getAttribute('data-chapter-status').split(' ').indexOf(status) === -1;
				});
				chapterForm.querySelector('#hide-chapter-button').setAttribute('data-chapter-id', chapterId);
				var viewUrl = new URL(editUrl, window.location.origin);
				viewUrl.searchParams.delete('action');
				chapterForm.querySelector('[data-fictop-chapter-view]').href = viewUrl.toString();

				var statusBadge = document.querySelector('[data-badge-scope="chapter-form-status"]');
				var state = {
					publish: ['published', 'is-success', 'visibility', __('Visible', 'fictopolis')],
					future: ['future', 'is-info', 'clock', __('Scheduled', 'fictopolis')]
				}[status] || ['draft', 'is-warning', 'hidden', __('Hidden', 'fictopolis')];
				if (statusBadge) {
					statusBadge.className = 'fictop-badge fictop-badge--status fictop-badge--status-lg ' + state[1] + ' fictop-status-' + state[0];
					statusBadge.setAttribute('data-status', state[0]);
					statusBadge.innerHTML = '<span class="dashicons dashicons-' + state[2] + '" aria-hidden="true"></span>' + state[3];
				}
			}

			chapterForm.addEventListener('submit', function(e) {
				var submitter = e.submitter || document.activeElement;
				// Get content from TinyMCE editor
				var editorContent = '';
				if (typeof tinymce !== 'undefined' && tinymce.get('fictop_chapter_content')) {
					editorContent = tinymce.get('fictop_chapter_content').getContent({format: 'text'});
				} else {
					// Fallback to textarea
					var contentField = document.getElementById('fictop_chapter_content');
					if (contentField) {
						editorContent = contentField.value;
					}
				}

				// Check if content is empty (strip HTML tags and trim)
				var textContent = editorContent.replace(/<[^>]*>/g, '').trim();

				if (textContent.length === 0) {
					e.preventDefault();
					FictopMessages.show('error', __('Please enter content for your chapter.', 'fictopolis'));
					// Try to focus the editor
					if (typeof tinymce !== 'undefined' && tinymce.get('fictop_chapter_content')) {
						tinymce.get('fictop_chapter_content').focus();
					}
					// Scroll to editor
					var editorContainer = document.getElementById('wp-fictop_chapter_content-wrap');
					if (editorContainer) {
						editorContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });
						// Highlight briefly
						editorContainer.style.border = '2px solid #e74c3c';
						setTimeout(function() {
							editorContainer.style.border = '';
						}, 3000);
					}
					return false;
				}

				e.preventDefault();

				if (typeof tinymce !== 'undefined' && typeof tinymce.triggerSave === 'function') {
					tinymce.triggerSave();
				}

				var isEditMode = !!chapterForm.querySelector('input[name="fictop_edit_chapter_submit"]');
				var ajaxAction = isEditMode ? 'fictop_edit_chapter' : 'fictop_create_chapter';
				var sentState = changes.getState();
				var chapterFormData = new FormData(chapterForm);
				chapterFormData.append('action', ajaxAction);

				if (submitter && submitter.name && submitter.value) {
					chapterFormData.set(submitter.name, submitter.value);
				}

				var allSubmitButtons = chapterForm.querySelectorAll('button[type="submit"]');
				var originalButtonLabel = submitter ? submitter.innerHTML : '';
				allSubmitButtons.forEach(function(button) {
					button.disabled = true;
				});
				if (submitter) {
					submitter.textContent = __('Saving...', 'fictopolis');
				}

				fetch(chapterAjaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: chapterFormData
				})
				.then(function(response) {
					return response.json();
				})
				.then(function(payload) {
					var data = payload && payload.data ? payload.data : {};

					if (!payload || !payload.success) {
						var errorMessage = '';
						if (data.errors && data.errors.length) {
							errorMessage = data.errors.join(' ');
						} else {
							errorMessage = data.message || __('Failed to save chapter. Please try again.', 'fictopolis');
						}
						FictopMessages.show('error', errorMessage);
						return;
					}

					FictopMessages.show('success', data.message || __('Chapter saved successfully.', 'fictopolis'));

					if (!isEditMode && data.chapter_id) {
						moveChapterFormToEditMode(data.chapter_id, data.edit_nonce || '');
					} else if (isEditMode && data.edit_nonce) {
						var editNonceInput = chapterForm.querySelector('input[name="fictop_edit_chapter_nonce"]');
						if (editNonceInput) {
							editNonceInput.value = data.edit_nonce;
						}
					}

					changes.reset(sentState);

					if (data.block_notice) {
						FictopBlockNotice.replace(data.block_notice);
					} else if (data.chapter_status) {
						showChapterActions(data.chapter_status, data.chapter_id, data.edit_url);
					}

					if (data.edit_url) {
						window.history.replaceState({}, '', data.edit_url);
					}

					if (data.story_auto_drafted) {
						FictopMessages.show('warning', __('Story was automatically hidden because this was its last visible chapter, prologue, or epilogue.', 'fictopolis'));
					}
				})
				.catch(function(error) {
					console.error('Error saving chapter via AJAX:', error);
					FictopMessages.show('error', __('An unexpected error occurred while saving the chapter.', 'fictopolis'));
				})
				.finally(function() {
					allSubmitButtons.forEach(function(button) {
						button.disabled = false;
					});
					if (submitter) {
						submitter.innerHTML = originalButtonLabel;
					}
					changes.check();
				});
			});
		}
	});
})();
