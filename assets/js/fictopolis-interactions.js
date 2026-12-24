/**
 * Fanfiction Interactions JavaScript
 *
 * Unified interaction handling for all user actions:
 * - Ratings (1-5 stars)
 * - Likes (toggle)
 * - Follows (toggle) with optional email subscription
 * - Reading progress
 *
 * Features:
 * - Optimistic UI updates
 * - Loading states
 * - Error handling with user-friendly messages
 * - Rate limit handling
 * - Nonce verification
 *
 * @package Fictopolis
 * @since 1.0.15
 */

(function($) {
	'use strict';

	const { __, _n, sprintf } = wp.i18n;

	/**
	 * Convert a 0-1 fill fraction to an SVG star state string.
	 * Used by both FictopInteractions and FictopUnifiedInteractions.
	 */
	function fictopFillToState(fill) {
		if (fill < 0.25) { return 'empty'; }
		if (fill < 0.75) { return 'half'; }
		return 'full';
	}

	/**
	 * Apply a rating value to all .fictop-star-wrap elements inside a stars container.
	 * Sets data-state on each wrap so CSS shows the correct SVG layer.
	 */
	function fictopPreviewStars($starsEl, rating) {
		$starsEl.find('.fictop-star-wrap').each(function(index) {
			var fill = Math.max(0, Math.min(1, rating - index));
			$(this).attr('data-state', fictopFillToState(fill));
		});
	}

	function fictopFormatExactMetricCount(count) {
		var value = Math.max(0, parseInt(count, 10) || 0);
		if (typeof Intl !== 'undefined' && typeof Intl.NumberFormat === 'function') {
			return new Intl.NumberFormat().format(value);
		}
		return value.toLocaleString();
	}

	function fictopFormatCompactMetricCount(count) {
		var value = Math.max(0, parseInt(count, 10) || 0);
		if (value < 10000) {
			return fictopFormatExactMetricCount(value);
		}

		var units = [
			{ min: 1000000000, divisor: 1000000000, suffix: 'B' },
			{ min: 1000000, divisor: 1000000, suffix: 'M' },
			{ min: 10000, divisor: 1000, suffix: 'K' }
		];
		var selectedIndex = units.length - 1;

		for (var i = 0; i < units.length; i++) {
			if (value >= units[i].min) {
				selectedIndex = i;
				break;
			}
		}

		var selected = units[selectedIndex];
		var scaled = Math.round((value / selected.divisor) * 10) / 10;
		if (scaled >= 1000 && selectedIndex > 0) {
			selectedIndex -= 1;
			selected = units[selectedIndex];
			scaled = Math.round((value / selected.divisor) * 10) / 10;
		}

		if (typeof Intl !== 'undefined' && typeof Intl.NumberFormat === 'function') {
			return new Intl.NumberFormat(undefined, {
				minimumFractionDigits: 0,
				maximumFractionDigits: 1
			}).format(scaled) + selected.suffix;
		}

		return scaled.toFixed(scaled % 1 === 0 ? 0 : 1) + selected.suffix;
	}

	function fictopSetMetricCountDisplay($el, count, text) {
		var value = Math.max(0, parseInt(count, 10) || 0);
		var exact = fictopFormatExactMetricCount(value);

		$el.data('count', value);
		$el.attr('data-count', value);
		$el.attr('title', exact);
		$el.attr('aria-label', exact);
		$el.text(text);
	}

	function fictopFormatViewCountText(count) {
		/* translators: %s: number of views */
		return sprintf(_n('%s view', '%s views', count, 'fictopolis'), fictopFormatCompactMetricCount(count));
	}

	function fictopFormatSegmentedMetricCount(count) {
		return count > 0 ? fictopFormatCompactMetricCount(count) : '';
	}

	function fictopFormatLikeCountText(count) {
		if (count <= 0) {
			return __('Like', 'fictopolis');
		}
		/* translators: %s: number of likes */
		return sprintf(_n('%s like', '%s likes', count, 'fictopolis'), fictopFormatCompactMetricCount(count));
	}

	function fictopFormatDislikeCountText(count) {
		if (count <= 0) {
			return __('Dislike', 'fictopolis');
		}
		/* translators: %s: number of dislikes */
		return sprintf(_n('%s dislike', '%s dislikes', count, 'fictopolis'), fictopFormatCompactMetricCount(count));
	}

	/**
	 * Main interactions object
	 */
	const FictopInteractions = {
		/**
		 * Configuration
		 */
		config: {
			ajaxUrl: fictopAjax.ajaxUrl || '/wp-admin/admin-ajax.php',
			nonce: fictopAjax.nonce || '',
			isLoggedIn: !!fictopAjax.isLoggedIn,
			allowAnonymousReports: !!fictopAjax.allowAnonymousReports,
			reportRecaptchaSiteKey: fictopAjax.reportRecaptchaSiteKey || ''
		},

		/**
		 * Localized strings
		 */
		strings: fictopAjax.strings || {
			ratingSubmitted: 'Rating submitted!',
			ratingUpdated: 'Rating updated!',
			liked: 'Liked!',
			unliked: 'Like removed',
			followAdded: 'Follow added!',
			followRemoved: 'Follow removed',
			markedRead: 'Marked as read',
			error: 'An error occurred. Please try again.',
			rateLimited: 'Too many requests. Please wait a moment.',
			loginRequired: 'You must be logged in to do that.',
			copiedLink: 'Copied link.',
			copyThisLinkPrompt: 'Copy this link:',
			anonymousReportsDisabled: 'Anonymous reports are disabled. Please log in to report content.',
			recaptchaLoadFailed: 'Could not load reCAPTCHA. Please refresh and try again.',
			recaptchaRequired: 'Please complete the reCAPTCHA verification and try again.'
		},

		reportRecaptchaWidgetId: null,
		reportRecaptchaPendingCallback: null,
		reportRecaptchaPendingErrorCallback: null,
		reportRecaptchaScriptLoading: false,
		reportRecaptchaScriptQueue: [],

		/**
		 * Initialize all interaction handlers
		 */
		init: function() {
			// Rating widgets
			this.initRatingWidgets();

			// Follow buttons
			this.initFollowButtons();
			this.hydrateFollowButtonsFromLocal();

			// Follow email modal handlers
			this.initFollowEmailModal();

			// Reading progress
			this.initReadingProgress();

			// Share buttons
			this.initShareButtons();
			// Restriction messaging
			this.initModerationMessage();
			this.initChapterBlockControls();
			this.initProfileModerationControls();
			// Report buttons
			this.initReportButtons();
			// Login-required buttons
			this.initLoginRequiredButtons();
		},

		initModerationMessage: function() {
			const self = this;

			$(document).on('click', '.fictop-message-mod-btn', function(e) {
				e.preventDefault();
				self.openModerationMessageModal($(this));
			});

			$(document).on('click', '#fictop-mod-message-modal .fictop-modal-overlay, #fictop-mod-modal-cancel', function(e) {
				e.preventDefault();
				self.closeModerationMessageModal();
			});

			$(document).on('input', '#fictop-mod-message-text', function() {
				self.updateModerationMessageCount();
			});

			$(document).on('keydown', function(e) {
				if (e.key === 'Escape' && $('#fictop-mod-message-modal').is(':visible')) {
					self.closeModerationMessageModal();
				}
			});

			$(document).on('submit', '#fictop-mod-message-form', function(e) {
				e.preventDefault();

				const $modal = $('#fictop-mod-message-modal');
				const targetType = String($modal.find('#fictop-mod-target-type').val() || '').trim();
				const targetId = parseInt($modal.find('#fictop-mod-target-id').val(), 10) || 0;
				const threadContext = String($modal.find('#fictop-mod-thread-context').val() || 'restriction').trim();
				const messageId = parseInt($modal.find('#fictop-mod-thread-id').val(), 10) || 0;
				const message = String($modal.find('#fictop-mod-message-text').val() || '').trim();
				const $trigger = $modal.data('triggerButton');

				self.clearModerationMessageFormMessage();

				if (!message) {
					self.showModerationMessageFormMessage('error', self.strings.modMessageEmpty || self.strings.error);
					return;
				}

				if (message.length > 1000) {
					self.showModerationMessageFormMessage('error', self.strings.modMessageTooLong || self.strings.error);
					return;
				}

				self.submitModerationMessage(targetType, targetId, message, $trigger, threadContext, messageId);
			});
		},

		openModerationMessageModal: function($button) {
			const $modal = $('#fictop-mod-message-modal');
			if (!$modal.length) {
				this.showError($button, this.strings.modMessageError || this.strings.error);
				return;
			}

			const targetType = String($button.data('target-type') || '').trim();
			const targetId = parseInt($button.data('target-id'), 10) || 0;
			const threadContext = String($button.data('thread-context') || 'restriction').trim();
			const messageId = parseInt($button.data('message-id'), 10) || 0;
			const isModeratorView = String($button.data('is-moderator') || '0') === '1';
			const previewMode = this.getPreviewMode($button);

			$modal.find('#fictop-mod-target-type').val(targetType);
			$modal.find('#fictop-mod-target-id').val(targetId);
			$modal.find('#fictop-mod-thread-id').val(messageId ? String(messageId) : '');
			$modal.find('#fictop-mod-thread-context').val(threadContext);
			$modal.data('preview-mode', previewMode);
			$modal.find('#fictop-mod-message-text').val('');
			$modal.data('triggerButton', $button);
			this.clearModerationMessageFormMessage();
			this.showModerationThreadState('info', this.strings.modThreadLoading || 'Loading conversation...');
			this.renderModerationThread([]);
			this.updateModerationModalCopy(threadContext, isModeratorView);
			this.updateModerationMessageCount();
			$modal.fadeIn(200).attr('aria-hidden', 'false');
			$('body').css('overflow', 'hidden');
			this.loadModerationThread(
				targetType,
				targetId,
				threadContext,
				messageId
			);

			setTimeout(function() {
				$modal.find('#fictop-mod-message-text').trigger('focus');
			}, 220);
		},

		updateModerationModalCopy: function(threadContext, isModeratorView) {
			const $modal = $('#fictop-mod-message-modal');
			if (!$modal.length) {
				return;
			}

			const normalizedContext = String(threadContext || 'restriction').trim();
			const isDirect = normalizedContext === 'direct_profile';
			const title = isDirect
				? (this.strings.modModalTitleDirect || 'Direct Moderation Message')
				: (this.strings.modModalTitleRestriction || 'Moderation Chat');
			const description = isDirect
				? (isModeratorView
					? (this.strings.modModalDescriptionDirectModerator || 'Use this chat to send direct messages to this user.')
					: (this.strings.modModalDescriptionDirectAuthor || 'Use this chat to reply to a moderator-initiated conversation.'))
				: (this.strings.modModalDescriptionRestriction || 'Use this chat to discuss a restriction with moderators.');
			const sendLabel = isDirect
				? (this.strings.modModalSendLabelDirect || 'Send message:')
				: (this.strings.modModalSendLabelRestriction || 'Send message:');
			const placeholder = isDirect
				? (this.strings.modModalPlaceholderDirect || 'Write your message...')
				: (this.strings.modModalPlaceholderRestriction || 'Write your message to moderation...');
			const submitLabel = isDirect
				? (this.strings.modModalSubmitDirect || 'Send Message')
				: (this.strings.modModalSubmitRestriction || 'Send Message');

			$modal.find('#fictop-mod-modal-title').text(title);
			$modal.find('.fictop-modal-description').text(description);
			$modal.find('label[for="fictop-mod-message-text"]').text(sendLabel);
			$modal.find('#fictop-mod-message-text').attr('placeholder', placeholder);
			$modal.find('#fictop-mod-modal-submit').text(submitLabel);
		},

		closeModerationMessageModal: function() {
			const $modal = $('#fictop-mod-message-modal');
			if (!$modal.length) {
				return;
			}

			const $trigger = $modal.data('triggerButton');
			$modal.fadeOut(200).attr('aria-hidden', 'true');
			$modal.find('#fictop-mod-target-type').val('');
			$modal.find('#fictop-mod-target-id').val('');
			$modal.find('#fictop-mod-thread-id').val('');
			$modal.find('#fictop-mod-thread-context').val('restriction');
			$modal.find('#fictop-mod-message-text').val('');
			$modal.find('#fictop-mod-message-text').prop('disabled', false);
			$modal.find('#fictop-mod-modal-submit').prop('disabled', false);
			$modal.removeData('triggerButton');
			$('body').css('overflow', 'auto');
			this.clearModerationMessageFormMessage();
			this.clearModerationThreadState();
			this.renderModerationThread([]);
			this.updateModerationModalCopy('restriction', false);
			this.updateModerationMessageCount();

			if ($trigger && $trigger.length) {
				$trigger.trigger('focus');
			}
		},

		updateModerationMessageCount: function() {
			const value = String($('#fictop-mod-message-text').val() || '');
			$('#fictop-mod-char-count').text(value.length);
		},

		showModerationMessageFormMessage: function(type, message) {
			const $message = $('#fictop-mod-form-message');
			if (!$message.length) {
				return;
			}

			$message
				.removeClass('success error')
				.addClass(type)
				.text(message || '')
				.show();
		},

		clearModerationMessageFormMessage: function() {
			$('#fictop-mod-form-message').removeClass('success error').text('').hide();
		},

		showModerationThreadState: function(type, message) {
			const $state = $('#fictop-mod-thread-state');
			if (!$state.length) {
				return;
			}

			$state
				.removeClass('success error info')
				.addClass(type || 'info')
				.text(message || '')
				.show();
		},

		clearModerationThreadState: function() {
			$('#fictop-mod-thread-state').removeClass('success error info').text('').hide();
		},

		renderModerationThread: function(entries) {
			const $history = $('#fictop-mod-thread-history');
			if (!$history.length) {
				return;
			}

			const rows = Array.isArray(entries) ? entries : [];
			if (!rows.length) {
				$history.empty().attr('hidden', true);
				return;
			}

			$history.removeAttr('hidden');

			let html = '';
			rows.forEach(function(entry) {
				const role = String(entry && entry.sender_role ? entry.sender_role : 'system').trim();
				const sender = $('<div>').text(String(entry && entry.sender_name ? entry.sender_name : '')).html();
				const created = $('<div>').text(String(entry && entry.created_human ? entry.created_human : '')).html();
				const message = $('<div>').text(String(entry && entry.message ? entry.message : '')).html().replace(/\n/g, '<br>');
				const roleClass = role === 'author' ? 'author' : (role === 'moderator' ? 'moderator' : 'system');

				html += '<div class="fictop-mod-thread-entry fictop-mod-thread-entry-' + roleClass + '">';
				html += '<div class="fictop-mod-thread-entry-meta"><strong>' + sender + '</strong><span>' + created + '</span></div>';
				html += '<div class="fictop-mod-thread-entry-message">' + message + '</div>';
				html += '</div>';
			});

			$history.html(html);
			$history.scrollTop($history.prop('scrollHeight') || 0);
		},

		loadModerationThread: function(targetType, targetId, threadContext, messageId) {
			const self = this;
			const $modal = $('#fictop-mod-message-modal');
			const $input = $modal.find('#fictop-mod-message-text');
			const $submit = $modal.find('#fictop-mod-modal-submit');
			const normalizedContext = String(threadContext || 'restriction').trim();
			const normalizedMessageId = parseInt(messageId, 10) || 0;

			if (!targetType || !targetId) {
				self.showModerationThreadState('error', self.strings.modMessageError || self.strings.error);
				return;
			}

			const payload = {
				action: 'fictop_get_moderation_thread',
				nonce: this.config.nonce,
				target_type: targetType,
				target_id: targetId,
				thread_context: normalizedContext
			};
			if (normalizedMessageId > 0) {
				payload.message_id = normalizedMessageId;
			}

			$.ajax({
				url: this.config.ajaxUrl,
				type: 'POST',
				data: payload
			}).done(function(response) {
				if (!(response && response.success && response.data)) {
					self.showModerationThreadState('error', (response && response.data && response.data.message) || self.strings.modMessageError || self.strings.error);
					return;
				}

				const data = response.data || {};
				const threadId = parseInt(data.thread_id, 10) || 0;
				const resolvedTargetType = String(data.target_type || targetType).trim();
				const resolvedTargetId = parseInt(data.target_id, 10) || targetId;
				const resolvedContext = String(data.thread_context || normalizedContext).trim();
				const canSend = !!data.can_send;
				const isModeratorView = !!data.is_moderator_view;
				const previewMode = String($modal.data('preview-mode') || '').trim();
				const isDirectContext = resolvedContext === 'direct_profile';
				$modal.find('#fictop-mod-thread-id').val(threadId ? String(threadId) : '');
				$modal.find('#fictop-mod-target-type').val(resolvedTargetType);
				$modal.find('#fictop-mod-target-id').val(String(resolvedTargetId));
				$modal.find('#fictop-mod-thread-context').val(resolvedContext);
				self.updateModerationModalCopy(resolvedContext, isModeratorView);
				self.renderModerationThread(data.entries || []);
				self.clearModerationThreadState();

				if (!canSend) {
					const closedMessage = (previewMode === 'banned' && !isModeratorView)
						? (self.strings.modThreadPreviewBanned || 'Preview mode: this account is not actually banned.')
						: ((isDirectContext && threadId === 0 && !isModeratorView)
							? (self.strings.modThreadNotStarted || 'Moderation has not started this conversation yet.')
							: (self.strings.modThreadClosed || 'This conversation is closed.'));
					self.showModerationThreadState('info', closedMessage);
				}

				$input.prop('disabled', !canSend);
				$submit.prop('disabled', !canSend);
				if (threadId > 0) {
					self.markModerationMessageSent(resolvedTargetType, resolvedTargetId, $modal.data('triggerButton'), resolvedContext, threadId);
				}
			}).fail(function() {
				self.showModerationThreadState('error', self.strings.modMessageError || self.strings.error);
			});
		},

		getPreviewMode: function($button) {
			const buttonMode = $button ? String($button.data('preview-mode') || '').trim() : '';
			if (buttonMode) {
				return buttonMode;
			}

			const $body = $('body');
			if ($body.hasClass('fictop-preview-mode-banned')) {
				return 'banned';
			}
			if ($body.hasClass('fictop-preview-mode-guest')) {
				return 'guest';
			}
			if ($body.hasClass('fictop-preview-mode-author')) {
				return 'author';
			}
			if ($body.hasClass('fictop-preview-mode-admin')) {
				return 'admin';
			}

			return '';
		},

		submitModerationMessage: function(targetType, targetId, message, $trigger, threadContext, messageId) {
			const self = this;
			const $submit = $('#fictop-mod-modal-submit');
			const normalizedContext = String(threadContext || 'restriction').trim();
			const normalizedMessageId = parseInt(messageId, 10) || 0;

			$submit.prop('disabled', true);

			const payload = {
				action: 'fictop_send_moderation_message',
				nonce: this.config.nonce,
				target_type: targetType,
				target_id: targetId,
				thread_context: normalizedContext,
				message: message
			};
			if (normalizedMessageId > 0) {
				payload.message_id = normalizedMessageId;
			}

			$.ajax({
				url: this.config.ajaxUrl,
				type: 'POST',
				data: payload
			}).done(function(response) {
				if (response && response.success) {
					const responseData = response.data || {};
					const resolvedThreadId = parseInt(responseData.thread_id, 10) || 0;
					const resolvedContext = String(responseData.thread_context || normalizedContext).trim();
					if (resolvedThreadId > 0) {
						$('#fictop-mod-thread-id').val(String(resolvedThreadId));
					}
					$('#fictop-mod-thread-context').val(resolvedContext);
					self.markModerationMessageSent(targetType, targetId, $trigger, resolvedContext, resolvedThreadId);
					$('#fictop-mod-message-text').val('');
					self.updateModerationMessageCount();
					self.showModerationMessageFormMessage('success', self.strings.modMessageSent || 'Message sent successfully.');
					self.loadModerationThread(targetType, targetId, resolvedContext, resolvedThreadId);
					return;
				}

				self.showModerationMessageFormMessage('error', (response && response.data && response.data.message) || self.strings.modMessageError || self.strings.error);
			}).fail(function() {
				self.showModerationMessageFormMessage('error', self.strings.modMessageError || self.strings.error);
			}).always(function() {
				$submit.prop('disabled', false);
			});
		},

		markModerationMessageSent: function(targetType, targetId, $trigger, threadContext, messageId) {
			const normalizedContext = String(threadContext || 'restriction').trim();
			const normalizedMessageId = parseInt(messageId, 10) || 0;
			let selector = '.fictop-message-mod-btn[data-target-type="' + String(targetType) + '"][data-target-id="' + parseInt(targetId, 10) + '"]';
			if (normalizedContext) {
				selector += '[data-thread-context="' + normalizedContext + '"]';
			}
			if (normalizedMessageId > 0) {
				selector = selector + ':not([data-message-id]),' + selector + '[data-message-id="' + normalizedMessageId + '"]';
			}
			const defaultOpenLabel = normalizedContext === 'direct_profile'
				? (this.strings.modMessageOpenStateDirect || 'Open Conversation')
				: (this.strings.modMessageOpenState || 'Open Moderation Chat');

			$(selector).each(function() {
				const perButtonOpenLabel = String($(this).data('open-label') || defaultOpenLabel);
				$(this)
					.addClass('fictop-message-chat-active')
					.removeClass('fictop-message-chat-has-unread')
					.attr('data-has-unread', '0')
					.text(perButtonOpenLabel);
			});

			if ($trigger && $trigger.length) {
				const triggerOpenLabel = String($trigger.data('open-label') || defaultOpenLabel);
				$trigger
					.addClass('fictop-message-chat-active')
					.removeClass('fictop-message-chat-has-unread')
					.attr('data-has-unread', '0')
					.text(triggerOpenLabel);
			}
		},

		initChapterBlockControls: function() {
			const self = this;

			$(document).on('click', '.fictop-block-chapter-submit', function(e) {
				e.preventDefault();
				self.submitChapterBlock($(this), true);
			});

			$(document).on('click', '.fictop-unblock-chapter-submit', function(e) {
				e.preventDefault();
				self.submitChapterBlock($(this), false);
			});
		},

		submitChapterBlock: function($button, shouldBlock) {
			const self = this;
			const $controls = $button.closest('.fictop-chapter-block-controls');
			const chapterId = parseInt($controls.data('chapter-id') || $button.data('chapter-id'), 10) || 0;
			const $reasonSelect = $controls.find('.fictop-block-reason-select').first();
			const $reasonText = $controls.find('.fictop-block-reason-text').first();
			const blockReason = String($reasonSelect.val() || '').trim();
			const blockReasonText = String($reasonText.val() || '').trim();
			const originalLabel = $button.text();

			if (!chapterId) {
				this.showError($controls, this.strings.error);
				return;
			}

			if (shouldBlock) {
				if (!blockReason) {
					this.showError($controls, this.strings.chapterBlockReasonRequired || this.strings.error);
					return;
				}

				if (!window.confirm(this.strings.chapterBlockConfirm || 'Block this chapter? Authors will be limited to view-only access.')) {
					return;
				}
			} else if (!window.confirm(this.strings.chapterUnblockConfirm || 'Unblock this chapter?')) {
				return;
			}

			$button.prop('disabled', true).text(shouldBlock ? (this.strings.chapterBlocking || 'Blocking...') : (this.strings.chapterUnblocking || 'Unblocking...'));

			$.ajax({
				url: this.config.ajaxUrl,
				type: 'POST',
				data: {
					action: 'fictop_toggle_chapter_block_ajax',
					nonce: this.config.nonce,
					chapter_id: chapterId,
					block_reason: blockReason,
					block_reason_text: blockReasonText
				}
			}).done(function(response) {
				if (response && response.success) {
					self.applyChapterBlockState(chapterId, response.data || {});
					self.showSuccess($controls, (response.data && response.data.message) || self.strings.modMessageSent || 'Success');
					return;
				}

				self.showError($controls, (response && response.data && response.data.message) || self.strings.error);
				$button.prop('disabled', false).text(originalLabel);
			}).fail(function(xhr) {
				self.handleAjaxError(xhr, $controls);
				$button.prop('disabled', false).text(originalLabel);
			});
		},

		getBadgeToneClass: function(status) {
			const normalized = String(status || '').toLowerCase();
			const success = ['publish', 'published', 'visible', 'active', 'enabled', 'resolved', 'success'];
			const warning = ['draft', 'hidden', 'pending', 'warning', 'unread'];
			const danger = ['blocked', 'suspended', 'deleted', 'danger', 'error'];
			const info = ['info', 'dismissed', 'future'];
			const muted = ['inactive', 'disabled', 'private', 'ignored', 'muted'];

			if (success.indexOf(normalized) !== -1) {
				return 'is-success';
			}
			if (warning.indexOf(normalized) !== -1) {
				return 'is-warning';
			}
			if (danger.indexOf(normalized) !== -1) {
				return 'is-danger';
			}
			if (info.indexOf(normalized) !== -1) {
				return 'is-info';
			}
			if (muted.indexOf(normalized) !== -1) {
				return 'is-muted';
			}

			return 'is-muted';
		},

		getInlineStatusBadgeClass: function(status) {
			const normalized = String(status || 'draft').toLowerCase();
			return 'fictop-badge fictop-badge--status ' + this.getBadgeToneClass(normalized) + ' fictop-status-' + normalized;
		},

		getChapterFormStatusBadgeClass: function(status) {
			const normalized = String(status || 'draft').toLowerCase();
			return 'fictop-badge fictop-badge--status fictop-badge--status-lg ' + this.getBadgeToneClass(normalized) + ' fictop-status-' + normalized;
		},

		applyChapterBlockState: function(chapterId, payload) {
			const isBlocked = !!payload.is_blocked;
			const postStatus = String(payload.post_status || 'draft');
			const visibleLabel = this.strings.chapterVisible || 'Visible';
			const hiddenLabel = this.strings.chapterHidden || 'Hidden';
			const blockedLabel = this.strings.chapterBlocked || 'Blocked';
			const self = this;

			$('.fictop-chapter-block-controls[data-chapter-id="' + chapterId + '"]').each(function() {
				const $controls = $(this);
				$controls.find('.fictop-chapter-block-panel-block').prop('hidden', isBlocked);
				$controls.find('.fictop-chapter-block-panel-unblock').prop('hidden', !isBlocked);
				$controls.find('.fictop-block-reason-text').val('');
				const $select = $controls.find('.fictop-block-reason-select');
				if ($select.length && $select.find('option[value="manual"]').length) {
					$select.val('manual');
				}
				$controls.find('.fictop-block-chapter-submit').prop('disabled', false).text(this.strings ? this.strings.chapterBlock || 'Block' : 'Block');
				$controls.find('.fictop-unblock-chapter-submit').prop('disabled', false).text(this.strings ? this.strings.chapterUnblock || 'Unblock' : 'Unblock');
			}.bind(this));

			$('.fictop-chapter-row[data-chapter-id="' + chapterId + '"]').each(function() {
				const $row = $(this);
				const badgeText = isBlocked ? blockedLabel : (payload.status_label || (postStatus === 'publish' ? visibleLabel : hiddenLabel));
				const badgeClass = isBlocked ? 'blocked' : postStatus;
				$row.attr('data-post-status', postStatus);
				$row.find('[data-badge-type="status"][data-badge-scope="chapter-row-status"]')
					.attr('class', self.getInlineStatusBadgeClass(badgeClass))
					.attr('data-status', badgeClass)
					.text(badgeText);
				$row.find('.fictop-hide-chapter').prop('hidden', isBlocked || postStatus !== 'publish');
				$row.find('.fictop-publish-chapter').prop('hidden', isBlocked || postStatus === 'publish');
			});

			$('.fictop-form-actions').each(function() {
				const $actions = $(this);
				const $statusBadge = $('[data-badge-type="status"][data-badge-scope="chapter-form-status"]').first();
				const isPublished = postStatus === 'publish';
				const actionChapterId = parseInt(
					$actions.find('#hide-chapter-button').data('chapter-id')
					|| $actions.closest('form').find('input[name="fictop_chapter_id"]').val()
					|| 0,
					10
				) || 0;

				if (actionChapterId !== chapterId) {
					return;
				}

				$actions.find('#hide-chapter-button').prop('hidden', isBlocked || !isPublished);
				$actions.find('#make-chapter-visible-button, #cancel-chapter-schedule-button').prop('hidden', isBlocked || isPublished);
				$actions.find('a[data-fictop-chapter-view="1"]').prop('hidden', isBlocked || !isPublished);

				if (!$statusBadge.length) {
					return;
				}

				if (isBlocked) {
					$statusBadge.attr('class', self.getChapterFormStatusBadgeClass('blocked'));
					$statusBadge.attr('data-status', 'blocked');
					$statusBadge.html('<span class="dashicons dashicons-lock"></span>' + blockedLabel);
					return;
				}

				if (isPublished) {
					$statusBadge.attr('class', self.getChapterFormStatusBadgeClass('published'));
					$statusBadge.attr('data-status', 'published');
					$statusBadge.text(visibleLabel);
				} else if (postStatus === 'future') {
					$statusBadge.attr('class', self.getChapterFormStatusBadgeClass('future'));
					$statusBadge.attr('data-status', 'future');
					$statusBadge.html('<span class="dashicons dashicons-clock"></span>' + (payload.status_label || ''));
				} else {
					$statusBadge.attr('class', self.getChapterFormStatusBadgeClass('draft'));
					$statusBadge.attr('data-status', 'draft');
					$statusBadge.html('<span class="dashicons dashicons-hidden"></span>' + hiddenLabel);
				}
			});
		},

		initProfileModerationControls: function() {
			const self = this;

			$(document).on('click', '.fictop-profile-ban-toggle', function(e) {
				e.preventDefault();

				const $button = $(this);
				if ($button.prop('disabled')) {
					return;
				}

				const userId = parseInt($button.data('user-id'), 10) || 0;
				const nonce = String($button.data('nonce') || '').trim();
				const isBanned = String($button.attr('data-is-banned') || $button.data('is-banned') || '0') === '1';
				const targetName = String($button.data('target-name') || '').trim();

				if (!userId || !nonce) {
					self.showError($button, self.strings.error);
					return;
				}

				const confirmTemplate = isBanned
					? (self.strings.profileUnbanConfirm || 'Unblock this user?')
					: (self.strings.profileBanConfirm || 'Block this user?');
				const confirmMessage = targetName ? confirmTemplate.replace('%s', targetName) : confirmTemplate;

				if (!window.confirm(confirmMessage)) {
					return;
				}

				const action = isBanned ? 'fictop_unban_user' : 'fictop_ban_user';
				const loadingLabel = isBanned
					? (self.strings.profileUnblocking || 'Unblocking...')
					: (self.strings.profileBlocking || 'Blocking...');
				const originalLabel = $button.text();

				$button.prop('disabled', true).text(loadingLabel);

				$.ajax({
					url: self.config.ajaxUrl,
					type: 'POST',
					data: {
						action: action,
						user_id: userId,
						nonce: nonce
					}
				}).done(function(response) {
					if (response && response.success) {
						const nextBanned = !isBanned;
						const banLabel = String($button.data('ban-label') || self.strings.profileBlockUser || 'Block User');
						const unbanLabel = String($button.data('unban-label') || self.strings.profileUnblockUser || 'Unblock User');

						$button
							.attr('data-is-banned', nextBanned ? '1' : '0')
							.data('is-banned', nextBanned ? 1 : 0)
							.toggleClass('is-banned', nextBanned)
							.prop('disabled', false)
							.text(nextBanned ? unbanLabel : banLabel);

						self.showSuccess($button, (response.data && response.data.message) || (nextBanned ? __('User blocked.', 'fictopolis') : __('User unblocked.', 'fictopolis')));
						return;
					}

					$button.prop('disabled', false).text(originalLabel);
					self.showError($button, (response && response.data && response.data.message) || self.strings.error);
				}).fail(function(xhr) {
					$button.prop('disabled', false).text(originalLabel);
					self.handleAjaxError(xhr, $button);
				});
			});
		},

		/**
		 * Initialize rating widgets (star clicks and hover preview)
		 */
		initRatingWidgets: function() {
			const self = this;

			// Click handler
			$(document).on('click', '.fictop-rating-widget .star', function(e) {
				e.preventDefault();

				const $star = $(this);
				const $widget = $star.closest('.fictop-rating-widget');
				const chapterId = $widget.data('chapter-id');
				const rating = $star.data('rating');

				// Prevent double-click
				if ($widget.hasClass('loading')) {
					return;
				}

				// Get old user rating for optimistic average calculation
				const oldRating = parseFloat($widget.attr('data-user-rating')) || 0;

				// Optimistic UI update (stars)
				self.updateRatingDisplay($widget, rating);

				// Optimistic average/count update
				FictopUnifiedInteractions.optimisticRatingUpdate(oldRating, rating);

				// Submit rating
				self.submitRating(chapterId, rating, $widget);
			});

			// Hover preview - show what rating would look like
			$(document).on('mouseenter', '.fictop-rating-widget .star', function() {
				const $star = $(this);
				const $widget = $star.closest('.fictop-rating-widget');

				// Don't show preview if already loading
				if ($widget.hasClass('loading')) {
					return;
				}

				const rating = $star.data('rating');

				// Temporarily show what this rating would look like
				$widget.find('.star').each(function() {
					const $s = $(this);
					const starRating = $s.data('rating');

					if (starRating <= rating) {
						$s.text('★'); // Filled star
						$s.addClass('hover-preview');
					} else {
						$s.text('☆'); // Empty star
						$s.removeClass('hover-preview');
					}
				});
			});

			// Remove hover preview when mouse leaves the widget
			$(document).on('mouseleave', '.fictop-rating-widget', function() {
				const $widget = $(this);
				const currentRating = $widget.data('user-rating') || 0;

				// Restore actual rating display
				self.updateRatingDisplay($widget, currentRating);
			});
		},

		/**
		 * Initialize follow buttons (localStorage-first, anonymous-capable)
		 */
		initFollowButtons: function() {
			const self = this;

			$(document).on('click', '.fictop-follow-button, .fictop-button-follow', function(e) {
				e.preventDefault();

				const $button = $(this);
				const postId = parseInt($button.data('post-id'), 10);
				const storyId = parseInt($button.data('story-id'), 10) || 0;
				const chapterId = parseInt($button.data('chapter-id'), 10) || 0;
				const followType = String($button.data('follow-type') || 'post');
				const isLoggedIn = !!parseInt($button.data('user-logged-in'), 10);

				// Prevent double-click
				if ($button.hasClass('loading')) {
					return;
				}

				// Toggle in localStorage immediately
				const entry = FictopLocalStore.toggleFollow(storyId, chapterId);
				const isNowFollowed = !!entry.follow;

				// Auto-follow parent story when following a chapter
				if (isNowFollowed && chapterId > 0 && storyId > 0) {
					FictopLocalStore.setFollow(storyId, 0, true);
					// Update any story-level follow buttons on page
					self.updateStoryFollowButtons(storyId, true);
					self.updateBadges();
				}

				// Optimistic UI update
				self.updateFollowDisplay($button, isNowFollowed, { animate: true });
				self.updateBadges();

				// Optimistic follow count update
				self.adjustCount('.fictop-follow-count', isNowFollowed ? 1 : -1, function(count) {
					return fictopFormatCompactMetricCount(count);
				});

				// For logged-out users following (not unfollowing), show email modal
				if (!isLoggedIn && isNowFollowed) {
					self._pendingFollowData = { postId: postId, $button: $button, wasFollowed: !isNowFollowed, storyId: storyId, chapterId: chapterId, followType: followType };
					self.showFollowEmailModal();
					return;
				}

				// For logged-out users unfollowing, pass saved email so server can unsubscribe
				var unfollowEmail = null;
				if (!isLoggedIn && !isNowFollowed) {
					try {
						unfollowEmail = window.localStorage.getItem('fictop_user_email') || null;
					} catch (err) {}
				}

				// AJAX to server
				self.toggleFollow(postId, $button, !isNowFollowed, unfollowEmail, followType);
			});
		},

		/**
		 * Initialize follow email modal handlers
		 */
		initFollowEmailModal: function() {
			const self = this;
			const $modal = $('#fictop-follow-email-modal');

			if (!$modal.length) {
				return;
			}

			// Close modal handlers
			$modal.on('click', '.fictop-modal-overlay, .fictop-modal-close', function(e) {
				e.preventDefault();
				self.closeFollowEmailModal('follow_only');
			});

			// "Follow Only" button
			$modal.on('click', '#fictop-follow-only-btn', function(e) {
				e.preventDefault();
				self.closeFollowEmailModal('follow_only');
			});

			// "Follow & Subscribe" button
			$modal.on('click', '#fictop-follow-subscribe-btn', function(e) {
				e.preventDefault();
				const email = $modal.find('#fictop-follow-email-input').val().trim();

				if (!self.validateEmail(email)) {
					self.showError($modal.find('.fictop-modal-content'), __('Please enter a valid email address.', 'fictopolis'));
					return;
				}

				// Store email for future use
				try {
					window.localStorage.setItem('fictop_user_email', email);
				} catch (err) {}

				self.closeFollowEmailModal('follow_subscribe', email);
			});

			// Close on Escape key
			$(document).on('keydown', function(e) {
				if (e.key === 'Escape' && $modal.is(':visible')) {
					self.closeFollowEmailModal('follow_only');
				}
			});
		},

		/**
		 * Show the follow email modal for logged-out users
		 */
		showFollowEmailModal: function() {
			const $modal = $('#fictop-follow-email-modal');
			if (!$modal.length) {
				// No modal on page — just send AJAX without email
				if (this._pendingFollowData) {
					this.toggleFollow(this._pendingFollowData.postId, this._pendingFollowData.$button, this._pendingFollowData.wasFollowed, null, this._pendingFollowData.followType || 'post');
					this._pendingFollowData = null;
				}
				return;
			}

			// Pre-fill email from localStorage
			var savedEmail = '';
			try {
				savedEmail = window.localStorage.getItem('fictop_user_email') || '';
			} catch (err) {}
			$modal.find('#fictop-follow-email-input').val(savedEmail);
			const followType = this._pendingFollowData ? this._pendingFollowData.followType : 'post';
			let description = __('Get notified when new chapters become visible for this story.', 'fictopolis');
			if (followType === 'author') {
				description = __('Get notified when this author publishes a new story or updates a chapter.', 'fictopolis');
			} else if (followType === 'series') {
				description = __('Get notified when a story enters this series.', 'fictopolis');
			}
			$modal.find('#fictop-follow-email-modal-description').text(description);

			// Show modal
			$modal.fadeIn(200);
		},

		/**
		 * Close follow email modal and send AJAX
		 */
		closeFollowEmailModal: function(action, email) {
			$('#fictop-follow-email-modal').fadeOut(200);

			if (!this._pendingFollowData) {
				return;
			}

			var data = this._pendingFollowData;
			this._pendingFollowData = null;

			// Send AJAX with or without email
			this.toggleFollow(data.postId, data.$button, data.wasFollowed, email || null, data.followType || 'post');
		},

		/**
		 * Update all story-level follow buttons on the page
		 */
		updateStoryFollowButtons: function(storyId, isFollowed) {
			var self = this;
			$('.fictop-follow-button[data-story-id="' + storyId + '"][data-chapter-id="0"], .fictop-button-follow[data-story-id="' + storyId + '"][data-chapter-id="0"]').each(function() {
				self.updateFollowDisplay($(this), isFollowed);
			});
		},

		/**
		 * Hydrate follow buttons from localStorage on initial page load.
		 *
		 * If a button is already server-rendered as followed and localStorage has no
		 * explicit follow flag for that key yet, seed localStorage from server state.
		 */
		hydrateFollowButtonsFromLocal: function() {
			var self = this;

			$('.fictop-follow-button, .fictop-button-follow').each(function() {
				var $button = $(this);
				var storyId = parseInt($button.data('story-id'), 10) || 0;
				var chapterIdRaw = parseInt($button.data('chapter-id'), 10);
				var chapterId = Number.isFinite(chapterIdRaw) ? chapterIdRaw : 0;
				var followType = String($button.data('follow-type') || 'post');

				if (followType !== 'author' && !storyId) {
					return;
				}

				var entry = FictopLocalStore.getChapter(storyId, chapterId);
				var hasLocalFollowFlag = !!(entry && Object.prototype.hasOwnProperty.call(entry, 'follow'));
				var isServerFollowed = $button.hasClass('fictop-button-followed');

				// Seed local state from server-rendered follow state when needed.
				if (!hasLocalFollowFlag && isServerFollowed) {
					FictopLocalStore.setFollow(storyId, chapterId, true);
				}

				var isFollowed = FictopLocalStore.isFollowed(storyId, chapterId);
				if (!hasLocalFollowFlag && !isServerFollowed) {
					isFollowed = false;
				}

				self.updateFollowDisplay($button, isFollowed);
			});

			self.updateBadges();
		},

		/**
		 * Update badge visibility from localStorage
		 */
		updateBadges: function() {
			// Following badges (story-level: chapter_id = 0)
			$('.fictop-badge--icon[data-badge-icon="following"][data-badge-story-id]').each(function() {
				var storyId = parseInt($(this).data('badge-story-id'), 10);
				var entry = FictopLocalStore.getChapter(storyId, 0);
				$(this).toggle(!!(entry && entry.follow));
			});

			this.updateChapterIndicators();
		},

		/**
		 * Update chapter-scoped indicators from localStorage in one pass:
		 * - read indicator (entry.read)
		 * - bookmarked badge visibility (entry.follow)
		 */
		updateChapterIndicators: function() {
			var entryCache = {};
			var getEntry = function(storyId, chapterId) {
				var key = String(storyId) + ':' + String(chapterId);
				if (!Object.prototype.hasOwnProperty.call(entryCache, key)) {
					entryCache[key] = FictopLocalStore.getChapter(storyId, chapterId) || null;
				}
				return entryCache[key];
			};

			$('.fictop-read-indicator[data-story-id][data-chapter-id], .fictop-badge--icon[data-badge-icon="bookmarked"][data-badge-story-id][data-badge-chapter-id]').each(function() {
				var $node = $(this);
				var isReadIndicator = $node.hasClass('fictop-read-indicator');
				var storyId = isReadIndicator
					? (parseInt($node.data('story-id'), 10) || 0)
					: (parseInt($node.data('badge-story-id'), 10) || 0);
				var chapterId = isReadIndicator
					? (parseInt($node.data('chapter-id'), 10) || 0)
					: (parseInt($node.data('badge-chapter-id'), 10) || 0);

				if (!storyId || !chapterId) {
					return;
				}

				var entry = getEntry(storyId, chapterId);

				if (isReadIndicator) {
					$node.toggleClass('fictop-read-indicator-read', !!(entry && entry.read));
				} else {
					$node.toggle(!!(entry && entry.follow));
				}
			});
		},

		/**
		 * Initialize reading progress tracking
		 */
		initReadingProgress: function() {
			const self = this;

			$(document).on('click', '.fictop-mark-read-button, .fictop-button-mark-read', function(e) {
				e.preventDefault();

				const $button = $(this);
				const storyId = parseInt($button.data('story-id'), 10) || 0;
				const chapterNumber = parseInt($button.data('chapter-number'), 10) || 0;
				const chapterId = parseInt($button.data('chapter-id'), 10) || 0;

				// Prevent double-click
				if ($button.hasClass('loading')) {
					return;
				}

				// Support legacy and current read-state classes.
				const isCurrentlyRead = $button.hasClass('fictop-button-marked-read') ||
					$button.hasClass('fictop-button-mark-readed') ||
					$button.hasClass('marked-read') ||
					$button.hasClass('is-markredd') ||
					$button.hasClass('read');

				// Optimistic UI update (toggle)
				self.updateReadDisplay($button, !isCurrentlyRead, { animate: true });

				// Persist optimistic local state and manual override:
				// - unread manually chosen => suppress future auto-read for this chapter
				// - manual read => clear suppression
				if (storyId && chapterId) {
					FictopLocalStore.setRead(storyId, chapterId, !isCurrentlyRead);
					FictopLocalStore.setReadAutoSuppressed(storyId, chapterId, isCurrentlyRead);
					if (window.FictopUnifiedInteractions && typeof window.FictopUnifiedInteractions.applyUiFromLocal === 'function') {
						window.FictopUnifiedInteractions.applyUiFromLocal();
					}
				}

				// If user manually unmarks, stop any in-flight auto-read timer immediately.
				if (isCurrentlyRead && window.FictopUnifiedInteractions && window.FictopUnifiedInteractions.readTimer) {
					window.clearInterval(window.FictopUnifiedInteractions.readTimer);
					window.FictopUnifiedInteractions.readTimer = null;
					window.FictopUnifiedInteractions.activeReadSeconds = 0;
				}

				// Apply read/unread status to server (explicit endpoint, not toggle ambiguity).
				self.markAsRead(storyId, chapterNumber, chapterId, $button, isCurrentlyRead);
			});
		},

		/**
		 * Initialize share buttons
		 */
		initShareButtons: function() {
			const self = this;

			$(document).on('click', '.fictop-button-share', function(e) {
				e.preventDefault();

				const $button = $(this);
				const url = self.getShareUrl($button);
				const title = self.getShareTitle($button);
				const text = self.getShareText($button);
				const shareData = { url: url };
				if (title) {
					shareData.title = title;
				}
				if (text) {
					shareData.text = text;
				}

				// Prevent double-click
				if ($button.hasClass('loading')) {
					return;
				}

				if (typeof navigator.share === 'function') {
					const compatibleShareData = self.getCompatibleShareData(shareData);
					if (!compatibleShareData) {
						self.copyToClipboard(url, $button);
						return;
					}

					self.attemptNativeShare(compatibleShareData, url, $button);
					return;
				}

				self.copyToClipboard(url, $button);
			});
		},

		/**
		 * Pick a share payload the current browser reports as shareable.
		 */
		getCompatibleShareData: function(shareData) {
			if (typeof navigator.canShare !== 'function') {
				return shareData;
			}

			if (navigator.canShare(shareData)) {
				return shareData;
			}

			const titleAndUrlData = { url: shareData.url };
			if (shareData.title) {
				titleAndUrlData.title = shareData.title;
			}
			if (navigator.canShare(titleAndUrlData)) {
				return titleAndUrlData;
			}

			const urlOnlyData = { url: shareData.url };
			if (navigator.canShare(urlOnlyData)) {
				return urlOnlyData;
			}

			return null;
		},

		/**
		 * Attempt native share and detect no-op resolves in some desktop environments.
		 */
		attemptNativeShare: function(shareData, fallbackUrl, $button) {
			const self = this;
			const startedAt = Date.now();
			let dialogSignal = false;

			const onBlur = function() {
				dialogSignal = true;
			};
			const onVisibilityChange = function() {
				if (document.visibilityState !== 'visible') {
					dialogSignal = true;
				}
			};

			window.addEventListener('blur', onBlur, true);
			document.addEventListener('visibilitychange', onVisibilityChange, true);

			const cleanup = function() {
				window.removeEventListener('blur', onBlur, true);
				document.removeEventListener('visibilitychange', onVisibilityChange, true);
			};

			navigator.share(shareData).then(function() {
				cleanup();

				const elapsedMs = Date.now() - startedAt;
				const looksLikeNoOp = !dialogSignal && elapsedMs < 120;

				if (looksLikeNoOp) {
					self.copyToClipboard(fallbackUrl, $button);
					return;
				}

				// Don't show success message for native share - the OS handles it
			}).catch(function(err) {
				cleanup();

				if (self.isShareCanceled(err)) {
					return;
				}
				self.copyToClipboard(fallbackUrl, $button);
			});
		},

		/**
		 * Get canonical share URL from button context when available.
		 */
		getShareUrl: function($button) {
			const contextUrl = String($button.attr('data-share-url') || '').trim();
			if (contextUrl) {
				return contextUrl;
			}

			const canonicalLink = document.querySelector('link[rel="canonical"]');
			if (canonicalLink && canonicalLink.href) {
				return canonicalLink.href;
			}

			return window.location.href;
		},

		/**
		 * Get share title from button context.
		 */
		getShareTitle: function($button) {
			const contextTitle = String($button.attr('data-share-title') || '').trim();
			if (contextTitle) {
				return contextTitle;
			}

			return document.title || '';
		},

		/**
		 * Get optional share text from button context.
		 */
		getShareText: function($button) {
			return String($button.attr('data-share-text') || '').trim();
		},

		/**
		 * Detect user-cancelled native share attempts.
		 */
		isShareCanceled: function(err) {
			if (!err) {
				return false;
			}

			const name = String(err.name || '').toLowerCase();
			const message = String(err.message || '').toLowerCase();
			return name === 'aborterror' || message.indexOf('cancel') !== -1 || message.indexOf('aborted') !== -1;
		},

		/**
		 * Copy URL to clipboard
		 */
		copyToClipboard: function(url, $button) {
			const self = this;

			if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
				navigator.clipboard.writeText(url).then(function() {
					self.showSuccess($button, self.strings.copiedLink || 'Copied link.');
				}).catch(function(err) {
					self.showPromptCopy(url, $button);
				});
				return;
			}

			self.showPromptCopy(url, $button);
		},

		/**
		 * Legacy copy fallback via execCommand, then manual prompt as last resort.
		 */
		showPromptCopy: function(url, $button) {
			const $temp = $('<textarea readonly></textarea>')
				.val(url)
				.css({
					position: 'fixed',
					top: '0',
					left: '-9999px',
					opacity: '0'
				})
				.appendTo('body');

			$temp.trigger('focus');
			$temp.trigger('select');

			let copied = false;

			try {
				copied = document.execCommand('copy');
				if (copied) {
					this.showSuccess($button, this.strings.copiedLink || 'Copied link.');
				}
			} catch (err) {
			}

			if (!copied) {
				const promptText = this.strings.copyThisLinkPrompt || 'Copy this link:';
				alert(promptText + '\n\n' + url);
			}

			$temp.remove();
		},

	/**
	 * Initialize report buttons
	 */
	initReportButtons: function() {
		const self = this;

		this.refreshReportButtons();

		$(document).on('click', '.fictop-report-button', function(e) {
			e.preventDefault();

			const $button = $(this);
			const contentId = $button.data('content-id');
			const reportType = $button.data('report-type');

			// Prevent double-click
			if ($button.hasClass('loading') || $button.prop('disabled')) {
				return;
			}

			if (!contentId || !reportType) {
				self.showError($button, self.strings.error);
				return;
			}

			if (self.isReportLocked($button)) {
				self.showError($button, self.strings.reportAlreadySubmitted || self.strings.error);
				self.applyReportButtonState($button);
				return;
			}

			self.openReportModal(contentId, reportType, $button);
		});

		$(document).on('click', '.fictop-report-cancel', function(e) {
			e.preventDefault();
			self.closeReportModal();
		});

		$(document).on('click', '#fictop-report-modal .fictop-modal-close, #fictop-report-modal .fictop-modal-overlay', function(e) {
			e.preventDefault();
			self.closeReportModal();
		});

		$(document).on('submit', '#fictop-report-form', function(e) {
			e.preventDefault();

			const $modal = $('#fictop-report-modal');
			const $submitButton = $modal.find('.fictop-report-submit');
			if ($submitButton.prop('disabled')) {
				return;
			}

			const contentId = parseInt($modal.attr('data-content-id'), 10) || 0;
			const reportType = ($modal.attr('data-report-type') || '').toString();
			const reason = ($modal.find('#fictop-report-reason').val() || '').toString();
			const details = ($modal.find('#fictop-report-details').val() || '').toString().trim();

			self.clearReportFormMessage();

			if (!reason) {
				self.showReportFormMessage('error', self.strings.reportReasonRequired || self.strings.error);
				return;
			}

			if ('other' === reason && !details) {
				self.showReportFormMessage('error', self.strings.reportDetailsRequired || self.strings.error);
				return;
			}

			self.submitReport(contentId, reportType, reason, details, $modal.data('triggerButton'));
		});
	},

	getReportRevision: function($button) {
		if (!$button || !$button.length) {
			return '';
		}
		return String($button.attr('data-report-revision') || '').trim();
	},

	isReportLocked: function($button) {
		if (!$button || !$button.length) {
			return false;
		}

		const contentId = parseInt($button.attr('data-content-id'), 10) || 0;
		const reportType = String($button.attr('data-report-type') || '').trim();
		const revision = this.getReportRevision($button);

		if (!contentId || !reportType || !revision) {
			return false;
		}

		return FictopReportStore.isReported(reportType, contentId, revision);
	},

	applyReportButtonState: function($button) {
		if (!$button || !$button.length) {
			return;
		}

		const isLocked = this.isReportLocked($button);
		$button.toggleClass('fictop-report-button-reported', isLocked);
		$button.prop('disabled', isLocked);
		$button.attr('aria-disabled', isLocked ? 'true' : 'false');

		const $text = $button.find('.fictop-button-text');
		if ($text.length) {
			$text.text(isLocked ? (this.strings.reportedState || 'Reported') : (this.strings.reportLabel || 'Report'));
		}
	},

	refreshReportButtons: function(reportType, contentId) {
		let selector = '.fictop-report-button';
		if (reportType && contentId) {
			selector += '[data-report-type="' + String(reportType) + '"][data-content-id="' + parseInt(contentId, 10) + '"]';
		}

		const self = this;
		$(selector).each(function() {
			const $button = $(this);
			const revision = self.getReportRevision($button);
			if (revision) {
				FictopReportStore.clearStaleRevision(
					String($button.attr('data-report-type') || '').trim(),
					parseInt($button.attr('data-content-id'), 10) || 0,
					revision
				);
			}
			self.applyReportButtonState($button);
		});
	},

	openReportModal: function(contentId, reportType, $button) {
		const $modal = $('#fictop-report-modal');
		if (!$modal.length) {
			this.showError($button, this.strings.error);
			return;
		}

		$modal.attr('data-content-id', parseInt(contentId, 10) || 0);
		$modal.attr('data-report-type', (reportType || '').toString());
		$modal.data('triggerButton', $button);
		$modal.find('#fictop-report-form')[0].reset();
		this.clearReportFormMessage();
		$modal.fadeIn(200).attr('aria-hidden', 'false');
		$('body').css('overflow', 'hidden');

		setTimeout(function() {
			$modal.find('#fictop-report-reason').trigger('focus');
		}, 220);
	},

	closeReportModal: function() {
		const $modal = $('#fictop-report-modal');
		if (!$modal.length) {
			return;
		}

		$modal.fadeOut(200).attr('aria-hidden', 'true');
		$('body').css('overflow', 'auto');
		this.clearReportFormMessage();
		$modal.removeAttr('data-content-id data-report-type');
		$modal.removeData('triggerButton');
	},

	showReportFormMessage: function(type, message) {
		const $message = $('#fictop-report-modal .fictop-report-form-message');
		if (!$message.length) {
			return;
		}

		$message
			.removeClass('success error')
			.addClass(type)
			.text(message || '')
			.show();
	},

	clearReportFormMessage: function() {
		const $message = $('#fictop-report-modal .fictop-report-form-message');
		$message.removeClass('success error').text('').hide();
	},

	/**
	 * Initialize login-required buttons (show balloon on hover)
	 */
	initLoginRequiredButtons: function() {
		// Show balloon on mouseenter for disabled buttons with login message
		$(document).on('mouseenter', '.fictop-button.requires-login', function() {
			const $button = $(this);
			const message = $button.data('login-message');

			if (message && typeof BalloonNotification !== 'undefined') {
				BalloonNotification.show(message, 'info');
			}
		});

		// Hide balloon on mouseleave
		$(document).on('mouseleave', '.fictop-button.requires-login', function() {
			if (typeof BalloonNotification !== 'undefined') {
				BalloonNotification.hide();
			}
		});

		// Prevent click on disabled buttons
		$(document).on('click', '.fictop-button.requires-login', function(e) {
			e.preventDefault();
			e.stopPropagation();
			return false;
		});
	},

		/**
		 * Submit rating to server
		 */
		submitRating: function(chapterId, rating, $widget) {
			const self = this;

			$widget.addClass('loading');
			const payload = {
				action: 'fictop_record_interaction',
				nonce: this.config.nonce,
				chapter_id: chapterId,
				type: 'rating',
				value: rating
			};
			if (!this.config.isLoggedIn) {
				const anonymousUuid = this.getAnonymousUuid();
				if (anonymousUuid) {
					payload.anonymous_uuid = anonymousUuid;
				}
			}

			$.ajax({
				url: this.config.ajaxUrl,
				type: 'POST',
				data: payload,
				success: function(response) {
					if (response.success) {
						// Update stats from server
						if (response.data && response.data.data && response.data.data.stats) {
							self.updateStatsDisplay($widget, {
								rating_average: response.data.data.stats.rating_avg || 0,
								rating_count: response.data.data.stats.rating_count || 0
							});
						} else if (response.data && response.data.data) {
							self.updateStatsDisplay($widget, response.data.data);
						}
						self.showSuccess($widget, response.data.message || self.strings.ratingSubmitted);
					} else {
						// Revert optimistic update
						self.showError($widget, response.data.message || self.strings.error);
					}
				},
				error: function(xhr) {
					self.handleAjaxError(xhr, $widget);
				},
				complete: function() {
					$widget.removeClass('loading');
				}
			});
		},

		/**
		 * Toggle follow on server (supports anonymous via UUID)
		 */
		toggleFollow: function(postId, $button, wasFollowed, email, followType) {
			const self = this;

			$button.addClass('loading');

			const payload = {
				action: 'fictop_toggle_follow',
				nonce: this.config.nonce,
				post_id: postId,
				follow_type: followType || String($button.data('follow-type') || 'post')
			};
			if (!this.config.isLoggedIn) {
				const anonymousUuid = FictopLocalStore.getAnonymousUuid();
				if (anonymousUuid) {
					payload.anonymous_uuid = anonymousUuid;
				}
			}
			if (email) {
				payload.email = email;
			}

			$.ajax({
				url: this.config.ajaxUrl,
				type: 'POST',
				data: payload,
				success: function(response) {
					if (response.success) {
						const isFollowed = response.data.data.is_followed;
						self.updateFollowDisplay($button, isFollowed);
						self.updateBadges();

						// Server-authoritative follow count correction
						if (response.data.data.follow_count !== undefined) {
							$('.fictop-follow-count').each(function() {
								var $el = $(this);
								var count = parseInt(response.data.data.follow_count, 10);
								$el.data('count', count);
								$el.text(fictopFormatCompactMetricCount(count));
							});
						}

						self.showSuccess($button, response.data.message || (isFollowed ? self.strings.followAdded : self.strings.followRemoved));
					} else {
						// Revert optimistic update + localStorage
						self.revertFollowLocal($button, wasFollowed);
						self.updateBadges();
						self.showError($button, response.data.message || self.strings.error);
					}
				},
				error: function(xhr) {
					// Revert optimistic update + localStorage
					self.revertFollowLocal($button, wasFollowed);
					self.handleAjaxError(xhr, $button);
				},
				complete: function() {
					$button.removeClass('loading');
				}
			});
		},

		/**
		 * Revert follow in localStorage and UI on error
		 */
		revertFollowLocal: function($button, wasFollowed) {
			const storyId = parseInt($button.data('story-id'), 10) || 0;
			const chapterId = parseInt($button.data('chapter-id'), 10) || 0;
			// Toggle back to previous state
			FictopLocalStore.toggleFollow(storyId, chapterId);
			this.updateFollowDisplay($button, wasFollowed);
		},

		/**
		 * Persist chapter read status to unified interactions endpoint.
		 * Local state remains the source of truth; sync is best-effort.
		 */
		markAsRead: function(storyId, chapterNumber, chapterId, $button, wasRead) {
			const self = this;
			const desiredReadState = !wasRead;
			const interactionType = desiredReadState ? 'read' : 'remove_read';

			if (!chapterId) {
				return;
			}

			// Anonymous readers are local-only for read/unread state.
			if (!this.config.isLoggedIn) {
				return;
			}

			// Keep offline behavior local-first with no rollback.
			if (typeof navigator !== 'undefined' && navigator.onLine === false) {
				return;
			}

			$button.addClass('loading');

			const payload = {
				action: 'fictop_record_interaction',
				nonce: this.config.nonce,
				chapter_id: chapterId,
				type: interactionType
			};

			$.ajax({
				url: this.config.ajaxUrl,
				type: 'POST',
				data: payload,
				success: function(response) {
					if (response.success) {
						// Keep local desired state; server response for this endpoint does not carry read boolean.
						const isRead = desiredReadState;
						self.updateReadDisplay($button, isRead);
						if (storyId && chapterId) {
							FictopLocalStore.setRead(storyId, chapterId, isRead);
							FictopLocalStore.setReadAutoSuppressed(storyId, chapterId, !isRead);
							if (window.FictopUnifiedInteractions && typeof window.FictopUnifiedInteractions.applyUiFromLocal === 'function') {
								window.FictopUnifiedInteractions.applyUiFromLocal();
							}
						}
					} else {
						// Do not revert local state; treat server sync as best-effort.
					}
				},
				error: function(xhr) {
					// Do not revert local state on network/server failure.
				},
				complete: function() {
					$button.removeClass('loading');
				}
			});
		},

	/**
	 * Submit report to server.
	 */
	submitReport: function(contentId, reportType, reason, details, $button) {
		const self = this;
		const postType = this.mapReportTypeToPostType(reportType);
		const reasonLabel = this.getReportReasonLabel(reason);

		if (!postType) {
			self.showReportFormMessage('error', self.strings.error);
			return;
		}

		if ($button && $button.length) {
			$button.addClass('loading');
		}
		$('#fictop-report-modal .fictop-report-submit').prop('disabled', true);

		if (!this.config.isLoggedIn) {
			if (!this.config.allowAnonymousReports) {
				self.showReportFormMessage('error', self.strings.anonymousReportsDisabled || self.strings.loginRequired);
				if ($button && $button.length) {
					$button.removeClass('loading');
				}
				$('#fictop-report-modal .fictop-report-submit').prop('disabled', false);
				return;
			}

			if (!this.config.reportRecaptchaSiteKey) {
				self.showReportFormMessage('error', self.strings.recaptchaRequired || self.strings.error);
				if ($button && $button.length) {
					$button.removeClass('loading');
				}
				$('#fictop-report-modal .fictop-report-submit').prop('disabled', false);
				return;
			}

			this.getReportRecaptchaToken(
				function(token) {
					if (!token) {
						self.showReportFormMessage('error', self.strings.recaptchaRequired || self.strings.error);
						if ($button && $button.length) {
							$button.removeClass('loading');
						}
						$('#fictop-report-modal .fictop-report-submit').prop('disabled', false);
						return;
					}
					self.submitReportRequest(contentId, reportType, postType, reason, reasonLabel, details, token, $button);
				},
				function(message) {
					self.showReportFormMessage('error', message || self.strings.recaptchaLoadFailed || self.strings.error);
					if ($button && $button.length) {
						$button.removeClass('loading');
					}
					$('#fictop-report-modal .fictop-report-submit').prop('disabled', false);
				}
			);
			return;
		}

		this.submitReportRequest(contentId, reportType, postType, reason, reasonLabel, details, '', $button);
	},

	mapReportTypeToPostType: function(reportType) {
		switch ((reportType || '').toString()) {
			case 'story':
				return 'fictopolis_story';
			case 'chapter':
				return 'fictopolis_chapter';
			case 'collection':
				return 'fictop_collection';
			case 'comment':
				return 'comment';
			default:
				return '';
		}
	},

	getReportReasonLabel: function(reason) {
		switch ((reason || '').toString()) {
			case 'spam':
				return __('Spam', 'fictopolis');
			case 'harassment':
				return __('Harassment or Bullying', 'fictopolis');
			case 'inappropriate':
				return __('Inappropriate Content', 'fictopolis');
			case 'copyright':
				return __('Copyright Violation', 'fictopolis');
			case 'other':
				return __('Other', 'fictopolis');
			default:
				return '';
		}
	},

	logReportActivity: function(reportType, reasonLabel, $button) {
		if (!this.config.isLoggedIn || typeof window.FictopRecentActivity === 'undefined' || typeof window.FictopRecentActivity.log !== 'function') {
			return;
		}

		const pageContext = typeof window.FictopRecentActivity.getPageContext === 'function'
			? window.FictopRecentActivity.getPageContext()
			: null;
		const data = {
			reportTargetType: String(reportType || '').trim(),
			reasonLabel: String(reasonLabel || '').trim(),
			contentLabel: $button && $button.length ? String($button.attr('data-report-content-label') || '').trim() : ''
		};

		if (pageContext) {
			data.storyTitle = pageContext.storyTitle || '';
			data.storyUrl = pageContext.storyUrl || '';
			data.chapterTitle = pageContext.chapterTitle || '';
			data.chapterUrl = pageContext.chapterUrl || '';
		}

		window.FictopRecentActivity.log('report', data);
	},

	submitReportRequest: function(contentId, reportType, postType, reason, reasonLabel, details, recaptchaToken, $button) {
		const self = this;
		const anonymousUuid = this.config.isLoggedIn ? '' : FictopLocalStore.getAnonymousUuid();

		$.ajax({
			url: this.config.ajaxUrl,
			type: 'POST',
			data: {
				action: 'fictop_report_content',
				nonce: this.config.nonce,
				post_id: contentId,
				post_type: postType,
				reason: reason,
				details: details,
				recaptcha_token: recaptchaToken,
				anonymous_uuid: anonymousUuid
			},
			success: function(response) {
				if (response.success) {
					if ($button && $button.length) {
						FictopReportStore.markReported(
							reportType,
							contentId,
							self.getReportRevision($button),
							{
								reasonLabel: reasonLabel
							}
						);
						self.refreshReportButtons(reportType, contentId);
						self.logReportActivity(reportType, reasonLabel, $button);
					}
					self.closeReportModal();
					if ($button && $button.length) {
						self.showSuccess($button, response.data.message || self.strings.reportSubmitted || 'Report submitted successfully. Thank you!');
					}
				} else {
					self.showReportFormMessage('error', response.data.message || self.strings.error);
				}
			},
			error: function(xhr) {
				let message = self.strings.error;
				if (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
					message = xhr.responseJSON.data.message;
				}
				self.showReportFormMessage('error', message);
			},
			complete: function() {
				if ($button && $button.length) {
					$button.removeClass('loading');
				}
				$('#fictop-report-modal .fictop-report-submit').prop('disabled', false);
			}
		});
	},

	ensureReportRecaptchaScript: function(onReady, onError) {
		const self = this;

		if (typeof window.grecaptcha !== 'undefined' && typeof window.grecaptcha.render === 'function') {
			onReady();
			return;
		}

		this.reportRecaptchaScriptQueue.push({
			onReady: onReady,
			onError: onError
		});

		if (this.reportRecaptchaScriptLoading) {
			return;
		}

		this.reportRecaptchaScriptLoading = true;
		window.fictopReportRecaptchaOnLoad = function() {
			self.reportRecaptchaScriptLoading = false;
			const queue = self.reportRecaptchaScriptQueue.slice(0);
			self.reportRecaptchaScriptQueue = [];
			for (let i = 0; i < queue.length; i++) {
				queue[i].onReady();
			}
		};

		const script = document.createElement('script');
		script.src = 'https://www.google.com/recaptcha/api.js?onload=fictopReportRecaptchaOnLoad&render=explicit';
		script.async = true;
		script.defer = true;
		script.onerror = function() {
			self.reportRecaptchaScriptLoading = false;
			const queue = self.reportRecaptchaScriptQueue.slice(0);
			self.reportRecaptchaScriptQueue = [];
			for (let i = 0; i < queue.length; i++) {
				if (typeof queue[i].onError === 'function') {
					queue[i].onError(self.strings.recaptchaLoadFailed || self.strings.error);
				}
			}
		};
		document.head.appendChild(script);
	},

	getReportRecaptchaToken: function(onToken, onError) {
		const self = this;

		this.ensureReportRecaptchaScript(
			function() {
				if (typeof window.grecaptcha === 'undefined' || typeof window.grecaptcha.render !== 'function') {
					if (typeof onError === 'function') {
						onError(self.strings.recaptchaLoadFailed || self.strings.error);
					}
					return;
				}

				if (null === self.reportRecaptchaWidgetId) {
					let $container = $('#fictop-report-recaptcha-container');
					if (!$container.length) {
						$container = $('<div id="fictop-report-recaptcha-container" style="position:absolute;left:-9999px;top:-9999px;"></div>');
						$('body').append($container);
					}

					self.reportRecaptchaWidgetId = window.grecaptcha.render($container[0], {
						sitekey: self.config.reportRecaptchaSiteKey,
						size: 'invisible',
						callback: function(token) {
							if (typeof self.reportRecaptchaPendingCallback === 'function') {
								const callback = self.reportRecaptchaPendingCallback;
								self.reportRecaptchaPendingCallback = null;
								self.reportRecaptchaPendingErrorCallback = null;
								callback(token);
							}
						},
						'error-callback': function() {
							if (typeof self.reportRecaptchaPendingErrorCallback === 'function') {
								const errorCallback = self.reportRecaptchaPendingErrorCallback;
								self.reportRecaptchaPendingCallback = null;
								self.reportRecaptchaPendingErrorCallback = null;
								errorCallback(self.strings.recaptchaLoadFailed || self.strings.error);
							}
						},
						'expired-callback': function() {
							if (typeof self.reportRecaptchaPendingErrorCallback === 'function') {
								const errorCallback = self.reportRecaptchaPendingErrorCallback;
								self.reportRecaptchaPendingCallback = null;
								self.reportRecaptchaPendingErrorCallback = null;
								errorCallback(self.strings.recaptchaRequired || self.strings.error);
							}
						}
					});
				}

				self.reportRecaptchaPendingCallback = onToken;
				self.reportRecaptchaPendingErrorCallback = onError;
				window.grecaptcha.execute(self.reportRecaptchaWidgetId);
			},
			function(message) {
				if (typeof onError === 'function') {
					onError(message || self.strings.recaptchaLoadFailed || self.strings.error);
				}
			}
		);
	},

		/**
		 * Update rating display (optimistic)
		 */
		updateRatingDisplay: function($widget, rating) {
			$widget.find('.star').each(function() {
				const $star = $(this);
				const starRating = $star.data('rating');

				// Remove hover preview class
				$star.removeClass('hover-preview');

				// Update star character based on rating
				if (starRating <= rating) {
					$star.text('★'); // Filled star (U+2605)
					$star.addClass('filled').removeClass('empty');
				} else {
					$star.text('☆'); // Empty star (U+2606)
					$star.addClass('empty').removeClass('filled');
				}
			});

			$widget.attr('data-user-rating', rating);
		},

		/**
		 * Update follow display (optimistic)
		 */
		updateFollowDisplay: function($button, isFollowed, options) {
			var settings = options || {};
			var shouldAnimate = !!settings.animate;
			var wasFollowed = $button.hasClass('fictop-button-followed');

			if (isFollowed) {
				$button.addClass('fictop-button-followed');
				$button.find('.follow-text').text($button.data('followed-text') || 'Followed');
			} else {
				$button.removeClass('fictop-button-followed');
				$button.find('.follow-text').text($button.data('follow-text') || 'Follow');
			}

			if (shouldAnimate && !wasFollowed && isFollowed) {
				this.animateBookmarkHeart($button);
			}
		},

		/**
		 * Play a heartbeat animation when a follow/bookmark is activated.
		 */
		animateBookmarkHeart: function($button) {
			var $hearts = $button.find('.fictop-button-icon .dashicons-heart, .fictop-icon .dashicons-heart');
			// Fallback for templates that use a non-dashicon symbol (for example, legacy star icons).
			var $targets = $hearts.length ? $hearts : $button.find('.fictop-button-icon, .fictop-icon').first();
			if (!$targets.length) {
				return;
			}

			$targets.each(function() {
				var icon = this;
				icon.classList.remove('fictop-heart-beat');
				void icon.offsetWidth;
				icon.classList.add('fictop-heart-beat');
			});
		},

		/**
		 * Update read display (toggle)
		 */
		getReadIconHtml: function() {
			return '<span class="fictop-read-check" aria-hidden="true">&#10003;</span>';
		},

		updateReadDisplay: function($button, isRead, options) {
			var settings = options || {};
			var shouldAnimate = !!settings.animate;
			var wasRead = $button.hasClass('fictop-button-marked-read') ||
				$button.hasClass('fictop-button-mark-readed') ||
				$button.hasClass('marked-read') ||
				$button.hasClass('is-markredd') ||
				$button.hasClass('read');
			var $icon = $button.find('.fictop-button-icon, .fictop-icon').first();
			var hasCheckIcon = $icon.find('.fictop-read-check').length > 0;

			if (isRead) {
				$button.addClass('fictop-button-marked-read marked-read is-markredd read');
				$button.removeClass('fictop-button-mark-readed');
				$button.find('.read-text').text($button.data('read-text') || 'Read');
				if (!hasCheckIcon) {
					$icon.html(this.getReadIconHtml());
				}
			} else {
				$button.removeClass('fictop-button-marked-read fictop-button-mark-readed marked-read is-markredd read');
				$button.find('.read-text').text($button.data('unread-text') || 'Mark as Read');
				if (hasCheckIcon || $icon.contents().length) {
					$icon.html('');
				}
			}

			if (shouldAnimate && !wasRead && isRead) {
				this.animateReadConfirm($button);
			}
		},

		animateReadConfirm: function($button) {
			if (!$button || !$button.length) {
				return;
			}

			if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
				return;
			}

			var $icon = $button.find('.fictop-button-icon, .fictop-icon').first();
			if (!$icon.length) {
				return;
			}

			$button.removeClass('fictop-read-confirm');
			$icon.find('.fictop-read-check').removeClass('fictop-read-check-enter');
			void $button.get(0).offsetWidth;
			$button.addClass('fictop-read-confirm');
			$icon.find('.fictop-read-check').addClass('fictop-read-check-enter');

			window.setTimeout(function() {
				$button.removeClass('fictop-read-confirm');
				$icon.find('.fictop-read-check').removeClass('fictop-read-check-enter');
			}, 900);
		},

		/**
		 * Update stats display from server data
		 */
		updateStatsDisplay: function($widget, data) {
			// Update average rating
			if (data.rating_average !== undefined) {
				$widget.find('.fictop-rating-average').text(data.rating_average.toFixed(1));
				$widget.data('avg', data.rating_average);
			}

			// Update count display
			if (data.rating_count !== undefined) {
				const count = parseInt(data.rating_count);
				$widget.data('count', count);
				const $countEl = $widget.find('.fictop-rating-count');

				if (count === 0) {
					$countEl.text(__('(No ratings yet)', 'fictopolis'));
				} else {
					/* translators: %d: number of ratings */
					$countEl.text(sprintf(_n('(%d rating)', '(%d ratings)', count, 'fictopolis'), count));
				}
			}
		},

		/**
		 * Optimistically adjust a count element by a delta (+1 or -1)
		 *
		 * @param {string}   selector  CSS selector for the count element
		 * @param {number}   delta     Amount to adjust (+1 or -1)
		 * @param {function} formatter Function(count) returning display text
		 */
		adjustCount: function(selector, delta, formatter) {
			$(selector).each(function() {
				var $el = $(this);
				var current = parseInt($el.data('count'), 10) || 0;
				var updated = Math.max(0, current + delta);
				fictopSetMetricCountDisplay($el, updated, formatter(updated));
			});
		},

		/**
		 * Handle AJAX errors
		 */
		handleAjaxError: function(xhr, $element) {
			let message = this.strings.error;

			if (xhr.status === 429) {
				message = this.strings.rateLimited;
			} else if (xhr.status === 401) {
				message = this.strings.loginRequired;
			} else if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
				message = xhr.responseJSON.data.message;
			}

			this.showError($element, message);
		},

		/**
		 * Show success message
		 */
		showSuccess: function($element, message) {
			this.showNotification($element, message, 'success');
		},

		/**
		 * Show error message
		 */
		showError: function($element, message) {
			this.showNotification($element, message, 'error');
		},

		/**
		 * Show notification (success or error)
		 */
	showNotification: function($element, message, type) {
		// Use BalloonNotification if available (from fictopolis-frontend.js)
		if (typeof window.BalloonNotification !== 'undefined') {
			window.BalloonNotification.show($element, message, type, Math.max(3000, message.length * 60));
		} else {
			// Fallback: Create inline notification (old behavior)
			// Remove existing notifications
			$element.find('.fictop-notification').remove();

			// Create notification
			const $notification = $('<div></div>')
				.addClass('fictop-notification')
				.addClass('fictop-notification-' + type)
				.text(message);

			// Insert after element
			$element.after($notification);

			// Auto-hide after 3 seconds
			setTimeout(function() {
				$notification.fadeOut(300, function() {
					$(this).remove();
				});
			}, 3000);
		}
	},

		/**
		 * Validate email address
		 */
		validateEmail: function(email) {
			const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
			return regex.test(email);
		}
	};

	const FictopLocalStore = {
		key: 'fictop_interactions',
		uuidKey: 'fictop_anonymous_uuid',

		getAll: function() {
			try {
				const raw = window.localStorage.getItem(this.key);
				if (!raw) {
					return {};
				}
				const parsed = JSON.parse(raw);
				return parsed && typeof parsed === 'object' ? parsed : {};
			} catch (e) {
				return {};
			}
		},

		saveAll: function(data) {
			try {
				window.localStorage.setItem(this.key, JSON.stringify(data || {}));
				return true;
			} catch (e) {
				return false;
			}
		},

		getAnonymousUuid: function() {
			try {
				let existing = window.localStorage.getItem(this.uuidKey);
				if (existing && typeof existing === 'string') {
					existing = existing.trim();
				}
				if (existing) {
					return existing;
				}

				let generated = '';
				if (window.crypto && typeof window.crypto.randomUUID === 'function') {
					generated = window.crypto.randomUUID();
				} else {
					generated = 'anon-' + Date.now() + '-' + Math.random().toString(16).slice(2) + '-' + Math.random().toString(16).slice(2);
				}
				window.localStorage.setItem(this.uuidKey, generated);
				return generated;
			} catch (e) {
				return '';
			}
		},

		makeKey: function(storyId, chapterId) {
			return 'story_' + parseInt(storyId, 10) + '_chapter_' + parseInt(chapterId, 10);
		},

		getCurrentReadRevision: function(storyId, chapterId) {
			var $node = $('[data-story-id="' + parseInt(storyId, 10) + '"][data-chapter-id="' + parseInt(chapterId, 10) + '"][data-read-revision]').first();
			if (!$node.length) {
				return '';
			}

			var revision = $node.attr('data-read-revision');
			return revision ? String(revision) : '';
		},

		normalizeReadEntryForCurrentRevision: function(storyId, chapterId, entry) {
			if (!entry || typeof entry !== 'object') {
				return null;
			}

			var currentRevision = this.getCurrentReadRevision(storyId, chapterId);
			if (!currentRevision) {
				return entry;
			}

			var hasReadState = Object.prototype.hasOwnProperty.call(entry, 'read') ||
				Object.prototype.hasOwnProperty.call(entry, 'read_auto_suppressed') ||
				Object.prototype.hasOwnProperty.call(entry, 'read_revision');

			if (!hasReadState) {
				return entry;
			}

			var entryRevision = entry.read_revision ? String(entry.read_revision) : '';
			if (entryRevision === currentRevision) {
				return entry;
			}

			var normalized = Object.assign({}, entry);
			delete normalized.read;
			delete normalized.read_auto_suppressed;
			delete normalized.read_revision;

			return normalized;
		},

		getChapter: function(storyId, chapterId) {
			const all = this.getAll();
			const key = this.makeKey(storyId, chapterId);
			const entry = all[key] || null;
			if (!entry || typeof entry !== 'object') {
				return entry;
			}

			const normalized = this.normalizeReadEntryForCurrentRevision(storyId, chapterId, entry);
			if (normalized !== entry) {
				if (normalized && Object.keys(normalized).length) {
					all[key] = normalized;
				} else {
					delete all[key];
				}
				this.saveAll(all);
			}

			return normalized;
		},

		setChapter: function(storyId, chapterId, entry) {
			const all = this.getAll();
			const key = this.makeKey(storyId, chapterId);
			all[key] = entry || {};
			return this.saveAll(all);
		},

		hasViewed: function(storyId, chapterId) {
			const entry = this.getChapter(storyId, chapterId);
			return !!(entry && entry.view);
		},

		recordView: function(storyId, chapterId) {
			const entry = this.getChapter(storyId, chapterId) || {};
			entry.timestamp = Date.now();
			entry.view = true;
			this.setChapter(storyId, chapterId, entry);
			return entry;
		},

		toggleLike: function(storyId, chapterId) {
			const entry = this.getChapter(storyId, chapterId) || {};
			const next = !entry.like;
			entry.like = next;
			if (next) {
				delete entry.dislike;
			}
			if (!next) {
				delete entry.like;
			}
			entry.timestamp = Date.now();
			this.setChapter(storyId, chapterId, entry);
			return entry;
		},

		toggleDislike: function(storyId, chapterId) {
			const entry = this.getChapter(storyId, chapterId) || {};
			const next = !entry.dislike;
			entry.dislike = next;
			if (next) {
				delete entry.like;
			}
			if (!next) {
				delete entry.dislike;
			}
			entry.timestamp = Date.now();
			this.setChapter(storyId, chapterId, entry);
			return entry;
		},

		setRating: function(storyId, chapterId, rating) {
			const entry = this.getChapter(storyId, chapterId) || {};
			if (rating === null || rating === undefined || rating === '') {
				delete entry.rating;
			} else {
				entry.rating = parseFloat(rating);
			}
			entry.timestamp = Date.now();
			this.setChapter(storyId, chapterId, entry);
			return entry;
		},

		setRead: function(storyId, chapterId, read) {
			const entry = this.getChapter(storyId, chapterId) || {};
			const currentRevision = this.getCurrentReadRevision(storyId, chapterId);
			if (read) {
				entry.read = true;
				if (currentRevision) {
					entry.read_revision = currentRevision;
				}
			} else {
				delete entry.read;
				if (!entry.read_auto_suppressed) {
					delete entry.read_revision;
				}
			}
			entry.timestamp = Date.now();
			this.setChapter(storyId, chapterId, entry);
			return entry;
		},

		setReadAutoSuppressed: function(storyId, chapterId, suppressed) {
			const entry = this.getChapter(storyId, chapterId) || {};
			const currentRevision = this.getCurrentReadRevision(storyId, chapterId);
			if (suppressed) {
				entry.read_auto_suppressed = true;
				if (currentRevision) {
					entry.read_revision = currentRevision;
				}
			} else {
				delete entry.read_auto_suppressed;
				if (!entry.read) {
					delete entry.read_revision;
				}
			}
			entry.timestamp = Date.now();
			this.setChapter(storyId, chapterId, entry);
			return entry;
		},

		isReadAutoSuppressed: function(storyId, chapterId) {
			const entry = this.getChapter(storyId, chapterId) || {};
			return !!entry.read_auto_suppressed;
		},

		toggleFollow: function(storyId, chapterId) {
			const entry = this.getChapter(storyId, chapterId) || {};
			if (entry.follow) {
				delete entry.follow;
			} else {
				entry.follow = true;
			}
			entry.timestamp = Date.now();
			this.setChapter(storyId, chapterId, entry);
			return entry;
		},

		setFollow: function(storyId, chapterId, followed) {
			const entry = this.getChapter(storyId, chapterId) || {};
			if (followed) {
				entry.follow = true;
			} else {
				delete entry.follow;
			}
			entry.timestamp = Date.now();
			this.setChapter(storyId, chapterId, entry);
			return entry;
		},

		isFollowed: function(storyId, chapterId) {
			const entry = this.getChapter(storyId, chapterId);
			return !!(entry && entry.follow);
		},

		mergeFromServer: function(merged, preserveSinceTs) {
			if (!merged || typeof merged !== 'object') {
				return;
			}

			const serverData = merged;
			const hasPreserveTs = Number.isFinite(preserveSinceTs) && preserveSinceTs > 0;

			if (!hasPreserveTs) {
				this.saveAll(serverData);
				return;
			}

			const localData = this.getAll();
			const finalData = Object.assign({}, serverData);

			Object.keys(localData).forEach(function(key) {
				const localEntry = localData[key];
				if (!localEntry || typeof localEntry !== 'object') {
					return;
				}

				const localTs = parseInt(localEntry.timestamp, 10) || 0;
				const serverHasKey = Object.prototype.hasOwnProperty.call(serverData, key);

				// Keep local entries created/updated after sync started to avoid stale overwrite.
				if (!serverHasKey || localTs >= preserveSinceTs) {
					finalData[key] = localEntry;
				}
			});

			this.saveAll(finalData);
		}
	};

	const FictopReportStore = {
		key: 'fictop_report_history',

		getAll: function() {
			try {
				const raw = window.localStorage.getItem(this.key);
				if (!raw) {
					return {};
				}
				const parsed = JSON.parse(raw);
				return parsed && typeof parsed === 'object' ? parsed : {};
			} catch (e) {
				return {};
			}
		},

		saveAll: function(data) {
			try {
				window.localStorage.setItem(this.key, JSON.stringify(data || {}));
				return true;
			} catch (e) {
				return false;
			}
		},

		makeKey: function(reportType, contentId) {
			return String(reportType || '').trim() + '_' + parseInt(contentId, 10);
		},

		getEntry: function(reportType, contentId) {
			const all = this.getAll();
			return all[this.makeKey(reportType, contentId)] || null;
		},

		clearStaleRevision: function(reportType, contentId, revision) {
			const key = this.makeKey(reportType, contentId);
			const all = this.getAll();
			const entry = all[key];
			if (entry && entry.revision && entry.revision !== revision) {
				delete all[key];
				this.saveAll(all);
			}
		},

		isReported: function(reportType, contentId, revision) {
			const entry = this.getEntry(reportType, contentId);
			return !!(entry && entry.revision && revision && entry.revision === revision);
		},

		markReported: function(reportType, contentId, revision, data) {
			if (!reportType || !contentId || !revision) {
				return false;
			}

			const all = this.getAll();
			all[this.makeKey(reportType, contentId)] = {
				revision: revision,
				reasonLabel: data && data.reasonLabel ? String(data.reasonLabel) : '',
				timestamp: Date.now()
			};
			return this.saveAll(all);
		}
	};

	const FictopUnifiedInteractions = {
		init: function() {
			this.config = {
				ajaxUrl: fictopAjax.ajaxUrl || '/wp-admin/admin-ajax.php',
				nonce: fictopAjax.nonce || '',
				isLoggedIn: !!fictopAjax.isLoggedIn,
				needsSync: !!fictopAjax.needsSync,
				enableDislikes: !!fictopAjax.enableDislikes,
				readTracking: fictopAjax.readTracking || {}
			};
			this.interactionLocks = {};
			this.likeDislikeLockMinMs = 700;
			this.likeDislikeLockMaxMs = 5000;
			this._readDebugLastHiddenLogAt = 0;
			this.context = this.detectChapterContext();
			this.readTiming = this.getReadTimingConfig();
			this.activeReadSeconds = 0;
			this.readTimer = null;
			this.anonymousUuid = FictopLocalStore.getAnonymousUuid();

			if (!this.context) {
				return;
			}

			this.applyUiFromLocal();
			this.bindLikeDislike();
			this.bindRating();
			this.initViewTracking();
			this.initReadTracking();
			this.initSyncOnLogin();
			this.bindCrossTabSync();
		},

		detectChapterContext: function() {
			const $allNodes = $('[data-story-id][data-chapter-id]');
			const $chapterNode = $allNodes.filter(function() {
				const storyId = parseInt($(this).data('story-id'), 10);
				const chapterId = parseInt($(this).data('chapter-id'), 10);
				return !!storyId && !!chapterId;
			}).first();
			const $node = $chapterNode.length ? $chapterNode : $allNodes.first();
			if (!$node.length) {
				return null;
			}
			const storyId = parseInt($node.data('story-id'), 10);
			const chapterId = parseInt($node.data('chapter-id'), 10);
			if (!storyId || !chapterId) {
				return null;
			}
			return { storyId, chapterId };
		},

		/**
		 * Count words from plain text.
		 *
		 * @param {string} text Input text.
		 * @return {number} Approximate word count.
		 */
		countWordsFromText: function(text) {
			if (typeof text !== 'string') {
				return 0;
			}
			const normalized = text.replace(/\s+/g, ' ').trim();
			if (!normalized) {
				return 0;
			}
			return normalized.split(' ').filter(Boolean).length;
		},

		/**
		 * Build chapter read-timer settings from localized config and chapter content.
		 *
		 * @return {{chapterWordCount:number, wordsPerMinute:number, completionPercent:number, minSeconds:number, maxSeconds:number, estimatedReadSeconds:number, thresholdSeconds:number}}
		 */
		getReadTimingConfig: function() {
			const cfg = (this.config && this.config.readTracking && typeof this.config.readTracking === 'object')
				? this.config.readTracking
				: {};
			const parseNumber = function(value, fallback) {
				const parsed = Number(value);
				return Number.isFinite(parsed) ? parsed : fallback;
			};
			const clamp = function(value, min, max) {
				return Math.min(max, Math.max(min, value));
			};

			const wordsPerMinute = clamp(Math.round(parseNumber(cfg.wordsPerMinute, 220)), 100, 600);
			const completionPercent = clamp(parseNumber(cfg.completionPercent, 0.5), 0.05, 1);
			const minSeconds = clamp(Math.round(parseNumber(cfg.minSeconds, 20)), 5, 600);
			const maxSeconds = clamp(Math.round(parseNumber(cfg.maxSeconds, 480)), minSeconds, 1800);

			let chapterWordCount = Math.max(0, Math.round(parseNumber(cfg.chapterWordCount, 0)));
			if (chapterWordCount <= 0) {
				const $content = $('.fictop-chapter-content[itemprop="text"], .fictop-chapter-content').first();
				if ($content.length) {
					chapterWordCount = this.countWordsFromText($content.text());
				}
			}

			const estimatedReadSeconds = chapterWordCount > 0
				? Math.ceil((chapterWordCount / wordsPerMinute) * 60)
				: 120;
			const thresholdSeconds = clamp(
				Math.ceil(estimatedReadSeconds * completionPercent),
				minSeconds,
				maxSeconds
			);

			return {
				chapterWordCount: chapterWordCount,
				wordsPerMinute: wordsPerMinute,
				completionPercent: completionPercent,
				minSeconds: minSeconds,
				maxSeconds: maxSeconds,
				estimatedReadSeconds: estimatedReadSeconds,
				thresholdSeconds: thresholdSeconds
			};
		},

		initViewTracking: function() {
			if (!this.context) {
				return;
			}
			const self = this;
			const storyId = this.context.storyId;
			const chapterId = this.context.chapterId;
			if (FictopLocalStore.hasViewed(storyId, chapterId)) {
				return;
			}
			FictopLocalStore.recordView(storyId, chapterId);

			// Optimistic view count update (+1)
			this.adjustCount('.fictop-view-count', 1, function(count) {
				return fictopFormatViewCountText(count);
			});

			$.post(this.config.ajaxUrl, {
				action: 'fictop_record_view',
				nonce: this.config.nonce,
				chapter_id: chapterId,
				story_id: storyId
			}).done(function(response) {
				// Correct with server value if available
				if (response && response.data && response.data.data && response.data.data.stats) {
					self.applyStatsToCountElements(response.data.data.stats);
				}
			});
		},

		initReadTracking: function() {
			if (!this.context) {
				return;
			}
			const entry = FictopLocalStore.getChapter(this.context.storyId, this.context.chapterId) || {};
			if (entry.read_auto_suppressed) {
				return;
			}
			if (entry.read) {
				return;
			}
			const readTiming = this.readTiming || this.getReadTimingConfig();
			const thresholdSeconds = Math.max(1, parseInt(readTiming.thresholdSeconds, 10) || 120);
			const self = this;
			this.readTimer = window.setInterval(function() {
				if (document.hidden) {
					const now = Date.now();
					if (!self._readDebugLastHiddenLogAt || (now - self._readDebugLastHiddenLogAt) >= 5000) {
						self._readDebugLastHiddenLogAt = now;
					}
					return;
				}
				self.activeReadSeconds += 1;
				if (self.activeReadSeconds === 1 || self.activeReadSeconds % 10 === 0 || self.activeReadSeconds >= Math.max(1, thresholdSeconds - 5)) {
				}
				if (self.activeReadSeconds < thresholdSeconds) {
					return;
				}
				window.clearInterval(self.readTimer);
				self.readTimer = null;
				FictopLocalStore.setRead(self.context.storyId, self.context.chapterId, true);
				FictopLocalStore.setReadAutoSuppressed(self.context.storyId, self.context.chapterId, false);
				self.applyUiFromLocal({ animateRead: true });
				if (self.config.isLoggedIn) {
					self.postInteraction('read');
				}
			}, 1000);
		},

		bindLikeDislike: function() {
			const self = this;
			$(document).on('click', '.fictop-like-button[data-story-id][data-chapter-id], .fictop-button-like[data-story-id][data-chapter-id]', function(e) {
				e.preventDefault();
				const $clickedButton = $(this);
				const storyId = parseInt($(this).data('story-id'), 10);
				const chapterId = parseInt($(this).data('chapter-id'), 10);
				if (!storyId || !chapterId) {
					return;
				}
				const lockKey = self.getChapterInteractionLockKey(storyId, chapterId);
				if (self.isChapterInteractionLocked(lockKey)) {
					return;
				}
				const lockStartedAt = Date.now();
				self.lockChapterInteraction(lockKey, storyId, chapterId);

				const beforeEntry = self.cloneInteractionEntry(FictopLocalStore.getChapter(storyId, chapterId) || {});
				const beforeReaction = self.getReactionFromEntry(beforeEntry);
				const entry = FictopLocalStore.toggleLike(storyId, chapterId);
				const afterReaction = self.getReactionFromEntry(entry);
				self.applyUiFromLocal();
				self.applyReactionCountTransition(beforeReaction, afterReaction);

				if ('like' !== beforeReaction && 'like' === afterReaction) {
					try {
						self.playLikeConfetti($clickedButton);
					} catch (err) {
					}
				}

				const request = self.postInteraction(
					entry.like ? 'like' : 'remove_like',
					null,
					chapterId,
					{
						storyId: storyId,
						chapterId: chapterId,
						beforeEntry: beforeEntry,
						beforeReaction: beforeReaction,
						afterReaction: afterReaction
					}
				);
				const releaseLock = function() {
					const elapsed = Date.now() - lockStartedAt;
					const waitMs = Math.max(0, self.likeDislikeLockMinMs - elapsed);
					window.setTimeout(function() {
						self.unlockChapterInteraction(lockKey, storyId, chapterId);
					}, waitMs);
				};

				if (request && typeof request.always === 'function') {
					request.always(releaseLock);
				} else {
					releaseLock();
				}
			});

			$(document).on('click', '.fictop-dislike-button[data-story-id][data-chapter-id], .fictop-button-dislike[data-story-id][data-chapter-id]', function(e) {
				e.preventDefault();
				if (!self.config.enableDislikes) {
					return;
				}
				const $clickedButton = $(this);
				const storyId = parseInt($(this).data('story-id'), 10);
				const chapterId = parseInt($(this).data('chapter-id'), 10);
				if (!storyId || !chapterId) {
					return;
				}
				const lockKey = self.getChapterInteractionLockKey(storyId, chapterId);
				if (self.isChapterInteractionLocked(lockKey)) {
					return;
				}
				const lockStartedAt = Date.now();
				self.lockChapterInteraction(lockKey, storyId, chapterId);

				const beforeEntry = self.cloneInteractionEntry(FictopLocalStore.getChapter(storyId, chapterId) || {});
				const beforeReaction = self.getReactionFromEntry(beforeEntry);
				const entry = FictopLocalStore.toggleDislike(storyId, chapterId);
				const afterReaction = self.getReactionFromEntry(entry);
				self.applyUiFromLocal();
				self.applyReactionCountTransition(beforeReaction, afterReaction);

				if ('dislike' !== beforeReaction && 'dislike' === afterReaction) {
					try {
						self.playDislikeGloom($clickedButton);
					} catch (err) {
					}
				}

				const request = self.postInteraction(
					entry.dislike ? 'dislike' : 'remove_dislike',
					null,
					chapterId,
					{
						storyId: storyId,
						chapterId: chapterId,
						beforeEntry: beforeEntry,
						beforeReaction: beforeReaction,
						afterReaction: afterReaction
					}
				);
				const releaseLock = function() {
					const elapsed = Date.now() - lockStartedAt;
					const waitMs = Math.max(0, self.likeDislikeLockMinMs - elapsed);
					window.setTimeout(function() {
						self.unlockChapterInteraction(lockKey, storyId, chapterId);
					}, waitMs);
				};

				if (request && typeof request.always === 'function') {
					request.always(releaseLock);
				} else {
					releaseLock();
				}
			});
		},

		/**
		 * Lightweight confetti burst for like actions.
		 */
		playLikeConfetti: function($button) {
			if (!$button || !$button.length) {
				return;
			}

			if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
				return;
			}

			var anchor = this.getButtonEffectAnchor($button);
			if (!anchor) {
				return;
			}
			var $host = anchor.$host;
			$host.find('.fictop-like-confetti-burst').remove();

			var palette = ['#ff4d6d', '#ffb703', '#3ec1d3', '#7bd389', '#9b5de5', '#f15bb5', '#00bbf9'];
			var pieceCount = 18;
			var $burst = $('<span class="fictop-like-confetti-burst" aria-hidden="true"></span>');
			$burst.css({
				'--fictop-origin-x': anchor.x.toFixed(1) + 'px',
				'--fictop-origin-y': anchor.y.toFixed(1) + 'px'
			});

			for (var i = 0; i < pieceCount; i++) {
				var angle = (Math.PI * 2 * i) / pieceCount + ((Math.random() - 0.5) * 0.35);
				var distance = 30 + Math.random() * 26;
				var x = Math.cos(angle) * distance;
				var y = (Math.sin(angle) * distance) - (18 + Math.random() * 24);
				var rotation = (-260 + Math.random() * 520).toFixed(0) + 'deg';
				var delay = (Math.random() * 120).toFixed(0) + 'ms';
				var size = (5 + Math.random() * 5).toFixed(1) + 'px';
				var color = palette[Math.floor(Math.random() * palette.length)];
				var shape = Math.random() < 0.25 ? '50%' : '2px';

				var $piece = $('<span class="fictop-like-confetti-piece"></span>');
				$piece.css({
					'--fictop-confetti-x': x.toFixed(1) + 'px',
					'--fictop-confetti-y': y.toFixed(1) + 'px',
					'--fictop-confetti-rot': rotation,
					'--fictop-confetti-delay': delay,
					'--fictop-confetti-size': size,
					'--fictop-confetti-color': color,
					'--fictop-confetti-radius': shape
				});

				$burst.append($piece);
			}

			$host.append($burst);

			window.setTimeout(function() {
				$burst.remove();
			}, 1400);
		},

		animateDislikeDeflate: function($iconTarget) {
			if (!$iconTarget || !$iconTarget.length) {
				return;
			}

			$iconTarget.removeClass('fictop-dislike-icon-deflate');
			void $iconTarget.get(0).offsetWidth;
			$iconTarget.addClass('fictop-dislike-icon-deflate');

			window.setTimeout(function() {
				$iconTarget.removeClass('fictop-dislike-icon-deflate');
			}, 640);
		},

		/**
		 * Dark gloomy drip effect for dislike actions.
		 */
		playDislikeGloom: function($button) {
			if (!$button || !$button.length) {
				return;
			}

			if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
				return;
			}

			var anchor = this.getButtonEffectAnchor($button);
			if (!anchor) {
				return;
			}
			var $host = anchor.$host;
			this.animateDislikeDeflate(anchor.$icon || $host);
			$host.find('.fictop-dislike-gloom-burst').remove();

			var palette = ['#1b1f2a', '#232834', '#2b3140', '#343b49', '#3d4452', '#4a5260'];
			var dropCount = 9;
			var $burst = $('<span class="fictop-dislike-gloom-burst" aria-hidden="true"></span>');
			$burst.css({
				'--fictop-origin-x': anchor.x.toFixed(1) + 'px',
				'--fictop-origin-y': anchor.y.toFixed(1) + 'px'
			});

			for (var i = 0; i < dropCount; i++) {
				var driftXValue = (Math.random() * 14) - 7;
				var fallYValue = 38 + (Math.random() * 28);
				var driftX = driftXValue.toFixed(1) + 'px';
				var fallY = fallYValue.toFixed(1) + 'px';
				var midX = (driftXValue * 0.28).toFixed(1) + 'px';
				var midY = (fallYValue * 0.34).toFixed(1) + 'px';
				var tilt = ((Math.random() * 26) - 13).toFixed(1) + 'deg';
				var midTilt = (parseFloat(tilt) * 0.7).toFixed(1) + 'deg';
				var delay = (Math.random() * 140).toFixed(0) + 'ms';
				var width = (3.2 + Math.random() * 2.4).toFixed(1) + 'px';
				var height = (9 + Math.random() * 6).toFixed(1) + 'px';
				var duration = (760 + Math.random() * 220).toFixed(0) + 'ms';
				var color = palette[Math.floor(Math.random() * palette.length)];
				var dropRadius = Math.random() < 0.7 ? '999px 999px 66% 66%' : '4px 4px 58% 58%';

				var $drop = $('<span class="fictop-dislike-gloom-drop"></span>');
				$drop.css({
					'--fictop-gloom-x': driftX,
					'--fictop-gloom-mid-x': midX,
					'--fictop-gloom-mid-fall': midY,
					'--fictop-gloom-mid-tilt': midTilt,
					'--fictop-gloom-fall': fallY,
					'--fictop-gloom-tilt': tilt,
					'--fictop-gloom-delay': delay,
					'--fictop-drop-width': width,
					'--fictop-drop-height': height,
					'--fictop-drop-duration': duration,
					'--fictop-drop-radius': dropRadius,
					'--fictop-gloom-color': color,
					'--fictop-gloom-highlight': 'rgb(132 144 168 / 0.22)'
				});

				$burst.append($drop);
			}

			var wispRise = (6 + Math.random() * 4).toFixed(1) + 'px';
			var wispDrift = ((Math.random() * 6) - 3).toFixed(1) + 'px';
			var wispDuration = (320 + Math.random() * 130).toFixed(0) + 'ms';
			var $wisp = $('<span class="fictop-dislike-sigh-wisp" aria-hidden="true"></span>');
			$wisp.css({
				'--fictop-sigh-rise': wispRise,
				'--fictop-sigh-drift': wispDrift,
				'--fictop-sigh-duration': wispDuration
			});
			$burst.append($wisp);

			$host.append($burst);

			window.setTimeout(function() {
				$burst.remove();
			}, 980);
		},

		/**
		 * Resolve effect origin from the clicked button icon.
		 */
		getButtonEffectAnchor: function($button) {
			if (!$button || !$button.length) {
				return null;
			}

			var $host = $button;
			var $icon = $button.find(
				'.fictop-button-icon .fictop-thumb-svg,' +
				'.fictop-button-icon .dashicons,' +
				'.fictop-button-icon svg,' +
				'.fictop-button-icon,' +
				'.fictop-icon .fictop-thumb-svg,' +
				'.fictop-icon .dashicons,' +
				'.fictop-icon svg,' +
				'.fictop-icon'
			).first();

			var hostNode = $host.get(0);
			if (!hostNode || typeof hostNode.getBoundingClientRect !== 'function') {
				return null;
			}

			$host.addClass('fictop-button-effect-host');
			var hostRect = hostNode.getBoundingClientRect();

			var x = hostRect.width / 2;
			var y = hostRect.height / 2;
			var viewportX = hostRect.left + (hostRect.width / 2);
			var viewportY = hostRect.top + (hostRect.height / 2);

			if ($icon.length && typeof $icon.get(0).getBoundingClientRect === 'function') {
				var iconRect = $icon.get(0).getBoundingClientRect();
				x = (iconRect.left - hostRect.left) + (iconRect.width / 2);
				y = (iconRect.top - hostRect.top) + (iconRect.height / 2);
				viewportX = iconRect.left + (iconRect.width / 2);
				viewportY = iconRect.top + (iconRect.height / 2);
			}

			var $iconTarget = $button.find('.fictop-button-icon, .fictop-icon').first();
			if (!$iconTarget.length) {
				$iconTarget = $icon.length ? $icon : $host;
			}

			return { $host: $host, $icon: $iconTarget, x: x, y: y, viewportX: viewportX, viewportY: viewportY };
		},

		getChapterInteractionLockKey: function(storyId, chapterId) {
			return String(storyId) + ':' + String(chapterId);
		},

		isChapterInteractionLocked: function(lockKey) {
			return !!(this.interactionLocks && this.interactionLocks[lockKey]);
		},

		lockChapterInteraction: function(lockKey, storyId, chapterId) {
			const self = this;
			if (!this.interactionLocks) {
				this.interactionLocks = {};
			}

			// Replace stale lock for same chapter if it exists.
			if (this.interactionLocks[lockKey] && this.interactionLocks[lockKey].timeoutId) {
				window.clearTimeout(this.interactionLocks[lockKey].timeoutId);
			}

			const timeoutId = window.setTimeout(function() {
				self.unlockChapterInteraction(lockKey, storyId, chapterId);
			}, this.likeDislikeLockMaxMs);

			this.interactionLocks[lockKey] = {
				timeoutId: timeoutId,
				storyId: storyId,
				chapterId: chapterId
			};

			this.setLikeDislikeButtonsDisabled(storyId, chapterId, true);
		},

		unlockChapterInteraction: function(lockKey, storyId, chapterId) {
			if (!this.interactionLocks || !this.interactionLocks[lockKey]) {
				this.setLikeDislikeButtonsDisabled(storyId, chapterId, false);
				return;
			}

			const lock = this.interactionLocks[lockKey];
			if (lock.timeoutId) {
				window.clearTimeout(lock.timeoutId);
			}

			delete this.interactionLocks[lockKey];
			this.setLikeDislikeButtonsDisabled(storyId, chapterId, false);
		},

		setLikeDislikeButtonsDisabled: function(storyId, chapterId, disabled) {
			const selector =
				'.fictop-like-button[data-story-id="' + storyId + '"][data-chapter-id="' + chapterId + '"], ' +
				'.fictop-button-like[data-story-id="' + storyId + '"][data-chapter-id="' + chapterId + '"], ' +
				'.fictop-dislike-button[data-story-id="' + storyId + '"][data-chapter-id="' + chapterId + '"], ' +
				'.fictop-button-dislike[data-story-id="' + storyId + '"][data-chapter-id="' + chapterId + '"]';

			const $buttons = $(selector);
			$buttons.prop('disabled', !!disabled);
			$buttons.attr('aria-disabled', disabled ? 'true' : 'false');
		},

		cloneInteractionEntry: function(entry) {
			if (!entry || typeof entry !== 'object') {
				return {};
			}
			try {
				return JSON.parse(JSON.stringify(entry));
			} catch (err) {
				return $.extend({}, entry);
			}
		},

		getReactionFromEntry: function(entry) {
			if (entry && entry.like) {
				return 'like';
			}
			if (entry && entry.dislike) {
				return 'dislike';
			}
			return 'none';
		},

		applyReactionCountTransition: function(fromReaction, toReaction) {
			if (fromReaction === toReaction) {
				return;
			}

			var likeDelta = (toReaction === 'like' ? 1 : 0) - (fromReaction === 'like' ? 1 : 0);
			if (likeDelta !== 0) {
				// Segmented buttons: .like-count
				this.adjustCount('.like-count', likeDelta, function(count) {
					return fictopFormatSegmentedMetricCount(count);
				});
				// Standalone buttons: .like-text
				this.adjustCount('.like-text', likeDelta, function(count) {
					return fictopFormatLikeCountText(count);
				});
			}

			var dislikeDelta = (toReaction === 'dislike' ? 1 : 0) - (fromReaction === 'dislike' ? 1 : 0);
			if (dislikeDelta !== 0) {
				// Segmented buttons: .dislike-count
				this.adjustCount('.dislike-count', dislikeDelta, function(count) {
					return fictopFormatSegmentedMetricCount(count);
				});
				// Standalone buttons: .dislike-text
				this.adjustCount('.dislike-text', dislikeDelta, function(count) {
					return fictopFormatDislikeCountText(count);
				});
			}
		},

		restoreReactionContext: function(context) {
			if (!context || !context.storyId || !context.chapterId) {
				return;
			}

			FictopLocalStore.setChapter(
				context.storyId,
				context.chapterId,
				this.cloneInteractionEntry(context.beforeEntry || {})
			);
			this.applyUiFromLocal();

			if (context.afterReaction && context.beforeReaction) {
				this.applyReactionCountTransition(context.afterReaction, context.beforeReaction);
			}

			this.refreshChapterStats(context.chapterId);
		},

		refreshChapterStats: function(chapterId) {
			const self = this;
			const finalChapterId = parseInt(chapterId, 10) || 0;
			if (!finalChapterId) {
				return;
			}

			$.post(this.config.ajaxUrl, {
				action: 'fictop_get_chapter_stats',
				nonce: this.config.nonce,
				chapter_ids: [finalChapterId]
			}).done(function(response) {
				if (!response || !response.success || !response.data || !response.data.data || !response.data.data.stats) {
					return;
				}

				var statsMap = response.data.data.stats;
				var stats = statsMap[finalChapterId] || statsMap[String(finalChapterId)] || null;
				if (stats) {
					self.applyStatsToCountElements(stats);
				}
			});
		},

		handleReactionRequestFailure: function(context, xhr) {
			this.restoreReactionContext(context);

			if (!xhr) {
				return;
			}
			if (!context || !context.storyId || !context.chapterId) {
				return;
			}

			var $target = $(
				'.fictop-like-button[data-story-id="' + context.storyId + '"][data-chapter-id="' + context.chapterId + '"], ' +
				'.fictop-button-like[data-story-id="' + context.storyId + '"][data-chapter-id="' + context.chapterId + '"], ' +
				'.fictop-dislike-button[data-story-id="' + context.storyId + '"][data-chapter-id="' + context.chapterId + '"], ' +
				'.fictop-button-dislike[data-story-id="' + context.storyId + '"][data-chapter-id="' + context.chapterId + '"]'
			).first();

			if ($target.length) {
				this.handleAjaxError(xhr, $target);
			}
		},

		setRatingGlowOrigin: function($starsEl, $starWrap) {
			if (!$starsEl || !$starsEl.length || !$starWrap || !$starWrap.length) {
				return;
			}

			var starsOffset = $starsEl.offset();
			var starOffset = $starWrap.offset();
			var starsWidth = $starsEl.outerWidth();
			var starWidth = $starWrap.outerWidth();
			if (!starsOffset || !starOffset || !starsWidth || !starWidth) {
				return;
			}

			var centerX = (starOffset.left - starsOffset.left) + (starWidth / 2);
			var percent = (centerX / starsWidth) * 100;
			percent = Math.max(0, Math.min(100, percent));
			$starsEl.css('--fictop-rating-ray-x', percent.toFixed(2) + '%');
		},

		bindRating: function() {
			const self = this;

			$(document).on('mouseenter', '.fictop-rating-stars-half .fictop-star-hit', function() {
				const $hit = $(this);
				const $starsEl = $hit.closest('.fictop-rating-stars-half');
				// Left half of star 1 previews as 0 (remove)
				const isRemoveHit = $hit.hasClass('fictop-star-hit-left') &&
					$hit.closest('.fictop-star-wrap').data('star') == 1;
				const previewValue = isRemoveHit ? 0 : parseFloat($hit.data('value'));
				fictopPreviewStars($starsEl, previewValue);
			});

			$(document).on('mouseleave', '.fictop-rating-stars-half', function() {
				const $starsEl = $(this);
				const savedRating = parseFloat($starsEl.attr('data-rating')) || 0;
				fictopPreviewStars($starsEl, savedRating);
			});

			$(document).on('click', '.fictop-rating-stars-half .fictop-star-hit', function(e) {
				e.preventDefault();
				const $hit = $(this);
				const $starsEl = $hit.closest('.fictop-rating-stars-half');
				const $starWrap = $hit.closest('.fictop-star-wrap');
				const $root = $hit.closest('[data-story-id][data-chapter-id]');
				const storyId = parseInt($root.data('story-id'), 10);
				const chapterId = parseInt($root.data('chapter-id'), 10);
				if (!storyId || !chapterId) {
					return;
				}

				self.setRatingGlowOrigin($starsEl, $starWrap);

				// Left half of star 1 = remove rating
				const isRemoveHit = $hit.hasClass('fictop-star-hit-left') &&
					$hit.closest('.fictop-star-wrap').data('star') == 1;

				var oldEntry = FictopLocalStore.getChapter(storyId, chapterId) || {};
				var oldRating = oldEntry.rating ? parseFloat(oldEntry.rating) : 0;

				if (isRemoveHit) {
					FictopLocalStore.setRating(storyId, chapterId, null);
					self.applyUiFromLocal();
					self.animateRatingGlow(storyId, chapterId);
					self.optimisticRatingUpdate(oldRating, 0);
					self.postInteraction('remove_rating', null, chapterId);
					return;
				}

				const value = parseFloat($hit.data('value'));
				if (!value) {
					return;
				}

				FictopLocalStore.setRating(storyId, chapterId, value);
				self.applyUiFromLocal();
				self.animateRatingGlow(storyId, chapterId);
				self.optimisticRatingUpdate(oldRating, value);
				self.postInteraction('rating', value, chapterId);
			});
		},

		/**
		 * Trigger a subtle glow animation for filled rating stars only.
		 */
		animateRatingGlow: function(storyId, chapterId) {
			if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
				return;
			}

			var selector = '.fictop-rating-widget[data-story-id="' + storyId + '"][data-chapter-id="' + chapterId + '"] .fictop-rating-stars-half';
			var $stars = $(selector);
			if (!$stars.length) {
				return;
			}

			$stars.each(function() {
				var $starsEl = $(this);
				var hasFilledStars = $starsEl.find('.fictop-star-wrap[data-state="full"], .fictop-star-wrap[data-state="half"]').length > 0;
				if (!hasFilledStars) {
					return;
				}

				$starsEl.removeClass('fictop-rating-glow-active');
				void $starsEl.get(0).offsetWidth;
				$starsEl.addClass('fictop-rating-glow-active');

				window.setTimeout(function() {
					$starsEl.removeClass('fictop-rating-glow-active');
				}, 700);
			});
		},

		postInteraction: function(type, value, chapterId, reactionContext) {
			const self = this;
			const finalChapterId = chapterId || (this.context ? this.context.chapterId : 0);
			if (!finalChapterId) {
				return null;
			}
			const payload = {
				action: 'fictop_record_interaction',
				nonce: this.config.nonce,
				chapter_id: finalChapterId,
				type: type
			};
			if (!this.config.isLoggedIn && this.anonymousUuid) {
				payload.anonymous_uuid = this.anonymousUuid;
			}
			if (value !== undefined && value !== null) {
				payload.value = value;
			}
			return $.post(this.config.ajaxUrl, payload)
				.done(function(response) {
					if (!response || !response.success) {
						self.handleReactionRequestFailure(reactionContext || null, null);
						return;
					}

					// Correct counts from server response
					if (response.data && response.data.data && response.data.data.stats) {
						self.applyStatsToCountElements(response.data.data.stats);
					}
				})
				.fail(function(xhr) {
					self.handleReactionRequestFailure(reactionContext || null, xhr);
				});
		},

		initSyncOnLogin: function() {
			const self = this;
			if (!this.config.isLoggedIn) {
				return;
			}
			const syncStartedAt = Date.now();
			const localData = FictopLocalStore.getAll();
			const shouldSync = this.config.needsSync || (localData && Object.keys(localData).length > 0);
			if (!shouldSync) {
				return;
			}
			$.post(this.config.ajaxUrl, {
				action: 'fictop_sync_interactions',
				nonce: this.config.nonce,
				local_data: JSON.stringify(localData),
				anonymous_uuid: this.anonymousUuid || ''
			}).done(function(response) {
				const merged = response && response.data && response.data.data ? response.data.data.merged : null;
				if (merged && typeof merged === 'object') {
					FictopLocalStore.mergeFromServer(merged, syncStartedAt);
					self.applyUiFromLocal();
				}
			});
		},

		bindCrossTabSync: function() {
			const self = this;
			window.addEventListener('storage', function(event) {
				if (event.key !== FictopLocalStore.key) {
					return;
				}
				self.applyUiFromLocal();
			});
		},

		/**
		 * Optimistically adjust a count element by a delta (+1 or -1)
		 *
		 * @param {string}   selector  CSS selector for the count element
		 * @param {number}   delta     Amount to adjust (+1 or -1)
		 * @param {function} formatter Function(count) returning display text
		 */
		adjustCount: function(selector, delta, formatter) {
			$(selector).each(function() {
				var $el = $(this);
				var current = parseInt($el.data('count'), 10) || 0;
				var updated = Math.max(0, current + delta);
				fictopSetMetricCountDisplay($el, updated, formatter(updated));
			});
		},

		/**
		 * Optimistically update rating average and count on all rating widgets
		 *
		 * @param {number} oldRating Previous user rating (0 if new)
		 * @param {number} newRating New user rating
		 */
		optimisticRatingUpdate: function(oldRating, newRating) {
			$('.fictop-rating-widget, .fictop-story-rating-display, .fictop-story-rating').each(function() {
				var $container = $(this);
				var currentAvg = parseFloat($container.data('avg')) || 0;
				var currentCount = parseInt($container.data('count'), 10) || 0;
				var newAvg, newCount;

				if (oldRating > 0) {
					// Changing existing rating: count stays same
					newCount = currentCount;
					if (newCount > 0) {
						newAvg = (currentAvg * currentCount - oldRating + newRating) / newCount;
					} else {
						newAvg = newRating;
						newCount = 1;
					}
				} else {
					// New rating
					newCount = currentCount + 1;
					newAvg = (currentAvg * currentCount + newRating) / newCount;
				}

				newAvg = Math.max(0, Math.min(5, newAvg));

				// Update data attributes
				$container.data('avg', newAvg);
				$container.data('count', newCount);

				// Update display text
				$container.find('.fictop-rating-average').text(newAvg.toFixed(1));
				var $countEl = $container.find('.fictop-rating-count');
				if ($container.hasClass('fictop-story-rating-display')) {
					$countEl.text('(' + newCount + ')');
				} else if (newCount === 0) {
					$countEl.text(__('(No ratings yet)', 'fictopolis'));
				} else {
					/* translators: %d: number of ratings */
					$countEl.text(sprintf(_n('(%d rating)', '(%d ratings)', newCount, 'fictopolis'), newCount));
				}
			});
		},

		/**
		 * Apply authoritative server stats of a chapter to its count elements on the page
		 *
		 * The totals of the story are left alone, because they are not in these stats.
		 *
		 * @param {object} stats Server stats object {views, likes, dislikes, rating_avg, rating_count}
		 */
		applyStatsToCountElements: function(stats) {
			if (!stats) {
				return;
			}

			if (stats.views !== undefined) {
				$('.fictop-view-count[data-chapter-id]').each(function() {
					var $el = $(this);
					var count = parseInt(stats.views, 10);
					fictopSetMetricCountDisplay($el, count, fictopFormatViewCountText(count));
				});
			}

			if (stats.likes !== undefined) {
				// Segmented buttons: .like-count
				$('.like-count').each(function() {
					var $el = $(this);
					var count = parseInt(stats.likes, 10);
					fictopSetMetricCountDisplay($el, count, fictopFormatSegmentedMetricCount(count));
				});
				// Standalone buttons: .like-text
				$('.like-text').each(function() {
					var $el = $(this);
					var count = parseInt(stats.likes, 10);
					fictopSetMetricCountDisplay($el, count, fictopFormatLikeCountText(count));
				});
			}

			if (stats.dislikes !== undefined) {
				// Segmented buttons: .dislike-count
				$('.dislike-count').each(function() {
					var $el = $(this);
					var count = parseInt(stats.dislikes, 10);
					fictopSetMetricCountDisplay($el, count, fictopFormatSegmentedMetricCount(count));
				});
				// Standalone buttons: .dislike-text
				$('.dislike-text').each(function() {
					var $el = $(this);
					var count = parseInt(stats.dislikes, 10);
					fictopSetMetricCountDisplay($el, count, fictopFormatDislikeCountText(count));
				});
			}

			if (stats.follow_count !== undefined) {
				$('.fictop-follow-count').each(function() {
					var $el = $(this);
					var count = parseInt(stats.follow_count, 10);
					$el.data('count', count);
					$el.text(fictopFormatCompactMetricCount(count));
				});
			}

			if (stats.rating_avg !== undefined && stats.rating_count !== undefined) {
				var avg = parseFloat(stats.rating_avg) || 0;
				var rCount = parseInt(stats.rating_count, 10) || 0;
				$('.fictop-rating-widget').each(function() {
					var $c = $(this);
					$c.data('avg', avg);
					$c.data('count', rCount);
					$c.find('.fictop-rating-average').text(avg.toFixed(1));
					var $countEl = $c.find('.fictop-rating-count');
					if (rCount === 0) { $countEl.text(__('(No ratings yet)', 'fictopolis')); }
					else {
					/* translators: %d: number of ratings */
					$countEl.text(sprintf(_n('(%d rating)', '(%d ratings)', rCount, 'fictopolis'), rCount));
				}
				});
			}
		},

		applyUiFromLocal: function(options) {
			if (!this.context) {
				return;
			}
			const settings = options || {};
			const animateRead = !!settings.animateRead;
			const self = this;
			const storyId = this.context.storyId;
			const chapterId = this.context.chapterId;
			const entry = FictopLocalStore.getChapter(storyId, chapterId) || {};
			const hasLocalRead = Object.prototype.hasOwnProperty.call(entry, 'read');
			const hasLocalReadSuppressed = !!entry.read_auto_suppressed;

			$('.fictop-like-button[data-story-id="' + storyId + '"][data-chapter-id="' + chapterId + '"], .fictop-button-like[data-story-id="' + storyId + '"][data-chapter-id="' + chapterId + '"]').toggleClass('fictop-button-liked', !!entry.like);
			$('.fictop-dislike-button[data-story-id="' + storyId + '"][data-chapter-id="' + chapterId + '"], .fictop-button-dislike[data-story-id="' + storyId + '"][data-chapter-id="' + chapterId + '"]').toggleClass('fictop-button-disliked', !!entry.dislike);

			const $readButtons = $('.fictop-mark-read-button[data-story-id="' + storyId + '"][data-chapter-id="' + chapterId + '"], .fictop-button-mark-read[data-story-id="' + storyId + '"][data-chapter-id="' + chapterId + '"]');
			$readButtons.each(function(index) {
				const $btn = $(this);
				const wasRead = $btn.hasClass('fictop-button-marked-read') ||
					$btn.hasClass('fictop-button-mark-readed') ||
					$btn.hasClass('marked-read') ||
					$btn.hasClass('is-markredd') ||
					$btn.hasClass('read');
				const serverRead = wasRead;
				let isRead = false;
				if (hasLocalRead) {
					isRead = !!entry.read;
				} else if (hasLocalReadSuppressed) {
					isRead = false;
				} else {
					isRead = serverRead;
				}
				const $icon = $btn.find('.fictop-button-icon, .fictop-icon').first();
				const hasCheckIcon = $icon.find('.fictop-read-check').length > 0;

				if (isRead) {
					$btn.addClass('fictop-button-marked-read marked-read is-markredd read');
					$btn.removeClass('fictop-button-mark-readed');
					$btn.find('.read-text').text($btn.data('read-text') || 'Read');
					if (!hasCheckIcon) {
						$icon.html('<span class="fictop-read-check" aria-hidden="true">&#10003;</span>');
					}
				} else {
					$btn.removeClass('fictop-button-marked-read fictop-button-mark-readed marked-read is-markredd read');
					$btn.find('.read-text').text($btn.data('unread-text') || 'Mark as Read');
					if (hasCheckIcon || $icon.contents().length) {
						$icon.html('');
					}
				}

				if (animateRead && !wasRead && isRead) {
					self.animateReadConfirm($btn);
				}

				if (index === 0) {
				}
			});
			const effectiveReadState = (hasLocalRead ? !!entry.read : (!hasLocalReadSuppressed && $readButtons.first().hasClass('fictop-button-marked-read')));
			$('.fictop-read-indicator[data-story-id="' + storyId + '"][data-chapter-id="' + chapterId + '"]').toggleClass('fictop-read-indicator-read', effectiveReadState);

			const rating = entry.rating ? parseFloat(entry.rating) : 0;
			$('.fictop-rating-widget[data-story-id="' + storyId + '"][data-chapter-id="' + chapterId + '"] .fictop-rating-stars-half').each(function() {
				fictopPreviewStars($(this), rating);
				$(this).attr('data-rating', rating);
			});

			// Apply follow state for chapter-level follow button
			$('.fictop-follow-button[data-story-id="' + storyId + '"][data-chapter-id="' + chapterId + '"], .fictop-button-follow[data-story-id="' + storyId + '"][data-chapter-id="' + chapterId + '"]').each(function() {
				const $btn = $(this);
				const isFollowed = !!entry.follow;
				$btn.toggleClass('fictop-button-followed', isFollowed);
				$btn.find('.follow-text').text(isFollowed ? ($btn.data('followed-text') || 'Followed') : ($btn.data('follow-text') || 'Follow'));
			});

			// Apply follow state for story-level follow button (chapter_id=0)
			const storyEntry = FictopLocalStore.getChapter(storyId, 0) || {};
			$('.fictop-follow-button[data-story-id="' + storyId + '"][data-chapter-id="0"], .fictop-button-follow[data-story-id="' + storyId + '"][data-chapter-id="0"]').each(function() {
				const $btn = $(this);
				const isFollowed = !!storyEntry.follow;
				$btn.toggleClass('fictop-button-followed', isFollowed);
				$btn.find('.follow-text').text(isFollowed ? ($btn.data('followed-text') || 'Followed') : ($btn.data('follow-text') || 'Follow'));
			});

			// Update badges
			FictopInteractions.updateBadges();
		}
	};

	/**
	 * Featured Stories Toggle
	 */
	var FictopFeaturedToggle = {
		init: function() {
			if ( ! fictopAjax.canFeatureStories ) {
				return;
			}
			$(document).on('click', '.fictop-feature-toggle-btn', this.onToggle.bind(this));
		},

		onToggle: function(e) {
			e.preventDefault();
			var $btn = $(e.currentTarget);
			if ( $btn.hasClass('fictop-loading') ) {
				return;
			}

			var storyId = $btn.data('story-id');
			if ( ! storyId ) {
				return;
			}

			$btn.addClass('fictop-loading');

			$.ajax({
				url: fictopAjax.ajaxUrl,
				type: 'POST',
				data: {
					action: 'fictop_toggle_featured',
					nonce: fictopAjax.nonce,
					story_id: storyId
				},
				success: function(response) {
					$btn.removeClass('fictop-loading');
					if ( response.success ) {
						var isFeatured = response.data.featured;
						$btn.toggleClass('is-featured', isFeatured);

						// Update button label
						var label = isFeatured
							? ( fictopAjax.strings.unfeatureStory || 'Unfeature' )
							: ( fictopAjax.strings.featureStory || 'Feature' );
						$btn.find('.fictop-button-text').text(label);
						$btn.attr('aria-label', isFeatured ? __('Unfeature story', 'fictopolis') : __('Feature story', 'fictopolis'));
						$btn.attr('title', isFeatured ? __('Unfeature story', 'fictopolis') : __('Feature story', 'fictopolis'));

						// Update star badge in the title
						var $title = $btn.closest('.fictop-story-title-row').find('.fictop-story-title');
						if ( isFeatured ) {
							if ( ! $title.find('.fictop-featured-star').length ) {
								$title.prepend('<span class="fictop-featured-star"><span class="dashicons dashicons-star-filled" aria-hidden="true"></span></span>');
						$title.find('.fictop-featured-star').attr({
							'aria-label': __('Featured story', 'fictopolis'),
							title: __('Featured', 'fictopolis')
						});
							}
						} else {
							$title.find('.fictop-featured-star').remove();
						}
					} else {
						var msg = response.data && response.data.message ? response.data.message : (fictopAjax.strings.error || 'An error occurred.');
						FictopInteractions.showBalloon($btn, msg, 'error');
					}
				},
				error: function() {
					$btn.removeClass('fictop-loading');
					FictopInteractions.showBalloon($btn, fictopAjax.strings.error || 'An error occurred.', 'error');
				}
			});
		}
	};

	/**
	 * Initialize on document ready
	 */
	$(document).ready(function() {
		FictopInteractions.init();
		FictopUnifiedInteractions.init();
		FictopFeaturedToggle.init();
	});

	// Expose to global scope
	window.FictopInteractions = FictopInteractions;
	window.FictopLocalStore = FictopLocalStore;
	window.FictopUnifiedInteractions = FictopUnifiedInteractions;

})(jQuery);
