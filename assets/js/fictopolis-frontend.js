/**
 * Fictopolis - Frontend JavaScript
 *
 * Handles dashboard forms, modals, validation, and user interactions.
 *
 * @package Fictopolis
 * @since 1.0.0
 */

(function($) {
	'use strict';

	const { __, _n, sprintf } = wp.i18n;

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
			$('.fictop-modal:visible').each(function() {
				const $modal = $(this);
				if ($modal.is('[data-static-modal="true"]')) {
					return;
				}

				closedAny = true;
				$modal.fadeOut(200);
			});

			if (closedAny) {
				setTimeout(function() {
					if ($('.fictop-modal:visible').length === 0) {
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
	 * Question before something important, in place of the confirm() of the browser.
	 *
	 * A form asks one with data-fictop-confirm (the text) and data-fictop-confirm-label (the button).
	 */
	const Confirm = {
		/**
		 * @param {Object}   options
		 * @param {string}   options.title        Question. The text stands alone without it.
		 * @param {string}   options.text         What happens.
		 * @param {string}   options.confirmLabel Button that goes ahead.
		 * @param {boolean}  options.isDanger     Whether something is deleted or blocked.
		 * @param {Function} options.onConfirm    Runs when the person goes ahead.
		 */
		open: function(options) {
			$('.fictop-confirm').remove();

			const $dialog = $('<dialog>', { class: 'fictop-confirm', 'aria-labelledby': 'fictop-confirm-title' });
			const $cancel = $('<button>', { type: 'button', class: 'fictop-button secondary', text: __('Cancel', 'fictopolis') });
			const $confirm = $('<button>', {
				type: 'button',
				class: 'fictop-button' + (options.isDanger ? ' danger' : ''),
				text: options.confirmLabel
			});

			if (options.title) {
				$dialog.append($('<h2>', { id: 'fictop-confirm-title', text: options.title }));
				$dialog.append($('<p>', { text: options.text }));
			} else {
				$dialog.append($('<p>', { id: 'fictop-confirm-title', text: options.text }));
			}
			$dialog.append($('<div>', { class: 'fictop-confirm-actions' }).append($cancel, $confirm));

			const dialog = $dialog.appendTo(document.body)[0];
			$cancel.on('click', function() {
				dialog.close();
			});
			$confirm.on('click', function() {
				dialog.close();
				options.onConfirm();
			});
			// A click outside the box is on the dialog itself.
			$dialog.on('click', function(e) {
				const box = dialog.getBoundingClientRect();
				if (e.target === dialog && (e.clientX < box.left || e.clientX > box.right || e.clientY < box.top || e.clientY > box.bottom)) {
					dialog.close();
				}
			});
			$dialog.on('close', function() {
				$dialog.remove();
			});
			// Enter must not delete anything by accident.
			$cancel.attr('autofocus', 'autofocus');
			dialog.showModal();
		}
	};

	window.FictopConfirm = Confirm;

	// Before the other handlers, so that nothing is sent until the person goes ahead.
	document.addEventListener('submit', function(e) {
		const form = e.target;
		const text = form.dataset.fictopConfirm;
		if (!text) {
			return;
		}
		if (form.dataset.fictopConfirmed) {
			delete form.dataset.fictopConfirmed;
			return;
		}

		const submitter = e.submitter;
		e.preventDefault();
		e.stopImmediatePropagation();
		Confirm.open({
			text: text,
			confirmLabel: form.dataset.fictopConfirmLabel,
			isDanger: true,
			onConfirm: function() {
				form.dataset.fictopConfirmed = '1';
				form.requestSubmit(submitter);
			}
		});
	}, true);

	/**
	 * Story Delete Action Handler
	 * Shared by the story edit form and the frontend admin bar.
	 */
	const StoryDeleteAction = {
		getDeleteButtonLabel: function() {
			return __('Delete', 'fictopolis');
		},

		getDeletingLabel: function() {
			return __('Deleting...', 'fictopolis');
		},

		getErrorMessage: function() {
			return __('An error occurred while deleting the story.', 'fictopolis');
		},

		reportError: function(message) {
			Messages.show('error', message);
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
			formData.append('action', 'fictop_story_delete');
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

			var storyTitle = String(options.storyTitle || '').trim();
			var title = __('Delete Story', 'fictopolis');

			Confirm.open({
				title: title + (storyTitle ? ': ' + storyTitle : ''),
				text: __('Are you sure you want to delete this story? This will permanently delete the story, all chapters, and all comments.', 'fictopolis'),
				confirmLabel: this.getDeleteButtonLabel(),
				isDanger: true,
				onConfirm: function() {
					StoryDeleteAction.perform(options);
				}
			});

			return false;
		}
	};

	window.FictopStoryDelete = StoryDeleteAction;

	/**
	 * Chapter Delete Action Handler
	 * Shared by chapter edit forms and moderation controls.
	 */
	const ChapterDeleteAction = {
		getDeleteButtonLabel: function() {
			return __('Delete', 'fictopolis');
		},

		getDeletingLabel: function() {
			return __('Deleting...', 'fictopolis');
		},

		reportError: function(message) {
			Messages.show('error', message);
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
			formData.append('action', 'fictop_delete_chapter');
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
						Messages.queue(
							'warning',
							__('Chapter deleted. Your story has been hidden because it no longer has any visible chapters, prologues, or epilogues.', 'fictopolis')
						);
					} else {
						Messages.queue(
							'success',
							__('Chapter deleted successfully.', 'fictopolis')
						);
					}

					window.location.href = storyEditUrl || window.location.href;
					return;
				}

				StoryDeleteAction.setButtonState(buttonElement, false, ChapterDeleteAction.getDeleteButtonLabel());
				ChapterDeleteAction.reportError(
					(data && data.data && data.data.message) ? data.data.message : __('An error occurred while deleting the chapter.', 'fictopolis')
				);
			})
			.catch(function(error) {
				StoryDeleteAction.setButtonState(buttonElement, false, ChapterDeleteAction.getDeleteButtonLabel());
				ChapterDeleteAction.reportError(
					__('An error occurred while deleting the chapter.', 'fictopolis')
				);
				if (window.console && console.error) {
					console.error('Error deleting chapter:', error);
				}
			});

			return false;
		},

		openConfirm: function(options) {
			options = options || {};

			var chapterId = parseInt(options.chapterId || '0', 10) || 0;
			var storyEditUrl = String(options.storyEditUrl || options.redirectUrl || '').trim();
			var ajaxUrl = String(options.ajaxUrl || (window.ajaxurl || '')).trim();
			var nonce = String(options.nonce || '').trim();
			var chapterTitle = String(options.chapterTitle || '').trim();
			var title = __('Delete Chapter', 'fictopolis');
			var warning = __('Are you sure you want to delete this chapter? This will permanently delete the chapter.', 'fictopolis');

			if (!chapterId) {
				return false;
			}

			function openModalWithWarning(extraWarning) {
				Confirm.open({
					title: title + (chapterTitle ? ': ' + chapterTitle : ''),
					text: extraWarning || warning,
					confirmLabel: ChapterDeleteAction.getDeleteButtonLabel(),
					isDanger: true,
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
			checkFormData.append('action', 'fictop_check_last_chapter');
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
					modalWarning += ' ' + (__('If this is the last visible chapter, prologue, or epilogue, deleting it will hide your story from readers.', 'fictopolis'));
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

	window.FictopChapterDelete = ChapterDeleteAction;

	$(document).on('click', '.fictop-story-delete-trigger', function(e) {
		e.preventDefault();
		if (!window.FictopStoryDelete) {
			return;
		}

		window.FictopStoryDelete.openConfirm({
			trigger: this,
			buttonElement: this,
			storyId: this.getAttribute('data-story-id'),
			storyTitle: this.getAttribute('data-story-title'),
			nonce: this.getAttribute('data-story-delete-nonce'),
			redirectUrl: this.getAttribute('data-story-redirect-url'),
			ajaxUrl: this.getAttribute('data-story-ajax-url')
		});
	});

	$(document).on('click', '.fictop-chapter-delete-trigger', function(e) {
		e.preventDefault();
		if (!window.FictopChapterDelete) {
			return;
		}

		window.FictopChapterDelete.openConfirm({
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
	 * Answers to what the person did. They all show in the same place, at the top of the window,
	 * in the element that Fictop_Flash_Messages prints. A good one goes away by itself, and an
	 * error or a warning stays until the person closes it.
	 */
	const Messages = {
		pendingKey: 'fictop_pending_message',

		/**
		 * Show a message in place of the previous one
		 * @param {string} type - 'success', 'error', 'warning' or 'info'
		 * @param {string} text - The message, without HTML
		 */
		show: function(type, text) {
			const container = document.getElementById('fictop-messages');
			if (!container || !text) {
				return;
			}

			const $message = $('<div>', {
				class: 'fictop-message fictop-message-' + type,
				role: type === 'error' ? 'alert' : 'status'
			});
			$message.append(
				$('<div>', { class: 'fictop-message-content' }).append($('<p>').text(text)),
				$('<button>', {
					class: 'fictop-message-close',
					'aria-label': __('Dismiss message', 'fictopolis'),
					type: 'button'
				}).html('&times;')
			);
			$(container).empty().append($message);
			this.closeLater($message);
		},

		/**
		 * Keep a message for the next page
		 */
		queue: function(type, text) {
			try {
				window.sessionStorage.setItem(this.pendingKey, JSON.stringify({ type: type, text: text }));
			} catch (storageError) {
				// Storage is blocked, so the next page says nothing.
			}
		},

		closeLater: function($message) {
			if ($message.is('.fictop-message-error, .fictop-message-warning')) {
				return;
			}
			const time = Math.max(5000, $message.text().length * 70);
			setTimeout(function() {
				$message.remove();
			}, time);
		},

		init: function() {
			const self = this;
			$('#fictop-messages .fictop-message').each(function() {
				self.closeLater($(this));
			});

			try {
				const pending = JSON.parse(window.sessionStorage.getItem(this.pendingKey));
				window.sessionStorage.removeItem(this.pendingKey);
				if (pending) {
					this.show(pending.type, pending.text);
				}
			} catch (storageError) {
				// Storage is blocked, so there is no message to show.
			}
		}
	};

	$(document).on('click', '.fictop-message-close', function() {
		$(this).closest('.fictop-message').remove();
	});

	window.FictopMessages = Messages;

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
				const $counter = $('<div class="fictop-char-counter"><small><span class="current">0</span> / ' + maxLength + ' ' + __('characters', 'fictopolis') + '</small></div>');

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
	 * Modal Close Handlers
	 */
	const ModalClose = {
		ensureCloseButtons: function() {
			$('.fictop-modal').each(function() {
				const $modal = $(this);
				const $content = $modal.find('.fictop-modal-content').first();
				if (!$content.length || $content.children('.fictop-modal-close').length) {
					return;
				}

				const allowStaticClose = $modal.is('[data-static-modal="true"]');
				const $close = $('<button type="button" class="fictop-modal-close">&times;</button>').attr('aria-label', __('Close modal', 'fictopolis'));
				if (allowStaticClose) {
					$close.attr('data-allow-static-close', 'true');
				}
				$content.prepend($close);
			});
		},

		init: function() {
			this.ensureCloseButtons();

			// Close button
			$(document).on('click', '.fictop-modal .fictop-modal-close, .fictop-modal .cancel-delete', function() {
				const $modal = $(this).closest('.fictop-modal');
				if ($modal.is('[data-static-modal="true"]') && !$(this).is('[data-allow-static-close="true"]')) {
					return;
				}

				Modal.close($modal.attr('id'));
			});

			// Overlay click
			$(document).on('click', '.fictop-modal-overlay', function() {
				const $modal = $(this).closest('.fictop-modal');
				if ($modal.is('[data-static-modal="true"]')) {
					return;
				}

				Modal.close($modal.attr('id'));
			});
			}
	};

	/**
	 * Warning-based age confirmation gate.
	 */
	const AgeConfirmationGate = {
		init: function() {
			const self = this;

			$('[data-fictop-age-gate]').each(function() {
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

			$(document).on('click', '[data-fictop-age-confirm="yes"]', function() {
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
			$gate.addClass('fictop-age-gate-is-locked').attr('aria-hidden', 'true');
		},

		unlock: function($gate) {
			$gate.removeClass('fictop-age-gate-is-locked').removeAttr('aria-hidden');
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
	 * Theme breadcrumb cleanup for plugin pages.
	 * Hides theme breadcrumbs to avoid duplicate trails and collapses
	 * empty header wrappers left behind after hiding those breadcrumbs.
	 */
	const ThemeBreadcrumbCleanup = {
		isPluginPage: function() {
			return $('body').is('.fictop-page, .fictop-story-view, .fictop-chapter-view') || $('nav.fictop-breadcrumb').length > 0;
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

			if ($el.is('[data-fictop-hidden-theme-breadcrumb="1"]')) {
				return false;
			}

			if ($el.hasClass('fictop-breadcrumb') || $el.find('.fictop-breadcrumb').length) {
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

				if (node.classList.contains('fictop-breadcrumb') || node.closest('.fictop-breadcrumb')) {
					return;
				}

				node.setAttribute('data-fictop-hidden-theme-breadcrumb', '1');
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

				el.setAttribute('data-fictop-collapsed-empty-header', '1');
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
		ThemeBreadcrumbCleanup.init();
		Messages.init();
		CharCounter.init();
		ModalClose.init();
		ModalClose.ensureCloseButtons();
	});

	/**
	 * Comment Edit/Delete Handler
	 */
	const CommentHandler = {
		/**
		 * Initialize comment handlers
		 */
		init: function() {
			if (typeof fictopComments === 'undefined') {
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
			$(document).on('click', '.fictop-comment-edit-button', function(e) {
				e.preventDefault();
				const commentId = $(this).data('comment-id');
				CommentHandler.showEditForm(commentId);
			});
		},

		/**
		 * Bind delete button clicks
		 */
		bindDeleteButtons: function() {
			$(document).on('click', '.fictop-comment-delete-button', function(e) {
				e.preventDefault();
				const commentId = $(this).data('comment-id');
				Confirm.open({
					text: fictopComments.confirmDelete,
					confirmLabel: __('Delete', 'fictopolis'),
					isDanger: true,
					onConfirm: function() {
						CommentHandler.deleteComment(commentId);
					}
				});
			});
		},

		/**
		 * Show inline edit form for a comment
		 */
		showEditForm: function(commentId) {
			const $comment = $('#div-comment-' + commentId);
			const $content = $comment.find('.fictop-comment-content');
			const currentText = String($content.find('.fictop-comment-actions').attr('data-comment-text') || '');

			// Create edit form
			const editForm = `
				<div class="fictop-comment-edit-form">
					<label for="edit-comment-${commentId}">${fictopComments.editLabel}</label>
					<textarea id="edit-comment-${commentId}" class="fictop-edit-textarea"></textarea>
					<div class="fictop-edit-buttons">
						<button class="fictop-save-button" data-comment-id="${commentId}">${fictopComments.saveLabel}</button>
						<button class="fictop-cancel-button">${fictopComments.cancelLabel}</button>
					</div>
				</div>
			`;

			// Hide original content and show edit form
			$content.hide();
			$content.after(editForm);
			$('#edit-comment-' + commentId).val(currentText);

			// Hide edit/delete buttons while editing
			$comment.find('.fictop-comment-actions').hide();

			// Bind save and cancel
			$comment.find('.fictop-save-button').on('click', function() {
				const newContent = $('#edit-comment-' + commentId).val();
				CommentHandler.saveComment(commentId, newContent);
			});

			$comment.find('.fictop-cancel-button').on('click', function() {
				CommentHandler.cancelEdit(commentId);
			});
		},

		/**
		 * Cancel editing and restore original view
		 */
		cancelEdit: function(commentId) {
			const $comment = $('#div-comment-' + commentId);
			$comment.find('.fictop-comment-edit-form').remove();
			$comment.find('.fictop-comment-content').show();
			$comment.find('.fictop-comment-actions').show();
		},

		/**
		 * Save edited comment via AJAX
		 */
		saveComment: function(commentId, newContent) {
			if (!newContent || newContent.trim() === '') {
				Messages.show('error', __('Comment cannot be empty.', 'fictopolis'));
				return;
			}

			const $comment = $('#div-comment-' + commentId);
			const $saveBtn = $comment.find('.fictop-save-button');

			// Disable button and show loading
			$saveBtn.prop('disabled', true).text(__('Saving...', 'fictopolis'));

			$.ajax({
				url: fictopComments.ajaxurl,
				type: 'POST',
				data: {
					action: 'fictop_edit_comment',
					comment_id: commentId,
					content: newContent,
					nonce: fictopComments.nonce
				},
				success: function(response) {
					if (response.success) {
						// Update comment content
						const $content = $comment.find('.fictop-comment-content');
						const $actions = $content.find('.fictop-comment-actions').detach().attr('data-comment-text', newContent);
						$content.empty().append($('<p>').text(newContent), $actions);

						// Add edited indicator if not already present
						if ($comment.find('.fictop-comment-edited').length === 0) {
							$comment.find('.fictop-comment-metadata').append(
								$('<span class="fictop-comment-edited">').text(__('(edited)', 'fictopolis'))
							);
						}

						// Remove edit form and restore view
						CommentHandler.cancelEdit(commentId);

						// Show success message
						Messages.show('success', response.data.message);
					} else {
						Messages.show('error', response.data.message);
						$saveBtn.prop('disabled', false).text(fictopComments.saveLabel);
					}
				},
				error: function() {
					Messages.show('error', __('An error occurred. Please try again.', 'fictopolis'));
					$saveBtn.prop('disabled', false).text(fictopComments.saveLabel);
				}
			});
		},

		/**
		 * Delete comment via AJAX
		 */
		deleteComment: function(commentId) {
			const $comment = $('#comment-' + commentId);

			$.ajax({
				url: fictopComments.ajaxurl,
				type: 'POST',
				data: {
					action: 'fictop_delete_comment',
					comment_id: commentId,
					nonce: fictopComments.nonce
				},
				success: function(response) {
					if (response.success) {
						// Fade out and remove comment
						$comment.fadeOut(300, function() {
							$(this).remove();
						});

						// Show success message
						Messages.show('success', response.data.message);
					} else {
						Messages.show('error', response.data.message);
					}
				},
				error: function() {
					Messages.show('error', __('An error occurred. Please try again.', 'fictopolis'));
				}
			});
		},

		/**
		 * Initialize grace period countdown timers
		 */
		initGracePeriodTimers: function() {
			const $timers = $('.fictop-comment-timer');
			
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
								__('(%d min left)', 'fictopolis'),
								remaining
							));
						} else {
							// Grace period expired - hide edit/delete buttons
							$timer.closest('.fictop-comment-actions').fadeOut(300, function() {
								$(this).remove();
							});
						}
					}
				});
			}, 60000); // Update every 60 seconds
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
				if (e.altKey || e.ctrlKey || e.metaKey || e.shiftKey || $('.fictop-modal:visible, .glightbox-open').length) {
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
						KeyboardNavigation.announceNavigation(__('Navigating to previous chapter', 'fictopolis'));
						window.location.href = $prevButton.attr('href');
					}
				}

				// Right arrow: Next chapter
				if (e.keyCode === 39 || e.key === 'ArrowRight') {
					const $nextButton = $('.chapter-nav-next').first();
					if ($nextButton.length > 0 && $nextButton.attr('href')) {
						e.preventDefault();
						KeyboardNavigation.announceNavigation(__('Navigating to next chapter', 'fictopolis'));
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
					// The lightbox closes itself: hiding it here would leave it half open.
					const $visibleModals = $('[role="dialog"]').not('[data-static-modal="true"], .glightbox-container').filter(function() {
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
					const $openDropdowns = $('[class*="fictop"][aria-expanded="true"]');
					if ($openDropdowns.length > 0) {
						e.preventDefault();
						$openDropdowns.each(function() {
							$(this).attr('aria-expanded', 'false');
							$(this).trigger('click'); // Trigger close behavior
						});

						// Close notification dropdown specifically
						$('.fictop-notification-dropdown').removeClass('show');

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
			// Override jQuery AJAX complete to handle focus
			$(document).ajaxComplete(function(event, xhr, settings) {
				// Find containers that were aria-busy
				const $busyContainers = $('[aria-busy="true"]');
				$busyContainers.attr('aria-busy', 'false');
			});
		},

		/**
		 * ARIA State Management
		 * Update aria attributes with user interactions
		 */
		initAriaStateManagement: function() {
			// Set aria-busy on forms during submission
			$(document).on('submit', 'form', function() {
				const $form = $(this);
				$form.attr('aria-busy', 'true');
				const $submitBtn = $form.find('button[type="submit"]');
				$submitBtn.attr('aria-busy', 'true');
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
			let $liveRegion = $('#fictop-aria-live-' + priority);

			// Create live region if it doesn't exist
			if ($liveRegion.length === 0) {
				$liveRegion = $('<div>')
					.attr('id', 'fictop-aria-live-' + priority)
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
			const modalTitle = $modal.find('h2, h3, .fictop-modal-title').first().text();
			if (modalTitle) {
				KeyboardNavigation.announceContent(sprintf(
					/* translators: %s: dialog title */
					__('Dialog opened: %s', 'fictopolis'),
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
			KeyboardNavigation.announceContent(__('Dialog closed', 'fictopolis'));
		}
	};

	/**
	 * Additional Document Ready for new handlers
	 */
	$(document).ready(function() {
		// Initialize comment handler
		CommentHandler.init();

		// Initialize keyboard navigation
		KeyboardNavigation.init();
	});

	// The editor of the forms uses the font of the page.
	if (typeof tinymce !== 'undefined') {
		tinymce.on('AddEditor', function(e) {
			e.editor.on('init', applyEditorFonts);
		});
		$(window).on('load', applyEditorFonts);
	}

	function applyEditorFonts() {
		const iframes = document.querySelectorAll('.mce-edit-area iframe');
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

	// The recent activity list reuses these classes, so stay inside the list that comes from the database.
	const notificationsScope = '.fictop-notifications-container[data-total]';

	/**
	 * Initialize notification handlers
	 */
	function initNotifications() {
		const notificationsContainer = $(notificationsScope);

		if (!notificationsContainer.length) {
			return; // Not on dashboard page
		}

		// Handle dismiss (×) button clicks
		$(document).on('click', notificationsScope + ' .fictop-notification-dismiss', handleDismissNotification);

		// Handle "Show more" button
		$(document).on('click', notificationsScope + ' .fictop-notification-show-more', handleShowMoreNotifications);

		// Handle "Clear all" button
		$(document).on('click', notificationsScope + ' .fictop-notification-clear-all', handleClearAllNotifications);
	}

	/**
	 * Handle notification dismiss (× button) — deletes from DB
	 */
	function handleDismissNotification(e) {
		e.preventDefault();

		const button = $(this);
		const notificationItem = button.closest('.fictop-notification-item');
		const notificationId = button.data('notification-id');

		button.prop('disabled', true);
		notificationItem.addClass('dismissing');

		$.ajax({
			url: fictopAjax.ajaxUrl,
			type: 'POST',
			data: {
				action: 'fictop_delete_notification',
				notification_id: notificationId,
				nonce: fictopAjax.nonce
			},
			success: function(response) {
				if (response.success) {
					setTimeout(function() {
						notificationItem.remove();

						updateNotificationBadge(response.data.data.unread_count);

						// Update container total count
						const container = $(notificationsScope);
						const currentTotal = parseInt(container.data('total'), 10) || 0;
						if (currentTotal > 0) {
							container.data('total', currentTotal - 1);
						}

						// The next batch starts one notification earlier now
						const showMore = container.find('.fictop-notification-show-more');
						showMore.data('offset', Math.max(0, (parseInt(showMore.data('offset'), 10) || 0) - 1));

						if ($(notificationsScope + ' .fictop-notifications-list').children().length === 0) {
							showEmptyNotifications();
						}
					}, 300);
				} else {
					notificationItem.removeClass('dismissing');
					button.prop('disabled', false);
					showNotificationError(
						(response.data && response.data.message) ? response.data.message : __('Failed to dismiss notification', 'fictopolis')
					);
				}
			},
			error: function() {
				notificationItem.removeClass('dismissing');
				button.prop('disabled', false);
				showNotificationError(__('Network error. Please try again.', 'fictopolis'));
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
			url: fictopAjax.ajaxUrl,
			type: 'POST',
			data: {
				action: 'fictop_get_notifications',
				offset: offset,
				nonce: fictopAjax.nonce
			},
			success: function(response) {
				hideNotificationsLoading();

				if (response.success) {
					appendNotifications(response.data.data.notifications);

					updateNotificationBadge(response.data.data.unread_count);

					if (response.data.data.has_more) {
						button.data('offset', response.data.data.next_offset);
						button.prop('disabled', false);
					} else {
						button.remove();
					}
				} else {
					button.prop('disabled', false);
					showNotificationError(__('Failed to load notifications.', 'fictopolis'));
				}
			},
			error: function() {
				hideNotificationsLoading();
				button.prop('disabled', false);
				showNotificationError(__('Network error. Please try again.', 'fictopolis'));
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
			url: fictopAjax.ajaxUrl,
			type: 'POST',
			data: {
				action: 'fictop_clear_all_notifications',
				nonce: fictopAjax.nonce
			},
			success: function(response) {
				if (response.success) {
					// Remove all items that are not co-author invites
					$(notificationsScope + ' .fictop-notification-item').not('.fictop-notification-coauthor_invite, .fictop-notification-series_invite').addClass('dismissing');
					setTimeout(function() {
						$(notificationsScope + ' .fictop-notification-item').not('.fictop-notification-coauthor_invite, .fictop-notification-series_invite').remove();

						updateNotificationBadge(response.data.data.unread_count);

						// Hide "show more" if no more exist
						$(notificationsScope).data('total', response.data.data.total_count);
						$(notificationsScope + ' .fictop-notification-show-more').remove();

						if ($(notificationsScope + ' .fictop-notifications-list').children().length === 0) {
							showEmptyNotifications();
						}

						button.prop('disabled', false);
					}, 300);
				} else {
					button.prop('disabled', false);
					showNotificationError(__('Failed to clear notifications.', 'fictopolis'));
				}
			},
			error: function() {
				button.prop('disabled', false);
				showNotificationError(__('Network error. Please try again.', 'fictopolis'));
			}
		});
	}

	/**
	 * Append notifications to the existing list (used by "Show more")
	 */
	function appendNotifications(notifications) {
		if (!notifications.length) return;

		const notificationsList = $(notificationsScope + ' .fictop-notifications-list');
		let html = '';
		notifications.forEach(function(notification) {
			html += buildNotificationHtml(notification);
		});
		notificationsList.append(html);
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
			<div class="fictop-notification-item fictop-notification-${notification.type}" data-notification-id="${notification.id}">
				<div class="fictop-notification-icon" aria-hidden="true">
					${iconHtml}
				</div>
				<div class="fictop-notification-content">
					<p class="fictop-notification-message">${messageHtml}</p>
					<time class="fictop-notification-timestamp" datetime="${notification.created_at}">
						${notification.relative_time}
					</time>
				</div>
				<div class="fictop-notification-actions">
					<button type="button"
						class="fictop-notification-dismiss"
						data-notification-id="${notification.id}"
						aria-label="${escapeHtml(__('Dismiss notification', 'fictopolis'))}"
						title="${escapeHtml(__('Dismiss', 'fictopolis'))}">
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
		const tab = $('[data-fictop-tab="notifications"]');

		if (count > 0) {
			if (badge.length) {
				badge.text(count);
			} else {
				// Create badge if it doesn't exist
				tab.append(`<span class="fictop-badge fictop-badge--count" data-badge-type="count" data-badge-scope="notifications" aria-label="${escapeHtml(sprintf(
					/* translators: %d: number of notifications */
					_n('%d unread notification', '%d unread notifications', count, 'fictopolis'),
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
		$(notificationsScope + ' .fictop-notifications-loading').show();
	}

	/**
	 * Hide loading state
	 */
	function hideNotificationsLoading() {
		$(notificationsScope + ' .fictop-notifications-loading').hide();
	}

	/**
	 * Show empty notifications state
	 */
	function showEmptyNotifications() {
		$(notificationsScope + ' .fictop-notifications-list').empty();
		$(notificationsScope + ' .fictop-notifications-footer').hide();

		const emptyHtml = '<div class="fictop-notifications-empty"><p>' + escapeHtml(__('No notifications', 'fictopolis')) + '</p></div>';

		if ($(notificationsScope + ' .fictop-notifications-empty').length === 0) {
			$(notificationsScope).prepend(emptyHtml);
		} else {
			$(notificationsScope + ' .fictop-notifications-empty').show();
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
		const errorHtml = `<div class="fictop-notification-error" style="padding: 10px; background: #f8d7da; color: #721c24; border-radius: 4px; margin-bottom: 10px;">${escapeHtml(message)}</div>`;
		$(notificationsScope).prepend(errorHtml);

		// Auto-remove error after 5 seconds
		setTimeout(function() {
			$(notificationsScope + ' .fictop-notification-error').fadeOut(function() {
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

	function initializeFollowsPagination() {
		// Find follows container
		var $followsContainer = $('.fictop-user-follows');
		if (!$followsContainer.length) {
			return;
		}

		// Show "Show More" button only if there are follows
		if ($('.fictop-follow-item, .fictop-follow-story-card', $followsContainer).length > 0) {
			var $loadMoreBtn = $('.fictop-load-more-follows', $followsContainer);
			$loadMoreBtn.show();
		}
	}

	// Handle "Show More" button click
	$(document).on('click', '.fictop-load-more-follows', function(e) {
		e.preventDefault();

		var $button = $(this);
		var $container = $button.closest('.fictop-user-follows');
		var $loadingDiv = $('.fictop-follows-loading', $container);
		var $followsList = $('.fictop-follows-list', $container);

		// Get current offset from button
		var offset = parseInt($button.data('offset'), 10) || 0;
		var followType = $container.data('follow-type') || 'all';

		// Disable button and show loading
		$button.prop('disabled', true);
		$loadingDiv.show();

		// AJAX request to load more follows
		$.ajax({
			url: fictopAjax.ajaxUrl,
			type: 'POST',
			dataType: 'json',
			data: {
				action: 'fictop_load_user_follows',
				offset: offset,
				follow_type: followType,
				nonce: fictopAjax.nonce
			},
			success: function(response) {
				if (response.success && response.data.data.html) {
					// APPEND new follows to list (not replace)
					$followsList.append(response.data.data.html);

					// Update offset for next load
					var nextOffset = offset + 20;
					$button.data('offset', nextOffset);

					// Hide button if no more follows
					if (!response.data.data.has_more) {
						$button.hide();
					}
				} else {
					console.error('Failed to load follows:', response.message);
					Messages.show('error', __('Failed to load follows. Please try again.', 'fictopolis'));
				}
			},
			error: function(xhr, status, error) {
				console.error('AJAX error:', error);
				Messages.show('error', __('An error occurred while loading follows. Please try again.', 'fictopolis'));
			},
			complete: function() {
				// Hide loading and re-enable button
				$loadingDiv.hide();
				$button.prop('disabled', false);
			}
		});
	});

	/**
	 * Story view media layout
	 * Portrait covers use image-left + vertical stats.
	 * Square/landscape covers use image-top + horizontal stats.
	 */
	function initializeStoryMediaGridLayout() {
		$('[data-fictop-story-media-grid]').each(function() {
			var $grid = $(this);
			var $image = $grid.find('.fictop-story-featured-image img').first();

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

				$grid.toggleClass('fictop-story-media-grid--portrait', isPortrait);
				$grid.toggleClass('fictop-story-media-grid--wide', !isPortrait);
			}

			if (!$image.length) {
				$grid.removeClass('fictop-story-media-grid--portrait').addClass('fictop-story-media-grid--wide');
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
			const text = document.querySelector('body.fictop-chapter-view .fictop-chapter-content');
			if (!text) {
				return;
			}

			const bar = document.createElement('div');
			bar.className = 'fictop-reading-progress';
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
				const buttons = document.querySelectorAll('[data-fictop-reading-' + property + ']');
				if (!buttons.length) {
					return;
				}

				buttons.forEach(function(button) {
					button.addEventListener('click', function() {
						self.change(property, Number(button.getAttribute('data-fictop-reading-' + property)));
					});
				});
				self.updateButtons(property);
			});
		},

		// The page applies the saved value before the text shows, so the style is what counts.
		getIndex: function(property) {
			const step = this.steps[property];
			const current = parseInt(document.documentElement.style.getPropertyValue('--fictop-reading-' + property), 10);
			const index = step.values.indexOf(current);

			return index === -1 ? step.values.indexOf(step.initial) : index;
		},

		change: function(property, offset) {
			const step = this.steps[property];
			const value = step.values[this.getIndex(property) + offset];
			if (!value) {
				return;
			}

			document.documentElement.style.setProperty('--fictop-reading-' + property, value + step.unit);
			this.updateButtons(property);

			try {
				window.localStorage.setItem('fictop_reading_' + property, value);
			} catch (error) {
				// Without localStorage the choice lasts for the current page only.
			}
		},

		updateButtons: function(property) {
			const index = this.getIndex(property);
			const last = this.steps[property].values.length - 1;

			// aria-disabled keeps the keyboard focus on the button at the last step.
			document.querySelectorAll('[data-fictop-reading-' + property + ']').forEach(function(button) {
				const offset = Number(button.getAttribute('data-fictop-reading-' + property));
				button.setAttribute('aria-disabled', String(offset < 0 ? index === 0 : index === last));
			});
		}
	};

	/**
	 * Reading mode: shows only the chapter text, in a dialog above the whole page.
	 * It stays on from chapter to chapter of the same story until the reader exits.
	 */
	const ReadingMode = {
		storageKey: 'fictop_reading_mode_story',

		init: function() {
			const self = this;

			this.dialog = document.querySelector('.fictop-reading-mode');
			if (!this.dialog) {
				return;
			}
			this.text = document.querySelector('.fictop-reading-mode-text');
			this.listen = document.querySelector('.fictop-listen');
			this.openButton = document.querySelector('[data-fictop-reading-mode-open]');

			$(this.openButton).on('click', function() {
				self.open();
			});
			$('[data-fictop-reading-mode-close]').on('click', function() {
				self.close();
			});
			this.dialog.addEventListener('keydown', function(e) {
				if (e.key === 'Escape') {
					// The page has its own Escape handlers. They must not act on what is behind.
					e.preventDefault();
					e.stopPropagation();
					if (!ReadingOptions.closePanels()) {
						self.close();
					}
				}
			});
			// The browser can also close the dialog, for example with the back button on Android.
			this.dialog.addEventListener('cancel', function(e) {
				e.preventDefault();
				self.close();
			});

			if (this.getStoredStory() === this.dialog.dataset.storyId && !this.dialog.closest('.fictop-age-gate-is-locked')) {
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
			this.dialog.querySelector('.fictop-reading-mode-title').after(this.text);
			this.dialog.append(this.listen);
			this.dialog.showModal();
			this.dialog.scrollTop = 0;
			document.documentElement.classList.add('fictop-reading-mode-open');

			try {
				window.sessionStorage.setItem(this.storageKey, this.dialog.dataset.storyId);
			} catch (error) {
				// Without sessionStorage the mode works for the current chapter only.
			}
		},

		close: function() {
			const blocks = Array.from(this.text.children);
			const barBottom = this.dialog.querySelector('.fictop-reading-mode-bar').getBoundingClientRect().bottom;
			const current = blocks.find(function(block) {
				return block.getBoundingClientRect().bottom > barBottom;
			}) || blocks[blocks.length - 1];

			this.dialog.close();
			this.dialog.before(this.text, this.listen);
			document.documentElement.classList.remove('fictop-reading-mode-open');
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
	 * The panel with the font, the spacing and the background. The browser remembers the choices.
	 */
	const ReadingOptions = {
		init: function() {
			const self = this;

			document.addEventListener('click', function(e) {
				const toggle = e.target.closest('[data-fictop-reading-panel]');
				if (toggle) {
					const panel = toggle.parentNode.querySelector('.fictop-reading-panel');
					const show = panel.hidden;
					self.closePanels();
					panel.hidden = !show;
					toggle.setAttribute('aria-expanded', String(show));
					return;
				}

				const choice = e.target.closest('[data-fictop-reading-option]');
				if (choice) {
					self.choose(choice.dataset.fictopReadingOption, choice.dataset.value);
				} else if (!e.target.closest('.fictop-reading-panel')) {
					self.closePanels();
				}
			});
			document.addEventListener('keydown', function(e) {
				if (e.key === 'Escape') {
					self.closePanels();
				}
			});
			this.updateButtons();
		},

		// Returns whether there was an open panel.
		closePanels: function() {
			let closed = false;
			document.querySelectorAll('.fictop-reading-panel:not([hidden])').forEach(function(panel) {
				panel.hidden = true;
				panel.parentNode.querySelector('[data-fictop-reading-panel]').setAttribute('aria-expanded', 'false');
				closed = true;
			});
			return closed;
		},

		choose: function(name, value) {
			if (value) {
				document.documentElement.setAttribute('data-fictop-' + name, value);
			} else {
				document.documentElement.removeAttribute('data-fictop-' + name);
			}
			this.updateButtons();

			try {
				window.localStorage.setItem('fictop_reading_' + name, value);
			} catch (error) {
				// Without localStorage the choice lasts for the current page only.
			}
		},

		updateButtons: function() {
			document.querySelectorAll('[data-fictop-reading-option]').forEach(function(button) {
				const current = document.documentElement.getAttribute('data-fictop-' + button.dataset.fictopReadingOption) || '';
				button.setAttribute('aria-pressed', String(button.dataset.value === current));
			});
		}
	};

	// The paragraphs, titles, quotes and lists of the chapter. Author's notes are not part of the story.
	function getChapterBlocks() {
		let holder = document.querySelector('.fictop-reading-mode-text, .fictop-reading-text');
		if (!holder) {
			return [];
		}
		while (holder.children.length === 1 && holder.firstElementChild.tagName === 'DIV') {
			holder = holder.firstElementChild;
		}
		return Array.from(holder.children).filter(function(block) {
			return !block.matches('aside, script, style, .fictop-reading-marker') && block.textContent.trim();
		});
	}

	// The first block that the reader sees, below the bar of the reading mode or of WordPress.
	function getCurrentBlock(blocks) {
		const bar = document.querySelector('.fictop-reading-mode[open] .fictop-reading-mode-bar');
		const top = bar ? bar.getBoundingClientRect().bottom : 40;
		const index = blocks.findIndex(function(block) {
			return block.getBoundingClientRect().bottom > top;
		});
		return index === -1 ? blocks.length - 1 : index;
	}

	/**
	 * Remember the paragraph where the reader stopped, and go back there.
	 *
	 * With an account the place is also saved on the site, for other devices.
	 */
	const ReadingPosition = {
		init: function() {
			const data = document.querySelector('.fictop-reading-data');
			const blocks = getChapterBlocks();
			if (!data || !blocks.length || document.querySelector('.fictop-age-gate-is-locked')) {
				return;
			}
			const self = this;
			this.data = data.dataset;
			this.blocks = blocks;
			this.key = 'fictop_positions_' + this.data.user;
			this.moved = false;

			this.restore();

			let timer = null;
			// The reading mode scrolls inside itself, so listen for every scroll.
			document.addEventListener('scroll', function() {
				self.moved = true;
				window.clearTimeout(timer);
				timer = window.setTimeout(function() {
					self.save();
				}, 1000);
			}, { passive: true, capture: true });

			const leave = function() {
				self.save();
				self.send();
			};
			document.addEventListener('visibilitychange', function() {
				if (document.visibilityState === 'hidden') {
					leave();
				}
			});
			window.addEventListener('pagehide', leave);
		},

		read: function() {
			try {
				return JSON.parse(window.localStorage.getItem(this.key)) || {};
			} catch (error) {
				return {};
			}
		},

		restore: function() {
			let paragraph = Number(this.data.position);
			if (!paragraph && this.data.user === '0') {
				const saved = this.read()[this.data.story];
				paragraph = saved && saved.chapter === this.data.chapter ? saved.paragraph : 0;
			}
			const block = this.blocks[paragraph];
			if (!paragraph || !block || window.location.hash || window.scrollY > 50) {
				return;
			}

			const marker = document.createElement('div');
			marker.className = 'fictop-reading-marker';
			marker.textContent = this.data.marker;
			block.before(marker);
			marker.scrollIntoView();
		},

		// Paragraph 0 means that there is no place to go back to: the chapter is finished.
		save: function() {
			if (!this.moved || !this.blocks[0].getClientRects().length) {
				return;
			}
			const last = this.blocks[this.blocks.length - 1].getBoundingClientRect();
			const paragraph = last.bottom <= window.innerHeight ? 0 : getCurrentBlock(this.blocks);
			const atStart = !paragraph && last.bottom > window.innerHeight;
			// Being at the top of a chapter does not replace a place kept before.
			if (atStart || paragraph === this.paragraph) {
				return;
			}
			this.paragraph = paragraph;
			this.unsent = true;

			const positions = this.read();
			delete positions[this.data.story];
			if (paragraph) {
				positions[this.data.story] = { chapter: this.data.chapter, paragraph: paragraph };
			}
			const stories = Object.keys(positions);
			if (stories.length > 100) {
				delete positions[stories[0]];
			}
			try {
				window.localStorage.setItem(this.key, JSON.stringify(positions));
			} catch (error) {
				// Without localStorage a visitor has no place to go back to.
			}
		},

		send: function() {
			if (!this.unsent || this.data.user === '0' || !window.fictopAjax) {
				return;
			}
			const body = new FormData();
			body.append('action', 'fictop_save_position');
			body.append('nonce', window.fictopAjax.nonce);
			body.append('chapter_id', this.data.chapter);
			body.append('paragraph', this.paragraph);
			this.unsent = !navigator.sendBeacon(window.fictopAjax.ajaxUrl, body);
		}
	};

	/**
	 * Listen to the chapter with the voice of the browser.
	 *
	 * One sentence at a time, because some browsers stop in the middle of long texts.
	 */
	const ReadingListen = {
		init: function() {
			const self = this;
			this.bar = document.querySelector('.fictop-listen');
			const data = document.querySelector('.fictop-reading-data');
			if (!this.bar || !data || !window.speechSynthesis) {
				return;
			}
			this.lang = data.dataset.lang;
			this.token = 0;
			this.rate = 1;
			try {
				this.rate = Number(window.localStorage.getItem('fictop_listen_rate')) || 1;
			} catch (error) {
				// The normal speed.
			}

			document.querySelectorAll('[data-fictop-listen-start]').forEach(function(button) {
				button.hidden = false;
				button.addEventListener('click', function() {
					self.start();
				});
			});
			this.bar.addEventListener('click', function(e) {
				const button = e.target.closest('button');
				if (!button) {
					return;
				}
				if (button.dataset.fictopListenRate) {
					self.setRate(Number(button.dataset.fictopListenRate));
					return;
				}
				const actions = {
					previous: function() { self.go(self.block - 1); },
					next: function() { self.go(self.block + 1); },
					toggle: function() { self.toggle(); },
					stop: function() { self.stop(); }
				};
				actions[button.dataset.fictopListen]();
			});
			window.addEventListener('pagehide', function() {
				window.speechSynthesis.cancel();
			});
			this.setRate(this.rate);
		},

		start: function() {
			this.blocks = getChapterBlocks();
			if (!this.blocks.length) {
				return;
			}
			this.bar.hidden = false;
			this.playing = true;
			this.go(getCurrentBlock(this.blocks));
		},

		go: function(block) {
			if (block >= this.blocks.length) {
				this.stop();
				return;
			}
			this.mark(false);
			this.block = Math.max(0, block);
			this.sentences = this.blocks[this.block].textContent.match(/[^.!?…。！？]+[.!?…。！？»”"')\]]*\s*/g) || [this.blocks[this.block].textContent];
			this.sentence = 0;
			this.mark(true);
			this.blocks[this.block].scrollIntoView({ block: 'nearest' });
			this.speak();
		},

		speak: function() {
			const self = this;
			const token = ++this.token;
			window.speechSynthesis.cancel();
			this.showState();
			if (!this.playing) {
				return;
			}

			const utterance = new SpeechSynthesisUtterance(this.sentences[this.sentence]);
			utterance.lang = this.lang;
			utterance.rate = this.rate;
			utterance.onend = utterance.onerror = function() {
				// A cancelled sentence also ends. Only the latest one moves on.
				if (token !== self.token || !self.playing) {
					return;
				}
				self.sentence++;
				if (self.sentence < self.sentences.length) {
					self.speak();
				} else {
					self.go(self.block + 1);
				}
			};
			window.speechSynthesis.speak(utterance);
		},

		toggle: function() {
			this.playing = !this.playing;
			this.speak();
		},

		stop: function() {
			this.playing = false;
			this.token++;
			window.speechSynthesis.cancel();
			this.mark(false);
			this.bar.hidden = true;
		},

		setRate: function(rate) {
			this.rate = rate;
			this.bar.querySelectorAll('[data-fictop-listen-rate]').forEach(function(button) {
				button.setAttribute('aria-pressed', String(Number(button.dataset.fictopListenRate) === rate));
			});
			try {
				window.localStorage.setItem('fictop_listen_rate', rate);
			} catch (error) {
				// The choice lasts for the current page only.
			}
			if (this.playing) {
				this.speak();
			}
		},

		mark: function(on) {
			if (this.blocks && this.blocks[this.block]) {
				this.blocks[this.block].classList.toggle('fictop-listening', on);
			}
		},

		showState: function() {
			this.bar.querySelector('[data-fictop-listen="toggle"] .dashicons').className = 'dashicons dashicons-controls-' + (this.playing ? 'pause' : 'play');
		}
	};

	/**
	 * Featured stories of the home page: arrows and dots. Swiping is plain scrolling.
	 */
	function initializeCarousels() {
		document.querySelectorAll('[data-fictop-carousel]').forEach(function(carousel) {
			const track = carousel.querySelector('[data-fictop-carousel-track]');
			const controls = carousel.querySelector('[data-fictop-carousel-controls]');
			if (!controls) {
				return;
			}

			const slides = Array.from(track.children);
			const dots = Array.from(controls.querySelectorAll('.fictop-home-dots > *'));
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
				const button = event.target.closest('[data-fictop-carousel-step]');
				if (!button) {
					return;
				}
				const next = slides[(getCurrent() + Number(button.dataset.fictopCarouselStep) + slides.length) % slides.length];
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
		ReadingOptions.init();
		ReadingPosition.init();
		ReadingListen.init();
	});

	// Author's Notes toggle
	$(document).on('change', '.fictop-author-notes-toggle', function() {
		var $options = $(this).closest('.fictop-author-notes-field').find('.fictop-author-notes-options');
		if ($(this).is(':checked')) {
			$options.show();
		} else {
			$options.hide();
		}
	});

})(jQuery);

/**
 * Close the menu of less used actions with a click elsewhere or with Escape.
 */
(function() {
	'use strict';

	function closeMenus(except) {
		document.querySelectorAll('.fictop-actions-menu[open], .fictop-more[open]').forEach(function(menu) {
			if (menu !== except) {
				menu.open = false;
			}
		});
	}

	document.addEventListener('click', function(event) {
		var menu = event.target.closest('.fictop-actions-menu, .fictop-more');
		// A choice in the menu closes it too.
		closeMenus(menu && event.target.closest('summary') ? menu : null);
	});

	document.addEventListener('keydown', function(event) {
		if ('Escape' === event.key) {
			closeMenus(null);
		}
	});
})();

/**
 * Open the part of the account that a link points to. Not every browser does it.
 */
(function() {
	'use strict';

	function openTarget() {
		var target = /^#[\w-]+$/.test(window.location.hash) && document.querySelector(window.location.hash);
		var details = target && target.closest('.fictop-dashboard-account details');
		if (details && !details.open) {
			details.open = true;
			details.scrollIntoView();
		}
	}

	document.addEventListener('DOMContentLoaded', openTarget);
	window.addEventListener('hashchange', openTarget);
})();

/**
 * Window with the details of a story. The browser closes it with Escape and keeps the focus in it.
 */
document.addEventListener('click', function(event) {
	'use strict';

	var opener = event.target.closest('.search-story-card-open');
	if (opener) {
		opener.closest('.search-story-card').nextElementSibling.showModal();
		return;
	}

	// A click on the window itself, and not on its content, is a click outside.
	if (event.target.matches('.fictop-story-dialog') || event.target.closest('.fictop-story-dialog-close')) {
		event.target.closest('.fictop-story-dialog').close();
	}
});
