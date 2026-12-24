(function() {
	const { __ } = wp.i18n;

	document.addEventListener('DOMContentLoaded', function() {
		var form = document.querySelector('.fanfic-create-chapter-form, .fanfic-edit-chapter-form');
		if (!form) return;

		var chapterTypeInputs = document.querySelectorAll('.fanfic-chapter-type-input');
		var chapterNumberField = document.querySelector('.fanfic-chapter-number-field');
		var chapterNumberInput = document.getElementById('fanfic_chapter_number');
		var formWrapper = document.querySelector('.fanfic-chapter-form-create, .fanfic-chapter-form-edit');

		// Get available chapter numbers from data attribute
		var availableNumbersJson = formWrapper ? formWrapper.getAttribute('data-available-chapter-numbers') : '[]';
		var availableNumbers = [];
		try {
			availableNumbers = JSON.parse(availableNumbersJson);
		} catch(e) {
			availableNumbers = [];
		}

		function toggleChapterNumberField() {
			var selectedType = document.querySelector('.fanfic-chapter-type-input:checked');
			if (selectedType && selectedType.value === 'chapter') {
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
		chapterTypeInputs.forEach(function(input) {
			input.addEventListener('change', toggleChapterNumberField);
		});

		// Change detection for the Update button

		if (form) {
			var tinymceInitialized = false; // Track if TinyMCE has finished initial load

			function checkForChanges() {
				function normalizeComparableChapterNumber(value) {
					var normalized = (typeof value === 'string' ? value : '').trim();
					return '0' === normalized ? '' : normalized;
				}

				var titleField = document.getElementById('fanfic_chapter_title');
				var contentField = document.getElementById('fanfic_chapter_content');
				var typeRadios = document.querySelectorAll('.fanfic-chapter-type-input:checked');
				var numberField = document.getElementById('fanfic_chapter_number');
				var publishDateField = document.getElementById('fanfic_chapter_publish_date');
				var notesEnabledField = document.querySelector('input[name="fanfic_author_notes_enabled"]');
				var notesPositionField = document.querySelector('select[name="fanfic_author_notes_position"]');
				var notesTextarea = document.querySelector('textarea[name="fanfic_author_notes"]');
				var commentsEnabledField = document.getElementById('fanfic_chapter_comments_enabled');

				var currentTitle = titleField ? titleField.value : '';
				var currentType = typeRadios.length > 0 ? typeRadios[0].value : '';
				var currentNumber = (numberField && numberField.style.display !== 'none') ? numberField.value : '';
				var currentPublishDate = publishDateField ? publishDateField.value : '';
				var currentNotesEnabled = notesEnabledField && notesEnabledField.checked ? '1' : '0';
				var currentNotesPosition = notesPositionField ? notesPositionField.value : 'below';
				var currentCommentsEnabled = commentsEnabledField && commentsEnabledField.checked ? '1' : '0';
				var currentNotesContent = '';
				if (typeof tinymce !== 'undefined' && tinymce.get('fanfic_chapter_author_notes')) {
					currentNotesContent = tinymce.get('fanfic_chapter_author_notes').getContent();
				} else if (notesTextarea) {
					currentNotesContent = notesTextarea.value;
				}

				// Get content from TinyMCE if available, otherwise from textarea
				var currentContent = '';
				var editorAvailable = false;
			if (typeof tinymce !== 'undefined' && tinymce.get('fanfic_chapter_content')) {
				currentContent = tinymce.get('fanfic_chapter_content').getContent({ format: 'text' });
				editorAvailable = true;
			} else if (contentField) {
				currentContent = contentField.value;
			}

				// Skip check if TinyMCE hasn't initialized yet and is returning empty content
				// This prevents false positives during initialization
				function normalizeComparableText(value) {
					return (typeof value === 'string' ? value : '').replace(/\r\n/g, '\n').trim();
				}

				var originalTitle = form.getAttribute('data-original-title') || '';
				var originalContent = normalizeComparableText(form.getAttribute('data-original-content') || '');
				var originalType = form.getAttribute('data-original-type') || '';
				var originalNumber = form.getAttribute('data-original-number') || '';
				var originalPublishDate = form.getAttribute('data-original-publish-date');
				var originalNotesEnabled = form.getAttribute('data-original-notes-enabled');
				var originalNotesPosition = form.getAttribute('data-original-notes-position');
				var originalNotesContent = form.getAttribute('data-original-notes-content');

				if (null === form.getAttribute('data-original-title')) {
					originalTitle = currentTitle;
					form.setAttribute('data-original-title', originalTitle);
				}
				if (null === form.getAttribute('data-original-content')) {
					originalContent = currentContent;
					form.setAttribute('data-original-content', originalContent);
				}
				if (null === form.getAttribute('data-original-type')) {
					originalType = currentType;
					form.setAttribute('data-original-type', originalType);
				}
				if (null === form.getAttribute('data-original-number')) {
					originalNumber = currentNumber;
					form.setAttribute('data-original-number', originalNumber);
				}

				if (null === originalPublishDate) {
					originalPublishDate = currentPublishDate;
					form.setAttribute('data-original-publish-date', originalPublishDate);
				}
				if (null === originalNotesEnabled) {
					originalNotesEnabled = currentNotesEnabled;
					form.setAttribute('data-original-notes-enabled', originalNotesEnabled);
				}
				if (null === originalNotesPosition) {
					originalNotesPosition = currentNotesPosition;
					form.setAttribute('data-original-notes-position', originalNotesPosition);
				}
				if (null === originalNotesContent) {
					originalNotesContent = currentNotesContent;
					form.setAttribute('data-original-notes-content', originalNotesContent);
				}

				var originalCommentsEnabled = form.getAttribute('data-original-comments-enabled');
				if (null === originalCommentsEnabled) {
					originalCommentsEnabled = currentCommentsEnabled;
					form.setAttribute('data-original-comments-enabled', originalCommentsEnabled);
				}

				if (editorAvailable && !tinymceInitialized && originalContent.length > 0 && currentContent.length === 0) {
					return;
				}

				currentContent = normalizeComparableText(currentContent);
				currentNumber = normalizeComparableChapterNumber(currentNumber);
				originalNumber = normalizeComparableChapterNumber(originalNumber);

				var hasChanges = (currentTitle !== originalTitle) ||
								(currentContent !== originalContent) ||
								(currentType !== originalType) ||
								(currentNumber !== originalNumber) ||
								(currentPublishDate !== originalPublishDate) ||
								(currentNotesEnabled !== originalNotesEnabled) ||
								(currentNotesPosition !== originalNotesPosition) ||
								(currentNotesContent !== originalNotesContent) ||
								(currentCommentsEnabled !== originalCommentsEnabled);

				var liveUpdateBtn = document.getElementById('update-chapter-button');
				if (liveUpdateBtn) {
					liveUpdateBtn.disabled = !hasChanges;
				}

				// In create mode, Reset should only become available once the form is dirty.
				var resetButton = document.getElementById('chapter-reset-button');
				if (resetButton && !liveUpdateBtn) {
					resetButton.disabled = !hasChanges;
					if (hasChanges) {
						resetButton.removeAttribute('aria-disabled');
					} else {
						resetButton.setAttribute('aria-disabled', 'true');
					}
				}
			}

			// Universal field tracking: any field mutation inside the current content
			// section re-checks dirty state, including dynamically added fields.
			var formSection = form.closest('.fanfic-content-section');
			var listenerScope = formSection || form;

			function isTrackedChapterField(target) {
				if (!target || !form.contains(target)) {
					return false;
				}

				var tagName = target.tagName ? target.tagName.toLowerCase() : '';
				if (tagName !== 'input' && tagName !== 'textarea' && tagName !== 'select') {
					return false;
				}

				var inputType = (target.type || '').toLowerCase();
				if (inputType === 'submit' || inputType === 'button' || inputType === 'reset' || inputType === 'file') {
					return false;
				}

				return true;
			}

			function handleUniversalFieldChange(event) {
				if (!isTrackedChapterField(event.target)) {
					return;
				}
				checkForChanges();
			}

			listenerScope.addEventListener('input', handleUniversalFieldChange);
			listenerScope.addEventListener('change', handleUniversalFieldChange);

			// Listen for TinyMCE changes
			if (typeof tinymce !== 'undefined') {
				function attachChapterEditorEvents(editor) {
					if (!editor || editor.fanficEventsAttached) {
						return;
					}

					if (editor.id === 'fanfic_chapter_content') {
						// Wait for TinyMCE to fully initialize with content
						editor.on('init', function() {
							tinymceInitialized = true;
							// Run initial check now that TinyMCE is ready
							setTimeout(checkForChanges, 100);
						});
					}

					if (editor.id === 'fanfic_chapter_content' || editor.id === 'fanfic_chapter_author_notes') {
						editor.on('change keyup paste input NodeChange', function() {
							checkForChanges();
						});
					}

					editor.fanficEventsAttached = true;
				}

				tinymce.on('AddEditor', function(e) {
					attachChapterEditorEvents(e.editor);
				});

				// If TinyMCE is already initialized
				if (tinymce.get('fanfic_chapter_content')) {
					var editor = tinymce.get('fanfic_chapter_content');
					attachChapterEditorEvents(editor);
					setTimeout(checkForChanges, 100);
				}
				if (tinymce.get('fanfic_chapter_author_notes')) {
					attachChapterEditorEvents(tinymce.get('fanfic_chapter_author_notes'));
				}

				// Poll for TinyMCE initialization
				var tinymceCheckInterval = setInterval(function() {
					var editor = tinymce.get('fanfic_chapter_content');
					if (editor && !editor.fanficEventsAttached) {
						attachChapterEditorEvents(editor);
						clearInterval(tinymceCheckInterval);

						// Run initial check
						setTimeout(checkForChanges, 100);
					}
				}, 500);

				// Clear interval after 10 seconds
				setTimeout(function() {
					clearInterval(tinymceCheckInterval);
				}, 10000);
			}

			// Note: Initial checkForChanges() is now called after TinyMCE initialization
			// to prevent race condition where TinyMCE returns empty content before loading

			window.addEventListener('beforeunload', function(e) {
				if (window.__fanficChapterResetting) {
					return;
				}
				var updateBtn = document.getElementById('update-chapter-button');
				var hasUnsaved = (updateBtn && !updateBtn.disabled);
				if (hasUnsaved) {
					e.preventDefault();
				}
			});

			var chapterResetButton = document.getElementById('chapter-reset-button');
			if (chapterResetButton) {
				chapterResetButton.addEventListener('click', function(e) {
					e.preventDefault();
					window.__fanficChapterResetting = true;
					window.location.reload();
				});
			}

		}

		// Form validation for chapter content (TinyMCE editor)
		var chapterForm = document.querySelector('.fanfic-create-chapter-form, .fanfic-edit-chapter-form');
		if (chapterForm) {
			var chapterAjaxUrl = fanficChapterForm.ajaxUrl;
			function moveChapterFormToEditMode(chapterId, editNonce) {
				var createSubmitInput = chapterForm.querySelector('input[name="fanfic_create_chapter_submit"]');
				if (createSubmitInput) {
					createSubmitInput.remove();
				}

				var editSubmitInput = chapterForm.querySelector('input[name="fanfic_edit_chapter_submit"]');
				if (!editSubmitInput) {
					editSubmitInput = document.createElement('input');
					editSubmitInput.type = 'hidden';
					editSubmitInput.name = 'fanfic_edit_chapter_submit';
					editSubmitInput.value = '1';
					chapterForm.appendChild(editSubmitInput);
				}

				var chapterIdInput = chapterForm.querySelector('input[name="fanfic_chapter_id"]');
				if (!chapterIdInput) {
					chapterIdInput = document.createElement('input');
					chapterIdInput.type = 'hidden';
					chapterIdInput.name = 'fanfic_chapter_id';
					chapterForm.appendChild(chapterIdInput);
				}
				chapterIdInput.value = String(chapterId);

				var createNonceInput = chapterForm.querySelector('input[name="fanfic_create_chapter_nonce"]');
				if (createNonceInput) {
					createNonceInput.name = 'fanfic_edit_chapter_nonce';
				}

				var editNonceInput = chapterForm.querySelector('input[name="fanfic_edit_chapter_nonce"]');
				if (!editNonceInput) {
					editNonceInput = document.createElement('input');
					editNonceInput.type = 'hidden';
					editNonceInput.name = 'fanfic_edit_chapter_nonce';
					chapterForm.appendChild(editNonceInput);
				}
				if (editNonce) {
					editNonceInput.value = editNonce;
				}
			}

			function getChapterViewUrl(editUrl) {
				if (!editUrl) {
					return '';
				}
				try {
					var parsed = new URL(editUrl, window.location.origin);
					parsed.searchParams.delete('action');
					var normalized = parsed.toString();
					if (normalized.slice(-1) === '?') {
						normalized = normalized.slice(0, -1);
					}
					return normalized;
				} catch (err) {
					return '';
				}
			}

			function getChapterButtonMarkup(label, iconClass) {
				return '<span class="fanfic-button-icon" aria-hidden="true"><span class="dashicons ' + iconClass + '"></span></span><span class="fanfic-button-text">' + label + '</span>';
			}

			function getChapterBadgeToneClass(statusClass) {
				var normalized = String(statusClass || '').toLowerCase();
				if (['publish', 'published', 'visible', 'active', 'enabled'].indexOf(normalized) !== -1) {
					return 'is-success';
				}
				if (['draft', 'hidden', 'pending'].indexOf(normalized) !== -1) {
					return 'is-warning';
				}
				if (['blocked', 'suspended', 'deleted'].indexOf(normalized) !== -1) {
					return 'is-danger';
				}
				if (['dismissed', 'info', 'future'].indexOf(normalized) !== -1) {
					return 'is-info';
				}
				return 'is-muted';
			}

			function getChapterStatusBadgeClass(statusClass) {
				var normalized = String(statusClass || '').toLowerCase();
				var toneClass = getChapterBadgeToneClass(normalized);
				return 'fanfic-badge fanfic-badge--status fanfic-badge--status-lg ' + toneClass + ' fanfic-status-' + normalized;
			}

			// The button schedules the chapter when the date is in the future.
			function syncMakeVisibleLabel() {
				var button = document.getElementById('make-chapter-visible-button');
				if (!button) {
					return;
				}
				var dateField = document.getElementById('fanfic_chapter_publish_date');
				// Both are times of the site, so the timezone of the browser does not matter.
				var isFuture = !!dateField && Date.parse(dateField.value + 'Z') > Date.parse(dateField.getAttribute('data-site-time') + 'Z') + performance.now();
				button.innerHTML = isFuture
					? getChapterButtonMarkup(__('Schedule', 'fanfiction-manager'), 'dashicons-clock')
					: getChapterButtonMarkup(__('Make Visible', 'fanfiction-manager'), 'dashicons-visibility');
			}

			var schedulingDateField = document.getElementById('fanfic_chapter_publish_date');
			if (schedulingDateField) {
				schedulingDateField.addEventListener('input', syncMakeVisibleLabel);
				syncMakeVisibleLabel();
			}

			function syncChapterActionButtons(chapterStatus, chapterId, storyId, editUrl) {
				var actionsContainer = chapterForm.querySelector('.fanfic-form-actions');
				if (!actionsContainer) {
					return;
				}

				var primaryButton = actionsContainer.querySelector('#update-chapter-button, button[type="submit"][name="fanfic_chapter_action"]');
				var secondaryButton = actionsContainer.querySelector('#hide-chapter-button, #make-chapter-visible-button, #cancel-chapter-schedule-button');
				if (!primaryButton || !secondaryButton) {
					return;
				}
				var viewLink = actionsContainer.querySelector('a[data-fanfic-chapter-view="1"]');
				var resetButton = actionsContainer.querySelector('#chapter-reset-button');
				var chapterViewUrl = getChapterViewUrl(editUrl);

				// Primary always becomes Update (dirty-tracked, disabled until changes)
				primaryButton.value = 'update';
				primaryButton.id = 'update-chapter-button';
				primaryButton.innerHTML = getChapterButtonMarkup(__('Update', 'fanfiction-manager'), 'dashicons-yes-alt');
				primaryButton.disabled = true;

				// Update status badge
				var statusBadge = document.querySelector('[data-badge-type="status"][data-badge-scope="chapter-form-status"]');
				if (statusBadge) {
					if (chapterStatus === 'publish') {
						statusBadge.className = getChapterStatusBadgeClass('visible');
						statusBadge.setAttribute('data-status', 'visible');
						statusBadge.textContent = __('Visible', 'fanfiction-manager');
					} else if (chapterStatus === 'future') {
						statusBadge.className = getChapterStatusBadgeClass('future');
						statusBadge.setAttribute('data-status', 'future');
						statusBadge.innerHTML = '<span class="dashicons dashicons-clock"></span>' + __('Scheduled', 'fanfiction-manager');
					} else {
						statusBadge.className = getChapterStatusBadgeClass('hidden');
						statusBadge.setAttribute('data-status', 'hidden');
						statusBadge.innerHTML = '<span class="dashicons dashicons-hidden"></span>' + __('Hidden', 'fanfiction-manager');
					}
				}

				if (chapterStatus === 'publish') {
					// Secondary becomes Hide Chapter
					secondaryButton.value = 'draft';
					secondaryButton.id = 'hide-chapter-button';
					secondaryButton.innerHTML = getChapterButtonMarkup(__('Hide Chapter', 'fanfiction-manager'), 'dashicons-hidden');
					secondaryButton.disabled = false;
					secondaryButton.removeAttribute('aria-disabled');
					if (chapterId) {
						secondaryButton.setAttribute('data-chapter-id', String(chapterId));
					}
					if (storyId) {
						secondaryButton.setAttribute('data-story-id', String(storyId));
					}

					// Create or update the View link
					if (!viewLink && chapterViewUrl) {
						var backLink = actionsContainer.querySelector('a.fanfic-button.secondary:not([data-fanfic-chapter-view])');
						viewLink = document.createElement('a');
						viewLink.className = 'fanfic-button secondary';
						viewLink.target = '_blank';
						viewLink.rel = 'noopener noreferrer';
						viewLink.setAttribute('data-fanfic-chapter-view', '1');
						viewLink.innerHTML = getChapterButtonMarkup(__('View', 'fanfiction-manager'), 'dashicons-external');
						viewLink.href = chapterViewUrl;
						if (backLink) {
							actionsContainer.insertBefore(viewLink, backLink);
						} else {
							actionsContainer.appendChild(viewLink);
						}
					} else if (viewLink && chapterViewUrl) {
						viewLink.href = chapterViewUrl;
						viewLink.target = '_blank';
						viewLink.rel = 'noopener noreferrer';
						viewLink.innerHTML = getChapterButtonMarkup(__('View', 'fanfiction-manager'), 'dashicons-external');
						viewLink.classList.remove('is-disabled', 'disabled');
						viewLink.removeAttribute('aria-disabled');
						viewLink.removeAttribute('tabindex');
					}
				} else {
					// Secondary becomes Cancel Scheduling or Make Visible
					if (chapterStatus === 'future') {
						secondaryButton.value = 'draft';
						secondaryButton.id = 'cancel-chapter-schedule-button';
						secondaryButton.innerHTML = getChapterButtonMarkup(__('Cancel Scheduling', 'fanfiction-manager'), 'dashicons-dismiss');
					} else {
						secondaryButton.value = 'publish';
						secondaryButton.id = 'make-chapter-visible-button';
						syncMakeVisibleLabel();
					}
					secondaryButton.disabled = false;
					secondaryButton.removeAttribute('aria-disabled');
					secondaryButton.removeAttribute('data-chapter-id');
					secondaryButton.removeAttribute('data-story-id');

					if (viewLink) {
						viewLink.remove();
					}
				}

				if (resetButton) {
					resetButton.disabled = false;
					resetButton.removeAttribute('aria-disabled');
				}
			}

			chapterForm.addEventListener('submit', function(e) {
				var submitter = e.submitter || document.activeElement;
				// Get content from TinyMCE editor
				var editorContent = '';
				if (typeof tinymce !== 'undefined' && tinymce.get('fanfic_chapter_content')) {
					editorContent = tinymce.get('fanfic_chapter_content').getContent({format: 'text'});
				} else {
					// Fallback to textarea
					var contentField = document.getElementById('fanfic_chapter_content');
					if (contentField) {
						editorContent = contentField.value;
					}
				}

				// Check if content is empty (strip HTML tags and trim)
				var textContent = editorContent.replace(/<[^>]*>/g, '').trim();

				if (textContent.length === 0) {
					e.preventDefault();
					FanficFormMessages.show('error', __('Please enter content for your chapter.', 'fanfiction-manager'), true);
					// Try to focus the editor
					if (typeof tinymce !== 'undefined' && tinymce.get('fanfic_chapter_content')) {
						tinymce.get('fanfic_chapter_content').focus();
					}
					// Scroll to editor
					var editorContainer = document.getElementById('wp-fanfic_chapter_content-wrap');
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

				var isEditMode = !!chapterForm.querySelector('input[name="fanfic_edit_chapter_submit"]');
				var ajaxAction = isEditMode ? 'fanfic_edit_chapter' : 'fanfic_create_chapter';
				var chapterFormData = new FormData(chapterForm);
				chapterFormData.append('action', ajaxAction);

				if (submitter && submitter.name && submitter.value) {
					chapterFormData.set(submitter.name, submitter.value);
				}

				var allSubmitButtons = chapterForm.querySelectorAll('button[type="submit"]');
				var originalButtonLabel = submitter ? submitter.textContent : '';
				var shouldRestoreSubmitterLabel = true;
				allSubmitButtons.forEach(function(button) {
					button.disabled = true;
				});
				if (submitter) {
					submitter.textContent = __('Saving...', 'fanfiction-manager');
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
							errorMessage = data.message || __('Failed to save chapter. Please try again.', 'fanfiction-manager');
						}
						FanficFormMessages.show('error', errorMessage, true);
						return;
					}

					FanficFormMessages.show('success', data.message || __('Chapter saved successfully.', 'fanfiction-manager'), false);

					if (!isEditMode && data.chapter_id) {
						moveChapterFormToEditMode(data.chapter_id, data.edit_nonce || '');
					} else if (isEditMode && data.edit_nonce) {
						var editNonceInput = chapterForm.querySelector('input[name="fanfic_edit_chapter_nonce"]');
						if (editNonceInput) {
							editNonceInput.value = data.edit_nonce;
						}
					}

					var titleField = document.getElementById('fanfic_chapter_title');
					var contentField = document.getElementById('fanfic_chapter_content');
					var typeField = document.querySelector('.fanfic-chapter-type-input:checked');
					var numberField = document.getElementById('fanfic_chapter_number');
					var publishDateField = document.getElementById('fanfic_chapter_publish_date');
					var notesEnabledField = document.querySelector('input[name="fanfic_author_notes_enabled"]');
					var notesPositionField = document.querySelector('select[name="fanfic_author_notes_position"]');
					var notesTextarea = document.querySelector('textarea[name="fanfic_author_notes"]');
					var savedContent = '';
					if (typeof tinymce !== 'undefined' && tinymce.get('fanfic_chapter_content')) {
						savedContent = tinymce.get('fanfic_chapter_content').getContent();
					} else if (contentField) {
						savedContent = contentField.value;
					}
					var savedNotesContent = '';
					if (typeof tinymce !== 'undefined' && tinymce.get('fanfic_chapter_author_notes')) {
						savedNotesContent = tinymce.get('fanfic_chapter_author_notes').getContent();
					} else if (notesTextarea) {
						savedNotesContent = notesTextarea.value;
					}

					chapterForm.setAttribute('data-original-title', titleField ? titleField.value : '');
					chapterForm.setAttribute('data-original-content', savedContent);
					chapterForm.setAttribute('data-original-type', typeField ? typeField.value : '');
					chapterForm.setAttribute('data-original-number', numberField ? numberField.value : '');
					chapterForm.setAttribute('data-original-publish-date', publishDateField ? publishDateField.value : '');
					chapterForm.setAttribute('data-original-notes-enabled', notesEnabledField && notesEnabledField.checked ? '1' : '0');
					chapterForm.setAttribute('data-original-notes-position', notesPositionField ? notesPositionField.value : 'below');
					chapterForm.setAttribute('data-original-notes-content', savedNotesContent);
					var commentsEnabledField = document.getElementById('fanfic_chapter_comments_enabled');
					chapterForm.setAttribute('data-original-comments-enabled', commentsEnabledField && commentsEnabledField.checked ? '1' : '0');

					if (data.chapter_status) {
						var storyIdInput = chapterForm.querySelector('input[name="fanfic_story_id"]');
						var storyId = storyIdInput ? storyIdInput.value : '';
						syncChapterActionButtons(data.chapter_status, data.chapter_id || '', data.story_id || storyId, data.edit_url || data.redirect_url || '');
					}
					shouldRestoreSubmitterLabel = false;

					if (data.edit_url) {
						window.history.replaceState({}, '', data.edit_url);
					} else if (data.redirect_url) {
						window.history.replaceState({}, '', data.redirect_url);
					}

					if (data.story_auto_drafted) {
						FanficFormMessages.show('error', __('Story was automatically hidden because this was its last visible chapter, prologue, or epilogue.', 'fanfiction-manager'), true);
					}

					if (data.is_first_published_chapter) {
						FanficFormMessages.show('success', __('This is your first visible chapter, prologue, or epilogue. You can now make your story visible.', 'fanfiction-manager'), false);
					}
				})
				.catch(function(error) {
					console.error('Error saving chapter via AJAX:', error);
					FanficFormMessages.show('error', __('An unexpected error occurred while saving the chapter.', 'fanfiction-manager'), true);
				})
				.finally(function() {
					allSubmitButtons.forEach(function(button) {
						button.disabled = false;
						button.removeAttribute('aria-busy');
					});
					if (submitter && shouldRestoreSubmitterLabel) {
						submitter.textContent = originalButtonLabel;
					}
					// After a save, only re-disable the dirty-tracked Update button
					var updateButton = document.getElementById('update-chapter-button');
					if (updateButton && !shouldRestoreSubmitterLabel) {
						updateButton.disabled = true;
					}
				});
			});
		}
	});
})();
