(function() {
	const { __ } = wp.i18n;

	const pendingMessageKey = 'fictop_pending_form_message';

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
		publishStoryYes: __('Yes, Make Story Visible', 'fictopolis'),
		publishingStory: __('Making visible...', 'fictopolis'),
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
			window.FictopFormMessages.show('error', __('Save your changes before you ask for a new review.', 'fictopolis'), true);
		}
	});

	// Plain text messages shared by the story and chapter forms
	window.FictopFormMessages = {
		show: function(type, message, persistent) {
			if (!message) {
				return;
			}

			var container = document.getElementById('fictop-messages');
			if (!container) {
				var target = document.querySelector('.fictop-content-primary, .fictop-form-wrapper, .fictop-content-section, main') || document.body;
				container = document.createElement('div');
				container.id = 'fictop-messages';
				container.className = 'fictop-messages-container';
				container.setAttribute('role', 'region');
				container.setAttribute('aria-label', __('System Messages', 'fictopolis'));
				container.setAttribute('aria-live', 'polite');
				target.insertBefore(container, target.firstChild);
			}

			var normalizedType = (type === 'error' || type === 'warning') ? type : 'success';
			var icon = normalizedType === 'error' ? '&#10007;' : (normalizedType === 'warning' ? '&#9888;' : '&#10003;');
			var notice = document.createElement('div');
			notice.className = 'fictop-message fictop-message-' + normalizedType;
			notice.setAttribute('role', normalizedType === 'error' ? 'alert' : 'status');
			notice.innerHTML = '<span class="fictop-message-icon" aria-hidden="true">' + icon + '</span><span class="fictop-message-content"></span><button type="button" class="fictop-message-close">&times;</button>';
			notice.querySelector('.fictop-message-content').textContent = message;
			notice.querySelector('.fictop-message-content').style.whiteSpace = 'pre-line';
			notice.querySelector('.fictop-message-close').setAttribute('aria-label', __('Close message', 'fictopolis'));
			container.replaceChildren(notice);

			var adminBar = document.getElementById('wpadminbar');
			var top = container.getBoundingClientRect().top + window.pageYOffset - (adminBar ? adminBar.offsetHeight : 0) - 16;
			window.scrollTo({ top: Math.max(top, 0), behavior: 'smooth' });

			if (!persistent && normalizedType !== 'error') {
				setTimeout(function() {
					notice.remove();
				}, 5000);
			}
		},

		// Keep a message for the next page
		queue: function(type, message, persistent) {
			try {
				sessionStorage.setItem(pendingMessageKey, JSON.stringify({
					type: type,
					message: message,
					persistent: !!persistent
				}));
			} catch (storageError) {
				this.show(type, message, persistent);
			}
		},

		// Show the message that the previous page kept
		showQueued: function() {
			try {
				var pending = JSON.parse(sessionStorage.getItem(pendingMessageKey));
				sessionStorage.removeItem(pendingMessageKey);
				if (pending) {
					this.show(pending.type, pending.message, pending.persistent);
				}
			} catch (storageError) {
				// Storage is blocked, so there is no message to show.
			}
		}
	};

	// Prompt to make the story visible
	document.addEventListener('DOMContentLoaded', function() {
		FictopFormMessages.showQueued();

		var publishModal = document.getElementById('publish-prompt-modal');
		var publishNowButton = document.getElementById('publish-story-now');
		var keepDraftButton = document.getElementById('keep-as-draft');

		// Show modal if show_publish_prompt parameter is present
		var urlParams = new URLSearchParams(window.location.search);
		if (urlParams.get('show_publish_prompt') === '1' && publishModal) {
			publishModal.style.display = 'flex';

			// Get story ID from URL or data attribute
			var storyId = urlParams.get('story_id');
			if (!storyId) {
				// Try to get from page context
				var storyIdElement = document.querySelector('[data-story-id]');
				if (storyIdElement) {
					storyId = storyIdElement.getAttribute('data-story-id');
				}
			}

			if (storyId && publishNowButton) {
				publishNowButton.setAttribute('data-story-id', storyId);
			}
		}

		// Handle "Keep as Draft" button
		if (keepDraftButton) {
			keepDraftButton.addEventListener('click', function() {
				publishModal.style.display = 'none';
				// Remove the parameter from URL without reloading
				var urlParams = new URLSearchParams(window.location.search);
				urlParams.delete('show_publish_prompt');
				urlParams.delete('story_id');
				var newUrl = window.location.pathname;
				var queryString = urlParams.toString();
				if (queryString) {
					newUrl += '?' + queryString;
				}
				window.history.replaceState({}, '', newUrl);
			});
		}

		// Handle "Publish Story Now" button
		if (publishNowButton) {
			publishNowButton.addEventListener('click', function() {
				var storyId = this.getAttribute('data-story-id');

				if (!storyId) {
					FictopFormMessages.show('error', __('Story ID not found.', 'fictopolis'), true);
					return;
				}

				// Disable button to prevent double-clicks
				publishNowButton.disabled = true;
				publishNowButton.textContent = FictopFormLabels.publishingStory;

				// Prepare AJAX request
				var formData = new FormData();
				formData.append('action', 'fictop_publish_story');
				formData.append('story_id', storyId);
				formData.append('nonce', fictopFormModals.noncePublishStory);

				// Send AJAX request
				var ajaxUrl = fictopFormModals.ajaxUrl;
				fetch(ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: formData
				})
				.then(function(response) {
					return response.json();
				})
				.then(function(data) {
					if (data.success) {
						// Remove show_publish_prompt from URL and reload to show updated story status
						var urlParams = new URLSearchParams(window.location.search);
						urlParams.delete('show_publish_prompt');
						urlParams.delete('story_id');
						var newUrl = window.location.pathname;
						var queryString = urlParams.toString();
						if (queryString) {
							newUrl += '?' + queryString;
						}
						window.location.href = newUrl;
					} else {
						// Re-enable button and show error
						publishNowButton.disabled = false;
						publishNowButton.textContent = FictopFormLabels.publishStoryYes;
						FictopFormMessages.show('error', data.data.message || __('Failed to make story visible.', 'fictopolis'), true);
					}
				})
				.catch(function(error) {
					// Re-enable button and show error
					publishNowButton.disabled = false;
					publishNowButton.textContent = FictopFormLabels.publishStoryYes;
					FictopFormMessages.show('error', __('An error occurred while making the story visible.', 'fictopolis'), true);
					console.error('Error:', error);
				});
			});
		}

		// Close modal when clicking overlay
		if (publishModal) {
			var overlay = publishModal.querySelector('.fictop-modal-overlay');
			if (overlay) {
				overlay.addEventListener('click', function() {
					publishModal.style.display = 'none';
				});
			}
		}
	});
})();
