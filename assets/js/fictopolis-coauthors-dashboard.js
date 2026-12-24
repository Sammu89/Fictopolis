/* global fictopCoauthorsDashboard */
(function() {
	'use strict';

	function hideIfEmpty(section) {
		if (!section) {
			return;
		}
		var remaining = section.querySelectorAll('.fictop-invitation-item');
		if (remaining.length === 0) {
			section.style.display = 'none';
		}
	}

	function setItemLoading(item, isLoading) {
		if (!item) {
			return;
		}
		var buttons = item.querySelectorAll('button');
		buttons.forEach(function(button) {
			button.disabled = !!isLoading;
		});
	}

	function showError(message) {
		if (window.FictopMessages && typeof window.FictopMessages.error === 'function') {
			window.FictopMessages.error(message);
			return;
		}
		window.alert(message);
	}

	function handleInvitationResponse(button, response) {
		if (!button || typeof fictopCoauthorsDashboard === 'undefined') {
			return;
		}

		var storyId = parseInt(button.getAttribute('data-story-id'), 10) || 0;
		if (!storyId) {
			showError((fictopCoauthorsDashboard.strings && fictopCoauthorsDashboard.strings.invalidStory) ? fictopCoauthorsDashboard.strings.invalidStory : 'Invalid story.');
			return;
		}

		var item = button.closest('.fictop-invitation-item');
		var section = button.closest('.fictop-dashboard-invitations');
		setItemLoading(item, true);

		var payload = new FormData();
		payload.append('action', 'fictop_respond_coauthor');
		payload.append('story_id', String(storyId));
		payload.append('response', response);
		payload.append('nonce', fictopCoauthorsDashboard.nonce);

		fetch(fictopCoauthorsDashboard.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: payload
		}).then(function(res) {
			return res.json();
		}).then(function(data) {
			var responseData = data && data.data ? data.data : {};
			if (!data || !data.success) {
				var errorMessage = responseData.message || ((fictopCoauthorsDashboard.strings && fictopCoauthorsDashboard.strings.error) ? fictopCoauthorsDashboard.strings.error : 'Failed to process invitation response.');
				showError(errorMessage);
				setItemLoading(item, false);
				return;
			}

			if (response === 'accept') {
				window.location.reload();
				return;
			}

			if (item) {
				item.remove();
			}
			hideIfEmpty(section);
		}).catch(function() {
			showError((fictopCoauthorsDashboard.strings && fictopCoauthorsDashboard.strings.error) ? fictopCoauthorsDashboard.strings.error : 'Failed to process invitation response.');
			setItemLoading(item, false);
		});
	}

	function init() {
		if (typeof fictopCoauthorsDashboard === 'undefined') {
			return;
		}

		document.addEventListener('click', function(event) {
			var acceptButton = event.target.closest('.fictop-accept-invitation');
			if (acceptButton) {
				event.preventDefault();
				handleInvitationResponse(acceptButton, 'accept');
				return;
			}

			var refuseButton = event.target.closest('.fictop-refuse-invitation');
			if (refuseButton) {
				event.preventDefault();
				handleInvitationResponse(refuseButton, 'refuse');
				return;
			}

			var blockButton = event.target.closest('.fictop-block-invitation');
			if (blockButton) {
				event.preventDefault();
				handleInvitationResponse(blockButton, 'refuse_block');
			}
		});
	}

	document.addEventListener('DOMContentLoaded', init);
})();
