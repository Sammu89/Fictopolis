/**
 * Fictopolis - Admin JavaScript
 *
 * @package Fictopolis
 * @since 1.0.0
 */

(function($) {
	'use strict';

	const { __, sprintf } = wp.i18n;

	/**
	 * Initialize admin functionality
	 */
	function init() {
		// Handle moderation actions
		initModerationActions();
		initBlacklistActions();
		initMessageActions();
		initBanReasonModal();
		initTaxonomyFilter();
		initFandomsManager();
		initHomeBlocks();
		initStoryPicker();

	}

	/**
	 * Choose which stories to export.
	 */
	function initStoryPicker() {
		const form = document.querySelector('.fictop-story-choice')?.closest('form');
		if (!form) {
			return;
		}

		const picker = form.querySelector('.fictop-story-picker');
		const boxes = Array.from(picker.querySelectorAll('input[type="checkbox"]'));
		const update = function() {
			const ids = boxes.filter((box) => box.checked).map((box) => box.value);
			// One field for all, because PHP limits the number of fields.
			form.elements.story_ids.value = ids.join(',');
			/* translators: %d: number of selected stories */
			picker.querySelector('.fictop-story-count').textContent = sprintf(__('%d selected', 'fictopolis'), ids.length);
			picker.hidden = 'some' !== form.elements.which.value;
		};

		form.addEventListener('change', update);
		picker.querySelector('[type="search"]').addEventListener('input', function() {
			const text = this.value.trim().toLowerCase();
			boxes.forEach((box) => {
				const item = box.closest('li');
				item.hidden = !item.textContent.toLowerCase().includes(text);
			});
		});
		picker.addEventListener('click', function(event) {
			const select = event.target.dataset.fictopSelect;
			if (select) {
				boxes.forEach((box) => {
					if ('none' === select) {
						box.checked = false;
					} else if (!box.closest('li').hidden) {
						box.checked = true;
					}
				});
				update();
			}
		});
		update();
	}

	/**
	 * Move the blocks of the home page up and down.
	 */
	function initHomeBlocks() {
		$('.fictop-home-blocks').on('click', '[data-fictop-move]', function() {
			const item = this.closest('li');
			if ('up' === this.dataset.fictopMove && item.previousElementSibling) {
				item.previousElementSibling.before(item);
			} else if ('down' === this.dataset.fictopMove && item.nextElementSibling) {
				item.nextElementSibling.after(item);
			}
			this.focus();
		});
	}

	function initBanReasonModal() {
		if (!window.fictopolisAdmin || !fictopolisAdmin.suspensionReasons) {
			return;
		}

		const modalId = 'fictop-ban-user-modal';

		function buildOptions() {
			return Object.keys(fictopolisAdmin.suspensionReasons).map(function(key) {
				return '<option value="' + escapeHtml(key) + '">' + escapeHtml(fictopolisAdmin.suspensionReasons[key]) + '</option>';
			}).join('');
		}

		function getModal() {
			let $modal = $('#' + modalId);
			if ($modal.length) {
				return $modal;
			}

			const strings = fictopolisAdmin.strings || {};
			const modalHtml =
				'<div class="fictop-admin-modal fictop-ban-user-modal" id="' + modalId + '" aria-hidden="true">' +
					'<div class="fictop-admin-modal-overlay"></div>' +
					'<div class="fictop-admin-modal-content">' +
						'<h2>' + escapeHtml(strings.banUserTitle || 'Suspend User') + '</h2>' +
						'<p>' + escapeHtml(strings.banUserDescription || 'Choose a suspension reason before confirming.') + '</p>' +
						'<div class="fictop-admin-modal-form">' +
							'<label for="fictop-ban-reason">' + escapeHtml(strings.banReasonLabel || 'Suspension reason') + '</label>' +
							'<select id="fictop-ban-reason" class="widefat">' + buildOptions() + '</select>' +
							'<label for="fictop-ban-reason-text" style="margin-top:12px;">' + escapeHtml(strings.banReasonTextLabel || 'Additional details') + '</label>' +
							'<textarea id="fictop-ban-reason-text" rows="4" maxlength="500" placeholder="' + escapeHtml(strings.banReasonPlaceholder || '') + '"></textarea>' +
							'<div class="fictop-admin-modal-message"></div>' +
						'</div>' +
						'<div class="fictop-admin-modal-actions">' +
							'<button type="button" class="button fictop-ban-modal-cancel">' + escapeHtml(strings.banCancel || 'Cancel') + '</button>' +
							'<button type="button" class="button button-primary fictop-ban-modal-submit">' + escapeHtml(strings.banConfirm || 'Suspend User') + '</button>' +
						'</div>' +
					'</div>' +
				'</div>';

			$('body').append(modalHtml);
			return $('#' + modalId);
		}

		function openFromTrigger($trigger) {
			const $modal = getModal();
			$modal.data('userId', $trigger.data('user-id'));
			$modal.data('nonce', $trigger.data('nonce'));
			$modal.find('.fictop-admin-modal-message').empty();
			$modal.find('#fictop-ban-reason').prop('selectedIndex', 0);
			$modal.find('#fictop-ban-reason-text').val('');
			$modal.fadeIn(150).attr('aria-hidden', 'false');
			$('body').addClass('fictop-admin-modal-open');
			setTimeout(function() {
				$modal.find('#fictop-ban-reason').trigger('focus');
			}, 20);
		}

		function closeBanModal() {
			const $modal = $('#' + modalId);
			if (!$modal.length) {
				return;
			}
			$modal.fadeOut(150).attr('aria-hidden', 'true');
			$('body').removeClass('fictop-admin-modal-open');
		}

		$(document).on('click', '.fictop-ban-modal-cancel, #' + modalId + ' .fictop-admin-modal-overlay', function(e) {
			e.preventDefault();
			closeBanModal();
		});

		$(document).on('click', '#' + modalId + ' .fictop-ban-modal-submit', function(e) {
			e.preventDefault();

			const $modal = $('#' + modalId);
			const $message = $modal.find('.fictop-admin-modal-message');
			const $submit = $(this);
			const strings = fictopolisAdmin.strings || {};
			const reason = String($modal.find('#fictop-ban-reason').val() || '').trim();
			const reasonText = String($modal.find('#fictop-ban-reason-text').val() || '').trim();
			const userId = parseInt($modal.data('userId'), 10) || 0;
			const nonce = String($modal.data('nonce') || '');

			if (!reason) {
				$message.html('<p class="error">' + escapeHtml(strings.banReasonRequired || 'Please choose a suspension reason.') + '</p>');
				return;
			}

			$submit.prop('disabled', true).text(strings.banSubmitting || 'Suspending...');
			$message.html('');

			$.ajax({
				url: fictopolisAdmin.ajaxUrl || ajaxurl,
				type: 'POST',
				data: {
					action: 'fictop_ban_user',
					user_id: userId,
					nonce: nonce,
					suspension_reason: reason,
					suspension_reason_text: reasonText
				}
			}).done(function(response) {
				if (response && response.success) {
					window.location.reload();
					return;
				}

				$message.html('<p class="error">' + escapeHtml((response && response.data && response.data.message) || strings.actionError || 'An error occurred. Please try again.') + '</p>');
				$submit.prop('disabled', false).text(strings.banConfirm || 'Suspend User');
			}).fail(function() {
				$message.html('<p class="error">' + escapeHtml(strings.actionError || 'An error occurred. Please try again.') + '</p>');
				$submit.prop('disabled', false).text(strings.banConfirm || 'Suspend User');
			});
		});

		window.FictopAdminBanModal = {
			openFromTrigger: openFromTrigger
		};
	}

	function initMessageActions() {
		const strings = fictopolisAdmin.strings || {};

		function getMessageRows(messageId) {
			return {
				$mainRow: $('#fictop-msg-row-' + messageId),
				$detailRow: $('#fictop-msg-detail-' + messageId)
			};
		}

		function getMessagePrompt(messageId) {
			return getMessageRows(messageId).$detailRow.find('.fictop-message-action-prompt').first();
		}

		function renderThreadEntries(entries) {
			const rows = Array.isArray(entries) ? entries : [];
			if (!rows.length) {
				return '<p class="fictop-report-message-empty">' + escapeHtml(strings.threadEmpty || 'No messages in this conversation yet.') + '</p>';
			}

			let html = '<div class="fictop-admin-thread-list">';
			rows.forEach(function(entry) {
				const role = String(entry && entry.sender_role ? entry.sender_role : 'system').trim();
				const roleClass = role === 'author' ? 'author' : (role === 'moderator' ? 'moderator' : 'system');
				const senderName = escapeHtml(String(entry && entry.sender_name ? entry.sender_name : ''));
				const created = escapeHtml(String(entry && entry.created_human ? entry.created_human : ''));
				const message = escapeHtml(String(entry && entry.message ? entry.message : '')).replace(/\n/g, '<br>');

				html += '<div class="fictop-admin-thread-entry fictop-admin-thread-entry-' + roleClass + '">';
				html += '<div class="fictop-admin-thread-entry-meta"><strong>' + senderName + '</strong><span>' + created + '</span></div>';
				html += '<div class="fictop-admin-thread-entry-message">' + message + '</div>';
				html += '</div>';
			});
			html += '</div>';
			return html;
		}

		function buildMessageThreadModalHtml(messageId, title, author, threadData) {
			const entriesHtml = renderThreadEntries(threadData && threadData.entries ? threadData.entries : []);
			const canSend = !!(threadData && threadData.can_send);
			const status = String(threadData && threadData.status ? threadData.status : '').trim();
			const replyLabel = strings.threadReplyLabel || 'Reply to Author';
			const sendLabel = strings.threadReplySend || 'Send Reply';
			const disabledAttr = canSend ? '' : ' disabled aria-disabled="true"';
			const closedLabel = (!canSend && status === 'unread')
				? (strings.chatClosedLabel || 'Chat closed')
				: (status === 'ignored'
					? (strings.statusIgnored || 'Ignored')
					: (status === 'deleted' ? __('Deleted', 'fictopolis') : (strings.statusResolved || 'Resolved')));
			const statusInfo = canSend
				? ''
				: '<p class="description">' + escapeHtml(closedLabel) + '</p>';

			return '<h2>' + escapeHtml(strings.authorMessageTitle || 'Author Message') + '</h2>' +
				'<div class="fictop-report-details"><table class="widefat"><tbody>' +
				'<tr><th>' + escapeHtml(__('Title', 'fictopolis')) + '</th><td>' + escapeHtml(title) + '</td></tr>' +
				'<tr><th>' + escapeHtml(__('Author', 'fictopolis')) + '</th><td>' + escapeHtml(author) + '</td></tr>' +
				'<tr><th>' + escapeHtml(strings.authorMessageLabel || 'Message') + '</th><td>' + entriesHtml + '</td></tr>' +
				'</tbody></table></div>' +
				statusInfo +
				'<div class="fictop-admin-modal-form fictop-admin-thread-reply-form">' +
				'<label for="fictop-thread-reply-' + messageId + '">' + escapeHtml(replyLabel) + '</label>' +
				'<textarea id="fictop-thread-reply-' + messageId + '" class="fictop-thread-reply-input" rows="4" maxlength="1000"' + disabledAttr + '></textarea>' +
				'<div class="fictop-admin-modal-actions">' +
				'<button type="button" class="button button-primary fictop-thread-send-reply" data-message-id="' + messageId + '"' + disabledAttr + '>' + escapeHtml(sendLabel) + '</button>' +
				'<button type="button" class="button fictop-admin-modal-close">' + escapeHtml(__('Close', 'fictopolis')) + '</button>' +
				'</div>' +
				'</div>';
		}

		function openMessageModal(messageId) {
			const rows = getMessageRows(messageId);
			const title = $.trim(rows.$mainRow.find('.column-title').text() || '');
			const author = $.trim(rows.$mainRow.find('.column-author').text() || '');
			openAdminModal(
				'<h2>' + escapeHtml(strings.authorMessageTitle || 'Author Message') + '</h2>' +
				'<div class="fictop-admin-modal-loading"><p>' + escapeHtml(strings.threadLoading || 'Loading conversation...') + '</p></div>'
			);

			$.ajax({
				url: fictopolisAdmin.ajaxUrl || ajaxurl,
				type: 'POST',
				data: {
					action: 'fictop_get_moderation_thread',
					nonce: fictopolisAdmin.nonce || '',
					message_id: messageId
				}
			}).done(function(response) {
				if (response && response.success && response.data) {
					$('.fictop-admin-modal-content').html(buildMessageThreadModalHtml(messageId, title, author, response.data));
					return;
				}

				showModalError((response && response.data && response.data.message) || (strings.actionError || 'An error occurred. Please try again.'));
			}).fail(function() {
				showModalError(strings.actionError || 'An error occurred. Please try again.');
			});
		}

		function ensureAlreadyUnblockedNote($detailRow) {
			if ($detailRow.find('.fictop-msg-already-unblocked-note').length) {
				return;
			}

			const noteHtml = '<p class="description fictop-msg-already-unblocked-note">' + (strings.alreadyUnblockedNote || 'This target is already unblocked. Unblock is unavailable, but the message remains for review.') + '</p>';
			const $reason = $detailRow.find('.fictop-msg-restriction-reason').first();
			if ($reason.length) {
				$reason.after(noteHtml);
			} else {
				$detailRow.find('.fictop-message-full-text').first().after(noteHtml);
			}
		}

		function setBusyState(messageId, isBusy) {
			$('[data-message-id="' + messageId + '"].fictop-msg-action-unblock, [data-message-id="' + messageId + '"].fictop-msg-action-ignore, [data-message-id="' + messageId + '"].fictop-msg-action-delete')
				.toggleClass('is-busy', isBusy)
				.attr('aria-disabled', isBusy ? 'true' : 'false')
				.prop('disabled', isBusy);
		}

		function fadeOutMessage(messageId) {
			const rows = getMessageRows(messageId);
			rows.$mainRow.add(rows.$detailRow).fadeOut(200, function() {
				$(this).remove();
			});
		}

		function ensureDetailRowVisible(messageId) {
			const rows = getMessageRows(messageId);
			if (!rows.$detailRow.is(':visible')) {
				rows.$detailRow.stop(true, true).slideDown(150);
			}
		}

		function closeMessagePrompt(messageId) {
			const rows = getMessageRows(messageId);
			const $prompt = getMessagePrompt(messageId);

			$prompt.removeAttr('data-action-type').hide();

			if (!rows.$detailRow.find('.fictop-block-comparison-container').is(':visible')) {
				rows.$detailRow.stop(true, true).slideUp(150);
			}
		}

		function openMessagePrompt(messageId, actionType) {
			const $prompt = getMessagePrompt(messageId);
			const actionLabel = actionType === 'unblock'
				? (strings.unblockPromptLabel || 'Unblock')
				: (strings.ignorePromptLabel || 'Ignore');

			ensureDetailRowVisible(messageId);
			$prompt.attr('data-action-type', actionType);
			$prompt.find('.fictop-message-action-prompt-title').text((strings.messagePromptTitle || 'Before continuing, add moderator notes for:') + ' ' + actionLabel);
			$prompt.find('.fictop-msg-confirm-action').text((strings.confirmActionPrefix || 'Confirm') + ' ' + actionLabel);
			$prompt.stop(true, true).slideDown(150);
		}

		function submitMessageAction(messageId, actionType, $busyTarget) {
			const $detailRow = $('#fictop-msg-detail-' + messageId);
			const internalNote = $detailRow.find('.fictop-msg-internal-note-input').val() || '';
			const authorReply = $detailRow.find('.fictop-msg-author-reply-input').val() || '';

			setBusyState(messageId, true);
			if ($busyTarget && $busyTarget.length) {
				$busyTarget.prop('disabled', true);
			}

			$.ajax({
				url: fictopolisAdmin.ajaxUrl || ajaxurl,
				type: 'POST',
				data: {
					action: 'fictop_mod_message_action',
					nonce: fictopolisAdmin.nonce || '',
					message_id: messageId,
					action_type: actionType,
					internal_note: internalNote,
					author_reply: authorReply
				}
			}).done(function(response) {
				if (response && response.success) {
					const data = response.data || {};
					if (!data.is_restricted) {
						ensureAlreadyUnblockedNote(getMessageRows(messageId).$detailRow);
					}
					fadeOutMessage(messageId);
					return;
				}

				window.alert((response && response.data && response.data.message) || (strings.actionError || 'An error occurred. Please try again.'));
				setBusyState(messageId, false);
				if ($busyTarget && $busyTarget.length) {
					$busyTarget.prop('disabled', false);
				}
			}).fail(function() {
				window.alert(strings.actionError || 'An error occurred. Please try again.');
				setBusyState(messageId, false);
				if ($busyTarget && $busyTarget.length) {
					$busyTarget.prop('disabled', false);
				}
			}).always(function() {
				if ($busyTarget && $busyTarget.length) {
					$busyTarget.blur();
				}
			});
		}

		$(document).on('click', '.fictop-msg-view-message', function(e) {
			e.preventDefault();
			openMessageModal(parseInt($(this).data('message-id'), 10) || 0);
		});

		$(document).on('click', '.fictop-thread-send-reply', function(e) {
			e.preventDefault();

			const $button = $(this);
			const messageId = parseInt($button.data('message-id'), 10) || 0;
			const $textarea = $('#fictop-thread-reply-' + messageId);
			const reply = String($textarea.val() || '').trim();
			const originalLabel = $button.text();

			if (!messageId) {
				return;
			}

			if (!reply) {
				window.alert(strings.threadReplyEmpty || 'Please enter a reply before sending.');
				return;
			}

			$button.prop('disabled', true).text(strings.threadReplySending || 'Sending...');

			$.ajax({
				url: fictopolisAdmin.ajaxUrl || ajaxurl,
				type: 'POST',
				data: {
					action: 'fictop_send_moderation_reply',
					nonce: fictopolisAdmin.nonce || '',
					message_id: messageId,
					reply: reply
				}
			}).done(function(response) {
				if (response && response.success) {
					$textarea.val('');
					$('.fictop-admin-modal').remove();
					$('body').removeClass('fictop-admin-modal-open');
					openMessageModal(messageId);
					return;
				}

				window.alert((response && response.data && response.data.message) || (strings.actionError || 'An error occurred. Please try again.'));
				$button.prop('disabled', false).text(originalLabel);
			}).fail(function() {
				window.alert(strings.actionError || 'An error occurred. Please try again.');
				$button.prop('disabled', false).text(originalLabel);
			});
		});

		$(document).on('click', '.fictop-msg-review-changes', function(e) {
			e.preventDefault();

			const $button = $(this);
			if ($button.hasClass('is-busy')) {
				return;
			}

			const messageId = parseInt($button.data('message-id'), 10) || 0;
			const rows = getMessageRows(messageId);
			const $container = rows.$detailRow.find('.fictop-block-comparison-container').first();
			const compareLabel = strings.reviewChangesLabel || 'Review modifications';
			const hideCompareLabel = strings.hideReviewLabel || 'Hide review';

			if (!$container.length) {
				return;
			}

			ensureDetailRowVisible(messageId);

			if ($container.data('loaded')) {
				const isVisible = $container.is(':visible');
				$container.stop(true, true).slideToggle(150);
				rows.$mainRow.add(rows.$detailRow).find('.fictop-msg-review-changes[data-message-id="' + messageId + '"]').text(isVisible ? compareLabel : hideCompareLabel);
				return;
			}

			$button.addClass('is-busy').prop('disabled', true).text(strings.reviewLoading || 'Loading review...');

			$.ajax({
				url: fictopolisAdmin.ajaxUrl || ajaxurl,
				type: 'POST',
				data: {
					action: 'fictop_get_block_comparison',
					nonce: fictopolisAdmin.nonce || '',
					message_id: messageId
				}
			}).done(function(response) {
				if (response && response.success && response.data && response.data.html) {
					$container.html(response.data.html).data('loaded', true).hide().slideDown(150);
					rows.$mainRow.add(rows.$detailRow).find('.fictop-msg-review-changes[data-message-id="' + messageId + '"]').text(hideCompareLabel);
					return;
				}

				window.alert((response && response.data && response.data.message) || (strings.actionError || 'An error occurred. Please try again.'));
			}).fail(function() {
				window.alert(strings.actionError || 'An error occurred. Please try again.');
			}).always(function() {
				$button.removeClass('is-busy').prop('disabled', false);
				if (!$container.data('loaded')) {
					rows.$mainRow.add(rows.$detailRow).find('.fictop-msg-review-changes[data-message-id="' + messageId + '"]').text(compareLabel);
				}
			});
		});

		$(document).on('click', '.fictop-msg-action-unblock, .fictop-msg-action-ignore, .fictop-msg-action-delete', function(e) {
			e.preventDefault();

			const $button = $(this);
			if ($button.hasClass('is-busy')) {
				return;
			}
			const messageId = parseInt($button.data('message-id'), 10) || 0;
			let actionType = 'ignore';

			if ($button.hasClass('fictop-msg-action-delete')) {
				actionType = 'delete';
			} else if ($button.hasClass('fictop-msg-action-unblock')) {
				actionType = 'unblock';
			}

			if ('delete' === actionType && !window.confirm((fictopolisAdmin.strings && fictopolisAdmin.strings.confirmDelete) || 'Delete this moderation message?')) {
				return;
			}

			if ('delete' !== actionType) {
				openMessagePrompt(messageId, actionType);
				return;
			}

			submitMessageAction(messageId, actionType, $button);
		});

		$(document).on('click', '.fictop-msg-confirm-action', function(e) {
			e.preventDefault();

			const $button = $(this);
			const messageId = parseInt($button.data('message-id'), 10) || 0;
			const actionType = String(getMessagePrompt(messageId).attr('data-action-type') || '').trim();

			if (!actionType) {
				return;
			}

			if ('unblock' === actionType && !window.confirm((fictopolisAdmin.strings && fictopolisAdmin.strings.confirmUnblock) || 'Unblock this restricted item?')) {
				return;
			}

			submitMessageAction(messageId, actionType, $button);
		});

		$(document).on('click', '.fictop-msg-cancel-action', function(e) {
			e.preventDefault();
			closeMessagePrompt(parseInt($(this).data('message-id'), 10) || 0);
		});

		$(document).on('click', '.fictop-msg-toggle-chat', function(e) {
			e.preventDefault();

			const $button = $(this);
			if ($button.hasClass('is-busy')) {
				return;
			}

			const isClosed = $button.data('chat-closed') === '1' || $button.data('chat-closed') === 1;

			if (!isClosed && !window.confirm(strings.confirmEndChat || 'End the chat for this item? The author will no longer be able to send messages about it.')) {
				return;
			}

			const targetType = String($button.data('target-type') || '');
			const targetId   = parseInt($button.data('target-id'), 10) || 0;

			$button.addClass('is-busy').prop('disabled', true);

			$.ajax({
				url: fictopolisAdmin.ajaxUrl || ajaxurl,
				type: 'POST',
				data: {
					action: 'fictop_toggle_mod_chat',
					nonce: fictopolisAdmin.nonce || '',
					target_type: targetType,
					target_id: targetId
				}
			}).done(function(response) {
				if (response && response.success) {
					const newClosed = !!response.data.chat_closed;
					$button
						.data('chat-closed', newClosed ? '1' : '0')
						.toggleClass('fictop-chat-is-closed', newClosed)
						.text(newClosed ? (strings.enableChatLabel || 'Enable Chat') : (strings.endChatLabel || 'End Chat'));
					return;
				}
				window.alert((response && response.data && response.data.message) || (strings.actionError || 'An error occurred. Please try again.'));
			}).fail(function() {
				window.alert(strings.actionError || 'An error occurred. Please try again.');
			}).always(function() {
				$button.removeClass('is-busy').prop('disabled', false);
			});
		});
	}

	/**
	 * Initialize fandoms manager UI
	 */
	function initFandomsManager() {
		var $manager = $('.fictop-fandoms-manager');
		if (!$manager.length) {
			return;
		}

		var selected = {};
		var selectedCategories = {};

		function updateBulkButtons() {
			var hasTags = Object.keys(selected).length > 0;
			var hasCategories = Object.keys(selectedCategories).length > 0;
			var state = getSelectionState();
			$('.fictop-action-move').prop('disabled', !hasTags || hasCategories);
			$('.fictop-action-activate').prop('disabled', (!hasTags && !hasCategories) || !state.hasInactive);
			$('.fictop-action-deactivate').prop('disabled', (!hasTags && !hasCategories) || !state.hasActive);
			$('.fictop-action-delete').prop('disabled', (!hasTags && !hasCategories));
			var singleTagRename = hasTags && !hasCategories && Object.keys(selected).length === 1;
			var singleCategoryRename = hasCategories && !hasTags && Object.keys(selectedCategories).length === 1;
			$('.fictop-action-rename').prop('disabled', !(singleTagRename || singleCategoryRename));
		}

		function getSelectionState() {
			if (Object.keys(selected).length) {
				return getTagSelectionState();
			}
			if (Object.keys(selectedCategories).length) {
				return getCategorySelectionState();
			}
			return { hasActive: false, hasInactive: false };
		}

		function getTagSelectionState() {
			var ids = Object.keys(selected);
			var hasActive = false;
			var hasInactive = false;
			ids.forEach(function(id) {
				var $tag = $('.fictop-fandom-tag[data-id="' + id + '"]').first();
				if (!$tag.length) {
					return;
				}
				if (String($tag.data('active')) === '1') {
					hasActive = true;
				} else {
					hasInactive = true;
				}
			});
			return { hasActive: hasActive, hasInactive: hasInactive };
		}

		function getCategorySelectionState() {
			var slugs = Object.keys(selectedCategories);
			var hasActive = false;
			var hasInactive = false;
			slugs.forEach(function(slug) {
				var $tags = $('.fictop-category-card[data-category="' + slug + '"]').find('.fictop-fandom-tag');
				$tags.each(function() {
					if (String($(this).data('active')) === '1') {
						hasActive = true;
					} else {
						hasInactive = true;
					}
				});
			});
			return { hasActive: hasActive, hasInactive: hasInactive };
		}

		function toggleSelection($tag) {
			if (Object.keys(selectedCategories).length) {
				clearCategorySelection();
			}
			var id = String($tag.data('id') || '');
			if (!id) {
				return;
			}
			if ($tag.hasClass('is-selected')) {
				$tag.removeClass('is-selected');
				delete selected[id];
			} else {
				$tag.addClass('is-selected');
				selected[id] = true;
			}
			updateBulkButtons();
		}

		function toggleCategorySelection($button) {
			if (Object.keys(selected).length) {
				clearTagSelection();
			}
			var slug = String($button.data('category') || '');
			if (!slug) {
				return;
			}
			if ($button.prop('checked')) {
				selectedCategories[slug] = true;
			} else {
				delete selectedCategories[slug];
			}
			updateBulkButtons();
		}

		function clearTagSelection() {
			selected = {};
			$('.fictop-fandom-tag.is-selected').removeClass('is-selected');
		}

		function clearCategorySelection() {
			selectedCategories = {};
			$('.fictop-category-select').prop('checked', false);
		}

		function openModal($modal) {
			if (!$modal.length) {
				return;
			}
			$modal.attr('aria-hidden', 'false').css('display', 'flex').hide().fadeIn(150);
			$('body').addClass('fictop-admin-modal-open');
		}

		function closeModal($modal) {
			if (!$modal.length) {
				return;
			}
			$modal.fadeOut(150, function() {
				$modal.attr('aria-hidden', 'true');
			});
			$('body').removeClass('fictop-admin-modal-open');
		}

		function openFandomEditModal($tag) {
			var $modal = $('#fictop-fandom-edit-modal');
			var id = $tag.data('id');
			var name = $tag.data('name');
			var slug = $tag.data('slug');
			var category = $tag.data('category');
			var isActive = String($tag.data('active')) === '1';
			var updateNonce = $tag.data('update-nonce');
			var deleteNonce = $tag.data('delete-nonce');

			$modal.find('.fictop-fandom-edit-title').text(sprintf(
				/* translators: %s: fandom name */
				__('Edit %s', 'fictopolis'),
				name
			));
			$modal.find('input[name="fandom_id"]').val(id);
			$modal.find('input[name="fictop_update_fandom_nonce"]').val(updateNonce);
			$modal.find('input[name="fandom_name"]').val(name);
			$modal.find('input[name="fandom_slug"]').val(slug);
			$modal.find('select[name="fandom_category"]').val(category);
			$modal.find('input[name="fandom_is_active"]').prop('checked', isActive);

			$modal.find('#fictop-fandom-delete-form input[name="fandom_id"]').val(id);
			$modal.find('#fictop-fandom-delete-form input[name="fictop_delete_fandom_nonce"]').val(deleteNonce);

			openModal($modal);
		}

		function openCategoryModal($button) {
			var $modal = $('#fictop-category-modal');
			$modal.find('input[name="category_slug"]').val($button.data('category'));
			$modal.find('input[name="category_name"]').val($button.data('label'));
			openModal($modal);
		}

		$(document).on('click', '.fictop-fandom-tag', function(e) {
			if ($(e.target).closest('.fictop-fandom-grip').length) {
				return;
			}
			toggleSelection($(this));
		});

		$(document).on('change', '.fictop-category-select', function(e) {
			e.stopPropagation();
			toggleCategorySelection($(this));
		});

		function toggleCategoryCard($card) {
			var $toggle = $card.find('.fictop-category-toggle');
			var isCollapsed = $card.hasClass('is-collapsed');
			if (isCollapsed) {
				$card.removeClass('is-collapsed');
				$toggle.attr('aria-expanded', 'true');
			} else {
				$card.addClass('is-collapsed');
				$toggle.attr('aria-expanded', 'false');
			}
		}

		$(document).on('click', '.fictop-category-toggle', function(e) {
			e.stopPropagation();
			toggleCategoryCard($(this).closest('.fictop-category-card'));
		});

		$(document).on('click', '.fictop-category-header', function(e) {
			if ($(e.target).closest('.fictop-category-select, .fictop-category-toggle, input, button, a').length) {
				return;
			}
			toggleCategoryCard($(this).closest('.fictop-category-card'));
		});

		$(document).on('click', '.fictop-action-add-category', function() {
			openModal($('#fictop-add-category-modal'));
		});

		$(document).on('click', '.fictop-action-add-fandom', function() {
			openModal($('#fictop-add-fandom-modal'));
		});

		$(document).on('click', '.fictop-action-move', function() {
			var ids = Object.keys(selected);
			if (!ids.length) {
				return;
			}
			var $modal = $('#fictop-bulk-move-modal');
			$modal.find('input[name="fandom_ids"]').val(ids.join(','));
			openModal($modal);
		});

		$(document).on('click', '.fictop-action-rename', function() {
			var ids = Object.keys(selected);
			var categories = Object.keys(selectedCategories);
			if (ids.length === 1 && !categories.length) {
				var $tag = $('.fictop-fandom-tag[data-id="' + ids[0] + '"]').first();
				if ($tag.length) {
					openFandomEditModal($tag);
				}
				return;
			}
			if (categories.length === 1 && !ids.length) {
				var $modal = $('#fictop-category-rename-modal');
				var slug = categories[0];
				var label = $('.fictop-category-card[data-category="' + slug + '"]').find('.fictop-category-header h2').first().text().trim();
				$modal.find('input[name="category_slugs"]').val(slug);
				$modal.find('input[name="category_name"]').val(label);
				openModal($modal);
			}
		});

		$(document).on('submit', '#fictop-category-rename-form', function() {
			var name = $(this).find('input[name="category_name"]').val().trim();
			if (!name) {
				return false;
			}
			return true;
		});

		$(document).on('click', '.fictop-category-settings', function() {
			openCategoryModal($(this));
		});

		$(document).on('click', '.fictop-fandoms-modal-cancel', function() {
			closeModal($(this).closest('.fictop-admin-modal'));
		});

		$(document).on('click', '.fictop-fandoms-modal-overlay', function(e) {
			if (e.target !== this) {
				return;
			}
			closeModal($(this).closest('.fictop-admin-modal'));
		});

		$(document).on('submit', '#fictop-fandom-delete-form', function() {
			return window.confirm(__('Delete this fandom?', 'fictopolis'));
		});

		$(document).on('click', '.fictop-action-activate, .fictop-action-deactivate, .fictop-action-delete', function() {
			var action = $(this).hasClass('fictop-action-activate') ? 'activate' :
				$(this).hasClass('fictop-action-deactivate') ? 'deactivate' : 'delete';
			var ids = Object.keys(selected);
			var categories = Object.keys(selectedCategories);

			if (!ids.length && !categories.length) {
				return;
			}

			if (action === 'delete' && !window.confirm(__('Delete selected items?', 'fictopolis'))) {
				return;
			}

			if (categories.length) {
				var $categoryForm = $('#fictop-category-bulk-form');
				$categoryForm.find('input[name="category_action"]').val(action);
				$categoryForm.find('input[name="category_slugs"]').val(categories.join(','));
				$categoryForm.trigger('submit');
				return;
			}

			var $form = $('#fictop-fandom-bulk-form');
			$form.find('input[name="bulk_action"]').val(action);
			$form.find('input[name="fandom_ids"]').val(ids.join(','));
			$form.trigger('submit');
		});

	}

	/**
	 * Initialize moderation queue actions
	 */
	function initModerationActions() {
		$('.fictop-report-detail-row').removeClass('is-open').hide();
		$('.fictop-report-toggle-block').attr('aria-expanded', 'false');
		$(document).on('click', '.fictop-admin-modal-close, .fictop-admin-modal-cancel', closeModal);
		$(document).on('click', '.fictop-admin-modal-overlay', function(e) {
			if (e.target === this) {
				closeModal.call(this, e);
			}
		});
		$(document).on('click', '.fictop-report-view-message', viewReportDetails);
		$(document).on('click', '.fictop-report-toggle-block', toggleReportBlockPanel);
		$(document).on('click', '.fictop-report-cancel-block', cancelReportBlockPanel);
		$(document).on('click', '.fictop-report-confirm-block', submitReportBlock);
		$(document).on('click', '.fictop-report-dismiss', dismissReport);
		$(document).on('click', '.fictop-report-delete', deleteReport);
		$(document).on('click', '.fictop-report-block-comment', blockCommentReport);
		$(document).on('keydown', function(e) {
			if (e.key === 'Escape' && $('.fictop-admin-modal:visible').length) {
				closeModal();
			}
		});
	}

	/**
	 * Initialize taxonomy filter UI
	 */
	function initTaxonomyFilter() {
		var $container = $('.fictop-taxonomies-search');
		if (!$container.length) {
			return;
		}

		var $input = $('#fictop-taxonomy-search');
		var $results = $container.find('.fictop-taxonomy-results');
		var $selected = $container.find('.fictop-taxonomy-selected');
		var $rows = $('.fictop-taxonomies-table tbody tr[data-taxonomy-slug]');

		var items = $rows.map(function() {
			var $row = $(this);
			return {
				name: String($row.data('taxonomy-name') || ''),
				slug: String($row.data('taxonomy-slug') || ''),
				row: $row
			};
		}).get();

		function getSelectedSlugs() {
			return $selected.find('[data-slug]').map(function() {
				return $(this).data('slug');
			}).get();
		}

		function updateFilter() {
			var selected = getSelectedSlugs();
			if (!selected.length) {
				$rows.show();
				return;
			}

			$rows.each(function() {
				var slug = String($(this).data('taxonomy-slug') || '');
				$(this).toggle(selected.indexOf(slug) !== -1);
			});
		}

		function renderResults(query) {
			var q = query.toLowerCase();
			var selected = getSelectedSlugs();
			var matches = items.filter(function(item) {
				if (!q) {
					return false;
				}
				if (selected.indexOf(item.slug) !== -1) {
					return false;
				}
				return item.name.toLowerCase().indexOf(q) !== -1 || item.slug.toLowerCase().indexOf(q) !== -1;
			});

			$results.empty();
			if (!matches.length) {
				return;
			}

			matches.forEach(function(item) {
				var $btn = $('<button type="button" class="fictop-taxonomy-result"></button>');
				$btn.text(item.name + ' (' + item.slug + ')');
				$btn.attr('data-slug', item.slug);
				$results.append($btn);
			});
		}

		function addSelection(item) {
			var slug = item.slug;
			var name = item.name;
			var $chip = $('<span class="fictop-taxonomy-chip"></span>');
			$chip.attr('data-slug', slug);
			$chip.text(name);

			var $remove = $('<button type="button" class="fictop-taxonomy-remove"></button>').attr('aria-label', __('Remove', 'fictopolis'));
			$remove.text('×');
			$chip.append($remove);
			$selected.append($chip);
			updateFilter();
		}

		$input.on('input', function() {
			renderResults($(this).val());
		});

		$results.on('click', '.fictop-taxonomy-result', function() {
			var slug = $(this).attr('data-slug');
			var item = items.find(function(entry) {
				return entry.slug === slug;
			});

			if (item) {
				addSelection(item);
			}

			$input.val('');
			$results.empty();
		});

		$selected.on('click', '.fictop-taxonomy-remove', function() {
			$(this).closest('.fictop-taxonomy-chip').remove();
			updateFilter();
		});
	}

	function getModerationNonce() {
		return (fictopolisAdmin && fictopolisAdmin.moderationNonce) || (fictopolisAdmin && fictopolisAdmin.nonce) || '';
	}

	function openAdminModal(contentHtml) {
		var modalHtml = '<div class="fictop-admin-modal" aria-hidden="false"><div class="fictop-admin-modal-overlay"></div><div class="fictop-admin-modal-content">' + contentHtml + '</div></div>';
		$('body').append(modalHtml);
		$('.fictop-admin-modal').fadeIn(200);
		$('body').addClass('fictop-admin-modal-open');
	}

	function buildReportMessageHTML(report) {
		var message = String(report.message || '').trim();
		var messageLabel = String(report.message_label || __('Message', 'fictopolis'));
		var secondaryMessage = String(report.secondary_message || '').trim();
		var secondaryRow = '';
		if (secondaryMessage) {
			secondaryRow = '<tr><th>' + escapeHtml(__('Reporter message', 'fictopolis')) + '</th><td><div class="fictop-report-message-copy">' + escapeHtml(secondaryMessage).replace(/\n/g, '<br>') + '</div></td></tr>';
		}
		return '<h2>' + escapeHtml((fictopolisAdmin.strings && fictopolisAdmin.strings.reportMessageTitle) || 'Report Message') + '</h2>' +
			'<div class="fictop-report-details"><table class="widefat"><tbody>' +
			'<tr><th>' + escapeHtml(__('Title', 'fictopolis')) + '</th><td>' + escapeHtml(report.title || '') + '</td></tr>' +
			'<tr><th>' + escapeHtml(__('Reported by', 'fictopolis')) + '</th><td>' + escapeHtml(report.reported_by || '') + '</td></tr>' +
			'<tr><th>' + escapeHtml(__('Reason', 'fictopolis')) + '</th><td>' + escapeHtml(report.reason || '') + '</td></tr>' +
			'<tr><th>' + escapeHtml(messageLabel) + '</th><td>' + (message ? '<div class="fictop-report-message-copy">' + escapeHtml(message).replace(/\n/g, '<br>') + '</div>' : '<span class="fictop-report-message-empty">' + escapeHtml((fictopolisAdmin.strings && fictopolisAdmin.strings.reportMessageEmpty) || 'This report does not include a message.') + '</span>') + '</td></tr>' +
			secondaryRow +
			'</tbody></table></div><div class="fictop-admin-modal-actions"><button type="button" class="button fictop-admin-modal-close">' + escapeHtml(__('Close', 'fictopolis')) + '</button></div>';
	}

	function viewReportDetails(e) {
		e.preventDefault();
		var reportId = parseInt($(this).data('report-id'), 10) || 0;
		openAdminModal('<h2>' + escapeHtml((fictopolisAdmin.strings && fictopolisAdmin.strings.reportMessageTitle) || 'Report Message') + '</h2><div class="fictop-admin-modal-loading"><p>' + escapeHtml((fictopolisAdmin.strings && fictopolisAdmin.strings.reportLoading) || 'Loading message...') + '</p></div>');
		$.ajax({
			url: fictopolisAdmin.ajaxUrl || ajaxurl,
			type: 'POST',
			data: { action: 'fictop_get_report_details', nonce: getModerationNonce(), report_id: reportId }
		}).done(function(response) {
			if (response && response.success && response.data && response.data.report) {
				$('.fictop-admin-modal-content').html(buildReportMessageHTML(response.data.report));
				return;
			}
			showModalError((response && response.data && response.data.message) || (fictopolisAdmin.strings && fictopolisAdmin.strings.actionError) || 'An error occurred. Please try again.');
		}).fail(function() {
			showModalError((fictopolisAdmin.strings && fictopolisAdmin.strings.actionError) || 'An error occurred. Please try again.');
		});
	}

	function toggleReportBlockPanel(e) {
		e.preventDefault();
		var reportId = parseInt($(this).data('report-id'), 10) || 0;
		var $button = $(this);
		var $row = $('#fictop-report-panel-row-' + reportId);
		var expanded = $row.hasClass('is-open');
		if (!$row.length) {
			return;
		}
		$('.fictop-report-detail-row').removeClass('is-open').hide();
		$('.fictop-report-toggle-block').attr('aria-expanded', 'false');
		if (!expanded) {
			$row.addClass('is-open').css('display', 'table-row');
		}
		$button.attr('aria-expanded', expanded ? 'false' : 'true');
	}

	function cancelReportBlockPanel(e) {
		e.preventDefault();
		var reportId = parseInt($(this).data('report-id'), 10) || 0;
		$('#fictop-report-panel-row-' + reportId).removeClass('is-open').hide();
		$('.fictop-report-toggle-block[data-report-id="' + reportId + '"]').attr('aria-expanded', 'false');
	}

	function submitReportAction(actionName, reportId, extraData, $busyTarget) {
		var payload = $.extend({ action: actionName, nonce: getModerationNonce(), report_id: reportId }, extraData || {});
		if ($busyTarget && $busyTarget.length) {
			$busyTarget.prop('disabled', true);
		}
		$.ajax({ url: fictopolisAdmin.ajaxUrl || ajaxurl, type: 'POST', data: payload }).done(function(response) {
			if (response && response.success) {
				window.location.reload();
				return;
			}
			window.alert((response && response.data && response.data.message) || ((fictopolisAdmin.strings && fictopolisAdmin.strings.actionError) || 'An error occurred. Please try again.'));
			if ($busyTarget && $busyTarget.length) {
				$busyTarget.prop('disabled', false);
			}
		}).fail(function() {
			window.alert((fictopolisAdmin.strings && fictopolisAdmin.strings.actionError) || 'An error occurred. Please try again.');
			if ($busyTarget && $busyTarget.length) {
				$busyTarget.prop('disabled', false);
			}
		});
	}

	function submitReportBlock(e) {
		e.preventDefault();
		var reportId = parseInt($(this).data('report-id'), 10) || 0;
		var $panel = $('.fictop-report-block-panel[data-report-id="' + reportId + '"]');
		submitReportAction('fictop_block_report', reportId, {
			block_reason: $panel.find('.fictop-report-block-reason').val() || '',
			internal_note: $panel.find('.fictop-report-internal-note').val() || '',
			author_message: $panel.find('.fictop-report-author-message').val() || ''
		}, $(this));
	}

	function dismissReport(e) {
		e.preventDefault();
		if (!window.confirm((fictopolisAdmin.strings && fictopolisAdmin.strings.reportDismissConfirm) || 'Dismiss this report?')) {
			return;
		}
		submitReportAction('fictop_dismiss_report', parseInt($(this).data('report-id'), 10) || 0, {}, $(this));
	}

	function deleteReport(e) {
		e.preventDefault();
		if (!window.confirm((fictopolisAdmin.strings && fictopolisAdmin.strings.reportDeleteConfirm) || 'Delete this report?')) {
			return;
		}
		submitReportAction('fictop_delete_report', parseInt($(this).data('report-id'), 10) || 0, {}, $(this));
	}

	function blockCommentReport(e) {
		e.preventDefault();
		if (!window.confirm((fictopolisAdmin.strings && fictopolisAdmin.strings.reportCommentBlockConfirm) || 'Block this reported comment?')) {
			return;
		}
		submitReportAction('fictop_block_report', parseInt($(this).data('report-id'), 10) || 0, {}, $(this));
	}

	function initBlacklistActions() {
		function submitAction(action, payload, $button) {
			if ($button && $button.length) {
				$button.prop('disabled', true);
			}

			$.ajax({
				url: fictopolisAdmin.ajaxUrl || ajaxurl,
				type: 'POST',
				data: $.extend(
					{
						action: action,
						nonce: getModerationNonce()
					},
					payload || {}
				)
			}).done(function(response) {
				if (response && response.success) {
					window.location.reload();
					return;
				}

				window.alert((response && response.data && response.data.message) || ((fictopolisAdmin.strings && fictopolisAdmin.strings.actionError) || 'An error occurred. Please try again.'));
				if ($button && $button.length) {
					$button.prop('disabled', false);
				}
			}).fail(function() {
				window.alert((fictopolisAdmin.strings && fictopolisAdmin.strings.actionError) || 'An error occurred. Please try again.');
				if ($button && $button.length) {
					$button.prop('disabled', false);
				}
			});
		}

		$(document).on('click', '.fictop-blacklist-reporter', function(e) {
			e.preventDefault();
			var $button = $(this);
			if (!window.confirm((fictopolisAdmin.strings && fictopolisAdmin.strings.blacklistReporterConfirm) || 'Blacklist this reporter? They will no longer be able to submit reports.')) {
				return;
			}

			submitAction(
				'fictop_blacklist_reporter',
				{
					user_id: parseInt($button.data('user-id'), 10) || 0,
					ip: String($button.data('ip') || '').trim()
				},
				$button
			);
		});

		$(document).on('click', '.fictop-blacklist-message-sender', function(e) {
			e.preventDefault();
			var $button = $(this);
			if (!window.confirm((fictopolisAdmin.strings && fictopolisAdmin.strings.blacklistMessageSenderConfirm) || 'Blacklist this author? They will no longer be able to send moderation messages.')) {
				return;
			}

			submitAction(
				'fictop_blacklist_message_sender',
				{
					user_id: parseInt($button.data('user-id'), 10) || 0
				},
				$button
			);
		});

		$(document).on('click', '.fictop-unblacklist', function(e) {
			e.preventDefault();
			var $button = $(this);
			if (!window.confirm((fictopolisAdmin.strings && fictopolisAdmin.strings.unblacklistConfirm) || 'Remove this blacklist entry?')) {
				return;
			}

			submitAction(
				'fictop_remove_blacklist',
				{
					blacklist_id: parseInt($button.data('blacklist-id'), 10) || 0
				},
				$button
			);
		});

		$(document).on('click', '.fictop-unblock-content', function(e) {
			e.preventDefault();
			var $button = $(this);
			if (!window.confirm((fictopolisAdmin.strings && fictopolisAdmin.strings.unblockConfirm) || 'Unblock this content?')) {
				return;
			}

			submitAction(
				'fictop_unblock_content',
				{
					target_type: String($button.data('target-type') || '').trim(),
					target_id: parseInt($button.data('target-id'), 10) || 0
				},
				$button
			);
		});
	}

	/**
	 * Close modal
	 */
	function closeModal(e) {
		if (e) {
			e.preventDefault();
		}

		var $modal = $('.fictop-admin-modal:visible');

		if ($modal.hasClass('fictop-fandoms-modal')) {
			$modal.fadeOut(200, function() {
				$modal.attr('aria-hidden', 'true');
			});
		} else {
			$modal.fadeOut(200, function() {
				$modal.remove();
			});
		}

		$('body').removeClass('fictop-admin-modal-open');
	}

	/**
	 * Show error message in modal
	 */
	function showModalError(message) {
		var errorHtml = '<h2>' + escapeHtml(__('Error', 'fictopolis')) + '</h2>' +
			'<p class="error">' + escapeHtml(message) + '</p>' +
			'<div class="fictop-admin-modal-actions">' +
				'<button type="button" class="button fictop-admin-modal-close">' + escapeHtml(__('Close', 'fictopolis')) + '</button>' +
			'</div>';
		$('.fictop-admin-modal-content').html(errorHtml);
	}

	/**
	 * Escape HTML to prevent XSS
	 */
	function escapeHtml(text) {
		var map = {
			'&': '&amp;',
			'<': '&lt;',
			'>': '&gt;',
			'"': '&quot;',
			"'": '&#039;'
		};
		return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
	}

	// Initialize when document is ready
	$(document).ready(init);

})(jQuery);
