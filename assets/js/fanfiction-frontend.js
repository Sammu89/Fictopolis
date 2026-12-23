/**
 * Fanfiction Manager - Frontend JavaScript
 *
 * Handles dashboard forms, modals, validation, and user interactions.
 *
 * @package FanfictionManager
 * @since 1.0.0
 */

(function($) {
	'use strict';

	const { __, _n, sprintf } = wp.i18n;

	/**
	 * Form Validation Handler
	 */
	const FormValidator = {
		/**
		 * Validate a form field
		 */
		validateField: function(field) {
			const $field = $(field);
			const type = $field.attr('type');
			const value = $field.val().trim();
			const isRequired = $field.prop('required');
			const minLength = $field.attr('minlength');
			const maxLength = $field.attr('maxlength');
			const pattern = $field.attr('pattern');

			let isValid = true;
			let errorMessage = '';

			// Check if required
			if (isRequired && !value) {
				isValid = false;
				errorMessage = __('This field is required.', 'fanfiction-manager');
			}

			// Check min length
			if (isValid && minLength && value && value.length < parseInt(minLength)) {
				isValid = false;
				errorMessage = sprintf(
					/* translators: %s: number of characters */
					__('Minimum %s characters required.', 'fanfiction-manager'),
					minLength
				);
			}

			// Check max length
			if (isValid && maxLength && value.length > parseInt(maxLength)) {
				isValid = false;
				errorMessage = sprintf(
					/* translators: %s: number of characters */
					__('Maximum %s characters allowed.', 'fanfiction-manager'),
					maxLength
				);
			}

			// Check pattern (email, URL, etc.)
			if (isValid && pattern && value) {
				const regex = new RegExp('^' + pattern + '$');
				if (!regex.test(value)) {
					isValid = false;
					errorMessage = __('Invalid format.', 'fanfiction-manager');
				}
			}

			// Update field state
			this.updateFieldState($field, isValid, errorMessage);
			return isValid;
		},

		/**
		 * Update field visual state
		 */
		updateFieldState: function($field, isValid, errorMessage) {
			const $fieldWrapper = $field.closest('.fanfic-form-field');
			const $errorMsg = $fieldWrapper.find('.fanfic-form-error');

			if (isValid) {
				$fieldWrapper.removeClass('fanfic-error');
				$errorMsg.remove();
			} else {
				$fieldWrapper.addClass('fanfic-error');
				if ($errorMsg.length === 0) {
					$field.after('<span class="fanfic-form-error">' + errorMessage + '</span>');
				} else {
					$errorMsg.text(errorMessage);
				}
			}
		},

		/**
		 * Validate entire form
		 */
		validateForm: function(form) {
			const $form = $(form);
			let isValid = true;

			$form.find('input[required], textarea[required], select[required]').each((i, field) => {
				if (!this.validateField(field)) {
					isValid = false;
				}
			});

			return isValid;
		}
	};

	/**
	 * Modal Handler
	 */
	const Modal = {
		open: function(modalId) {
			const $modal = $('#' + modalId);
			$modal.stop(true, true).css({
				display: 'flex',
				opacity: 0
			}).animate({ opacity: 1 }, 200);
			$('html, body').css('overflow', 'hidden');
		},

		close: function(modalId) {
			const $modal = $('#' + modalId);
			$modal.stop(true, true).animate({ opacity: 0 }, 200, function() {
				$(this).css({ display: 'none' });
			});
			$('html, body').css('overflow', '');
		},

		closeAll: function() {
			let closedAny = false;
			$('.fanfic-modal:visible').each(function() {
				const $modal = $(this);
				if ($modal.is('[data-static-modal="true"]')) {
					return;
				}

				closedAny = true;
				$modal.fadeOut(200);
			});

			if (closedAny) {
				setTimeout(function() {
					if ($('.fanfic-modal:visible').length === 0) {
						$('html, body').css('overflow', '');
					}
				}, 210);
			}
		},

		// Escape key handler for WCAG 2.1 AA keyboard accessibility
		initEscapeHandler: function() {
			$(document).on('keydown', function(e) {
				if (e.key === 'Escape') {
					Modal.closeAll();
				}
			});
		}
	};

	// Initialize escape key handler on document ready
	$(document).ready(function() {
		Modal.initEscapeHandler();
	});

	/**
	 * Delete Confirmation Modal Handler
	 * Shared by story and chapter edit forms.
	 */
	const DeleteConfirmModal = {
		modalId: 'fanfic-delete-confirm-modal',
		$modal: null,
		$title: null,
		$warning: null,
		$confirm: null,
		$cancel: null,
		$close: null,
		$overlay: null,
		activeTrigger: null,
		activeCallback: null,
		initialized: false,

		init: function() {
			if (this.initialized) {
				return;
			}

			this.$modal = $('#' + this.modalId);
			if (!this.$modal.length) {
				return;
			}

			this.$title = this.$modal.find('#fanfic-delete-confirm-modal-title').first();
			this.$warning = this.$modal.find('.fanfic-modal-warning').first();
			this.$confirm = this.$modal.find('[data-fanfic-delete-modal-confirm]').first();
			this.$cancel = this.$modal.find('[data-fanfic-delete-modal-cancel]').first();
			this.$close = this.$modal.find('.fanfic-modal-close').first();
			this.$overlay = this.$modal.find('.fanfic-modal-overlay').first();

			const self = this;

			if (this.$confirm.length) {
				this.$confirm.on('click', function() {
					const callback = self.activeCallback;
					self.close();
					if (typeof callback === 'function') {
						callback();
					}
				});
			}

			[this.$cancel, this.$close, this.$overlay].forEach(function($element) {
				if (!$element || !$element.length) {
					return;
				}

				$element.on('click', function(e) {
					e.preventDefault();
					self.close();
				});
			});

			this.initialized = true;
		},

		open: function(options) {
			options = options || {};
			this.init();
			if (!this.$modal || !this.$modal.length) {
				return false;
			}

			this.activeTrigger = options.trigger || document.activeElement || null;
			this.activeCallback = typeof options.onConfirm === 'function' ? options.onConfirm : null;

			if (this.$title.length) {
				this.$title.text(options.title || '');
			}
			if (this.$warning.length) {
				this.$warning.text(options.warning || '');
			}
			if (this.$confirm.length) {
				this.$confirm.text(options.confirmLabel || __('Delete', 'fanfiction-manager'));
			}

			this.$modal.attr('aria-hidden', 'false');
			Modal.open(this.modalId);
			return true;
		},

		close: function() {
			if (!this.$modal || !this.$modal.length) {
				return;
			}

			Modal.close(this.modalId);
			this.$modal.attr('aria-hidden', 'true');
			this.activeCallback = null;

			if (this.activeTrigger && typeof this.activeTrigger.focus === 'function') {
				this.activeTrigger.focus();
			}
			this.activeTrigger = null;
		}
	};

	window.FanficDeleteConfirmModal = DeleteConfirmModal;
	$(document).ready(function() {
		DeleteConfirmModal.init();
	});

	/**
	 * Story Delete Action Handler
	 * Shared by the story edit form and the frontend admin bar.
	 */
	const StoryDeleteAction = {
		getDeleteButtonLabel: function() {
			return (window.FanficMessages && FanficMessages.delete) ? FanficMessages.delete : __('Delete', 'fanfiction-manager');
		},

		getDeletingLabel: function() {
			return (window.FanficMessages && FanficMessages.deleting) ? FanficMessages.deleting : __('Deleting...', 'fanfiction-manager');
		},

		getErrorMessage: function() {
			return (window.FanficMessages && FanficMessages.errorDeletingStory) ? FanficMessages.errorDeletingStory : __('An error occurred while deleting the story.', 'fanfiction-manager');
		},

		reportError: function(message) {
			if (typeof appendStoryFormMessage === 'function') {
				appendStoryFormMessage('error', message, true);
				return;
			}

			if (window.alert) {
				window.alert(message);
			}
		},

		setButtonState: function(buttonElement, disabled, label) {
			if (!buttonElement) {
				return;
			}

			if ('A' === buttonElement.tagName) {
				buttonElement.setAttribute('aria-disabled', disabled ? 'true' : 'false');
				buttonElement.style.pointerEvents = disabled ? 'none' : '';
			} else {
				buttonElement.disabled = !!disabled;
			}

			if (typeof label === 'string') {
				buttonElement.textContent = label;
			}
		},

		perform: function(options) {
			options = options || {};

			var buttonElement = options.buttonElement || options.trigger || null;
			var storyId = parseInt(options.storyId || '0', 10) || 0;
			var nonce = String(options.nonce || '').trim();
			var redirectUrl = String(options.redirectUrl || '').trim();
			var formData;

			if (!storyId || !nonce) {
				return false;
			}

			this.setButtonState(buttonElement, true, this.getDeletingLabel());

			formData = new FormData();
			formData.append('action', 'fanfic_story_delete');
			formData.append('story_id', storyId);
			formData.append('nonce', nonce);

			fetch(options.ajaxUrl || (window.ajaxurl || ''), {
				method: 'POST',
				credentials: 'same-origin',
				body: formData
			})
			.then(function(response) {
				return response.json();
			})
			.then(function(data) {
				if (data && data.success) {
					if (redirectUrl) {
						window.location.href = redirectUrl;
					} else {
						window.location.reload();
					}
					return;
				}

				StoryDeleteAction.setButtonState(buttonElement, false, StoryDeleteAction.getDeleteButtonLabel());
				StoryDeleteAction.reportError(
					(data && data.data && data.data.message) ? data.data.message : StoryDeleteAction.getErrorMessage()
				);
			})
			.catch(function(error) {
				StoryDeleteAction.setButtonState(buttonElement, false, StoryDeleteAction.getDeleteButtonLabel());
				StoryDeleteAction.reportError(StoryDeleteAction.getErrorMessage());
				if (window.console && console.error) {
					console.error('Error deleting story:', error);
				}
			});

			return false;
		},

		openConfirm: function(options) {
			options = options || {};

			if (!window.FanficDeleteConfirmModal) {
				return false;
			}

			var storyTitle = String(options.storyTitle || '').trim();
			var title = (window.FanficDeleteMessages && FanficDeleteMessages.deleteStoryTitle)
				? FanficDeleteMessages.deleteStoryTitle
				: __('Delete Story', 'fanfiction-manager');

			window.FanficDeleteConfirmModal.open({
				trigger: options.trigger || options.buttonElement || null,
				title: title + (storyTitle ? ': ' + storyTitle : ''),
				warning: (window.FanficDeleteMessages && FanficDeleteMessages.deleteStoryWarning)
					? FanficDeleteMessages.deleteStoryWarning
					: __('Are you sure you want to delete this story? This will permanently delete the story, all chapters, and all comments.', 'fanfiction-manager'),
				confirmLabel: this.getDeleteButtonLabel(),
				onConfirm: function() {
					StoryDeleteAction.perform(options);
				}
			});

			return false;
		}
	};

	window.FanficStoryDelete = StoryDeleteAction;

	/**
	 * Chapter Delete Action Handler
	 * Shared by chapter edit forms and moderation controls.
	 */
	const ChapterDeleteAction = {
		getDeleteButtonLabel: function() {
			return (window.FanficMessages && FanficMessages.delete) ? FanficMessages.delete : __('Delete', 'fanfiction-manager');
		},

		getDeletingLabel: function() {
			return (window.FanficMessages && FanficMessages.deleting) ? FanficMessages.deleting : __('Deleting...', 'fanfiction-manager');
		},

		queueMessage: function(type, content, persistent) {
			const payload = {
				type: type || 'success',
				message: content || '',
				persistent: !!persistent
			};

			try {
				window.sessionStorage.setItem('fanfic_pending_form_message', JSON.stringify(payload));
				return;
			} catch (storageError) {
				// Fall through to direct rendering.
			}

			if (typeof appendChapterFormMessage === 'function') {
				appendChapterFormMessage(payload.type, payload.message, payload.persistent);
				return;
			}

			if (typeof appendStoryFormMessage === 'function') {
				appendStoryFormMessage(payload.type, payload.message, payload.persistent);
				return;
			}

			if (window.alert) {
				window.alert(payload.message);
			}
		},

		reportError: function(message) {
			if (typeof appendChapterFormMessage === 'function') {
				appendChapterFormMessage('error', message, true);
				return;
			}

			if (typeof appendStoryFormMessage === 'function') {
				appendStoryFormMessage('error', message, true);
				return;
			}

			if (window.alert) {
				window.alert(message);
			}
		},

		perform: function(options) {
			options = options || {};

			var buttonElement = options.buttonElement || options.trigger || null;
			var chapterId = parseInt(options.chapterId || '0', 10) || 0;
			var storyEditUrl = String(options.storyEditUrl || options.redirectUrl || '').trim();
			var ajaxUrl = String(options.ajaxUrl || (window.ajaxurl || '')).trim();
			var nonce = String(options.nonce || '').trim();
			var formData;

			if (!chapterId || !ajaxUrl || !nonce) {
				return false;
			}

			StoryDeleteAction.setButtonState(buttonElement, true, this.getDeletingLabel());

			formData = new FormData();
			formData.append('action', 'fanfic_delete_chapter');
			formData.append('chapter_id', chapterId);
			formData.append('nonce', nonce);

			fetch(ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: formData
			})
			.then(function(response) {
				return response.json();
			})
			.then(function(data) {
				if (data && data.success) {
					if (data.data && data.data.story_auto_drafted) {
						ChapterDeleteAction.queueMessage(
							'warning',
							(window.FanficDeleteMessages && FanficDeleteMessages.deleteChapterAutoDraftAlert)
								? FanficDeleteMessages.deleteChapterAutoDraftAlert
								: __('Chapter deleted. Your story has been hidden because it no longer has any visible chapters, prologues, or epilogues.', 'fanfiction-manager'),
							true
						);
					} else {
						ChapterDeleteAction.queueMessage(
							'success',
							(window.FanficDeleteMessages && FanficDeleteMessages.deleteChapterSuccess)
								? FanficDeleteMessages.deleteChapterSuccess
								: __('Chapter deleted successfully.', 'fanfiction-manager'),
							false
						);
					}

					window.location.href = storyEditUrl || window.location.href;
					return;
				}

				StoryDeleteAction.setButtonState(buttonElement, false, ChapterDeleteAction.getDeleteButtonLabel());
				ChapterDeleteAction.reportError(
					(data && data.data && data.data.message) ? data.data.message : (window.FanficMessages && FanficMessages.errorDeletingChapter ? FanficMessages.errorDeletingChapter : __('An error occurred while deleting the chapter.', 'fanfiction-manager'))
				);
			})
			.catch(function(error) {
				StoryDeleteAction.setButtonState(buttonElement, false, ChapterDeleteAction.getDeleteButtonLabel());
				ChapterDeleteAction.reportError(
					(window.FanficMessages && FanficMessages.errorDeletingChapter) ? FanficMessages.errorDeletingChapter : __('An error occurred while deleting the chapter.', 'fanfiction-manager')
				);
				if (window.console && console.error) {
					console.error('Error deleting chapter:', error);
				}
			});

			return false;
		},

		openConfirm: function(options) {
			options = options || {};

			if (!window.FanficDeleteConfirmModal) {
				return false;
			}

			var chapterId = parseInt(options.chapterId || '0', 10) || 0;
			var storyEditUrl = String(options.storyEditUrl || options.redirectUrl || '').trim();
			var ajaxUrl = String(options.ajaxUrl || (window.ajaxurl || '')).trim();
			var nonce = String(options.nonce || '').trim();
			var chapterTitle = String(options.chapterTitle || '').trim();
			var title = (window.FanficDeleteMessages && FanficDeleteMessages.deleteChapterTitle) ? FanficDeleteMessages.deleteChapterTitle : __('Delete Chapter', 'fanfiction-manager');
			var warning = (window.FanficDeleteMessages && FanficDeleteMessages.deleteChapterWarning)
				? FanficDeleteMessages.deleteChapterWarning
				: __('Are you sure you want to delete this chapter? This will permanently delete the chapter.', 'fanfiction-manager');

			if (!chapterId) {
				return false;
			}

			function openModalWithWarning(extraWarning) {
				window.FanficDeleteConfirmModal.open({
					trigger: options.trigger || options.buttonElement || null,
					title: title + (chapterTitle ? ': ' + chapterTitle : ''),
					warning: extraWarning || warning,
					confirmLabel: ChapterDeleteAction.getDeleteButtonLabel(),
					onConfirm: function() {
						ChapterDeleteAction.perform({
							trigger: options.trigger || options.buttonElement || null,
							buttonElement: options.buttonElement || options.trigger || null,
							chapterId: chapterId,
							storyEditUrl: storyEditUrl,
							ajaxUrl: ajaxUrl,
							nonce: nonce
						});
					}
				});
			}

			if (!ajaxUrl || !nonce) {
				openModalWithWarning(warning);
				return true;
			}

			var checkFormData = new FormData();
			checkFormData.append('action', 'fanfic_check_last_chapter');
			checkFormData.append('chapter_id', chapterId);
			checkFormData.append('nonce', nonce);

			fetch(ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: checkFormData
			})
			.then(function(response) {
				return response.json();
			})
			.then(function(checkData) {
				var modalWarning = warning;
				if (checkData && checkData.success && checkData.data && checkData.data.is_last_chapter) {
					modalWarning += ' ' + ((window.FanficDeleteMessages && FanficDeleteMessages.deleteChapterLastWarning)
						? FanficDeleteMessages.deleteChapterLastWarning
						: __('If this is the last visible chapter, prologue, or epilogue, deleting it will hide your story from readers.', 'fanfiction-manager'));
				}
				openModalWithWarning(modalWarning);
			})
			.catch(function(error) {
				if (window.console && console.error) {
					console.error('Error checking last chapter before delete:', error);
				}
				openModalWithWarning(warning);
			});

			return true;
		}
	};

	window.FanficChapterDelete = ChapterDeleteAction;

	$(document).on('click', '.fanfic-story-delete-trigger', function(e) {
		e.preventDefault();
		if (!window.FanficStoryDelete) {
			return;
		}

		window.FanficStoryDelete.openConfirm({
			trigger: this,
			buttonElement: this,
			storyId: this.getAttribute('data-story-id'),
			storyTitle: this.getAttribute('data-story-title'),
			nonce: this.getAttribute('data-story-delete-nonce'),
			redirectUrl: this.getAttribute('data-story-redirect-url'),
			ajaxUrl: this.getAttribute('data-story-ajax-url')
		});
	});

	$(document).on('click', '.fanfic-chapter-delete-trigger', function(e) {
		e.preventDefault();
		if (!window.FanficChapterDelete) {
			return;
		}

		window.FanficChapterDelete.openConfirm({
			trigger: this,
			buttonElement: this,
			chapterId: this.getAttribute('data-chapter-id'),
			chapterTitle: this.getAttribute('data-chapter-title'),
			storyEditUrl: this.getAttribute('data-story-edit-url'),
			nonce: this.getAttribute('data-chapter-delete-nonce'),
			ajaxUrl: this.getAttribute('data-chapter-ajax-url')
		});
	});

	/**
	 * Unified Messages Handler
	 * Displays all notifications in a single container (#fanfic-messages)
	 * with fade-in/fade-out transitions
	 */
	const Messages = {
		containerId: 'fanfic-messages',
		defaultDuration: 8000, // Auto-dismiss after 8 seconds (0 = no auto-dismiss)

		/**
		 * Get or create the messages container
		 */
		getContainer: function() {
			let $container = $('#' + this.containerId);
			if (!$container.length) {
				// Container doesn't exist, create it and prepend to main content area
				$container = $('<div>', {
					id: this.containerId,
					class: 'fanfic-messages-container',
					role: 'region',
					'aria-label': __('System messages', 'fanfiction-manager'),
					'aria-live': 'polite'
				});
				// Try to find the best place to insert it
				const $target = $('.fanfic-author-form-wrapper, .fanfic-form-wrapper, .fanfic-content-primary, main, .fanfic-content').first();
				if ($target.length) {
					$target.prepend($container);
				} else {
					$('body').prepend($container);
				}
			}
			return $container;
		},

		/**
		 * Add a message to the container
		 * @param {string} type - Message type: 'success', 'error', 'warning', 'info'
		 * @param {string} content - The message content (can include HTML)
		 * @param {object} options - Optional settings { duration, dismissible, id }
		 */
		add: function(type, content, options) {
			options = options || {};
			const duration = typeof options.duration !== 'undefined' ? options.duration : this.defaultDuration;
			const dismissible = typeof options.dismissible !== 'undefined' ? options.dismissible : true;
			const messageId = options.id || 'fanfic-msg-' + Date.now();

			const $container = this.getContainer();

			// Create message element
			const $message = $('<div>', {
				id: messageId,
				class: 'fanfic-message fanfic-message-' + type,
				role: type === 'error' ? 'alert' : 'status'
			});

			// Add icon
			const icons = {
				success: '✓',
				error: '✕',
				warning: '⚠',
				info: 'ℹ'
			};
			$message.append($('<span>', { class: 'fanfic-message-icon', 'aria-hidden': 'true' }).text(icons[type] || icons.info));

			// Add content
			$message.append($('<span>', { class: 'fanfic-message-content' }).html(content));

			// Add close button if dismissible
			if (dismissible) {
				const $closeBtn = $('<button>', {
					class: 'fanfic-message-close',
					'aria-label': __('Dismiss message', 'fanfiction-manager'),
					type: 'button'
				}).html('&times;');

				$closeBtn.on('click', () => {
					this.remove(messageId);
				});

				$message.append($closeBtn);
			}

			// Hide initially for animation
			$message.css({ opacity: 0, transform: 'translateY(-10px)' });

			// Replace any existing flash message so the container stays single-slot.
			$container.find('.fanfic-message').remove();

			// Add to container
			$container.append($message);

			// Trigger reflow and animate in
			$message[0].offsetHeight; // Force reflow
			$message.css({ opacity: 1, transform: 'translateY(0)' });

			// Auto-dismiss if duration > 0
			if (duration > 0) {
				setTimeout(() => {
					this.remove(messageId);
				}, duration);
			}

			return messageId;
		},

		/**
		 * Remove a message by ID
		 */
		remove: function(messageId) {
			const $message = $('#' + messageId);
			if ($message.length) {
				$message.css({ opacity: 0, transform: 'translateY(-10px)' });
				setTimeout(() => {
					$message.remove();
				}, 300);
			}
		},

		/**
		 * Clear all messages
		 */
		clear: function() {
			const $container = $('#' + this.containerId);
			$container.find('.fanfic-message').each((i, el) => {
				$(el).css({ opacity: 0, transform: 'translateY(-10px)' });
			});
			setTimeout(() => {
				$container.empty();
			}, 300);
		},

		/**
		 * Shorthand methods
		 */
		success: function(content, options) {
			return this.add('success', content, options);
		},
		error: function(content, options) {
			return this.add('error', content, options);
		},
		warning: function(content, options) {
			return this.add('warning', content, options);
		},
		info: function(content, options) {
			return this.add('info', content, options);
		},

		/**
		 * Initialize: Move existing page-load messages into the container
		 */
		init: function() {
			const $container = this.getContainer();
			const self = this;

			// Adopt .fanfic-message elements already rendered by PHP
			// Wire close buttons and schedule auto-dismiss based on message type
			const typeDurations = { success: 5000, info: 6000, warning: 8000, error: 8000 };
			$container.find('.fanfic-message').each(function() {
				const $msg = $(this);
				if ($msg.data('fanfic-adopted')) { return; }
				$msg.data('fanfic-adopted', true);

				// Wire close button
				$msg.find('.fanfic-message-close').on('click', function() {
					$msg.css({ opacity: 0, transform: 'translateY(-10px)' });
					setTimeout(function() { $msg.remove(); }, 300);
				});

				// Determine type from CSS class
				let msgType = 'info';
				['success', 'error', 'warning', 'info'].forEach(function(t) {
					if ($msg.hasClass('fanfic-message-' + t)) { msgType = t; }
				});

				// Schedule auto-dismiss
				const duration = typeof typeDurations[msgType] !== 'undefined' ? typeDurations[msgType] : self.defaultDuration;
				if (duration > 0) {
					setTimeout(function() {
						$msg.css({ opacity: 0, transform: 'translateY(-10px)' });
						setTimeout(function() { $msg.remove(); }, 300);
					}, duration);
				}
			});
		}
	};

	// Initialize Messages on document ready
	$(document).ready(function() {
		// Only init if a messages container exists or there are existing messages to move
		if ($('#fanfic-messages').length || $('.fanfic-info-box, .fanfic-error-notice, .fanfic-validation-error-notice').length) {
			Messages.init();
		}
	});

	// Expose Messages globally
	window.FanficMessages = Messages;

	/**
	 * Notice Handler - Enhanced notification system (legacy, uses Messages when available)
	 */
	const Notice = {
		stackId: 'fanfic-notice-stack',
		ensureStack: function() {
			let $stack = $('#' + this.stackId);
			if (!$stack.length) {
				$stack = $('<div>', { id: this.stackId });
				$('body').append($stack);
			}
			return $stack;
		},
		attach: function($notice) {
			const $stack = this.ensureStack();
			$notice.addClass('fanfic-floating-notice').removeClass('fanfic-notice-hide');
			$notice.show();
			$stack.append($notice);

			setTimeout(() => {
				$notice.addClass('fanfic-notice-hide');
				setTimeout(() => {
					$notice.remove();
				}, 400);
			}, 10000);
		},
		registerExisting: function() {
			const selector = [
				'.fanfic-info-box.box-success',
				'.fanfic-error-notice[role="alert"]',
				'.fanfic-validation-error-notice[role="alert"]',
				'.fanfic-info-box.fanfic-success',
				'.fanfic-info-box.fanfic-error',
				'.fanfic-ajax-notice'
			].join(',');

			$(selector).each((i, el) => {
				const $notice = $(el);
				if ($notice.closest('#' + this.stackId).length) {
					return;
				}
				this.attach($notice);
			});
		},
		show: function(type, message) {
			// Remove any existing notices
			$('.fanfic-ajax-notice').remove();

			// Determine icon based on type
			const icon = type === 'success' ? '✓' : type === 'error' ? '✕' : 'ℹ';
			const noticeClass = 'fanfic-ajax-notice fanfic-notice-' + type;

			// Create notice element with enhanced styling
			const $notice = $('<div>')
				.addClass(noticeClass)
				.attr('role', type === 'error' ? 'alert' : 'status')
				.html('<span class="fanfic-notice-icon">' + icon + '</span><span class="fanfic-notice-message">' + message + '</span>')
				.hide();

			// Add close button
			const $closeBtn = $('<button class="fanfic-notice-close">&times;</button>').attr('aria-label', __('Close notice', 'fanfiction-manager'));
			$closeBtn.on('click', function() {
				$notice.fadeOut(200, function() { $(this).remove(); });
			});
			$notice.append($closeBtn);

			if (type === 'success' || type === 'error') {
				this.attach($notice);
			} else {
				// Insert at top of form or page for non-popup notices
				const $target = $('.fanfic-author-form-wrapper, main, .fanfic-content, body').first();
				$notice.prependTo($target).slideDown(300);
			}
		},

		dismiss: function(noticeSelector) {
			$(noticeSelector).addClass('fanfic-notice-hide');
			setTimeout(() => {
				$(noticeSelector).remove();
			}, 400);
		}
	};

	/**
	 * Balloon Notification Handler
	 * Shows cute cartoon-style balloon notifications above buttons
	 * without displacing other elements on the page
	 */
	const BalloonNotification = {
		/**
		 * Show a balloon notification above a button or element
		 *
		 * @param {jQuery|HTMLElement|string} element - The element to show the balloon above (jQuery object, DOM element, or selector)
		 * @param {string} message - The message to display in the balloon
		 * @param {string} type - The type of notification ('success', 'error', 'warning', 'info') - default is 'info'
		 * @param {number} duration - How long to show the balloon in milliseconds - default is 3000ms (3 seconds)
		 */
		show: function(element, message, type, duration) {
			// Set defaults
			type = type || 'info';
			duration = duration || 3000;

			// Convert element to jQuery if needed
			let $element;
			if (typeof element === 'string') {
				$element = $(element);
			} else if (element instanceof jQuery) {
				$element = element;
			} else {
				$element = $(element);
			}

			// Check if element exists
			if (!$element.length) {
				console.warn('BalloonNotification: Element not found', element);
				return;
			}

			// Remove any existing balloon on this element
			$element.find('.fanfic-balloon-notification').remove();

			// Create balloon element
			const $balloon = $('<div>')
				.addClass('fanfic-balloon-notification')
				.addClass(type)
				.text(message)
				.attr('role', type === 'error' ? 'alert' : 'status')
				.attr('aria-live', 'polite');

			// Append to element
			$element.append($balloon);

			// Keep the balloon inside the screen
			const box = $balloon[0].getBoundingClientRect();
			const edge = document.documentElement.clientWidth - 8;
			if (box.left < 8) {
				$balloon[0].style.setProperty('--fanfic-balloon-shift', (8 - box.left) + 'px');
			} else if (box.right > edge) {
				$balloon[0].style.setProperty('--fanfic-balloon-shift', (edge - box.right) + 'px');
			}

			// Set animation duration
			$balloon.css('animation-duration', (duration / 1000) + 's');

			// Remove balloon after animation completes
			setTimeout(function() {
				$balloon.remove();
			}, duration);

			// Return the balloon element in case caller needs it
			return $balloon;
		},

		/**
		 * Show success balloon
		 */
		success: function(element, message, duration) {
			return this.show(element, message, 'success', duration);
		},

		/**
		 * Show error balloon
		 */
		error: function(element, message, duration) {
			return this.show(element, message, 'error', duration);
		},

		/**
		 * Show warning balloon
		 */
		warning: function(element, message, duration) {
			return this.show(element, message, 'warning', duration);
		},

		/**
		 * Show info balloon
		 */
		info: function(element, message, duration) {
			return this.show(element, message, 'info', duration);
		}
	};

	// Expose BalloonNotification to global scope so other scripts can use it
	window.BalloonNotification = BalloonNotification;

	/**
	 * Character Counter
	 */
	const CharCounter = {
		init: function() {
			$('[maxlength]').not('#wpadminbar *').each((i, field) => {
				const $field = $(field);
				if ($field.is('[data-skip-char-counter="true"]')) {
					return;
				}
				const maxLength = $field.attr('maxlength');
				const $counter = $('<div class="fanfic-char-counter"><small><span class="current">0</span> / ' + maxLength + ' ' + __('characters', 'fanfiction-manager') + '</small></div>');

				$field.after($counter);
				this.updateCounter($field, $counter);

				$field.on('input', () => {
					this.updateCounter($field, $counter);
				});
			});
		},

		updateCounter: function($field, $counter) {
			const current = $field.val().length;
			const maxLength = $field.attr('maxlength');
			$counter.find('.current').text(current);

			// Change color if near limit
			if (current > maxLength * 0.9) {
				$counter.addClass('warning');
			} else {
				$counter.removeClass('warning');
			}
		}
	};

	/**
	 * Delete Confirmation
	 */
	const DeleteConfirm = {
		init: function() {
			$(document).on('click', '[data-delete-confirm]', (e) => {
				e.preventDefault();
				const $button = $(e.currentTarget);
				const itemName = $button.data('delete-confirm');
				const itemId = $button.data('delete-id');
				const itemType = $button.data('delete-type') || 'item';

				if (confirm(sprintf(
					/* translators: %s: item name */
					__('Are you sure you want to delete "%s"? This action cannot be undone.', 'fanfiction-manager'),
					itemName
				))) {
					const url = new URL(window.location.href);
					url.searchParams.set('action', 'delete_' + itemType);
					url.searchParams.set(itemType + '_id', itemId);
					window.location.href = url.toString();
				}
			});
		}
	};

	/**
	 * Modal Close Handlers
	 */
	const ModalClose = {
		ensureCloseButtons: function() {
			$('.fanfic-modal').each(function() {
				const $modal = $(this);
				const $content = $modal.find('.fanfic-modal-content').first();
				if (!$content.length || $content.children('.fanfic-modal-close').length) {
					return;
				}

				const allowStaticClose = $modal.is('[data-static-modal="true"]');
				const $close = $('<button type="button" class="fanfic-modal-close">&times;</button>').attr('aria-label', __('Close modal', 'fanfiction-manager'));
				if (allowStaticClose) {
					$close.attr('data-allow-static-close', 'true');
				}
				$content.prepend($close);
			});
		},

		init: function() {
			this.ensureCloseButtons();

			// Close button
			$(document).on('click', '.fanfic-modal .fanfic-modal-close, .fanfic-modal .cancel-delete', function() {
				const $modal = $(this).closest('.fanfic-modal');
				if ($modal.is('[data-static-modal="true"]') && !$(this).is('[data-allow-static-close="true"]')) {
					return;
				}

				Modal.close($modal.attr('id'));
			});

			// Overlay click
			$(document).on('click', '.fanfic-modal-overlay', function() {
				const $modal = $(this).closest('.fanfic-modal');
				if ($modal.is('[data-static-modal="true"]')) {
					return;
				}

				Modal.close($modal.attr('id'));
			});

		// Notice close
		$(document).on('click', '.fanfic-notice-close', function() {
			const $notice = $(this).closest('.fanfic-info-box, .fanfic-error-notice, .fanfic-validation-error-notice, .fanfic-info-box, .fanfic-ajax-notice');
			$notice.addClass('fanfic-notice-hide');
			setTimeout(() => {
				$notice.remove();
			}, 400);
		});
	}
	};

	/**
	 * Warning-based age confirmation gate.
	 */
	const AgeConfirmationGate = {
		init: function() {
			const self = this;

			$('[data-fanfic-age-gate]').each(function() {
				const $gate = $(this);
				const confirmKey = $gate.data('confirm-key');
				const modalId = $gate.data('modal-id');

				if (self.hasConfirmation(confirmKey)) {
					self.unlock($gate);
					return;
				}

				self.lock($gate);
				self.openModal(modalId);
			});

			$(document).on('click', '[data-fanfic-age-confirm="yes"]', function() {
				const $button = $(this);
				const confirmKey = $button.data('confirm-key');
				const modalId = $button.data('modal-id');
				const targetId = $button.data('target-id');
				const $gate = $('#' + targetId);

				self.storeConfirmation(confirmKey);
				if ($gate.length) {
					self.unlock($gate);
				}
				self.closeModal(modalId);
			});
		},

		hasConfirmation: function(confirmKey) {
			if (!confirmKey) {
				return false;
			}

			try {
				return window.sessionStorage.getItem(confirmKey) === '1';
			} catch (error) {
				return false;
			}
		},

		storeConfirmation: function(confirmKey) {
			if (!confirmKey) {
				return;
			}

			try {
				window.sessionStorage.setItem(confirmKey, '1');
			} catch (error) {
				// Ignore unavailable sessionStorage and allow the current view only.
			}
		},

		lock: function($gate) {
			$gate.addClass('fanfic-age-gate-is-locked').attr('aria-hidden', 'true');
		},

		unlock: function($gate) {
			$gate.removeClass('fanfic-age-gate-is-locked').removeAttr('aria-hidden');
		},

		openModal: function(modalId) {
			if (!modalId) {
				return;
			}

			if (typeof EnhancedModal !== 'undefined') {
				EnhancedModal.open(modalId);
				return;
			}

			Modal.open(modalId);
		},

		closeModal: function(modalId) {
			if (!modalId) {
				return;
			}

			if (typeof EnhancedModal !== 'undefined') {
				EnhancedModal.close(modalId);
				return;
			}

			Modal.close(modalId);
		}
	};

	/**
	 * Rating Handler
	 */
	const RatingHandler = {
		init: function() {
			$(document).on('click', '.fanfic-rating-star', function(e) {
				e.preventDefault();
				const $star = $(this);
				const rating = $star.data('rating');
				const chapterId = $star.closest('[data-chapter-id]').data('chapter-id');

				RatingHandler.submitRating(chapterId, rating);
			});
		},

		submitRating: function(chapterId, rating) {
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'fanfic_submit_chapter_rating',
					chapter_id: chapterId,
					rating: rating,
					nonce: $('[name="fanfic_nonce"]').val()
				},
				success: (response) => {
					if (response.success) {
						Notice.show('success', __('Rating submitted!', 'fanfiction-manager'));
					} else {
						Notice.show('error', response.data?.message || __('Failed to submit rating.', 'fanfiction-manager'));
					}
				},
				error: () => {
					Notice.show('error', __('An error occurred.', 'fanfiction-manager'));
				}
			});
		}
	};

	/**
	 * Theme breadcrumb cleanup for plugin pages.
	 * Hides theme breadcrumbs to avoid duplicate trails and collapses
	 * empty header wrappers left behind after hiding those breadcrumbs.
	 */
	const ThemeBreadcrumbCleanup = {
		isPluginPage: function() {
			return $('body').is('.fanfic-page, .fanfic-story-view, .fanfic-chapter-view') || $('nav.fanfic-breadcrumb').length > 0;
		},

		getThemeBreadcrumbNodes: function(root) {
			const scope = root || document;
			const selectors = [
				'nav[aria-label="Breadcrumbs"]',
				'nav[aria-label="Breadcrumb"]',
				'nav.site-breadcrumbs'
			];
			return scope.querySelectorAll(selectors.join(','));
		},

		isIgnoredNode: function(node) {
			if (!node || node.nodeType !== 1) {
				return false;
			}

			return /^(SCRIPT|STYLE|TEMPLATE|NOSCRIPT|BR)$/i.test(node.tagName);
		},

		hasMeaningfulContent: function(node) {
			if (!node) {
				return false;
			}

			if (node.nodeType === 3) {
				return node.textContent.trim().length > 0;
			}

			if (node.nodeType !== 1) {
				return false;
			}

			const $el = $(node);

			if (this.isIgnoredNode(node)) {
				return false;
			}

			if ($el.is('[data-fanfic-hidden-theme-breadcrumb="1"]')) {
				return false;
			}

			if ($el.hasClass('fanfic-breadcrumb') || $el.find('.fanfic-breadcrumb').length) {
				return true;
			}

			for (let i = 0; i < node.childNodes.length; i++) {
				if (this.hasMeaningfulContent(node.childNodes[i])) {
					return true;
				}
			}

			return false;
		},

		hideAndRemoveThemeBreadcrumbs: function(root) {
			const nodes = this.getThemeBreadcrumbNodes(root);
			const collapseCandidates = new Set();
			const candidateSelectors = [
				'.page-header-inner',
				'.page-header',
				'.background-image-page-header',
				'.centered-page-header',
				'.page-header-wrapper'
			];

			nodes.forEach((node) => {
				if (!node || !node.parentNode) {
					return;
				}

				if (node.classList.contains('fanfic-breadcrumb') || node.closest('.fanfic-breadcrumb')) {
					return;
				}

				node.setAttribute('data-fanfic-hidden-theme-breadcrumb', '1');
				node.style.setProperty('display', 'none', 'important');
				node.style.setProperty('visibility', 'hidden', 'important');

				candidateSelectors.forEach((selector) => {
					const parent = node.closest(selector);
					if (parent) {
						collapseCandidates.add(parent);
					}
				});

				// Remove from DOM to avoid theme CSS forcing it back.
				node.remove();
			});

			return collapseCandidates;
		},

		collapseEmptyHeaderWrappers: function(extraCandidates) {
			const selectors = '.page-header-inner, .page-header, .background-image-page-header, .centered-page-header, .page-header-wrapper';
			const candidates = new Set();

			document.querySelectorAll(selectors).forEach((el) => candidates.add(el));
			if (extraCandidates && extraCandidates.forEach) {
				extraCandidates.forEach((el) => candidates.add(el));
			}

			candidates.forEach((el) => {
				if (!el) {
					return;
				}

				if (this.hasMeaningfulContent(el)) {
					return;
				}

				el.setAttribute('data-fanfic-collapsed-empty-header', '1');
				el.style.setProperty('display', 'none', 'important');
			});
		},

		startObserver: function() {
			if (this.observer || !document.body) {
				return;
			}

			let scheduled = false;
			const rerun = () => {
				if (scheduled) {
					return;
				}
				scheduled = true;
				window.requestAnimationFrame(() => {
					scheduled = false;
					this.run();
				});
			};

			this.observer = new MutationObserver((mutations) => {
				for (let i = 0; i < mutations.length; i++) {
					const mutation = mutations[i];
					if (mutation.type === 'childList' && (mutation.addedNodes.length || mutation.removedNodes.length)) {
						rerun();
						return;
					}
				}
			});

			this.observer.observe(document.body, {
				childList: true,
				subtree: true
			});
		},

		run: function() {
			if (!this.isPluginPage()) {
				return;
			}

			const candidates = this.hideAndRemoveThemeBreadcrumbs(document);
			this.collapseEmptyHeaderWrappers(candidates);
		},

		init: function() {
			if (!this.isPluginPage()) {
				return;
			}

			this.run();
			this.startObserver();
			$(window).on('load', () => this.run());
			setTimeout(() => this.run(), 120);
		}
	};

	/**
	 * Initialize on document ready
	 */
	$(document).ready(function() {
		// Initialize all modules
		FormValidator;
		Modal;
		Notice;
		ThemeBreadcrumbCleanup.init();
		Notice.registerExisting();
		CharCounter.init();
		DeleteConfirm.init();
		ModalClose.init();
		ModalClose.ensureCloseButtons();
		RatingHandler.init();

		// Custom event logging
		console.log('Fanfiction Manager Frontend loaded');
	});

	/**
	 * Comment Edit/Delete Handler
	 */
	const CommentHandler = {
		/**
		 * Initialize comment handlers
		 */
		init: function() {
			if (typeof fanficComments === 'undefined') {
				return;
			}

			this.bindEditButtons();
			this.bindDeleteButtons();
			this.initGracePeriodTimers();
		},

		/**
		 * Bind edit button clicks
		 */
		bindEditButtons: function() {
			$(document).on('click', '.fanfic-comment-edit-button', function(e) {
				e.preventDefault();
				const commentId = $(this).data('comment-id');
				CommentHandler.showEditForm(commentId);
			});
		},

		/**
		 * Bind delete button clicks
		 */
		bindDeleteButtons: function() {
			$(document).on('click', '.fanfic-comment-delete-button', function(e) {
				e.preventDefault();
				const commentId = $(this).data('comment-id');
				CommentHandler.deleteComment(commentId);
			});
		},

		/**
		 * Show inline edit form for a comment
		 */
		showEditForm: function(commentId) {
			const $comment = $('#comment-' + commentId);
			const $content = $comment.find('.fanfic-comment-content');
			const currentText = $content.text().trim();

			// Create edit form
			const editForm = `
				<div class="fanfic-comment-edit-form">
					<label for="edit-comment-${commentId}">${fanficComments.editLabel}</label>
					<textarea id="edit-comment-${commentId}" class="fanfic-edit-textarea">${currentText}</textarea>
					<div class="fanfic-edit-buttons">
						<button class="fanfic-save-button" data-comment-id="${commentId}">${fanficComments.saveLabel}</button>
						<button class="fanfic-cancel-button">${fanficComments.cancelLabel}</button>
					</div>
				</div>
			`;

			// Hide original content and show edit form
			$content.hide();
			$content.after(editForm);

			// Hide edit/delete buttons while editing
			$comment.find('.fanfic-comment-actions').hide();

			// Bind save and cancel
			$comment.find('.fanfic-save-button').on('click', function() {
				const newContent = $('#edit-comment-' + commentId).val();
				CommentHandler.saveComment(commentId, newContent);
			});

			$comment.find('.fanfic-cancel-button').on('click', function() {
				CommentHandler.cancelEdit(commentId);
			});
		},

		/**
		 * Cancel editing and restore original view
		 */
		cancelEdit: function(commentId) {
			const $comment = $('#comment-' + commentId);
			$comment.find('.fanfic-comment-edit-form').remove();
			$comment.find('.fanfic-comment-content').show();
			$comment.find('.fanfic-comment-actions').show();
		},

		/**
		 * Save edited comment via AJAX
		 */
		saveComment: function(commentId, newContent) {
			if (!newContent || newContent.trim() === '') {
				alert(__('Comment cannot be empty.', 'fanfiction-manager'));
				return;
			}

			const $comment = $('#comment-' + commentId);
			const $saveBtn = $comment.find('.fanfic-save-button');

			// Disable button and show loading
			$saveBtn.prop('disabled', true).text(__('Saving...', 'fanfiction-manager'));

			$.ajax({
				url: fanficComments.ajaxurl,
				type: 'POST',
				data: {
					action: 'fanfic_edit_comment',
					comment_id: commentId,
					content: newContent,
					nonce: fanficComments.nonce
				},
				success: function(response) {
					if (response.success) {
						// Update comment content
						$comment.find('.fanfic-comment-content').html('<p>' + newContent + '</p>');
						
						// Add edited indicator if not already present
						if ($comment.find('.fanfic-comment-edited').length === 0) {
							$comment.find('.fanfic-comment-metadata').append(
								'<span class="fanfic-comment-edited">(edited)</span>'
							);
						}

						// Remove edit form and restore view
						CommentHandler.cancelEdit(commentId);

						// Show success message
						alert(response.data.message || 'Comment updated successfully.');
					} else {
						alert(response.data.message || 'Failed to update comment.');
						$saveBtn.prop('disabled', false).text(fanficComments.saveLabel);
					}
				},
				error: function() {
					alert(__('An error occurred. Please try again.', 'fanfiction-manager'));
					$saveBtn.prop('disabled', false).text(fanficComments.saveLabel);
				}
			});
		},

		/**
		 * Delete comment via AJAX
		 */
		deleteComment: function(commentId) {
			if (!confirm(fanficComments.confirmDelete)) {
				return;
			}

			const $comment = $('#comment-' + commentId);

			$.ajax({
				url: fanficComments.ajaxurl,
				type: 'POST',
				data: {
					action: 'fanfic_delete_comment',
					comment_id: commentId,
					nonce: fanficComments.nonce
				},
				success: function(response) {
					if (response.success) {
						// Fade out and remove comment
						$comment.fadeOut(300, function() {
							$(this).remove();
						});

						// Show success message
						alert(response.data.message || 'Comment deleted successfully.');
					} else {
						alert(response.data.message || 'Failed to delete comment.');
					}
				},
				error: function() {
					alert(__('An error occurred. Please try again.', 'fanfiction-manager'));
				}
			});
		},

		/**
		 * Initialize grace period countdown timers
		 */
		initGracePeriodTimers: function() {
			const $timers = $('.fanfic-comment-timer');
			
			if ($timers.length === 0) {
				return;
			}

			// Update timers every minute
			setInterval(function() {
				$timers.each(function() {
					const $timer = $(this);
					let remaining = parseInt($timer.data('remaining'));

					if (remaining > 0) {
						remaining--;
						$timer.data('remaining', remaining);
						
						if (remaining > 0) {
							$timer.text(sprintf(
								/* translators: %d: Remaining minutes */
								__('(%d min left)', 'fanfiction-manager'),
								remaining
							));
						} else {
							// Grace period expired - hide edit/delete buttons
							$timer.closest('.fanfic-comment-actions').fadeOut(300, function() {
								$(this).remove();
							});
						}
					}
				});
			}, 60000); // Update every 60 seconds
		}
	};

	/**
	 * Notification Handler
	 *
	 * Handles all notification-related AJAX operations.
	 */
	const NotificationHandler = {
		/**
		 * Initialize notification handlers
		 */
		init: function() {
			this.bindEvents();
			this.startPolling();
		},

		/**
		 * Bind event listeners
		 */
		bindEvents: function() {
			const self = this;

			// Mark single notification as read
			$(document).on('click', '.fanfic-mark-read', function(e) {
				e.preventDefault();
				const $button = $(this);
				const notificationId = $button.data('notification-id');
				const nonce = $button.data('nonce');
				self.markAsRead(notificationId, nonce, $button);
			});

			// Delete single notification
			$(document).on('click', '.fanfic-delete-notification', function(e) {
				e.preventDefault();
				const $button = $(this);
				const notificationId = $button.data('notification-id');
				const nonce = $button.data('nonce');

				if (confirm(__('Are you sure you want to delete this notification?', 'fanfiction-manager'))) {
					self.deleteNotification(notificationId, nonce, $button);
				}
			});

			// Mark all notifications as read
			$(document).on('click', '.fanfic-mark-all-read', function(e) {
				e.preventDefault();
				const $button = $(this);
				const nonce = $button.data('nonce');
				self.markAllAsRead(nonce, $button);
			});

			// Notification bell click (toggle dropdown)
			$(document).on('click', '.fanfic-notification-bell', function(e) {
				e.preventDefault();
				$(this).find('.fanfic-notification-dropdown').toggleClass('show');
			});

			// Close dropdown when clicking outside
			$(document).on('click', function(e) {
				if (!$(e.target).closest('.fanfic-notification-bell').length) {
					$('.fanfic-notification-dropdown').removeClass('show');
				}
			});

			// Save notification settings
			$(document).on('click', '.fanfic-notification-save-button', function(e) {
				e.preventDefault();
				const $form = $(this).closest('form');
				self.saveSettings($form);
			});
		},

		/**
		 * Mark notification as read
		 */
		markAsRead: function(notificationId, nonce, $button) {
			const self = this;
			const $item = $button.closest('.fanfic-notification-item');

			$.ajax({
				url: fanficData.ajaxUrl,
				type: 'POST',
				data: {
					action: 'fanfic_mark_notification_read',
					notification_id: notificationId,
					nonce: nonce
				},
				beforeSend: function() {
					$button.prop('disabled', true);
				},
				success: function(response) {
					if (response.success) {
						// Update UI
						$item.removeClass('fanfic-notification-unread');
						$item.find('.fanfic-notification-dot').fadeOut();
						$button.fadeOut();

						// Update badge count
						self.updateBadgeCount();

						// Show success message
						self.showMessage(__('Marked as read', 'fanfiction-manager'), 'success');
					} else {
						self.showMessage(response.data.message || 'Failed to mark as read', 'error');
						$button.prop('disabled', false);
					}
				},
				error: function() {
					self.showMessage(__('Network error. Please try again.', 'fanfiction-manager'), 'error');
					$button.prop('disabled', false);
				}
			});
		},

		/**
		 * Delete notification
		 */
		deleteNotification: function(notificationId, nonce, $button) {
			const self = this;
			const $item = $button.closest('.fanfic-notification-item');

			$.ajax({
				url: fanficData.ajaxUrl,
				type: 'POST',
				data: {
					action: 'fanfic_delete_notification',
					notification_id: notificationId,
					nonce: nonce
				},
				beforeSend: function() {
					$button.prop('disabled', true);
				},
				success: function(response) {
					if (response.success) {
						// Animate and remove
						$item.fadeOut(300, function() {
							$(this).remove();

							// Check if list is empty
							if ($('.fanfic-notification-item').length === 0) {
								$('.fanfic-notifications-list').html(
									'<div class="fanfic-empty-state"><p>No notifications yet.</p></div>'
								);
								$('.fanfic-mark-all-read').fadeOut();
							}
						});

						// Update badge count
						self.updateBadgeCount();

						// Show success message
						self.showMessage(__('Notification deleted', 'fanfiction-manager'), 'success');
					} else {
						self.showMessage(response.data.message || 'Failed to delete notification', 'error');
						$button.prop('disabled', false);
					}
				},
				error: function() {
					self.showMessage(__('Network error. Please try again.', 'fanfiction-manager'), 'error');
					$button.prop('disabled', false);
				}
			});
		},

		/**
		 * Mark all notifications as read
		 */
		markAllAsRead: function(nonce, $button) {
			const self = this;

			$.ajax({
				url: fanficData.ajaxUrl,
				type: 'POST',
				data: {
					action: 'fanfic_mark_all_notifications_read',
					nonce: nonce
				},
				beforeSend: function() {
					$button.prop('disabled', true).text(__('Processing...', 'fanfiction-manager'));
				},
				success: function(response) {
					if (response.success) {
						// Update all notification items
						$('.fanfic-notification-item').removeClass('fanfic-notification-unread');
						$('.fanfic-notification-dot').fadeOut();
						$('.fanfic-mark-read').fadeOut();
						$button.fadeOut();

						// Update badge count
						self.updateBadgeCount();

						// Show success message
						self.showMessage(__('All notifications marked as read', 'fanfiction-manager'), 'success');
					} else {
						self.showMessage(response.data.message || 'Failed to mark all as read', 'error');
						$button.prop('disabled', false).text(__('Mark All as Read', 'fanfiction-manager'));
					}
				},
				error: function() {
					self.showMessage(__('Network error. Please try again.', 'fanfiction-manager'), 'error');
					$button.prop('disabled', false).text(__('Mark All as Read', 'fanfiction-manager'));
				}
			});
		},

		/**
		 * Update unread count badge
		 */
		updateBadgeCount: function() {
			$.ajax({
				url: fanficData.ajaxUrl,
				type: 'POST',
				data: {
					action: 'fanfic_get_unread_count'
				},
				success: function(response) {
					if (response.success && response.data.count !== undefined) {
						const count = parseInt(response.data.count);
						const $badge = $('.fanfic-notification-bell-badge');

						if (count > 0) {
							$badge.text(count).show();
						} else {
							$badge.hide();
						}
					}
				}
			});
		},

		/**
		 * Start polling for new notifications
		 */
		startPolling: function() {
			const self = this;

			// Only poll if user is logged in and on a page with notifications
			if ($('.fanfic-notification-bell').length > 0 || $('.fanfic-user-notifications').length > 0) {
				// Poll every 60 seconds
				setInterval(function() {
					self.updateBadgeCount();
				}, 60000);
			}
		},

		/**
		 * Save notification settings
		 */
		saveSettings: function($form) {
			const self = this;
			const $button = $form.find('.fanfic-notification-save-button');
			const formData = $form.serialize();

			$.ajax({
				url: fanficData.ajaxUrl,
				type: 'POST',
				data: formData + '&action=fanfic_save_notification_settings',
				beforeSend: function() {
					$button.prop('disabled', true).text(__('Saving...', 'fanfiction-manager'));
				},
				success: function(response) {
					if (response.success) {
						self.showMessage(__('Settings saved successfully', 'fanfiction-manager'), 'success');
						$button.prop('disabled', false).text(__('Save Settings', 'fanfiction-manager'));
					} else {
						self.showMessage(response.data.message || 'Failed to save settings', 'error');
						$button.prop('disabled', false).text(__('Save Settings', 'fanfiction-manager'));
					}
				},
				error: function() {
					self.showMessage(__('Network error. Please try again.', 'fanfiction-manager'), 'error');
					$button.prop('disabled', false).text(__('Save Settings', 'fanfiction-manager'));
				}
			});
		},

		/**
		 * Show message to user
		 */
		showMessage: function(message, type) {
			// Create message element
			const $message = $('<div class="fanfic-info-box fanfic-' + type + '">' + message + '</div>');

			// Prepend to notification container or body
			const $container = $('.fanfic-user-notifications, .fanfic-notification-settings').first();
			if ($container.length) {
				$container.prepend($message);
			} else {
				$('body').prepend($message);
			}

			// Auto-remove after 5 seconds
			setTimeout(function() {
				$message.fadeOut(300, function() {
					$(this).remove();
				});
			}, 5000);
		}
	};

	/**
	 * Keyboard Navigation Handler
	 *
	 * Provides comprehensive keyboard navigation for WCAG 2.1 AA compliance.
	 */
	const KeyboardNavigation = {
		/**
		 * Store reference to element that triggered modal/dropdown
		 */
		triggerElement: null,

		/**
		 * Initialize keyboard navigation handlers
		 */
		init: function() {
			this.bindArrowKeyNavigation();
			this.bindEscapeKeyHandler();
			this.bindModalTabTrapping();
			this.initFocusManagement();
			this.initAriaStateManagement();
		},

		/**
		 * Arrow Key Navigation for Chapters
		 * Left arrow: Previous chapter, Right arrow: Next chapter
		 */
		bindArrowKeyNavigation: function() {
			$(document).on('keydown', function(e) {
				// The links below exist only on chapter pages. Leave browser shortcuts and open dialogs alone.
				if (e.altKey || e.ctrlKey || e.metaKey || e.shiftKey || $('.fanfic-modal:visible, .glightbox-open').length) {
					return;
				}

				// Don't capture arrow keys in form inputs
				const activeElement = document.activeElement;
				const isInputField = activeElement && (
					activeElement.tagName === 'INPUT' ||
					activeElement.tagName === 'TEXTAREA' ||
					activeElement.tagName === 'SELECT' ||
					activeElement.isContentEditable
				);

				if (isInputField) {
					return;
				}

				// Left arrow: Previous chapter
				if (e.keyCode === 37 || e.key === 'ArrowLeft') {
					const $prevButton = $('.chapter-nav-prev').first();
					if ($prevButton.length > 0 && $prevButton.attr('href')) {
						e.preventDefault();
						KeyboardNavigation.announceNavigation(__('Navigating to previous chapter', 'fanfiction-manager'));
						window.location.href = $prevButton.attr('href');
					}
				}

				// Right arrow: Next chapter
				if (e.keyCode === 39 || e.key === 'ArrowRight') {
					const $nextButton = $('.chapter-nav-next').first();
					if ($nextButton.length > 0 && $nextButton.attr('href')) {
						e.preventDefault();
						KeyboardNavigation.announceNavigation(__('Navigating to next chapter', 'fanfiction-manager'));
						window.location.href = $nextButton.attr('href');
					}
				}
			});
		},

		/**
		 * Escape Key Handler
		 * Close modals and dropdowns, restore focus
		 */
		bindEscapeKeyHandler: function() {
			const self = this;

			$(document).on('keydown', function(e) {
				if (e.keyCode === 27 || e.key === 'Escape') {
					// Close modals
					const $visibleModals = $('[role="dialog"]').filter(function() {
						return $(this).is(':visible') ||
						       $(this).css('display') === 'block' ||
						       parseFloat($(this).css('opacity')) > 0;
					});

					if ($visibleModals.length > 0) {
						e.preventDefault();
						$visibleModals.each(function() {
							const modalId = $(this).attr('id');
							if (modalId) {
								Modal.close(modalId);
							} else {
								$(this).fadeOut(200);
							}
						});

						// Restore focus to trigger element
						if (self.triggerElement) {
							self.triggerElement.focus();
							self.triggerElement = null;
						}
						return;
					}

					// Close dropdowns with aria-expanded
					const $openDropdowns = $('[aria-expanded="true"]');
					if ($openDropdowns.length > 0) {
						e.preventDefault();
						$openDropdowns.each(function() {
							$(this).attr('aria-expanded', 'false');
							$(this).trigger('click'); // Trigger close behavior
						});

						// Close notification dropdown specifically
						$('.fanfic-notification-dropdown').removeClass('show');

						// Restore focus to trigger element
						if (self.triggerElement) {
							self.triggerElement.focus();
							self.triggerElement = null;
						}
						return;
					}
				}
			});
		},

		/**
		 * Tab Trapping in Modals
		 * Keep focus within modal when open
		 */
		bindModalTabTrapping: function() {
			const self = this;

			$(document).on('keydown', '[role="dialog"]', function(e) {
				// Only trap Tab key
				if (e.keyCode !== 9 && e.key !== 'Tab') {
					return;
				}

				const $modal = $(this);

				// Only trap if modal is visible
				if (!$modal.is(':visible')) {
					return;
				}

				// Get all focusable elements
				const focusableSelector = 'button:not([disabled]), [href]:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"]):not([disabled])';
				const $focusableElements = $modal.find(focusableSelector).filter(':visible');

				if ($focusableElements.length === 0) {
					return;
				}

				const firstFocusable = $focusableElements.first()[0];
				const lastFocusable = $focusableElements.last()[0];
				const activeElement = document.activeElement;

				// Shift+Tab on first element: go to last
				if (e.shiftKey && activeElement === firstFocusable) {
					e.preventDefault();
					lastFocusable.focus();
				}
				// Tab on last element: go to first
				else if (!e.shiftKey && activeElement === lastFocusable) {
					e.preventDefault();
					firstFocusable.focus();
				}
			});
		},

		/**
		 * Focus Management After AJAX
		 * Move focus to new content or results
		 */
		initFocusManagement: function() {
			const self = this;

			// Override jQuery AJAX complete to handle focus
			$(document).ajaxComplete(function(event, xhr, settings) {
				// Find containers that were aria-busy
				const $busyContainers = $('[aria-busy="true"]');
				$busyContainers.attr('aria-busy', 'false');

				// Check if new content was added
				const $newContent = $('.fanfic-ajax-content, [data-ajax-loaded="true"]').filter(function() {
					return $(this).data('justLoaded') === true;
				});

				if ($newContent.length > 0) {
					// Announce via aria-live region
					self.announceContent(__('Content loaded', 'fanfiction-manager'));

					// Focus first focusable element in new content
					const focusableSelector = 'button:not([disabled]), [href]:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"]):not([disabled])';
					const $firstFocusable = $newContent.find(focusableSelector).first();

					if ($firstFocusable.length > 0) {
						setTimeout(function() {
							$firstFocusable.focus({ preventScroll: true });
						}, 100);
					}

					// Clear the justLoaded flag
					$newContent.data('justLoaded', false);
				}

				// Focus result summary if available
				const $resultSummary = $('.fanfic-result-summary, .fanfic-ajax-message').last();
				if ($resultSummary.length > 0 && $resultSummary.is(':visible')) {
					setTimeout(function() {
						$resultSummary.attr('tabindex', '-1').focus({ preventScroll: true });
					}, 100);
				}
			});
		},

		/**
		 * ARIA State Management
		 * Update aria attributes with user interactions
		 */
		initAriaStateManagement: function() {
			// Update aria-expanded on dropdown toggles
			$(document).on('click', '[data-toggle="dropdown"], .fanfic-dropdown-toggle', function() {
				const $toggle = $(this);
				const isExpanded = $toggle.attr('aria-expanded') === 'true';
				$toggle.attr('aria-expanded', !isExpanded);
			});

			// Update aria-pressed on toggle buttons
			$(document).on('click', '[data-toggle-button], .fanfic-follow-button', function() {
				const $button = $(this);
				const isPressed = $button.attr('aria-pressed') === 'true';
				$button.attr('aria-pressed', !isPressed);
			});

			// Set aria-busy on forms during submission
			$(document).on('submit', 'form', function() {
				const $form = $(this);
				$form.attr('aria-busy', 'true');
				const $submitBtn = $form.find('button[type="submit"]');
				$submitBtn.attr('aria-busy', 'true');
			});

			// Set aria-busy on AJAX buttons
			$(document).on('click', '[data-ajax-action], .fanfic-ajax-button', function() {
				const $button = $(this);
				$button.attr('aria-busy', 'true');
			});

			// Update aria-expanded on notification bell
			$(document).on('click', '.fanfic-notification-bell', function() {
				const $bell = $(this);
				const $dropdown = $bell.find('.fanfic-notification-dropdown');
				const isOpen = $dropdown.hasClass('show');
				$bell.attr('aria-expanded', isOpen);
			});

			// Store trigger element for focus restoration
			const self = this;
			$(document).on('click', '[data-opens-modal], [data-opens-dropdown]', function() {
				self.triggerElement = this;
			});
		},

		/**
		 * Announce navigation to screen readers
		 */
		announceNavigation: function(message) {
			this.announce(message, 'polite');
		},

		/**
		 * Announce content changes to screen readers
		 */
		announceContent: function(message) {
			this.announce(message, 'assertive');
		},

		/**
		 * Create or update aria-live region for announcements
		 */
		announce: function(message, priority) {
			priority = priority || 'polite';
			let $liveRegion = $('#fanfic-aria-live-' + priority);

			// Create live region if it doesn't exist
			if ($liveRegion.length === 0) {
				$liveRegion = $('<div>')
					.attr('id', 'fanfic-aria-live-' + priority)
					.attr('aria-live', priority)
					.attr('aria-atomic', 'true')
					.css({
						position: 'absolute',
						left: '-10000px',
						width: '1px',
						height: '1px',
						overflow: 'hidden'
					})
					.appendTo('body');
			}

			// Clear and update message
			$liveRegion.text('');
			setTimeout(function() {
				$liveRegion.text(message);
			}, 100);

			// Clear after announcement
			setTimeout(function() {
				$liveRegion.text('');
			}, 3000);
		},

		/**
		 * Focus Restoration Helper
		 * Call this before opening modals/dropdowns
		 */
		storeFocus: function() {
			this.triggerElement = document.activeElement;
		},

		/**
		 * Restore Focus Helper
		 * Call this after closing modals/dropdowns
		 */
		restoreFocus: function() {
			if (this.triggerElement && typeof this.triggerElement.focus === 'function') {
				this.triggerElement.focus({ preventScroll: true });
				this.triggerElement = null;
			}
		}
	};

	/**
	 * Enhanced Modal Handler with Focus Management
	 */
	const EnhancedModal = {
		/**
		 * Open modal with focus management
		 */
		open: function(modalId) {
			// Store current focus
			KeyboardNavigation.storeFocus();

			// Open modal
			const $modal = $('#' + modalId);
			$modal.stop(true, true).css({
				display: 'flex',
				opacity: 0
			}).animate({ opacity: 1 }, 200);
			$('html, body').css('overflow', 'hidden');

			// Set ARIA attributes
			$modal.attr('aria-hidden', 'false');

			// Move focus to modal
			setTimeout(function() {
				// Focus first focusable element or modal itself
				const focusableSelector = 'button:not([disabled]), [href]:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"]):not([disabled])';
				const $firstFocusable = $modal.find(focusableSelector).first();

				if ($firstFocusable.length > 0) {
					$firstFocusable.focus();
				} else {
					$modal.attr('tabindex', '-1').focus();
				}
			}, 250);

			// Announce to screen readers
			const modalTitle = $modal.find('h2, h3, .fanfic-modal-title').first().text();
			if (modalTitle) {
				KeyboardNavigation.announceContent(sprintf(
					/* translators: %s: dialog title */
					__('Dialog opened: %s', 'fanfiction-manager'),
					modalTitle
				));
			}
		},

		/**
		 * Close modal with focus restoration
		 */
		close: function(modalId) {
			const $modal = $('#' + modalId);
			$modal.stop(true, true).animate({ opacity: 0 }, 200, function() {
				$(this).css({ display: 'none' });
			});
			$('html, body').css('overflow', '');

			// Set ARIA attributes
			$modal.attr('aria-hidden', 'true');

			// Restore focus after modal closes
			setTimeout(function() {
				KeyboardNavigation.restoreFocus();
			}, 250);

			// Announce to screen readers
			KeyboardNavigation.announceContent(__('Dialog closed', 'fanfiction-manager'));
		}
	};

	/**
	 * Additional Document Ready for new handlers
	 */
	$(document).ready(function() {
		// Initialize comment handler
		CommentHandler.init();

		// Initialize notification handler
		NotificationHandler.init();

		// Initialize keyboard navigation
		KeyboardNavigation.init();

		console.log('Fanfiction Manager: Keyboard navigation initialized');
	});

	// TinyMCE Editor - Apply parent font to iframe
	document.addEventListener('tinymce-editor-init', function(e) {
		applyEditorFonts();
	});

	// Use TinyMCE's native API if available
	if (typeof tinymce !== 'undefined') {
		tinymce.on('AddEditor', function(e) {
			e.editor.on('init', function() {
				applyEditorFonts();
			});
		});
	}

	// Fallback - check for iframes periodically
	setTimeout(function checkAndApplyFonts() {
		const iframes = document.body.querySelectorAll('iframe');
		if (iframes.length > 0) {
			applyEditorFonts();
		}
		if (iframes.length === 0) {
			setTimeout(checkAndApplyFonts, 500);
		}
	}, 100);

	// Apply parent page fonts to all iframes
	function applyEditorFonts() {
		const iframes = document.body.querySelectorAll('iframe');
		const computedFont = window.getComputedStyle(document.body).fontFamily;
		const computedSize = window.getComputedStyle(document.body).fontSize;

		iframes.forEach((iframe) => {
			if (iframe.contentDocument && iframe.contentDocument.body) {
				iframe.contentDocument.body.style.fontFamily = computedFont;
				iframe.contentDocument.body.style.fontSize = computedSize;
			}
		});
	}

	/**
	 * ============================================
	 * NOTIFICATION SYSTEM
	 * Dashboard notifications with dismiss, show more, and clear all
	 * ============================================
	 */

	/**
	 * Initialize notification handlers
	 */
	function initNotifications() {
		const notificationsContainer = $('.fanfic-notifications-container');

		if (!notificationsContainer.length) {
			return; // Not on dashboard page
		}

		// Handle dismiss (×) button clicks
		$(document).on('click', '.fanfic-notification-dismiss', handleDismissNotification);

		// Handle "Show more" button
		$(document).on('click', '.fanfic-notification-show-more', handleShowMoreNotifications);

		// Handle "Clear all" button
		$(document).on('click', '.fanfic-notification-clear-all', handleClearAllNotifications);
	}

	/**
	 * Handle notification dismiss (× button) — deletes from DB
	 */
	function handleDismissNotification(e) {
		e.preventDefault();

		const button = $(this);
		const notificationItem = button.closest('.fanfic-notification-item');
		const notificationId = button.data('notification-id');

		button.prop('disabled', true);
		notificationItem.addClass('dismissing');

		$.ajax({
			url: fanficData.ajaxUrl,
			type: 'POST',
			data: {
				action: 'fanfic_delete_notification',
				notification_id: notificationId,
				nonce: fanficData.nonce
			},
			success: function(response) {
				if (response.success) {
					setTimeout(function() {
						notificationItem.remove();

						if (response.data && typeof response.data.unread_count !== 'undefined') {
							updateNotificationBadge(response.data.unread_count);
						}

						// Update container total count
						const container = $('.fanfic-notifications-container');
						const currentTotal = parseInt(container.data('total'), 10) || 0;
						if (currentTotal > 0) {
							container.data('total', currentTotal - 1);
						}

						if ($('.fanfic-notifications-list').children().length === 0) {
							showEmptyNotifications();
						}
					}, 300);
				} else {
					notificationItem.removeClass('dismissing');
					button.prop('disabled', false);
					showNotificationError(
						(response.data && response.data.message) ? response.data.message : __('Failed to dismiss notification', 'fanfiction-manager')
					);
				}
			},
			error: function() {
				notificationItem.removeClass('dismissing');
				button.prop('disabled', false);
				showNotificationError(__('Network error. Please try again.', 'fanfiction-manager'));
			}
		});
	}

	/**
	 * Handle "Show more" — appends next batch of notifications
	 */
	function handleShowMoreNotifications(e) {
		e.preventDefault();

		const button = $(this);
		const offset = parseInt(button.data('offset'), 10) || 0;

		button.prop('disabled', true);
		showNotificationsLoading();

		$.ajax({
			url: fanficData.ajaxUrl,
			type: 'POST',
			data: {
				action: 'fanfic_get_notifications',
				offset: offset,
				nonce: fanficData.nonce
			},
			success: function(response) {
				hideNotificationsLoading();

				if (response.success && response.data && response.data.notifications) {
					appendNotifications(response.data.notifications);

					if (typeof response.data.unread_count !== 'undefined') {
						updateNotificationBadge(response.data.unread_count);
					}

					if (response.data.has_more) {
						button.data('offset', response.data.next_offset);
						button.prop('disabled', false);
					} else {
						button.remove();
					}
				} else {
					button.prop('disabled', false);
					showNotificationError(__('Failed to load notifications.', 'fanfiction-manager'));
				}
			},
			error: function() {
				hideNotificationsLoading();
				button.prop('disabled', false);
				showNotificationError(__('Network error. Please try again.', 'fanfiction-manager'));
			}
		});
	}

	/**
	 * Handle "Clear all" — deletes all non-invite notifications from DB
	 */
	function handleClearAllNotifications(e) {
		e.preventDefault();

		const button = $(this);
		button.prop('disabled', true);

		$.ajax({
			url: fanficData.ajaxUrl,
			type: 'POST',
			data: {
				action: 'fanfic_clear_all_notifications',
				nonce: fanficData.nonce
			},
			success: function(response) {
				if (response.success) {
					// Remove all items that are not co-author invites
					$('.fanfic-notification-item').not('.fanfic-notification-coauthor_invite, .fanfic-notification-series_invite').addClass('dismissing');
					setTimeout(function() {
						$('.fanfic-notification-item').not('.fanfic-notification-coauthor_invite, .fanfic-notification-series_invite').remove();

						if (response.data && typeof response.data.unread_count !== 'undefined') {
							updateNotificationBadge(response.data.unread_count);
						}

						// Hide "show more" if no more exist
						if (response.data && typeof response.data.total_count !== 'undefined') {
							$('.fanfic-notifications-container').data('total', response.data.total_count);
							$('.fanfic-notification-show-more').remove();
						}

						if ($('.fanfic-notifications-list').children().length === 0) {
							showEmptyNotifications();
						}

						button.prop('disabled', false);
					}, 300);
				} else {
					button.prop('disabled', false);
					showNotificationError(__('Failed to clear notifications.', 'fanfiction-manager'));
				}
			},
			error: function() {
				button.prop('disabled', false);
				showNotificationError(__('Network error. Please try again.', 'fanfiction-manager'));
			}
		});
	}

	/**
	 * Append notifications to the existing list (used by "Show more")
	 */
	function appendNotifications(notifications) {
		if (!notifications.length) return;

		const notificationsList = $('.fanfic-notifications-list');
		let html = '';
		notifications.forEach(function(notification) {
			html += buildNotificationHtml(notification);
		});
		notificationsList.append(html);
	}

	/**
	 * Render (replace) notifications list — kept for potential reuse
	 */
	function renderNotifications(notifications) {
		const notificationsList = $('.fanfic-notifications-list');

		if (notifications.length === 0) {
			showEmptyNotifications();
			return;
		}

		let html = '';
		notifications.forEach(function(notification) {
			html += buildNotificationHtml(notification);
		});

		notificationsList.html(html);
	}

	/**
	 * Build HTML for a single notification
	 */
	function buildNotificationHtml(notification) {
		const iconHtml = getNotificationIcon(notification.type);
		const url = notification.data && notification.data.post_url ? notification.data.post_url : '';
		const message = escapeHtml(notification.message);
		const messageHtml = url ? `<a href="${escapeHtml(url)}">${message}</a>` : message;

		return `
			<div class="fanfic-notification-item fanfic-notification-${notification.type}" data-notification-id="${notification.id}">
				<div class="fanfic-notification-icon" aria-hidden="true">
					${iconHtml}
				</div>
				<div class="fanfic-notification-content">
					<p class="fanfic-notification-message">${messageHtml}</p>
					<time class="fanfic-notification-timestamp" datetime="${notification.created_at}">
						${notification.relative_time}
					</time>
				</div>
				<div class="fanfic-notification-actions">
					<button type="button"
						class="fanfic-notification-dismiss"
						data-notification-id="${notification.id}"
						aria-label="${escapeHtml(__('Dismiss notification', 'fanfiction-manager'))}"
						title="${escapeHtml(__('Dismiss', 'fanfiction-manager'))}">
						<span class="dashicons dashicons-no-alt"></span>
					</button>
				</div>
			</div>
		`;
	}

	/**
	 * Get icon HTML for notification type
	 */
	function getNotificationIcon(type) {
		const icons = {
			'new_comment': 'dashicons-admin-comments',
			'comment_reply': 'dashicons-admin-comments',
			'new_chapter': 'dashicons-book-alt',
			'new_story': 'dashicons-book-alt',
			'story_update': 'dashicons-book-alt',
			'coauthor_invite': 'dashicons-groups',
			'coauthor_accepted': 'dashicons-groups',
			'coauthor_refused': 'dashicons-groups',
			'coauthor_removed': 'dashicons-groups',
			'coauthor_disabled': 'dashicons-groups',
			'coauthor_enabled': 'dashicons-groups',
			'series_invite': 'dashicons-list-view',
			'series_update': 'dashicons-list-view',
			'series_story': 'dashicons-list-view',
			'user_banned': 'dashicons-shield',
			'user_unbanned': 'dashicons-shield'
		};

		const iconClass = icons[type] || 'dashicons-bell';
		return `<span class="dashicons ${iconClass}"></span>`;
	}

	/**
	 * Update notification badge with new count
	 */
	function updateNotificationBadge(count) {
		const badge = $('[data-badge-type="count"][data-badge-scope="notifications"]');
		const heading = $('#notifications-heading');

		if (count > 0) {
			if (badge.length) {
				badge.text(count);
			} else {
				// Create badge if it doesn't exist
				heading.append(`<span class="fanfic-badge fanfic-badge--count" data-badge-type="count" data-badge-scope="notifications" aria-label="${escapeHtml(sprintf(
					/* translators: %d: number of notifications */
					_n('%d unread notification', '%d unread notifications', count, 'fanfiction-manager'),
					count
				))}">${count}</span>`);
			}
		} else {
			// Remove badge if count is 0
			badge.remove();
		}
	}

	/**
	 * Show loading state (below existing list, not replacing it)
	 */
	function showNotificationsLoading() {
		$('.fanfic-notifications-loading').show();
	}

	/**
	 * Hide loading state
	 */
	function hideNotificationsLoading() {
		$('.fanfic-notifications-loading').hide();
	}

	/**
	 * Show empty notifications state
	 */
	function showEmptyNotifications() {
		$('.fanfic-notifications-list').empty();
		$('.fanfic-notifications-footer').hide();

		const emptyHtml = '<div class="fanfic-notifications-empty"><p>No notifications</p></div>';

		if ($('.fanfic-notifications-empty').length === 0) {
			$('.fanfic-notifications-container').prepend(emptyHtml);
		} else {
			$('.fanfic-notifications-empty').show();
		}

		updateNotificationBadge(0);
	}

	/**
	 * Show error message
	 */
	function showNotificationError(message) {
		// You can customize this to show a toast notification or inline error
		console.error('Notification error:', message);

		// Optional: Show a temporary error message in the UI
		const errorHtml = `<div class="fanfic-notification-error" style="padding: 10px; background: #f8d7da; color: #721c24; border-radius: 4px; margin-bottom: 10px;">${escapeHtml(message)}</div>`;
		$('.fanfic-notifications-container').prepend(errorHtml);

		// Auto-remove error after 5 seconds
		setTimeout(function() {
			$('.fanfic-notification-error').fadeOut(function() {
				$(this).remove();
			});
		}, 5000);
	}

	/**
	 * Escape HTML to prevent XSS
	 */
	function escapeHtml(text) {
		const map = {
			'&': '&amp;',
			'<': '&lt;',
			'>': '&gt;',
			'"': '&quot;',
			"'": '&#039;'
		};
		return text.replace(/[&<>"']/g, function(m) { return map[m]; });
	}

	// Initialize notifications on document ready
	$(document).ready(function() {
		initNotifications();
	});

	/**
	 * ============================================
	 * followS SYSTEM
	 * User follows display with AJAX pagination
	 * ============================================
	 */

	// Initialize follows pagination on document ready
	$(document).ready(function() {
		initializeFollowsPagination();
	});

	function stripDashboardStoryCardDates(context) {
		var $scope = context ? $(context) : $(document);
		$scope.find('.search-story-card .search-story-card-date').each(function() {
			var $date = $(this);
			var $storyCard = $date.closest('.search-story-card');
			if (!$storyCard.length || !$storyCard.closest('.fanfic-user-follows.fanfic-stories-page').length) {
				return;
			}

			var $separator = $date.prev('.fanfic-byline-separator');
			if ($separator.length) {
				$separator.remove();
			}

			$date.remove();
		});
	}

	function initializeFollowsPagination() {
		// Find follows container
		var $followsContainer = $('.fanfic-user-follows');
		if (!$followsContainer.length) {
			return;
		}

		stripDashboardStoryCardDates($followsContainer);

		// Show "Show More" button only if there are follows
		if ($('.fanfic-follow-item, .fanfic-follow-story-card', $followsContainer).length > 0) {
			var $loadMoreBtn = $('.fanfic-load-more-follows', $followsContainer);
			$loadMoreBtn.show();
		}
	}

	// Handle "Show More" button click
	$(document).on('click', '.fanfic-load-more-follows', function(e) {
		e.preventDefault();

		var $button = $(this);
		var $container = $button.closest('.fanfic-user-follows');
		var $loadingDiv = $('.fanfic-follows-loading', $container);
		var $followsList = $('.fanfic-follows-list', $container);

		// Get current offset from button
		var offset = parseInt($button.data('offset'), 10) || 0;
		var userId = parseInt($container.data('user-id'), 10);
		var followType = $container.data('follow-type') || 'all';

		// Disable button and show loading
		$button.prop('disabled', true);
		$loadingDiv.show();

		// AJAX request to load more follows
		$.ajax({
			url: fanficData.ajaxUrl,
			type: 'POST',
			dataType: 'json',
			data: {
				action: 'fanfic_load_user_follows',
				offset: offset,
				follow_type: followType,
				nonce: fanficData.nonce
			},
			success: function(response) {
				if (response.success && response.data.html) {
					// APPEND new follows to list (not replace)
					$followsList.append(response.data.html);
					stripDashboardStoryCardDates($followsList);

					// Update offset for next load
					var nextOffset = offset + 20;
					$button.data('offset', nextOffset);

					// Hide button if no more follows
					if (!response.data.has_more) {
						$button.hide();
					}
				} else {
					console.error('Failed to load follows:', response.message);
					showFollowsError(__('Failed to load follows. Please try again.', 'fanfiction-manager'));
				}
			},
			error: function(xhr, status, error) {
				console.error('AJAX error:', error);
				showFollowsError(__('An error occurred while loading follows. Please try again.', 'fanfiction-manager'));
			},
			complete: function() {
				// Hide loading and re-enable button
				$loadingDiv.hide();
				$button.prop('disabled', false);
			}
		});
	});

	function showFollowsError(message) {
		// Create error message div
		var $error = $('<div class="fanfic-error-message">')
			.text(message)
			.css({
				'padding': '8px 12px',
				'margin': '8px 0',
				'background': '#f8d7da',
				'color': '#721c24',
				'border': '1px solid #f5c6cb',
				'border-radius': '4px'
			});

		var $container = $('.fanfic-user-follows');
		$container.append($error);

		// Auto-remove error after 5 seconds
		setTimeout(function() {
			$error.fadeOut(300, function() {
				$(this).remove();
			});
		}, 5000);
	}

	/**
	 * Story view media layout
	 * Portrait covers use image-left + vertical stats.
	 * Square/landscape covers use image-top + horizontal stats.
	 */
	function initializeStoryMediaGridLayout() {
		$('[data-fanfic-story-media-grid]').each(function() {
			var $grid = $(this);
			var $image = $grid.find('.fanfic-story-featured-image img').first();

			function setLayoutFromImage() {
				var imageElement = $image.get(0);
				if (!imageElement) {
					return;
				}

				var naturalWidth = imageElement.naturalWidth || 0;
				var naturalHeight = imageElement.naturalHeight || 0;
				if (!naturalWidth || !naturalHeight) {
					return;
				}

				var ratio = naturalWidth / naturalHeight;
				var isPortrait = ratio < 0.9; // 1:1 and landscape are treated as wide layout.

				$grid.toggleClass('fanfic-story-media-grid--portrait', isPortrait);
				$grid.toggleClass('fanfic-story-media-grid--wide', !isPortrait);
			}

			if (!$image.length) {
				$grid.removeClass('fanfic-story-media-grid--portrait').addClass('fanfic-story-media-grid--wide');
				return;
			}

			if ($image.get(0).complete) {
				setLayoutFromImage();
			} else {
				$image.one('load', setLayoutFromImage);
			}
		});
	}

	/**
	 * Reading progress: a thin line at the top that fills as the reader moves through the chapter text.
	 */
	const ReadingProgress = {
		init: function() {
			const text = document.querySelector('body.fanfic-chapter-view .fanfic-chapter-content');
			if (!text) {
				return;
			}

			const bar = document.createElement('div');
			bar.className = 'fanfic-reading-progress';
			bar.setAttribute('aria-hidden', 'true');
			document.body.append(bar);

			const update = function() {
				const box = text.getBoundingClientRect();
				const distance = box.top + window.scrollY + box.height - window.innerHeight;
				const progress = distance > 0 ? Math.min(1, window.scrollY / distance) : 0;
				bar.style.transform = 'scaleX(' + progress + ')';
			};
			window.addEventListener('scroll', update, { passive: true });
			new ResizeObserver(update).observe(document.body);
		}
	};

	/**
	 * Text size of the chapters, and text width in the reading mode. The browser remembers both.
	 */
	const ReadingText = {
		steps: {
			size: { values: [14, 16, 18, 20, 22, 25, 28], initial: 18, unit: 'px' },
			width: { values: [45, 55, 65, 80, 100], initial: 65, unit: 'ch' }
		},

		init: function() {
			const self = this;

			Object.keys(this.steps).forEach(function(property) {
				const buttons = document.querySelectorAll('[data-fanfic-reading-' + property + ']');
				if (!buttons.length) {
					return;
				}

				buttons.forEach(function(button) {
					button.addEventListener('click', function() {
						self.change(property, Number(button.getAttribute('data-fanfic-reading-' + property)));
					});
				});
				self.updateButtons(property);
			});
		},

		// The page applies the saved value before the text shows, so the style is what counts.
		getIndex: function(property) {
			const step = this.steps[property];
			const current = parseInt(document.documentElement.style.getPropertyValue('--fanfic-reading-' + property), 10);
			const index = step.values.indexOf(current);

			return index === -1 ? step.values.indexOf(step.initial) : index;
		},

		change: function(property, offset) {
			const step = this.steps[property];
			const value = step.values[this.getIndex(property) + offset];
			if (!value) {
				return;
			}

			document.documentElement.style.setProperty('--fanfic-reading-' + property, value + step.unit);
			this.updateButtons(property);

			try {
				window.localStorage.setItem('fanfic_reading_' + property, value);
			} catch (error) {
				// Without localStorage the choice lasts for the current page only.
			}
		},

		updateButtons: function(property) {
			const index = this.getIndex(property);
			const last = this.steps[property].values.length - 1;

			// aria-disabled keeps the keyboard focus on the button at the last step.
			document.querySelectorAll('[data-fanfic-reading-' + property + ']').forEach(function(button) {
				const offset = Number(button.getAttribute('data-fanfic-reading-' + property));
				button.setAttribute('aria-disabled', String(offset < 0 ? index === 0 : index === last));
			});
		}
	};

	/**
	 * Reading mode: shows only the chapter text, in a dialog above the whole page.
	 * It stays on from chapter to chapter of the same story until the reader exits.
	 */
	const ReadingMode = {
		storageKey: 'fanfic_reading_mode_story',

		init: function() {
			const self = this;

			this.dialog = document.querySelector('.fanfic-reading-mode');
			if (!this.dialog) {
				return;
			}
			this.text = document.querySelector('.fanfic-reading-mode-text');
			this.openButton = document.querySelector('[data-fanfic-reading-mode-open]');

			$(this.openButton).on('click', function() {
				self.open();
			});
			$('[data-fanfic-reading-mode-close]').on('click', function() {
				self.close();
			});
			this.dialog.addEventListener('keydown', function(e) {
				if (e.key === 'Escape') {
					// The page has its own Escape handlers. They must not act on what is behind.
					e.preventDefault();
					e.stopPropagation();
					self.close();
				}
			});
			// The browser can also close the dialog, for example with the back button on Android.
			this.dialog.addEventListener('cancel', function(e) {
				e.preventDefault();
				self.close();
			});

			if (this.getStoredStory() === this.dialog.dataset.storyId && !this.dialog.closest('.fanfic-age-gate-is-locked')) {
				this.open();
			}
		},

		getStoredStory: function() {
			try {
				return window.sessionStorage.getItem(this.storageKey);
			} catch (error) {
				return null;
			}
		},

		open: function() {
			this.dialog.querySelector('.fanfic-reading-mode-title').after(this.text);
			this.dialog.showModal();
			this.dialog.scrollTop = 0;
			document.documentElement.classList.add('fanfic-reading-mode-open');

			try {
				window.sessionStorage.setItem(this.storageKey, this.dialog.dataset.storyId);
			} catch (error) {
				// Without sessionStorage the mode works for the current chapter only.
			}
		},

		close: function() {
			const blocks = Array.from(this.text.children);
			const barBottom = this.dialog.querySelector('.fanfic-reading-mode-bar').getBoundingClientRect().bottom;
			const current = blocks.find(function(block) {
				return block.getBoundingClientRect().bottom > barBottom;
			}) || blocks[blocks.length - 1];

			this.dialog.close();
			this.dialog.before(this.text);
			document.documentElement.classList.remove('fanfic-reading-mode-open');
			this.openButton.focus({ preventScroll: true });

			// Keep the reader's place in the text.
			if (blocks.indexOf(current) > 0) {
				current.scrollIntoView();
			}

			try {
				window.sessionStorage.removeItem(this.storageKey);
			} catch (error) {
				// Nothing was stored.
			}
		}
	};

	/**
	 * Featured stories of the home page: arrows and dots. Swiping is plain scrolling.
	 */
	function initializeCarousels() {
		document.querySelectorAll('[data-fanfic-carousel]').forEach(function(carousel) {
			const track = carousel.querySelector('[data-fanfic-carousel-track]');
			const controls = carousel.querySelector('[data-fanfic-carousel-controls]');
			if (!controls) {
				return;
			}

			const slides = Array.from(track.children);
			const dots = Array.from(controls.querySelectorAll('.fanfic-home-dots > *'));
			const getCurrent = function() {
				const distances = slides.map(function(slide) {
					return Math.abs(slide.getBoundingClientRect().left - track.getBoundingClientRect().left);
				});
				return distances.indexOf(Math.min.apply(null, distances));
			};
			const update = function() {
				const current = getCurrent();
				dots.forEach(function(dot, index) {
					dot.classList.toggle('is-current', index === current);
				});
				// The links of the slides out of view are not reachable with the keyboard.
				slides.forEach(function(slide, index) {
					slide.inert = index !== current;
				});
			};

			controls.addEventListener('click', function(event) {
				const button = event.target.closest('[data-fanfic-carousel-step]');
				if (!button) {
					return;
				}
				const next = slides[(getCurrent() + Number(button.dataset.fanficCarouselStep) + slides.length) % slides.length];
				track.scrollTo({
					left: track.scrollLeft + next.getBoundingClientRect().left - track.getBoundingClientRect().left,
					behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'
				});
			});
			track.addEventListener('scroll', function() {
				window.requestAnimationFrame(update);
			}, { passive: true });

			controls.hidden = false;
			update();
		});
	}

	$(document).ready(function() {
		initializeStoryMediaGridLayout();
		initializeCarousels();
		AgeConfirmationGate.init();
		ReadingProgress.init();
		ReadingText.init();
		ReadingMode.init();
	});

	// Author's Notes toggle
	$(document).on('change', '.fanfic-author-notes-toggle', function() {
		var $options = $(this).closest('.fanfic-author-notes-field').find('.fanfic-author-notes-options');
		if ($(this).is(':checked')) {
			$options.show();
		} else {
			$options.hide();
		}
	});

})(jQuery);
