/**
 * Search of stories to add to a collection or series
 *
 * The server sends the lines ready to show: see Fictop_Story_List::render_story_search().
 *
 * @package Fictopolis
 */
(function() {
	'use strict';

	function initStorySearch(box) {
		const input = box.querySelector('input[type="search"]');
		const list = box.querySelector('.fictop-rows');
		const message = box.querySelector('.fictop-story-search-message');
		const more = box.querySelector('.fictop-story-search-more');
		let timer = null;
		let request = 0;
		let query = '';

		function clear() {
			list.innerHTML = '';
			message.textContent = '';
			more.hidden = true;
		}

		function search(offset) {
			const current = ++request;
			const url = new URL(box.dataset.url);
			url.searchParams.set('q', query);
			url.searchParams.set('offset', offset);

			fetch(url, {
				credentials: 'same-origin',
				headers: { 'X-WP-Nonce': box.dataset.nonce }
			}).then(function(response) {
				if (!response.ok) {
					throw new Error(response.status);
				}
				return response.json();
			}).then(function(data) {
				// The person already typed something else.
				if (current !== request) {
					return;
				}
				if (!offset) {
					clear();
				}
				list.insertAdjacentHTML('beforeend', data.html);
				message.textContent = list.children.length ? '' : box.dataset.none;
				more.hidden = !data.more;
				more.disabled = false;
				if (offset && data.count) {
					list.children[offset].querySelector('a').focus();
				}
			}).catch(function() {
				if (current === request) {
					message.textContent = box.dataset.error;
					more.disabled = false;
				}
			});
		}

		function searchNow() {
			clearTimeout(timer);
			const typed = input.value.trim();
			if (typed === query) {
				return;
			}
			query = typed;
			if (query) {
				search(0);
			} else {
				request++;
				clear();
			}
		}

		input.addEventListener('input', function() {
			clearTimeout(timer);
			timer = setTimeout(searchNow, 300);
		});
		input.addEventListener('keydown', function(event) {
			if (event.key === 'Enter') {
				event.preventDefault();
				searchNow();
			}
		});
		more.addEventListener('click', function() {
			more.disabled = true;
			search(list.children.length);
		});

		// Add the story without leaving the search. The answer is the edit page with the new list.
		list.addEventListener('submit', function(event) {
			const form = event.target;
			const button = form.querySelector('button');
			event.preventDefault();
			if (button.disabled) {
				return;
			}
			button.disabled = true;

			fetch(form.action, {
				method: 'POST',
				credentials: 'same-origin',
				body: new FormData(form)
			}).then(function(response) {
				if (!response.ok) {
					throw new Error(response.status);
				}
				return response.text();
			}).then(function(html) {
				const page = new DOMParser().parseFromString(html, 'text/html');
				const answer = page.querySelector('#fictop-messages .fictop-message');
				const section = page.getElementById(box.dataset.section);
				if (!answer || !section) {
					throw new Error('No answer');
				}

				const added = answer.classList.contains('fictop-message-success');
				window.FictopMessages.show(added ? 'success' : 'error', answer.querySelector('.fictop-message-content').textContent.trim());
				document.getElementById(box.dataset.section).replaceWith(document.importNode(section, true));
				if (!added) {
					button.disabled = false;
					return;
				}

				const status = document.createElement('span');
				status.className = 'fictop-story-search-status';
				status.tabIndex = -1;
				status.textContent = form.dataset.added;
				form.replaceWith(status);
				status.focus();
			}).catch(function() {
				window.FictopMessages.show('error', box.dataset.error);
				button.disabled = false;
			});
		});
	}

	document.querySelectorAll('.fictop-story-search').forEach(initStorySearch);
})();
