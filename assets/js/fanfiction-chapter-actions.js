(function() {
	document.addEventListener('DOMContentLoaded', function() {
		var deleteChapterButton = document.getElementById('delete-chapter-button');
		if (deleteChapterButton) {
			deleteChapterButton.addEventListener('click', function() {
				window.FanficChapterDelete.openConfirm({
					trigger: this,
					chapterId: this.getAttribute('data-chapter-id'),
					chapterTitle: this.getAttribute('data-chapter-title'),
					storyEditUrl: fanficChapterActions.editStoryUrl,
					ajaxUrl: fanficChapterActions.ajaxUrl,
					nonce: fanficChapterActions.nonceDeleteChapter
				});
			});
		}

		// Hide chapter confirmation (delegated so it survives dynamic button state changes)
		var chapterForm = document.getElementById('fanfic-chapter-form');
		if (chapterForm) {
			chapterForm.addEventListener('click', function(e) {
				var hideButton = e.target.closest('#hide-chapter-button');
				if (!hideButton) {
					return;
				}

				if (hideButton.getAttribute('data-hide-confirmed') === '1') {
					hideButton.removeAttribute('data-hide-confirmed');
					return; // Allow the actual submit click
				}

				e.preventDefault(); // Intercept first click and run checks

				var chapterId = hideButton.getAttribute('data-chapter-id');
				if (!chapterId) {
					hideButton.setAttribute('data-hide-confirmed', '1');
					hideButton.click();
					return;
				}

				// Check if this is the last publishable child via AJAX
				var formData = new FormData();
				formData.append('action', 'fanfic_check_last_chapter');
				formData.append('chapter_id', chapterId);
				formData.append('nonce', fanficChapterActions.nonceCheckLastChapter);

				fetch(fanficChapterActions.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: formData
				})
				.then(function(response) {
					return response.json();
				})
				.then(function(data) {
					var shouldProceed = true;
					if (data.success && data.data.is_last_chapter) {
						shouldProceed = confirm(FanficFormLabels.hideChapterLastWarning);
					}

					if (shouldProceed) {
						hideButton.setAttribute('data-hide-confirmed', '1');
						hideButton.click();
					}
				})
				.catch(function(error) {
					console.error('Error checking last chapter:', error);
					FanficFormMessages.show('error', FanficFormLabels.errorCheckingLastChapter, true);
				});
			});
		}
	});
})();
