(function() {
	document.addEventListener('DOMContentLoaded', function() {
		var deleteChapterButton = document.getElementById('delete-chapter-button');
		if (deleteChapterButton) {
			deleteChapterButton.addEventListener('click', function() {
				window.FictopChapterDelete.openConfirm({
					trigger: this,
					chapterId: this.getAttribute('data-chapter-id'),
					chapterTitle: this.getAttribute('data-chapter-title'),
					storyEditUrl: fictopChapterActions.editStoryUrl,
					ajaxUrl: fictopChapterActions.ajaxUrl,
					nonce: fictopChapterActions.nonceDeleteChapter
				});
			});
		}

		// Hide chapter confirmation (delegated so it survives dynamic button state changes)
		var chapterForm = document.getElementById('fictop-chapter-form');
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
				formData.append('action', 'fictop_check_last_chapter');
				formData.append('chapter_id', chapterId);
				formData.append('nonce', fictopChapterActions.nonceCheckLastChapter);

				fetch(fictopChapterActions.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: formData
				})
				.then(function(response) {
					return response.json();
				})
				.then(function(data) {
					var hideChapter = function() {
						hideButton.setAttribute('data-hide-confirmed', '1');
						hideButton.click();
					};

					if (data.success && data.data.is_last_chapter) {
						window.FictopConfirm.open({
							text: FictopFormLabels.hideChapterLastWarning,
							confirmLabel: hideButton.textContent.trim(),
							onConfirm: hideChapter
						});
					} else {
						hideChapter();
					}
				})
				.catch(function(error) {
					console.error('Error checking last chapter:', error);
					FictopMessages.show('error', FictopFormLabels.errorCheckingLastChapter);
				});
			});
		}
	});
})();
