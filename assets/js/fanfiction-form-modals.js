(function() {
	const { __ } = wp.i18n;

	const pendingMessageKey = 'fanfic_pending_form_message';

	// Texts shared by the story and chapter forms
	window.FanficFormLabels = {
		deleteChapterLastWarning: __('If this is the last visible chapter, prologue, or epilogue, deleting it will hide your story from readers.', 'fanfiction-manager'),
		deleteChapterTitle: __('Delete Chapter', 'fanfiction-manager'),
		deleteChapterWarning: __('Are you sure you want to delete this chapter? This will permanently delete the chapter.', 'fanfiction-manager'),
		hideChapterLastWarning: __('If this is the last visible chapter, prologue, or epilogue, hiding it will hide your story from readers.', 'fanfiction-manager'),
		hideChapterAutoDraftAlert: __('Chapter hidden. Your story has been hidden because it no longer has any visible chapters, prologues, or epilogues.', 'fanfiction-manager'),
		deleteChapterSuccess: __('Chapter deleted successfully.', 'fanfiction-manager'),
		deleteChapterAutoDraftAlert: __('Chapter deleted. Your story has been hidden because it no longer has any visible chapters, prologues, or epilogues.', 'fanfiction-manager'),
		errorCheckingLastChapter: __('Error checking if this is the last chapter. Please try again.', 'fanfiction-manager'),
		errorDeletingChapter: __('An error occurred while deleting the chapter.', 'fanfiction-manager'),
		errorHidingChapter: __('An error occurred while hiding the chapter.', 'fanfiction-manager'),
		errorPublishingChapter: __('An error occurred while making the chapter visible.', 'fanfiction-manager'),
		deleting: __('Deleting...', 'fanfiction-manager'),
		hiding: __('Hiding...', 'fanfiction-manager'),
		publishing: __('Making visible...', 'fanfiction-manager'),
		delete: __('Delete', 'fanfiction-manager'),
		hide: __('Hide', 'fanfiction-manager'),
		publish: __('Make Visible', 'fanfiction-manager'),
		publishStoryYes: __('Yes, Make Story Visible', 'fanfiction-manager'),
		publishingStory: __('Making visible...', 'fanfiction-manager'),
		clickEditToFix: __('Click Edit to correct these issues.', 'fanfiction-manager')
	};

	// Plain text messages shared by the story and chapter forms
	window.FanficFormMessages = {
		show: function(type, message, persistent) {
			if (!message) {
				return;
			}

			var container = document.getElementById('fanfic-messages');
			if (!container) {
				var target = document.querySelector('.fanfic-content-primary, .fanfic-form-wrapper, .fanfic-content-section, main') || document.body;
				container = document.createElement('div');
				container.id = 'fanfic-messages';
				container.className = 'fanfic-messages-container';
				container.setAttribute('role', 'region');
				container.setAttribute('aria-label', __('System Messages', 'fanfiction-manager'));
				container.setAttribute('aria-live', 'polite');
				target.insertBefore(container, target.firstChild);
			}

			var normalizedType = (type === 'error' || type === 'warning') ? type : 'success';
			var icon = normalizedType === 'error' ? '&#10007;' : (normalizedType === 'warning' ? '&#9888;' : '&#10003;');
			var notice = document.createElement('div');
			notice.className = 'fanfic-message fanfic-message-' + normalizedType;
			notice.setAttribute('role', normalizedType === 'error' ? 'alert' : 'status');
			notice.innerHTML = '<span class="fanfic-message-icon" aria-hidden="true">' + icon + '</span><span class="fanfic-message-content"></span><button type="button" class="fanfic-message-close">&times;</button>';
			notice.querySelector('.fanfic-message-content').textContent = message;
			notice.querySelector('.fanfic-message-content').style.whiteSpace = 'pre-line';
			notice.querySelector('.fanfic-message-close').setAttribute('aria-label', __('Close message', 'fanfiction-manager'));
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
		FanficFormMessages.showQueued();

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
					FanficFormMessages.show('error', __('Story ID not found.', 'fanfiction-manager'), true);
					return;
				}

				// Disable button to prevent double-clicks
				publishNowButton.disabled = true;
				publishNowButton.textContent = FanficFormLabels.publishingStory;

				// Prepare AJAX request
				var formData = new FormData();
				formData.append('action', 'fanfic_publish_story');
				formData.append('story_id', storyId);
				formData.append('nonce', fanficFormModals.noncePublishStory);

				// Send AJAX request
				var ajaxUrl = fanficFormModals.ajaxUrl;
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
						publishNowButton.textContent = FanficFormLabels.publishStoryYes;
						FanficFormMessages.show('error', data.data.message || __('Failed to make story visible.', 'fanfiction-manager'), true);
					}
				})
				.catch(function(error) {
					// Re-enable button and show error
					publishNowButton.disabled = false;
					publishNowButton.textContent = FanficFormLabels.publishStoryYes;
					FanficFormMessages.show('error', __('An error occurred while making the story visible.', 'fanfiction-manager'), true);
					console.error('Error:', error);
				});
			});
		}

		// Close modal when clicking overlay
		if (publishModal) {
			var overlay = publishModal.querySelector('.fanfic-modal-overlay');
			if (overlay) {
				overlay.addEventListener('click', function() {
					publishModal.style.display = 'none';
				});
			}
		}
	});
})();
