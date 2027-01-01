(function() {
	const { __, _n, sprintf } = wp.i18n;

	document.addEventListener('DOMContentLoaded', function() {
		// === Licence toggle logic ===
		(function() {
			var licenceTypeSelect = document.getElementById('fictop_story_licence_type');
			var licenceDetails = document.querySelectorAll('[data-licence-detail]');
			var ccToggles = document.getElementById('fictop-cc-toggles');
			var hiddenField = document.getElementById('fictop_story_licence');
			var ccCommercial = document.getElementById('fictop_cc_commercial');
			var ccModifications = document.getElementById('fictop_cc_modifications');
			var ccSharealike = document.getElementById('fictop_cc_sharealike');
			var sharealikeRow = document.getElementById('fictop-cc-sharealike-row');
			var resultLabel = document.getElementById('fictop-cc-result-label');

			if (!licenceTypeSelect || !hiddenField) return;

			var ccLabelMap = {
				'cc-by': 'CC BY',
				'cc-by-sa': 'CC BY-SA',
				'cc-by-nc': 'CC BY-NC',
				'cc-by-nc-sa': 'CC BY-NC-SA',
				'cc-by-nd': 'CC BY-ND',
				'cc-by-nc-nd': 'CC BY-NC-ND'
			};
			var ccSlugMap = {
				'yes|yes|no': 'cc-by',
				'yes|yes|yes': 'cc-by-sa',
				'no|yes|no': 'cc-by-nc',
				'no|yes|yes': 'cc-by-nc-sa',
				'yes|no|no': 'cc-by-nd',
				'no|no|no': 'cc-by-nc-nd'
			};

			function getSelectedType() {
				return licenceTypeSelect.value || 'all-rights-reserved';
			}

			function setActiveDetail(type) {
				licenceDetails.forEach(function(detail) {
					var isActive = detail.getAttribute('data-licence-detail') === type;
					detail.classList.toggle('is-active', isActive);
				});
			}

			function resolveCCSlug() {
				var commercial = ccCommercial && ccCommercial.value === 'yes';
				var modifications = ccModifications && ccModifications.value === 'yes';
				var sharealike = ccSharealike && ccSharealike.value === 'yes';

				if (sharealikeRow) {
					sharealikeRow.style.display = modifications ? '' : 'none';
				}
				if (!modifications) sharealike = false;

				var slug = ccSlugMap[[commercial ? 'yes' : 'no', modifications ? 'yes' : 'no', sharealike ? 'yes' : 'no'].join('|')];
				if (!slug) {
					slug = commercial ? 'cc-by' : 'cc-by-nc';
				}

				hiddenField.value = slug;
				if (resultLabel) {
					resultLabel.textContent = ccLabelMap[slug] || slug;
				}
			}

			function updateLicenceUI() {
				var type = getSelectedType();
				setActiveDetail(type);

				if (type === 'all-rights-reserved') {
					hiddenField.value = 'all-rights-reserved';
					if (ccToggles) {
						ccToggles.style.display = 'none';
					}
				} else if (type === 'public-domain') {
					hiddenField.value = 'public-domain';
					if (ccToggles) {
						ccToggles.style.display = 'none';
					}
				} else if (type === 'creative-commons') {
					if (ccToggles) {
						ccToggles.style.display = 'block';
					}
					resolveCCSlug();
				}
			}

			// Reverse-map existing slug to toggle states on page load
			function initFromSlug() {
				var slug = hiddenField.value;
				if (slug === 'public-domain') {
					licenceTypeSelect.value = 'public-domain';
					return;
				}

				if (!slug || slug === 'all-rights-reserved') {
					licenceTypeSelect.value = 'all-rights-reserved';
					return;
				}

				// It's a CC slug — parse components
				var hasNC = slug.indexOf('-nc') !== -1;
				var hasND = slug.indexOf('-nd') !== -1;
				var hasSA = slug.indexOf('-sa') !== -1;
				licenceTypeSelect.value = 'creative-commons';

				if (ccCommercial) ccCommercial.value = hasNC ? 'no' : 'yes';
				if (ccModifications) ccModifications.value = hasND ? 'no' : 'yes';
				if (ccSharealike) ccSharealike.value = hasSA ? 'yes' : 'no';

				resolveCCSlug();
			}

			licenceTypeSelect.addEventListener('change', updateLicenceUI);
			if (ccCommercial) ccCommercial.addEventListener('change', resolveCCSlug);
			if (ccModifications) ccModifications.addEventListener('change', resolveCCSlug);
			if (ccSharealike) ccSharealike.addEventListener('change', resolveCCSlug);

			initFromSlug();
			updateLicenceUI();
		})();

		// Initialize multi-select dropdowns (warnings)
		document.querySelectorAll('.fictop-warnings-multiselect').forEach(function(select) {
			var trigger = select.querySelector('.multi-select__trigger');
			var checkboxes = select.querySelectorAll('input[type="checkbox"]');
			var placeholder = select.dataset.placeholder || 'Select';

			function updateLabel() {
				var checked = Array.from(checkboxes).filter(function(cb) { return cb.checked; });
				if (checked.length === 0) {
					trigger.textContent = placeholder;
				} else if (checked.length <= 2) {
					trigger.textContent = checked.map(function(cb) {
						var nameEl = cb.parentNode.querySelector('.fictop-warning-name');
						return nameEl ? nameEl.textContent.trim() : '';
					}).join(', ');
				} else {
					/* translators: %d: number of warnings selected */
					trigger.textContent = sprintf(_n('%d warning selected', '%d warnings selected', checked.length, 'fictopolis'), checked.length);
				}
			}

			updateLabel();

			trigger.addEventListener('click', function(e) {
				e.stopPropagation();
				select.classList.toggle('open');
			});

			checkboxes.forEach(function(cb) {
				cb.addEventListener('change', updateLabel);
			});
		});

		// Initialize custom taxonomy multi-select dropdowns
		document.querySelectorAll('.fictop-custom-multiselect').forEach(function(select) {
			var trigger = select.querySelector('.multi-select__trigger');
			var checkboxes = select.querySelectorAll('input[type="checkbox"]');
			var placeholder = select.dataset.placeholder || 'Select';

			function updateLabel() {
				var checked = Array.from(checkboxes).filter(function(cb) { return cb.checked; });
				if (checked.length === 0) {
					trigger.textContent = placeholder;
				} else if (checked.length <= 2) {
					trigger.textContent = checked.map(function(cb) {
						var nameEl = cb.parentNode.querySelector('.fictop-custom-term-name');
						return nameEl ? nameEl.textContent.trim() : '';
					}).join(', ');
				} else {
					/* translators: %d: number of items selected */
					trigger.textContent = sprintf(__('%d selected', 'fictopolis'), checked.length);
				}
			}

			updateLabel();

			trigger.addEventListener('click', function(e) {
				e.stopPropagation();
				select.classList.toggle('open');
			});

			checkboxes.forEach(function(cb) {
				cb.addEventListener('change', updateLabel);
			});
		});

		// Initialize custom taxonomy searchable fields
		document.querySelectorAll('.fictop-custom-search-field').forEach(function(searchField) {
			var taxonomySlug = searchField.dataset.taxonomy;
			var input = searchField.querySelector('.fictop-custom-search-input');
			var resultsContainer = searchField.querySelector('.fictop-custom-search-results');
			var pillContainer = searchField.querySelector('.fictop-selected-custom-terms');
			var inputName = 'fictop_custom_' + taxonomySlug + '[]';
			var searchTimeout = null;

			function getSelectedIds() {
				return Array.from(pillContainer.querySelectorAll('input[type="hidden"]')).map(function(h) {
					return h.value;
				});
			}

			function addPill(id, name) {
				if (getSelectedIds().indexOf(String(id)) !== -1) return;
				var pill = document.createElement('span');
				pill.className = 'fictop-pill-value';
				pill.dataset.id = id;
				pill.innerHTML = '<span class="fictop-pill-value-text">' + name + '</span>' +
					'<button type="button" class="fictop-pill-value-remove" aria-label="' + __('Remove', 'fictopolis') + '">&times;</button>' +
					'<input type="hidden" name="' + inputName + '" value="' + id + '">';
				pillContainer.appendChild(pill);

				pill.querySelector('.fictop-pill-value-remove').addEventListener('click', function() {
					pill.remove();
				});
			}

			function doSearch(query) {
				if (query.length < 2) {
					resultsContainer.innerHTML = '';
					resultsContainer.style.display = 'none';
					return;
				}

				var restUrl = fictopStoryForm.termSearchUrl;
				var url = restUrl + '?taxonomy=' + encodeURIComponent(taxonomySlug) + '&q=' + encodeURIComponent(query);

				fetch(url, {
					headers: { 'X-WP-Nonce': fictopStoryForm.nonceWpRest }
				})
				.then(function(resp) { return resp.json(); })
				.then(function(terms) {
					var selectedIds = getSelectedIds();
					var html = '';
					terms.forEach(function(term) {
						if (selectedIds.indexOf(String(term.id)) === -1) {
							html += '<div class="fictop-custom-search-result" role="option" data-id="' + term.id + '" data-name="' + term.name.replace(/"/g, '&quot;') + '">' + term.name + '</div>';
						}
					});
					if (html === '' && terms.length > 0) {
						html = '<div class="fictop-custom-search-no-results">' + __('All matching terms already selected.', 'fictopolis') + '</div>';
					} else if (html === '') {
						html = '<div class="fictop-custom-search-no-results">' + __('No results found.', 'fictopolis') + '</div>';
					}
					resultsContainer.innerHTML = html;
					resultsContainer.style.display = 'block';

					resultsContainer.querySelectorAll('.fictop-custom-search-result').forEach(function(result) {
						result.addEventListener('click', function() {
							addPill(this.dataset.id, this.dataset.name);
							input.value = '';
							resultsContainer.innerHTML = '';
							resultsContainer.style.display = 'none';
							input.focus();
						});
					});
				})
				.catch(function() {
					resultsContainer.innerHTML = '';
					resultsContainer.style.display = 'none';
				});
			}

			input.addEventListener('input', function() {
				clearTimeout(searchTimeout);
				var query = this.value.trim();
				searchTimeout = setTimeout(function() { doSearch(query); }, 250);
			});

			// Close results when clicking outside
			document.addEventListener('click', function(e) {
				if (!searchField.contains(e.target)) {
					resultsContainer.innerHTML = '';
					resultsContainer.style.display = 'none';
				}
			});

			// Allow removing pre-existing pills
			pillContainer.querySelectorAll('.fictop-pill-value-remove').forEach(function(btn) {
				btn.addEventListener('click', function() {
					this.closest('.fictop-pill-value').remove();
				});
			});
		});

		// Close multi-select dropdowns when clicking outside
		document.addEventListener('click', function(e) {
			document.querySelectorAll('.multi-select.open').forEach(function(select) {
				if (!select.contains(e.target)) {
					select.classList.remove('open');
				}
			});
		});

		if (fictopStoryForm.isEditMode) {
		// Chapter order: the rows move at once, and "Save Order" stores the result.
		var chapterOrderBar = document.getElementById('chapter-order-bar');

		function getMovableChapterRows() {
			return Array.prototype.slice.call(document.querySelectorAll('.fictop-chapter-movable'));
		}

		function updateChapterMoveButtons() {
			var rows = getMovableChapterRows();
			rows.forEach(function(row, index) {
				row.querySelector('[data-offset="-1"]').disabled = index === 0;
				row.querySelector('[data-offset="1"]').disabled = index === rows.length - 1;
			});
		}

		if (chapterOrderBar) {
			var chapterOrderSave = document.getElementById('chapter-order-save');

			updateChapterMoveButtons();

			document.querySelectorAll('.fictop-move-chapter').forEach(function(button) {
				button.addEventListener('click', function() {
					var row = button.closest('.fictop-chapter-row');
					var rows = getMovableChapterRows();
					var isUp = button.getAttribute('data-offset') === '-1';
					var other = rows[rows.indexOf(row) + (isUp ? -1 : 1)];
					if (!other) {
						return;
					}

					// The other row is the one that moves in the page, so this button keeps the focus.
					row.parentNode.insertBefore(other, isUp ? row.nextSibling : row);

					// Numbers belong to the places, not to the chapters.
					var label = row.querySelector('.fictop-chapter-label');
					var otherLabel = other.querySelector('.fictop-chapter-label');
					var labelText = label.textContent;
					label.textContent = otherLabel.textContent;
					otherLabel.textContent = labelText;

					updateChapterMoveButtons();
					if (button.disabled) {
						row.querySelector('.fictop-move-chapter:not(:disabled)').focus();
					}

					document.getElementById('chapter-order-status').textContent = label.textContent;
					chapterOrderBar.hidden = false;
				});
			});

			document.getElementById('chapter-order-cancel').addEventListener('click', function() {
				location.reload();
			});

			chapterOrderSave.addEventListener('click', function() {
				var errorMessage = __('The new order could not be saved. Please try again.', 'fictopolis');
				var formData = new FormData();
				formData.append('action', 'fictop_chapters_reorder');
				formData.append('story_id', fictopStoryForm.storyId);
				formData.append('nonce', fictopStoryForm.nonceReorderChapters);
				getMovableChapterRows().forEach(function(row) {
					formData.append('chapter_order[]', row.getAttribute('data-chapter-id'));
				});

				chapterOrderSave.disabled = true;
				fetch(fictopStoryForm.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: formData
				})
				.then(function(response) {
					return response.json();
				})
				.then(function(data) {
					if (data.success) {
						// Reload because the links of the chapters have changed.
						chapterOrderBar.hidden = true;
						FictopMessages.queue('success', data.data.message);
						location.reload();
						return;
					}
					chapterOrderSave.disabled = false;
					FictopMessages.show('error', (data.data && data.data.message) || errorMessage);
				})
				.catch(function(error) {
					chapterOrderSave.disabled = false;
					FictopMessages.show('error', errorMessage);
					console.error('Error:', error);
				});
			});
		}

		// Chapter hide buttons with AJAX
		var chapterHideButtons = document.querySelectorAll('.fictop-hide-chapter');
			chapterHideButtons.forEach(function(button) {
				button.addEventListener('click', function(e) {
					e.preventDefault();
					var rowElement = button.closest('tr');
					var chapterTitle = this.getAttribute('data-chapter-title');
					if (!chapterTitle && rowElement) {
						var titleCell = rowElement.querySelector('td:nth-child(2)');
						chapterTitle = titleCell ? titleCell.textContent.trim() : '';
					}
					if (!chapterTitle) {
						chapterTitle = __('this chapter', 'fictopolis');
					}
					var chapterId = this.getAttribute('data-chapter-id');
					var buttonElement = this;

					var hideChapter = function() {
						buttonElement.disabled = true;
						buttonElement.textContent = FictopFormLabels.hiding;

						var formData = new FormData();
						formData.append('action', 'fictop_hide_chapter');
						formData.append('chapter_id', chapterId);
						formData.append('nonce', fictopStoryForm.nonceHideChapter);

						fetch(fictopStoryForm.ajaxUrl, {
							method: 'POST',
							credentials: 'same-origin',
							body: formData
						})
						.then(function(response) {
							return response.json();
						})
						.then(function(data) {
							if (data.success) {
								if (data.data.story_auto_drafted) {
									FictopMessages.queue('warning', FictopFormLabels.hideChapterAutoDraftAlert);
								}
								location.reload();
								return;
							}
							buttonElement.disabled = false;
							buttonElement.textContent = FictopFormLabels.hide;
							FictopMessages.show('error', data.data.message || FictopFormLabels.errorHidingChapter);
						})
						.catch(function(error) {
							buttonElement.disabled = false;
							buttonElement.textContent = FictopFormLabels.hide;
							FictopMessages.show('error', FictopFormLabels.errorHidingChapter);
							console.error('Error:', error);
						});
					};

					// The question also says when the story is left without visible chapters.
					var checkFormData = new FormData();
					checkFormData.append('action', 'fictop_check_last_chapter');
					checkFormData.append('chapter_id', chapterId);
					checkFormData.append('nonce', fictopStoryForm.nonceCheckLastChapter);

					fetch(fictopStoryForm.ajaxUrl, {
						method: 'POST',
						credentials: 'same-origin',
						body: checkFormData
					})
					.then(function(response) {
						return response.json();
					})
					.then(function(checkData) {
						return checkData.success && checkData.data.is_last_chapter;
					})
					.catch(function(error) {
						console.error('Error checking last chapter:', error);
						return false;
					})
					.then(function(isLastChapter) {
						/* translators: %s: chapter title */
						var text = sprintf(__('Are you sure you want to hide "%s"?', 'fictopolis'), chapterTitle);
						if (isLastChapter) {
							text += '\n\n' + __('This is the last visible chapter, prologue, or epilogue. Hiding it will hide your story from readers.', 'fictopolis');
						}
						window.FictopConfirm.open({
							text: text,
							confirmLabel: FictopFormLabels.hide,
							onConfirm: hideChapter
						});
					});
			});
		});

		// Chapter publish buttons with AJAX and validation
		var chapterPublishButtons = document.querySelectorAll('.fictop-publish-chapter');
		chapterPublishButtons.forEach(function(button) {
			button.addEventListener('click', function(e) {
				e.preventDefault();
				var chapterId = this.getAttribute('data-chapter-id');
				var buttonElement = this;

				// Disable button to prevent double-clicks
				buttonElement.disabled = true;
				buttonElement.textContent = FictopFormLabels.publishing;

				// Prepare AJAX request
				var formData = new FormData();
				formData.append('action', 'fictop_publish_chapter');
				formData.append('chapter_id', chapterId);
				formData.append('nonce', fictopStoryForm.noncePublishChapter);

				// Send AJAX request
				fetch(fictopStoryForm.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: formData
				})
				.then(function(response) {
					return response.json();
				})
				.then(function(data) {
					if (data.success) {
						FictopMessages.queue('success', data.data.message);
						location.reload();
					} else {
						// Re-enable button and show error
						buttonElement.disabled = false;
						buttonElement.textContent = FictopFormLabels.publish;

						// Show validation errors if present
						if (data.data && data.data.errors && data.data.errors.length > 0) {
							// Build error message from server-provided messages
							var errorMessage = data.data.message + '\n\n';
							data.data.errors.forEach(function(message) {
								errorMessage += '- ' + message + '\n';
							});
							errorMessage += '\n' + FictopFormLabels.clickEditToFix;
							FictopMessages.show('error', errorMessage);
						} else {
							FictopMessages.show('error', data.data.message || FictopFormLabels.errorPublishingChapter);
						}
					}
				})
				.catch(function(error) {
					// Re-enable button and show error
					buttonElement.disabled = false;
					buttonElement.textContent = FictopFormLabels.publish;
					FictopMessages.show('error', FictopFormLabels.errorPublishingChapter);
					console.error('Error:', error);
				});
			});
		});

			// Chapter delete buttons with modal confirmation and last chapter warning
			function performChapterDelete(buttonElement, chapterId, rowElement) {
				buttonElement.disabled = true;
				buttonElement.textContent = FictopFormLabels.deleting;

				var formData = new FormData();
				formData.append('action', 'fictop_delete_chapter');
				formData.append('chapter_id', chapterId);
				formData.append('nonce', fictopStoryForm.nonceDeleteChapter);

				fetch(fictopStoryForm.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: formData
				})
				.then(function(response) {
					return response.json();
				})
				.then(function(data) {
					if (data.success) {
						if (data.data.story_auto_drafted) {
							FictopMessages.queue('warning', __('Chapter deleted. Your story has been set to Hidden because it no longer has any visible chapters, prologues, or epilogues.', 'fictopolis'));
							window.location.reload();
							return;
						}

						rowElement.style.transition = 'opacity 0.5s ease-out';
						rowElement.style.opacity = '0';

						setTimeout(function() {
							rowElement.remove();
							updateChapterMoveButtons();

							var tableBody = document.querySelector('.fictop-chapters-table tbody');
							if (tableBody && tableBody.children.length === 0) {
								window.location.reload();
							}
						}, 500);
						return;
					}

					buttonElement.disabled = false;
					buttonElement.textContent = FictopFormLabels.delete;
					FictopMessages.show('error', data.data.message || FictopFormLabels.errorDeletingChapter);
				})
				.catch(function(error) {
					buttonElement.disabled = false;
					buttonElement.textContent = FictopFormLabels.delete;
					FictopMessages.show('error', FictopFormLabels.errorDeletingChapter);
					console.error('Error:', error);
				});
			}

			var chapterDeleteButtons = document.querySelectorAll('[data-chapter-id]');
			chapterDeleteButtons.forEach(function(button) {
				if (button.classList.contains('danger')) {
					button.addEventListener('click', function() {
						var chapterTitle = this.getAttribute('data-chapter-title') || '';
						var chapterId = this.getAttribute('data-chapter-id');
						var buttonElement = this;
						var rowElement = buttonElement.closest('tr');

						var checkFormData = new FormData();
						checkFormData.append('action', 'fictop_check_last_chapter');
						checkFormData.append('chapter_id', chapterId);
						checkFormData.append('nonce', fictopStoryForm.nonceDeleteChapter);

						fetch(fictopStoryForm.ajaxUrl, {
							method: 'POST',
							credentials: 'same-origin',
							body: checkFormData
						})
						.then(function(response) {
							return response.json();
						})
						.then(function(checkData) {
							return checkData.success && checkData.data.is_last_chapter;
						})
						.catch(function(error) {
							console.error('Error checking last chapter:', error);
							return false;
						})
						.then(function(isLastChapter) {
							window.FictopConfirm.open({
								title: FictopFormLabels.deleteChapterTitle + (chapterTitle ? ': ' + chapterTitle : ''),
								text: FictopFormLabels.deleteChapterWarning + (isLastChapter ? ' ' + FictopFormLabels.deleteChapterLastWarning : ''),
								confirmLabel: FictopFormLabels.delete,
								isDanger: true,
								onConfirm: function() {
									performChapterDelete(buttonElement, chapterId, rowElement);
								}
							});
						});
					});
					}
				});

		}

		// Form validation for genres (at least one must be checked)
		var storyForm = document.getElementById('fictop-story-form');
		if (storyForm) {
			var storyAjaxUrl = fictopStoryForm.ajaxUrl;

			function highlightFieldContainer(fieldElement) {
				if (!fieldElement) {
					return;
				}

				var fieldContainer = fieldElement.closest('.fictop-form-field');
				if (!fieldContainer) {
					return;
				}

				fieldContainer.style.border = '2px solid #e74c3c';
				setTimeout(function() {
					fieldContainer.style.border = '';
				}, 3000);
			}

			var updateButton = document.getElementById('update-button');
			var changes = window.FictopFormChanges.watch(storyForm, function(hasChanges) {
				if (updateButton) {
					updateButton.disabled = !hasChanges;
				}
			});

			storyForm.addEventListener('submit', function(e) {
				var submitter = e.submitter || document.activeElement;
				var titleField = document.getElementById('fictop_story_title');
				var titleValue = titleField ? titleField.value.trim() : '';
				var genreCheckboxes = document.querySelectorAll('input[name="fictop_story_genres[]"]:checked');

				if (!titleValue) {
					e.preventDefault();
					FictopMessages.show('error', __('Story title is required.', 'fictopolis'));
					if (titleField) {
						titleField.scrollIntoView({ behavior: 'smooth', block: 'center' });
						titleField.focus();
						highlightFieldContainer(titleField);
					}
					return false;
				}

				if (genreCheckboxes.length === 0) {
					e.preventDefault();
					FictopMessages.show('error', __('Please select at least one genre for your story.', 'fictopolis'));
					// Scroll to genres section
					var genresLabel = document.querySelector('label:has(+ .fictop-checkboxes)');
					if (!genresLabel) {
						// Fallback for browsers that don't support :has()
						var genresDiv = document.querySelector('.fictop-checkboxes-grid');
						if (genresDiv && genresDiv.parentElement) {
							genresLabel = genresDiv.parentElement.querySelector('label');
						}
					}
					if (genresLabel) {
						genresLabel.scrollIntoView({ behavior: 'smooth', block: 'center' });
						highlightFieldContainer(genresLabel);
					}
					return false;
				}

				e.preventDefault();

				if (typeof tinymce !== 'undefined' && typeof tinymce.triggerSave === 'function') {
					tinymce.triggerSave();
				}

				var sentState = changes.getState();
				var formData = new FormData(storyForm);
				formData.append('action', 'fictop_submit_story_form');
				if (submitter && submitter.name && submitter.value) {
					formData.set(submitter.name, submitter.value);
				}

				var notesEnabledField = document.querySelector('input[name="fictop_author_notes_enabled"]');
				var notesPositionField = document.querySelector('select[name="fictop_author_notes_position"]');
				var notesTextarea = document.querySelector('textarea[name="fictop_author_notes"]');
				var notesContent = '';
				if (typeof tinymce !== 'undefined' && tinymce.get('fictop_story_author_notes')) {
					notesContent = tinymce.get('fictop_story_author_notes').getContent();
				} else if (notesTextarea) {
					notesContent = notesTextarea.value;
				}

				if (notesEnabledField && notesEnabledField.checked) {
					formData.set('fictop_author_notes_enabled', '1');
				} else {
					formData.delete('fictop_author_notes_enabled');
				}
				formData.set('fictop_author_notes_position', notesPositionField ? notesPositionField.value : 'below');
				formData.set('fictop_author_notes', notesContent);

				var allSubmitButtons = storyForm.querySelectorAll('button[type="submit"]');
				var originalButtonLabel = submitter ? submitter.innerHTML : '';
				allSubmitButtons.forEach(function(button) {
					button.disabled = true;
				});
				if (submitter) {
					submitter.textContent = __('Saving...', 'fictopolis');
				}

				fetch(storyAjaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: formData
				})
				.then(function(response) {
					return response.json();
				})
				.then(function(payload) {
					var data = payload && payload.data ? payload.data : {};

					if (!payload || !payload.success) {
						var errorMessage = '';
						if (data.errors && data.errors.length) {
							errorMessage = data.errors.join(' ');
						} else {
							errorMessage = data.message || __('Failed to save story. Please try again.', 'fictopolis');
						}
						FictopMessages.show('error', errorMessage);
						return;
					}

					changes.reset(sentState);

					var coauthorErrors = (Array.isArray(data.coauthor_errors) ? data.coauthor_errors : []).concat(data.cut_notice || []).join(' ');
					var messageType = coauthorErrors ? 'error' : 'success';
					var message = coauthorErrors || data.message || __('Story saved successfully.', 'fictopolis');

					// A new story, and one that was shown or hidden, has other buttons and other parts.
					if (!submitter || submitter.value !== 'update') {
						FictopMessages.queue(messageType, message);
						window.location.href = data.redirect_url;
						return;
					}

					FictopMessages.show(messageType, message);
					if (data.block_notice) {
						FictopBlockNotice.replace(data.block_notice);
					}

					var nonceInput = storyForm.querySelector('input[name="fictop_story_nonce"]');
					if (nonceInput && data.edit_nonce) {
						nonceInput.value = data.edit_nonce;
					}
					if (data.edit_url) {
						window.history.replaceState({}, '', data.edit_url);
					}
				})
				.catch(function(error) {
					console.error('Error saving story via AJAX:', error);
					FictopMessages.show('error', __('An unexpected error occurred while saving the story.', 'fictopolis'));
				})
				.finally(function() {
					allSubmitButtons.forEach(function(button) {
						button.disabled = false;
					});
					if (submitter) {
						submitter.innerHTML = originalButtonLabel;
					}
					changes.check();
				});
			});
		}
	});
})();

/* Tag Pills System */
(function() {
	'use strict';

	function createTagPill(tag, pillsContainer, hiddenInput, maxTags) {
		var pill = document.createElement('span');
		pill.className = 'fictop-pill-value';

		var text = document.createElement('span');
		text.className = 'fictop-pill-value-text';
		text.textContent = tag;
		pill.appendChild(text);

		var remove = document.createElement('button');
		remove.type = 'button';
		remove.className = 'fictop-pill-value-remove';
		remove.setAttribute('aria-label', 'Remove tag');
		remove.textContent = '\u00d7';
		remove.addEventListener('click', function() {
			pill.remove();
			syncHiddenInput(pillsContainer, hiddenInput);
		});
		pill.appendChild(remove);

		pillsContainer.appendChild(pill);
	}

	function syncHiddenInput(pillsContainer, hiddenInput) {
		var tags = Array.from(pillsContainer.querySelectorAll('.fictop-pill-value-text')).map(function(el) {
			return el.textContent.trim();
		});
		hiddenInput.value = tags.join(', ');
		hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
	}

	function getCurrentTags(pillsContainer) {
		return Array.from(pillsContainer.querySelectorAll('.fictop-pill-value-text')).map(function(el) {
			return el.textContent.trim().toLowerCase();
		});
	}

	function initTagField(typingInput) {
		var targetId = typingInput.getAttribute('data-target');
		if (!targetId) {
			return;
		}

		var hiddenInput = document.getElementById(targetId);
		var pillsContainer = typingInput.parentNode.querySelector('.fictop-tags-pills[data-target="' + targetId + '"]');
		if (!hiddenInput || !pillsContainer) {
			return;
		}

		var maxTags = parseInt(typingInput.getAttribute('data-max-tags'), 10) || 0; // 0 means no limit.
		var wrapper = typingInput.closest('.fictop-tags-input-wrapper');

		// Click on wrapper focuses the typing input
		if (wrapper) {
			wrapper.addEventListener('click', function(e) {
				if (e.target === wrapper || e.target === pillsContainer) {
					typingInput.focus();
				}
			});
		}

		// Initialize pills from existing hidden input value
		var existingValue = (hiddenInput.value || '').trim();
		if (existingValue) {
			existingValue.split(',').forEach(function(tag) {
				var trimmed = tag.trim();
				if (trimmed) {
					createTagPill(trimmed, pillsContainer, hiddenInput, maxTags);
				}
			});
		}

		function addTag(value) {
			var tag = value.trim();
			if (!tag) {
				return;
			}

			var currentTags = getCurrentTags(pillsContainer);
			if (maxTags > 0 && currentTags.length >= maxTags) {
				return;
			}

			if (currentTags.indexOf(tag.toLowerCase()) !== -1) {
				return;
			}

			createTagPill(tag, pillsContainer, hiddenInput, maxTags);
			syncHiddenInput(pillsContainer, hiddenInput);
		}

		typingInput.addEventListener('keydown', function(e) {
			if (e.key === 'Enter' || e.key === ',') {
				e.preventDefault();
				addTag(typingInput.value.replace(/,/g, ''));
				typingInput.value = '';
			}

			if (e.key === 'Backspace' && typingInput.value === '') {
				var pills = pillsContainer.querySelectorAll('.fictop-pill-value');
				if (pills.length > 0) {
					pills[pills.length - 1].remove();
					syncHiddenInput(pillsContainer, hiddenInput);
				}
			}
		});

		// Handle paste with commas
		typingInput.addEventListener('input', function() {
			var val = typingInput.value;
			if (val.indexOf(',') !== -1) {
				var parts = val.split(',');
				for (var i = 0; i < parts.length - 1; i++) {
					addTag(parts[i]);
				}
				typingInput.value = parts[parts.length - 1];
			}
		});
	}

	document.addEventListener('DOMContentLoaded', function() {
		document.querySelectorAll('.fictop-tags-typing').forEach(initTagField);
	});
})();
