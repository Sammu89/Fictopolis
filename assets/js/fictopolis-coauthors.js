/* global fictopCoauthors */
(function() {
	'use strict';

	function debounce(fn, delay) {
		var timer = null;
		return function() {
			var args = arguments;
			clearTimeout(timer);
			timer = setTimeout(function() {
				fn.apply(null, args);
			}, delay);
		};
	}

	function initCoauthorField(container) {
		if (typeof fictopCoauthors === 'undefined') {
			return;
		}

		var storyForm = container.closest('form');
		var searchInput = container.querySelector('#fictop_coauthor_search');
		var resultsBox = container.querySelector('.fictop-coauthor-results');
		var selectedBox = container.querySelector('.fictop-pill-values');
		var maxCoauthors = parseInt(container.getAttribute('data-max-coauthors'), 10) || parseInt(fictopCoauthors.maxCoauthors, 10) || 0;

		// 0 means no limit.
		function isAtLimit() {
			return maxCoauthors > 0 && getSelectedIds().length >= maxCoauthors;
		}

		if (!searchInput || !resultsBox || !selectedBox) {
			return;
		}

		function getCurrentStoryId() {
			if (storyForm) {
				var storyIdInput = storyForm.querySelector('input[name="fictop_story_id"]');
				if (storyIdInput && storyIdInput.value) {
					return parseInt(storyIdInput.value, 10) || 0;
				}
			}
			return parseInt(container.getAttribute('data-story-id'), 10) || 0;
		}

		function getSelectedIds() {
			return Array.from(selectedBox.querySelectorAll('input[name="fictop_story_coauthors[]"]')).map(function(input) {
				return String(input.value || '').trim();
			}).filter(function(value) {
				return value !== '';
			});
		}

		function dispatchChange() {
			document.dispatchEvent(new CustomEvent('fictop-coauthors-changed'));
			if (storyForm && typeof storyForm.dispatchEvent === 'function') {
				storyForm.dispatchEvent(new Event('input', { bubbles: true }));
				storyForm.dispatchEvent(new Event('change', { bubbles: true }));
			}
		}

		function clearResults() {
			resultsBox.innerHTML = '';
		}

		function createSelectedNode(userId, displayName, avatarUrl, status) {
			var wrapper = document.createElement('span');
			wrapper.className = 'fictop-pill-value';
			wrapper.setAttribute('data-id', String(userId));
			wrapper.setAttribute('data-status', status || '');

			if (avatarUrl) {
				var avatar = document.createElement('img');
				avatar.src = avatarUrl;
				avatar.alt = displayName;
				avatar.className = 'fictop-coauthor-avatar';
				wrapper.appendChild(avatar);
			}

			var name = document.createElement('span');
			name.className = 'fictop-pill-value-text';
			name.textContent = displayName;
			wrapper.appendChild(name);

			if (status === 'pending') {
				var badge = document.createElement('span');
				badge.className = 'fictop-badge is-muted';
				badge.setAttribute('data-badge-type', 'status');
				badge.setAttribute('data-badge-scope', 'coauthor-status');
				badge.setAttribute('data-status', 'pending');
				badge.textContent = (fictopCoauthors.strings && fictopCoauthors.strings.pending) ? fictopCoauthors.strings.pending : 'Pending';
				wrapper.appendChild(badge);
			}

			var remove = document.createElement('button');
			remove.type = 'button';
			remove.className = 'fictop-pill-value-remove';
			remove.setAttribute('aria-label', (fictopCoauthors.strings && fictopCoauthors.strings.remove) ? fictopCoauthors.strings.remove : 'Remove co-author');
			remove.textContent = '\u00d7';
			wrapper.appendChild(remove);

			var hidden = document.createElement('input');
			hidden.type = 'hidden';
			hidden.name = 'fictop_story_coauthors[]';
			hidden.value = String(userId);
			wrapper.appendChild(hidden);

			return wrapper;
		}

		function addSelected(userId, displayName, avatarUrl) {
			var selectedIds = getSelectedIds();
			var userIdString = String(userId);
			if (selectedIds.indexOf(userIdString) !== -1) {
				return;
			}

			if (isAtLimit()) {
				clearResults();
				return;
			}

			selectedBox.appendChild(createSelectedNode(userIdString, displayName, avatarUrl || '', ''));
			dispatchChange();
		}

		function renderResults(items) {
			clearResults();
			if (!Array.isArray(items) || !items.length) {
				return;
			}

			var selectedMap = {};
			getSelectedIds().forEach(function(id) {
				selectedMap[id] = true;
			});

			var atLimit = isAtLimit();

			items.forEach(function(item) {
				if (!item || !item.id || !item.display_name) {
					return;
				}

				var id = String(item.id);
				if (selectedMap[id]) {
					return;
				}

				var button = document.createElement('button');
				button.type = 'button';
				button.className = 'fictop-coauthor-result';
				button.setAttribute('data-id', id);
				button.setAttribute('data-name', item.display_name);
				button.setAttribute('data-avatar-url', item.avatar_url || '');

				if (item.avatar_url) {
					var avatar = document.createElement('img');
					avatar.src = item.avatar_url;
					avatar.alt = item.display_name;
					button.appendChild(avatar);
				}

				var label = document.createElement('span');
				label.textContent = item.display_name;
				button.appendChild(label);

				if (atLimit) {
					button.disabled = true;
					button.classList.add('is-disabled');
				}

				resultsBox.appendChild(button);
			});
		}

		function searchUsers(query) {
			if (!query || query.length < 2) {
				clearResults();
				return;
			}

			if (isAtLimit()) {
				clearResults();
				return;
			}

			var url = fictopCoauthors.restUrl + '?q=' + encodeURIComponent(query) + '&limit=20';
			var storyId = getCurrentStoryId();
			if (storyId > 0) {
				url += '&story_id=' + encodeURIComponent(String(storyId));
			}

			fetch(url, {
				method: 'GET',
				headers: {
					'X-WP-Nonce': fictopCoauthors.restNonce
				}
			}).then(function(response) {
				return response.ok ? response.json() : [];
			}).then(function(data) {
				renderResults(data);
			}).catch(function() {
				clearResults();
			});
		}

		var debouncedSearch = debounce(function(event) {
			searchUsers(String(event.target.value || '').trim());
		}, 250);

		searchInput.addEventListener('input', debouncedSearch);

		resultsBox.addEventListener('click', function(event) {
			var target = event.target;
			if (!target.classList.contains('fictop-coauthor-result')) {
				target = target.closest('.fictop-coauthor-result');
			}
			if (!target || target.disabled || target.classList.contains('is-disabled')) {
				return;
			}

			addSelected(
				target.getAttribute('data-id'),
				target.getAttribute('data-name') || target.textContent || '',
				target.getAttribute('data-avatar-url') || ''
			);
			searchInput.value = '';
			clearResults();
		});

		selectedBox.addEventListener('click', function(event) {
			var target = event.target;
			if (!target.classList.contains('fictop-pill-value-remove')) {
				return;
			}
			var wrapper = target.closest('.fictop-pill-value');
			if (wrapper) {
				wrapper.remove();
				dispatchChange();
			}
		});

		document.addEventListener('click', function(event) {
			if (!container.contains(event.target)) {
				clearResults();
			}
		});
	}

	function init() {
		var containers = document.querySelectorAll('.fictop-coauthors-field');
		containers.forEach(function(container) {
			initCoauthorField(container);
		});
	}

	document.addEventListener('DOMContentLoaded', init);
})();
