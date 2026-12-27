(function() {
	const { __ } = wp.i18n;

	var modal = document.getElementById('fictop-admin-bar-author-modal');
	var blockModal = document.getElementById('fictop-admin-bar-block-modal');
	var trigger = document.getElementById('wp-admin-bar-fictop-story-action-change-author') || document.getElementById('wp-admin-bar-fictop-chapter-action-change-author');
	var blockTriggers = Array.prototype.slice.call(document.querySelectorAll('.fictop-open-block-modal'));
	var cancel = modal ? modal.querySelector('[data-fictop-author-modal-cancel]') : null;
	var blockCancel = blockModal ? blockModal.querySelector('[data-fictop-block-modal-cancel]') : null;
	var confirmButton = modal ? modal.querySelector('[data-fictop-author-modal-confirm]') : null;
	var select = modal ? modal.querySelector('#fictop-admin-bar-author-select') : null;
	var message = modal ? modal.querySelector('.fictop-admin-bar-author-modal__message') : null;
	var backdrop = modal ? modal.querySelector('.fictop-admin-bar-author-modal__backdrop') : null;
	var blockBackdrop = blockModal ? blockModal.querySelector('.fictop-modal-overlay') : null;
	var blockTitle = blockModal ? blockModal.querySelector('#fictop-admin-bar-block-modal-title') : null;
	var blockWarning = blockModal ? blockModal.querySelector('.fictop-modal-warning') : null;
	var blockForm = blockModal ? blockModal.querySelector('#fictop-admin-bar-block-form') : null;
	var blockActionInput = blockForm ? blockForm.querySelector('input[name="action"]') : null;
	var blockTargetInput = blockForm ? blockForm.querySelector('input[name="story_id"], input[name="chapter_id"]') : null;
	var blockNonceInput = blockForm ? blockForm.querySelector('input[name="_wpnonce"]') : null;
	var blockSubmitButton = blockForm ? blockForm.querySelector('.fictop-modal-actions button[type="submit"]') : null;
	var blockReasonSelect = blockModal ? blockModal.querySelector('select[name="block_reason"]') : null;
	var blockReasonText = blockModal ? blockModal.querySelector('textarea[name="block_reason_text"]') : null;
	var blockDefaults = blockModal ? {
		action: blockActionInput ? String(blockActionInput.value || '').trim() : '',
		targetInputName: blockTargetInput ? String(blockTargetInput.name || '').trim() : '',
		targetId: blockTargetInput ? parseInt(blockTargetInput.value || '0', 10) || 0 : 0,
		nonce: blockNonceInput ? String(blockNonceInput.value || '').trim() : '',
		title: blockTitle ? String(blockTitle.textContent || '').trim() : '',
		warning: blockWarning ? String(blockWarning.textContent || '').trim() : '',
		submitLabel: blockSubmitButton ? String(blockSubmitButton.textContent || '').trim() : '',
	} : null;

	function getBlockTriggerConfig(blockTrigger) {
		var targetType = String(blockTrigger.getAttribute('data-fictop-block-target-type') || '').trim();
		var targetId = parseInt(blockTrigger.getAttribute('data-fictop-block-target-id') || '0', 10) || 0;
		var targetAction = String(blockTrigger.getAttribute('data-fictop-block-target-action') || '').trim();
		var targetInputName = String(blockTrigger.getAttribute('data-fictop-block-target-input') || '').trim();
		var nonce = String(blockTrigger.getAttribute('data-fictop-block-nonce') || '').trim();
		var title = String(blockTrigger.getAttribute('data-fictop-block-title') || '').trim();
		var warning = String(blockTrigger.getAttribute('data-fictop-block-warning') || '').trim();
		var submitLabel = String(blockTrigger.getAttribute('data-fictop-block-submit-label') || '').trim();

		if (!targetType) {
			if (blockTrigger.classList.contains('fictop-admin-bar-block-chapter-trigger') || blockTrigger.classList.contains('fictop-chapter-block-toggle')) {
				targetType = 'chapter';
			} else if (blockTrigger.classList.contains('fictop-admin-bar-block-story-trigger') || blockTrigger.classList.contains('fictop-story-block-toggle')) {
				targetType = 'story';
			} else if (blockTrigger.hasAttribute('data-chapter-id')) {
				targetType = 'chapter';
			} else if (blockTrigger.hasAttribute('data-story-id')) {
				targetType = 'story';
			} else if (blockDefaults && blockDefaults.targetInputName) {
				targetType = 'chapter_id' === blockDefaults.targetInputName ? 'chapter' : 'story';
			}
		}

		if (!targetId) {
			if ('chapter' === targetType) {
				targetId = parseInt(blockTrigger.getAttribute('data-chapter-id') || '0', 10) || 0;
				if (!targetId && blockDefaults && 'chapter_id' === blockDefaults.targetInputName) {
					targetId = blockDefaults.targetId || 0;
				}
			} else if ('story' === targetType) {
				targetId = parseInt(blockTrigger.getAttribute('data-story-id') || '0', 10) || 0;
				if (!targetId && blockDefaults && 'story_id' === blockDefaults.targetInputName) {
					targetId = blockDefaults.targetId || 0;
				}
			}
		}

		if (!targetAction && blockActionInput) {
			targetAction = String(blockActionInput.value || '').trim();
		}
		if (!targetAction && blockDefaults) {
			targetAction = blockDefaults.action;
		}
		if (!targetInputName && blockTargetInput) {
			targetInputName = String(blockTargetInput.name || '').trim();
		}
		if (!targetInputName && blockDefaults) {
			targetInputName = blockDefaults.targetInputName;
		}
		if (!nonce && blockNonceInput) {
			nonce = String(blockNonceInput.value || '').trim();
		}
		if (!nonce && blockDefaults) {
			nonce = blockDefaults.nonce;
		}

		if (!title) {
			title = blockDefaults && blockDefaults.title ? blockDefaults.title : ('chapter' === targetType ? __('Block Chapter', 'fictopolis') : __('Block Story', 'fictopolis'));
		}

		if (!warning) {
			warning = blockDefaults && blockDefaults.warning ? blockDefaults.warning : ('chapter' === targetType
				? __('Choose a reason and optional details for the author before blocking this chapter.', 'fictopolis')
				: __('Choose a reason and optional details for the author before blocking this story.', 'fictopolis'));
		}

		if (!submitLabel) {
			submitLabel = blockDefaults && blockDefaults.submitLabel ? blockDefaults.submitLabel : ('chapter' === targetType ? __('Block Chapter', 'fictopolis') : __('Block Story', 'fictopolis'));
		}

		if (!targetAction) {
			targetAction = 'chapter' === targetType ? 'fictop_toggle_chapter_block' : 'fictop_toggle_story_block';
		}
		if (!targetInputName) {
			targetInputName = 'chapter' === targetType ? 'chapter_id' : 'story_id';
		}

		return {
			targetType: targetType,
			targetId: targetId,
			targetAction: targetAction,
			targetInputName: targetInputName,
			nonce: nonce,
			title: title,
			warning: warning,
			submitLabel: submitLabel,
		};
	}

	function configureBlockModal(blockTrigger) {
		var config;

		if (!blockModal || !blockForm || !blockTrigger) {
			return false;
		}

		config = getBlockTriggerConfig(blockTrigger);
		if (!config.targetId || !config.targetAction || !config.targetInputName) {
			return false;
		}

		if (blockTitle) {
			blockTitle.textContent = config.title;
		}
		if (blockWarning) {
			blockWarning.textContent = config.warning;
		}
		if (blockSubmitButton) {
			blockSubmitButton.textContent = config.submitLabel;
		}
		if (blockActionInput) {
			blockActionInput.value = config.targetAction;
		}
		if (blockTargetInput) {
			blockTargetInput.name = config.targetInputName;
			blockTargetInput.value = String(config.targetId);
		}
		if (blockNonceInput && config.nonce) {
			blockNonceInput.value = config.nonce;
		}
		if (blockReasonSelect) {
			blockReasonSelect.value = 'other';
		}
		if (blockReasonText) {
			blockReasonText.value = '';
		}

		return true;
	}

	function setOpen(isOpen) {
		if (!modal) {
			return;
		}
		modal.hidden = !isOpen;
		document.body.classList.toggle('fictop-admin-bar-author-modal-open', isOpen);
	}

	function setBlockOpen(isOpen) {
		if (!blockModal) {
			return;
		}

		blockModal.style.display = isOpen ? 'block' : 'none';
		blockModal.hidden = !isOpen;
		blockModal.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
		document.body.classList.toggle('fictop-admin-bar-author-modal-open', isOpen);
	}

	function setMessage(text, isError) {
		if (!message) {
			return;
		}

		message.textContent = text || '';
		message.classList.toggle('is-error', !!isError);
	}

	if (trigger && modal) {
		trigger.addEventListener('click', function(event) {
			event.preventDefault();
			setMessage('', false);
			setOpen(true);
		});
	}

	[cancel, backdrop].forEach(function(element) {
		if (!element) {
			return;
		}
		element.addEventListener('click', function() {
			setOpen(false);
		});
	});

	[blockCancel, blockBackdrop].forEach(function(element) {
		if (!element) {
			return;
		}

		element.addEventListener('click', function(event) {
			event.preventDefault();
			setBlockOpen(false);
		});
	});

	if (blockTriggers.length && blockModal) {
		blockTriggers.forEach(function(blockTrigger) {
			if (!blockTrigger || blockTrigger.hasAttribute('disabled') || blockTrigger.getAttribute('aria-disabled') === 'true') {
				return;
			}

			blockTrigger.addEventListener('click', function(event) {
				event.preventDefault();
				if (!configureBlockModal(blockTrigger)) {
					return;
				}
				setBlockOpen(true);
				if (blockReasonSelect) {
					blockReasonSelect.focus();
				}
			});
		});
	}

	document.addEventListener('keydown', function(event) {
		if (modal && 'Escape' === event.key && !modal.hidden) {
			setOpen(false);
		}
		if (blockModal && 'Escape' === event.key && !blockModal.hidden) {
			setBlockOpen(false);
		}
	});

	if (confirmButton && select) {
		confirmButton.addEventListener('click', function() {
			var newAuthorId = select.value;
			if (!newAuthorId) {
				setMessage(__('Select an author first.', 'fictopolis'), true);
				return;
			}

			setMessage(__('Updating author...', 'fictopolis'), false);

			var body = new URLSearchParams();
			body.append('action', 'fictop_bulk_change_author');
			body.append('nonce', confirmButton.getAttribute('data-nonce'));
			body.append('new_author_id', newAuthorId);
			body.append('story_ids[]', confirmButton.getAttribute('data-story-id'));

			fetch(fictopAdminBar.ajaxUrl, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
				},
				body: body.toString(),
				credentials: 'same-origin'
			}).then(function(response) {
				return response.json();
			}).then(function(payload) {
				if (!payload || !payload.success) {
					var errorMessage = payload && payload.data && payload.data.message ? payload.data.message : __('Author change failed.', 'fictopolis');
					setMessage(errorMessage, true);
					return;
				}

				setOpen(false);
				window.location.reload();
			}).catch(function() {
				setMessage(__('Author change failed.', 'fictopolis'), true);
			});
		});
	}

	function bridge(adminBarId, hiddenTriggerId) {
		var adminBarTrigger = document.getElementById(adminBarId);
		var hiddenTrigger = document.getElementById(hiddenTriggerId);
		if (!adminBarTrigger || !hiddenTrigger) {
			return;
		}

		adminBarTrigger.addEventListener('click', function(event) {
			event.preventDefault();
			hiddenTrigger.click();
		});
	}

	bridge('wp-admin-bar-fictop-chapter-action-message-author', 'fictop-admin-bar-hidden-message-author');
	bridge('wp-admin-bar-fictop-profile-action-message-user', 'fictop-admin-bar-hidden-message-user');
	bridge('wp-admin-bar-fictop-profile-action-block-user', 'fictop-admin-bar-hidden-block-user');
})();
