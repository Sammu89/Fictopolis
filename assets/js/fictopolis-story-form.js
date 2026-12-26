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

		function reorderStoryFormFields() {
			var form = document.getElementById('fictop-story-form');
			if (!form) {
				return;
			}

			var formContent = form.querySelector('.fictop-form-content.fictop-auto-columns');
			if (!formContent) {
				return;
			}

			function getField(selector) {
				var element = formContent.querySelector(selector);
				return element ? element.closest('.fictop-form-field') : null;
			}

			function addUnique(fields, field) {
				if (field && fields.indexOf(field) === -1) {
					fields.push(field);
				}
			}

			var titleField = getField('#fictop_story_title');
			var introField = getField('#fictop_story_intro');
			var statusField = getField('#fictop_story_status');
			var languageField = getField('#fictop_story_language');
			var translationsField = formContent.querySelector('.fictop-translations-field');
			translationsField = translationsField ? translationsField.closest('.fictop-form-field') : null;
			var coauthorsField = formContent.querySelector('.fictop-coauthors-field');
			coauthorsField = coauthorsField ? coauthorsField.closest('.fictop-form-field') : null;
			var featuredImageField = getField('#fictop_story_image');
			var genresField = null;
			var genresCheckbox = formContent.querySelector('input[name="fictop_story_genres[]"]');
			if (genresCheckbox) {
				genresField = genresCheckbox.closest('.fictop-form-field');
			}
			var originalWorkField = getField('input[name="fictop_is_original_work"]');
			var fandomsField = formContent.querySelector('.fictop-fandoms-field');
			fandomsField = fandomsField ? fandomsField.closest('.fictop-form-field') : null;
			var warningsField = null;
			var warningsCheckbox = formContent.querySelector('input[name="fictop_story_warnings[]"]');
			if (warningsCheckbox) {
				warningsField = warningsCheckbox.closest('.fictop-form-field');
			}
			var visibleTagsField = getField('#fictop_visible_tags');
			var hiddenTagsField = getField('#fictop_invisible_tags');
			var publicationDateField = getField('#fictop_story_publish_date');
			var authorNotesField = formContent.querySelector('.fictop-author-notes-field');

			var customTaxonomyFields = [];
			var customTaxonomyInputs = formContent.querySelectorAll('[id^="fictop_custom_"], [name^="fictop_custom_"]');
			customTaxonomyInputs.forEach(function(input) {
				var field = input.closest('.fictop-form-field');
				if (field && customTaxonomyFields.indexOf(field) === -1) {
					customTaxonomyFields.push(field);
				}
			});

			var orderedFields = [];
			addUnique(orderedFields, titleField);
			addUnique(orderedFields, introField);
			addUnique(orderedFields, authorNotesField);
			addUnique(orderedFields, statusField);
			addUnique(orderedFields, languageField);
			addUnique(orderedFields, translationsField);
			addUnique(orderedFields, coauthorsField);
			addUnique(orderedFields, featuredImageField);
			addUnique(orderedFields, genresField);
			customTaxonomyFields.forEach(function(field) {
				addUnique(orderedFields, field);
			});
			addUnique(orderedFields, originalWorkField);
			addUnique(orderedFields, fandomsField);
			addUnique(orderedFields, warningsField);
			addUnique(orderedFields, visibleTagsField);
			addUnique(orderedFields, hiddenTagsField);
			addUnique(orderedFields, publicationDateField);

			Array.prototype.forEach.call(formContent.children, function(child) {
				if (child.classList && child.classList.contains('fictop-form-field')) {
					addUnique(orderedFields, child);
				}
			});

			orderedFields.forEach(function(field) {
				formContent.appendChild(field);
			});

			if (originalWorkField && fandomsField) {
				originalWorkField.classList.add('fictop-group-original-fandoms');
				fandomsField.classList.add('fictop-group-original-fandoms');
			}
			if (visibleTagsField && hiddenTagsField) {
				visibleTagsField.classList.add('fictop-group-tags');
				hiddenTagsField.classList.add('fictop-group-tags');
			}
		}

		reorderStoryFormFields();

		function normalizeEditorContent(value) {
			var html = (typeof value === 'string' ? value : '').replace(/\r\n/g, '\n').trim();
			if (!html) {
				return '';
			}

			var probe = document.createElement('div');
			probe.innerHTML = html;

			// Treat TinyMCE placeholder markup as empty content.
			var text = (probe.textContent || '').replace(/\u00a0/g, ' ').trim();
			var meaningfulNode = probe.querySelector('img,video,audio,iframe,object,embed,hr,table,ul,ol,li,blockquote,pre,code');
			if (!text && !meaningfulNode) {
				return '';
			}

			return html;
		}

		function normalizeComparableList(value) {
			var items = (typeof value === 'string' ? value : '')
				.split(',')
				.map(function(item) {
					return item.trim();
				})
				.filter(function(item) {
					return '' !== item;
				});

			items.sort(function(a, b) {
				var aNum = /^-?\d+$/.test(a);
				var bNum = /^-?\d+$/.test(b);
				if (aNum && bNum) {
					return parseInt(a, 10) - parseInt(b, 10);
				}
				return a.localeCompare(b);
			});

			return items.join(',');
		}

		if (fictopStoryForm.isEditMode) {
		// Change detection for Update buttons
		var form = document.getElementById('fictop-story-form');
		if (form) {
			function getCustomTaxonomyState(container) {
				var fields = container.querySelectorAll('[name^="fictop_custom_"]');
				var values = {};

				fields.forEach(function(field) {
					var name = field.name;
					if (!name) {
						return;
					}

					if (!Object.prototype.hasOwnProperty.call(values, name)) {
						values[name] = [];
					}

					if (field.type === 'checkbox' || field.type === 'radio') {
						if (field.checked) {
							values[name].push(field.value || '');
						}
						return;
					}

					if (field.tagName === 'SELECT' && field.multiple) {
						Array.from(field.selectedOptions).forEach(function(option) {
							values[name].push(option.value || '');
						});
						return;
					}

					values[name] = [field.value || ''];
				});

				var parts = [];
				Object.keys(values).sort().forEach(function(name) {
					var entry = values[name];
					if (Array.isArray(entry)) {
						entry = entry.slice().sort();
					}
					parts.push(name + '=' + entry.join(','));
				});

				return parts.join('|');
			}

			function checkForChanges() {
				var titleField = document.getElementById('fictop_story_title');
				var contentField = document.getElementById('fictop_story_intro');
				var statusField = document.getElementById('fictop_story_status');
				var imageField = document.getElementById('fictop_story_image');
				var genreCheckboxes = document.querySelectorAll('input[name="fictop_story_genres[]"]:checked');
				var warningCheckboxes = document.querySelectorAll('input[name="fictop_story_warnings[]"]:checked');
				var fandomInputs = document.querySelectorAll('input[name="fictop_story_fandoms[]"]');
				var translationInputs = document.querySelectorAll('input[name="fictop_story_translations[]"]');
				var coauthorInputs = document.querySelectorAll('input[name="fictop_story_coauthors[]"]');
				var originalCheckbox = document.querySelector('input[name="fictop_is_original_work"]');
				var languageField = document.getElementById('fictop_story_language');
				var visibleTagsField = document.getElementById('fictop_visible_tags');
				var invisibleTagsField = document.getElementById('fictop_invisible_tags');
				var publishDateField = document.getElementById('fictop_story_publish_date');
				var notesEnabledField = document.querySelector('input[name="fictop_author_notes_enabled"]');
				var notesPositionField = document.querySelector('select[name="fictop_author_notes_position"]');
				var notesTextarea = document.querySelector('textarea[name="fictop_author_notes"]');
				var commentsEnabledField = document.querySelector('input[name="fictop_comments_enabled"][type="checkbox"]');

				var currentTitle = titleField ? titleField.value : '';
				var currentContent = contentField ? contentField.value : '';
				var currentStatus = statusField ? statusField.value : '';
				var currentImage = imageField ? imageField.value : '';
				var currentGenres = normalizeComparableList(Array.from(genreCheckboxes).map(function(cb) { return cb.value; }).join(','));
				var currentWarnings = normalizeComparableList(Array.from(warningCheckboxes).map(function(cb) { return cb.value; }).join(','));
				var currentFandoms = normalizeComparableList(Array.from(fandomInputs).map(function(input) { return input.value; }).join(','));
				var currentTranslations = normalizeComparableList(Array.from(translationInputs).map(function(input) { return input.value; }).join(','));
				var currentCoauthors = normalizeComparableList(Array.from(coauthorInputs).map(function(input) { return input.value; }).join(','));
				var currentOriginal = originalCheckbox && originalCheckbox.checked ? '1' : '0';
				var currentLanguage = languageField ? languageField.value : '';
				var currentVisibleTags = visibleTagsField ? visibleTagsField.value : '';
				var currentInvisibleTags = invisibleTagsField ? invisibleTagsField.value : '';
				var currentPublishDate = publishDateField ? publishDateField.value : '';
				var currentNotesEnabled = notesEnabledField && notesEnabledField.checked ? '1' : '0';
				var currentNotesPosition = notesPositionField ? notesPositionField.value : 'below';
				var currentCommentsEnabled = commentsEnabledField && commentsEnabledField.checked ? '1' : '0';
				var currentNotesContent = '';
				if (typeof tinymce !== 'undefined' && tinymce.get('fictop_story_author_notes')) {
					currentNotesContent = tinymce.get('fictop_story_author_notes').getContent();
				} else if (notesTextarea) {
					currentNotesContent = notesTextarea.value;
				}
				currentNotesContent = normalizeEditorContent(currentNotesContent);
				var currentCustomTaxonomies = getCustomTaxonomyState(form);
				var originalTitle = form.getAttribute('data-original-title') || '';
				var originalContent = form.getAttribute('data-original-content') || '';
				var originalGenres = normalizeComparableList(form.getAttribute('data-original-genres') || '');
				var originalStatus = form.getAttribute('data-original-status') || '';
				var originalFandoms = normalizeComparableList(form.getAttribute('data-original-fandoms') || '');
				var originalOriginal = form.getAttribute('data-original-original') || '0';
				var originalImage = form.getAttribute('data-original-image') || '';
				var originalWarnings = normalizeComparableList(form.getAttribute('data-original-warnings') || '');
				var originalLanguage = form.getAttribute('data-original-language');
				var originalTranslations = normalizeComparableList(form.getAttribute('data-original-translations') || '');
				var originalCoauthors = normalizeComparableList(form.getAttribute('data-original-coauthors') || '');
				var originalVisibleTags = form.getAttribute('data-original-visible-tags');
				var originalInvisibleTags = form.getAttribute('data-original-invisible-tags');
				var originalPublishDate = form.getAttribute('data-original-publish-date');
				var originalCustomTaxonomies = form.getAttribute('data-original-custom-taxonomies');
				var originalNotesEnabled = form.getAttribute('data-original-notes-enabled');
				var originalNotesPosition = form.getAttribute('data-original-notes-position');
				var originalNotesContentAttr = form.getAttribute('data-original-notes-content');
				var originalNotesContent = normalizeEditorContent(originalNotesContentAttr || '');
				var originalCommentsEnabled = form.getAttribute('data-original-comments-enabled');

				if (null === form.getAttribute('data-original-warnings')) {
					form.setAttribute('data-original-warnings', currentWarnings);
				}
				if (null === originalLanguage) {
					originalLanguage = currentLanguage;
					form.setAttribute('data-original-language', originalLanguage);
				}
				if (null === form.getAttribute('data-original-translations')) {
					form.setAttribute('data-original-translations', currentTranslations);
				}
				if (null === form.getAttribute('data-original-coauthors')) {
					form.setAttribute('data-original-coauthors', currentCoauthors);
				}
				if (null === originalVisibleTags) {
					originalVisibleTags = currentVisibleTags;
					form.setAttribute('data-original-visible-tags', originalVisibleTags);
				}
				if (null === originalInvisibleTags) {
					originalInvisibleTags = currentInvisibleTags;
					form.setAttribute('data-original-invisible-tags', originalInvisibleTags);
				}
				if (null === originalPublishDate) {
					originalPublishDate = currentPublishDate;
					form.setAttribute('data-original-publish-date', originalPublishDate);
				}
				if (null === originalCustomTaxonomies) {
					originalCustomTaxonomies = currentCustomTaxonomies;
					form.setAttribute('data-original-custom-taxonomies', originalCustomTaxonomies);
				}
				if (null === originalNotesEnabled) {
					originalNotesEnabled = currentNotesEnabled;
					form.setAttribute('data-original-notes-enabled', originalNotesEnabled);
				}
				if (null === originalNotesPosition) {
					originalNotesPosition = currentNotesPosition;
					form.setAttribute('data-original-notes-position', originalNotesPosition);
				}
				if (null === originalNotesContentAttr) {
					originalNotesContent = currentNotesContent;
					form.setAttribute('data-original-notes-content', originalNotesContent);
				}
				if (null === originalCommentsEnabled) {
					originalCommentsEnabled = currentCommentsEnabled;
					form.setAttribute('data-original-comments-enabled', originalCommentsEnabled);
				}

				var hasChanges = (currentTitle !== originalTitle) ||
								(currentContent !== originalContent) ||
								(currentStatus !== originalStatus) ||
								(currentImage !== originalImage) ||
								(currentGenres !== originalGenres) ||
								(currentWarnings !== originalWarnings) ||
								(currentFandoms !== originalFandoms) ||
								(currentOriginal !== originalOriginal) ||
								(currentLanguage !== originalLanguage) ||
								(currentTranslations !== originalTranslations) ||
								(currentCoauthors !== originalCoauthors) ||
								(currentVisibleTags !== originalVisibleTags) ||
								(currentInvisibleTags !== originalInvisibleTags) ||
								(currentPublishDate !== originalPublishDate) ||
								(currentCustomTaxonomies !== originalCustomTaxonomies) ||
								(currentNotesEnabled !== originalNotesEnabled) ||
								(currentNotesPosition !== originalNotesPosition) ||
								(currentNotesContent !== originalNotesContent) ||
								(currentCommentsEnabled !== originalCommentsEnabled);

				var liveUpdateBtn = document.getElementById('update-button');
				if (liveUpdateBtn) {
					liveUpdateBtn.disabled = !hasChanges;
				}
			}

			// Universal field tracking: any field mutation inside the current content
			// section re-checks dirty state, including dynamically added fields.
			var formSection = form.closest('.fictop-content-section');
			var listenerScope = formSection || form;

			function isTrackedStoryField(target) {
				if (!target || !form.contains(target)) {
					return false;
				}

				var tagName = target.tagName ? target.tagName.toLowerCase() : '';
				if (tagName !== 'input' && tagName !== 'textarea' && tagName !== 'select') {
					return false;
				}

				var inputType = (target.type || '').toLowerCase();
				if (inputType === 'submit' || inputType === 'button' || inputType === 'reset' || inputType === 'file') {
					return false;
				}

				return true;
			}

			function handleUniversalFieldChange(event) {
				if (!isTrackedStoryField(event.target)) {
					return;
				}
				checkForChanges();
			}

			listenerScope.addEventListener('input', handleUniversalFieldChange, true);
			listenerScope.addEventListener('change', handleUniversalFieldChange, true);

			if (typeof tinymce !== 'undefined') {
				var attachStoryNotesEditorEvents = function(editor) {
					if (!editor || editor.id !== 'fictop_story_author_notes' || editor.fictopDirtyEventsAttached) {
						return;
					}
					editor.on('init', function() {
						var initializedContent = normalizeEditorContent(editor.getContent());
						form.setAttribute('data-original-notes-content', initializedContent);
						checkForChanges();
					});
					editor.on('change keyup paste input NodeChange', function() {
						checkForChanges();
					});
					editor.fictopDirtyEventsAttached = true;
				};

				tinymce.on('AddEditor', function(e) {
					attachStoryNotesEditorEvents(e.editor);
				});

				attachStoryNotesEditorEvents(tinymce.get('fictop_story_author_notes'));
			}

			// Initial check on page load
			checkForChanges();

			window.addEventListener('beforeunload', function(e) {
				if (window.__fictopStoryResetting) {
					return;
				}
				var updateBtn = document.getElementById('update-button');
				var hasUnsaved = (updateBtn && !updateBtn.disabled);
				if (hasUnsaved) {
					e.preventDefault();
				}
			});
		}

		var storyBackButton = document.getElementById('story-back-button');
		if (storyBackButton) {
			storyBackButton.addEventListener('click', function(e) {
				e.preventDefault();
				window.__fictopStoryResetting = true;
				window.location.reload();
			});
		}

			// Delete story confirmation
			var deleteStoryButton = document.getElementById('delete-story-button');

			if (deleteStoryButton) {
				deleteStoryButton.addEventListener('click', function() {
					var storyId = this.getAttribute('data-story-id');
					var storyTitle = this.getAttribute('data-story-title') || '';

					if (!window.FictopStoryDelete) {
						return;
					}

					window.FictopStoryDelete.openConfirm({
						trigger: this,
						buttonElement: deleteStoryButton,
						storyId: storyId,
						storyTitle: storyTitle,
						nonce: fictopStoryForm.nonceDeleteStory,
						redirectUrl: fictopStoryForm.dashboardUrl,
						ajaxUrl: fictopStoryForm.ajaxUrl
					});
				});
			}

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
						FictopFormMessages.queue('success', data.data.message);
						location.reload();
						return;
					}
					chapterOrderSave.disabled = false;
					FictopFormMessages.show('error', (data.data && data.data.message) || errorMessage, true);
				})
				.catch(function(error) {
					chapterOrderSave.disabled = false;
					FictopFormMessages.show('error', errorMessage, true);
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

					// Check if this is the last chapter via AJAX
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
						/* translators: %s: chapter title */
						var confirmMessage = sprintf(__('Are you sure you want to hide "%s"?', 'fictopolis'), chapterTitle);

						// If this is the last chapter, add warning
						if (checkData.success && checkData.data.is_last_chapter) {
							confirmMessage += '\n\n' + __('This is the last visible chapter, prologue, or epilogue. Hiding it will hide your story from readers.', 'fictopolis');
						}

					if (!confirm(confirmMessage)) {
						return; // User cancelled
					}

					// User confirmed - proceed with hide
					buttonElement.disabled = true;
					buttonElement.textContent = FictopFormLabels.hiding;

					// Prepare AJAX request
					var formData = new FormData();
					formData.append('action', 'fictop_hide_chapter');
					formData.append('chapter_id', chapterId);
					formData.append('nonce', fictopStoryForm.nonceHideChapter);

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
							// Show alert if story was auto-drafted
							if (data.data.story_auto_drafted) {
								FictopFormMessages.queue('warning', FictopFormLabels.hideChapterAutoDraftAlert, true);
							}
							// Reload page to show updated status
							location.reload();
						} else {
							// Re-enable button and show error
							buttonElement.disabled = false;
							buttonElement.textContent = FictopFormLabels.hide;
							FictopFormMessages.show('error', data.data.message || FictopFormLabels.errorHidingChapter, true);
						}
					})
					.catch(function(error) {
						// Re-enable button and show error
						buttonElement.disabled = false;
						buttonElement.textContent = FictopFormLabels.hide;
						FictopFormMessages.show('error', FictopFormLabels.errorHidingChapter, true);
						console.error('Error:', error);
					});
				})
				.catch(function(error) {
					console.error('Error checking last chapter:', error);
					// Fall back to simple confirmation
					/* translators: %s: chapter title */
					if (confirm(sprintf(__('Are you sure you want to hide "%s"?', 'fictopolis'), chapterTitle))) {
						// Proceed with hide even if check failed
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
									FictopFormMessages.queue('warning', FictopFormLabels.hideChapterAutoDraftAlert, true);
								}
								location.reload();
							} else {
								buttonElement.disabled = false;
								buttonElement.textContent = FictopFormLabels.hide;
								FictopFormMessages.show('error', data.data.message || FictopFormLabels.errorHidingChapter, true);
							}
						});
					}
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
						// Check if story became publishable
						if (data.data.story_became_publishable) {
							// Redirect to edit page with publish prompt and success parameters
							var editUrl = fictopStoryForm.editStoryUrl;
							// Check if URL already has query parameters
							var separator = editUrl.indexOf('?') !== -1 ? '&' : '?';
							window.location.href = editUrl + separator + 'success=true&show_publish_prompt=1';
						} else {
							// Just reload to show updated chapter status
							location.reload();
						}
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
							FictopFormMessages.show('error', errorMessage, true);
						} else {
							FictopFormMessages.show('error', data.data.message || FictopFormLabels.errorPublishingChapter, true);
						}
					}
				})
				.catch(function(error) {
					// Re-enable button and show error
					buttonElement.disabled = false;
					buttonElement.textContent = FictopFormLabels.publish;
					FictopFormMessages.show('error', FictopFormLabels.errorPublishingChapter, true);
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
							FictopFormMessages.queue('warning', __('Chapter deleted. Your story has been set to Hidden because it no longer has any visible chapters, prologues, or epilogues.', 'fictopolis'), true);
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
					FictopFormMessages.show('error', data.data.message || FictopFormLabels.errorDeletingChapter, true);
				})
				.catch(function(error) {
					buttonElement.disabled = false;
					buttonElement.textContent = FictopFormLabels.delete;
					FictopFormMessages.show('error', FictopFormLabels.errorDeletingChapter, true);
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
							var isLastChapter = checkData.success && checkData.data.is_last_chapter;
						var warning = FictopFormLabels.deleteChapterWarning;
						if (isLastChapter) {
							warning += ' ' + FictopFormLabels.deleteChapterLastWarning;
						}

							if (!window.FictopDeleteConfirmModal) {
								return;
							}

							window.FictopDeleteConfirmModal.open({
								trigger: buttonElement,
								title: FictopFormLabels.deleteChapterTitle + (chapterTitle ? ': ' + chapterTitle : ''),
								warning: warning,
								confirmLabel: FictopFormLabels.delete,
								onConfirm: function() {
									performChapterDelete(buttonElement, chapterId, rowElement);
								}
							});
						})
							.catch(function(error) {
								console.error('Error checking last chapter:', error);
								if (window.FictopDeleteConfirmModal) {
									window.FictopDeleteConfirmModal.open({
								trigger: buttonElement,
								title: FictopFormLabels.deleteChapterTitle + (chapterTitle ? ': ' + chapterTitle : ''),
								warning: FictopFormLabels.deleteChapterWarning,
								confirmLabel: FictopFormLabels.delete,
								onConfirm: function() {
									performChapterDelete(buttonElement, chapterId, rowElement);
										}
									});
								}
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

			function updateStoryOriginalState() {
				var titleField = document.getElementById('fictop_story_title');
				var contentField = document.getElementById('fictop_story_intro');
				var statusField = document.getElementById('fictop_story_status');
				var imageField = document.getElementById('fictop_story_image');
				var genreCheckboxes = document.querySelectorAll('input[name="fictop_story_genres[]"]:checked');
				var warningCheckboxes = document.querySelectorAll('input[name="fictop_story_warnings[]"]:checked');
				var fandomInputs = document.querySelectorAll('input[name="fictop_story_fandoms[]"]');
				var translationInputs = document.querySelectorAll('input[name="fictop_story_translations[]"]');
				var coauthorInputs = document.querySelectorAll('input[name="fictop_story_coauthors[]"]');
				var originalCheckbox = document.querySelector('input[name="fictop_is_original_work"]');
				var languageField = document.getElementById('fictop_story_language');
				var visibleTagsField = document.getElementById('fictop_visible_tags');
				var invisibleTagsField = document.getElementById('fictop_invisible_tags');
				var publishDateField = document.getElementById('fictop_story_publish_date');
				var notesEnabledField = document.querySelector('input[name="fictop_author_notes_enabled"]');
				var notesPositionField = document.querySelector('select[name="fictop_author_notes_position"]');
				var notesTextarea = document.querySelector('textarea[name="fictop_author_notes"]');
				var customTaxonomyFields = storyForm.querySelectorAll('[name^="fictop_custom_"]');
				var notesContent = '';
				if (typeof tinymce !== 'undefined' && tinymce.get('fictop_story_author_notes')) {
					notesContent = tinymce.get('fictop_story_author_notes').getContent();
				} else if (notesTextarea) {
					notesContent = notesTextarea.value;
				}
				notesContent = normalizeEditorContent(notesContent);

				var customTaxonomyValues = {};
				customTaxonomyFields.forEach(function(field) {
					var name = field.name;
					if (!name) {
						return;
					}

					if (!Object.prototype.hasOwnProperty.call(customTaxonomyValues, name)) {
						customTaxonomyValues[name] = [];
					}

					if (field.type === 'checkbox' || field.type === 'radio') {
						if (field.checked) {
							customTaxonomyValues[name].push(field.value || '');
						}
						return;
					}

					if (field.tagName === 'SELECT' && field.multiple) {
						Array.from(field.selectedOptions).forEach(function(option) {
							customTaxonomyValues[name].push(option.value || '');
						});
						return;
					}

					customTaxonomyValues[name] = [field.value || ''];
				});

				var customTaxonomyState = [];
				Object.keys(customTaxonomyValues).sort().forEach(function(name) {
					var values = customTaxonomyValues[name];
					if (Array.isArray(values)) {
						values = values.slice().sort();
					}
					customTaxonomyState.push(name + '=' + values.join(','));
				});

				storyForm.setAttribute('data-original-title', titleField ? titleField.value : '');
				storyForm.setAttribute('data-original-content', contentField ? contentField.value : '');
				storyForm.setAttribute('data-original-status', statusField ? statusField.value : '');
				storyForm.setAttribute('data-original-image', imageField ? imageField.value : '');
				storyForm.setAttribute('data-original-genres', Array.from(genreCheckboxes).map(function(cb) { return cb.value; }).sort().join(','));
				storyForm.setAttribute('data-original-warnings', Array.from(warningCheckboxes).map(function(cb) { return cb.value; }).sort().join(','));
				storyForm.setAttribute('data-original-fandoms', Array.from(fandomInputs).map(function(input) { return input.value; }).sort().join(','));
				storyForm.setAttribute('data-original-translations', Array.from(translationInputs).map(function(input) { return input.value; }).sort().join(','));
				storyForm.setAttribute('data-original-coauthors', Array.from(coauthorInputs).map(function(input) { return input.value; }).sort().join(','));
				storyForm.setAttribute('data-original-original', originalCheckbox && originalCheckbox.checked ? '1' : '0');
				storyForm.setAttribute('data-original-language', languageField ? languageField.value : '');
				storyForm.setAttribute('data-original-visible-tags', visibleTagsField ? visibleTagsField.value : '');
				storyForm.setAttribute('data-original-invisible-tags', invisibleTagsField ? invisibleTagsField.value : '');
				storyForm.setAttribute('data-original-publish-date', publishDateField ? publishDateField.value : '');
				storyForm.setAttribute('data-original-custom-taxonomies', customTaxonomyState.join('|'));
				storyForm.setAttribute('data-original-notes-enabled', notesEnabledField && notesEnabledField.checked ? '1' : '0');
				storyForm.setAttribute('data-original-notes-position', notesPositionField ? notesPositionField.value : 'below');
				storyForm.setAttribute('data-original-notes-content', notesContent);
			}

			function getViewUrlFromEditUrl(editUrl) {
				if (!editUrl) {
					return '';
				}
				try {
					var parsed = new URL(editUrl, window.location.origin);
					parsed.searchParams.delete('action');
					var normalized = parsed.toString();
					if (normalized.slice(-1) === '?') {
						normalized = normalized.slice(0, -1);
					}
					return normalized;
				} catch (err) {
					return '';
				}
			}

			function getBadgeToneClass(statusClass) {
				var normalized = String(statusClass || '').toLowerCase();
				if (['publish', 'published', 'visible', 'active', 'enabled'].indexOf(normalized) !== -1) {
					return 'is-success';
				}
				if (['draft', 'hidden', 'pending'].indexOf(normalized) !== -1) {
					return 'is-warning';
				}
				if (['blocked', 'suspended', 'deleted'].indexOf(normalized) !== -1) {
					return 'is-danger';
				}
				if (['dismissed', 'info'].indexOf(normalized) !== -1) {
					return 'is-info';
				}
				return 'is-muted';
			}

			function getStoryStatusBadgeClass(statusClass) {
				var normalized = String(statusClass || '').toLowerCase();
				var toneClass = getBadgeToneClass(normalized);
				return 'fictop-badge fictop-badge--status fictop-badge--status-lg ' + toneClass + ' fictop-status-' + normalized;
			}

			function syncStoryActionButtons(postStatus, editUrl) {
				var actionsContainer = storyForm.querySelector('.fictop-form-actions');
				if (!actionsContainer) {
					return;
				}

				var actionButtons = actionsContainer.querySelectorAll('button[type="submit"][name="fictop_form_action"]');
				if (actionButtons.length < 2) {
					return;
				}

				var primaryButton = actionButtons[0];
				var secondaryButton = actionButtons[1];
				var viewLink = actionsContainer.querySelector('a[data-fictop-story-view="1"]');
				var viewUrl = getViewUrlFromEditUrl(editUrl);

				// Primary always becomes Update (dirty-tracked, disabled until changes)
				primaryButton.value = 'update';
				primaryButton.id = 'update-button';
				primaryButton.textContent = __('Update', 'fictopolis');
				primaryButton.disabled = true;

				if (postStatus === 'publish') {
					// Secondary becomes Hide Story
					secondaryButton.value = 'save_draft';
					secondaryButton.id = 'hide-story-button';
					secondaryButton.textContent = __('Hide Story', 'fictopolis');
					secondaryButton.disabled = false;

					// Create or update the View link
					if (!viewLink && viewUrl) {
						var cancelLink = actionsContainer.querySelector('a.fictop-button:not([data-fictop-story-view])');
						viewLink = document.createElement('a');
						viewLink.className = 'fictop-button secondary';
						viewLink.target = '_blank';
						viewLink.rel = 'noopener noreferrer';
						viewLink.setAttribute('data-fictop-story-view', '1');
						viewLink.textContent = __('View', 'fictopolis');
						viewLink.href = viewUrl;
						if (cancelLink) {
							actionsContainer.insertBefore(viewLink, cancelLink);
						} else {
							actionsContainer.appendChild(viewLink);
						}
					} else if (viewLink && viewUrl) {
						viewLink.href = viewUrl;
					}
				} else {
					// Secondary becomes Make Visible
					secondaryButton.value = 'publish';
					secondaryButton.id = 'make-visible-button';
					secondaryButton.textContent = __('Make Visible', 'fictopolis');
					secondaryButton.disabled = false;

					if (viewLink) {
						viewLink.remove();
					}
				}
			}

			storyForm.addEventListener('submit', function(e) {
				var submitter = e.submitter || document.activeElement;
				// Kept apart because the buttons are relabelled after a successful save.
				var submittedAction = submitter ? submitter.value : '';
				var titleField = document.getElementById('fictop_story_title');
				var titleValue = titleField ? titleField.value.trim() : '';
				var genreCheckboxes = document.querySelectorAll('input[name="fictop_story_genres[]"]:checked');

				if (!titleValue) {
					e.preventDefault();
					FictopFormMessages.show('error', __('Story title is required.', 'fictopolis'), true);
					if (titleField) {
						titleField.scrollIntoView({ behavior: 'smooth', block: 'center' });
						titleField.focus();
						highlightFieldContainer(titleField);
					}
					return false;
				}

				if (genreCheckboxes.length === 0) {
					e.preventDefault();
					FictopFormMessages.show('error', __('Please select at least one genre for your story.', 'fictopolis'), true);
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
				var originalButtonLabel = submitter ? submitter.textContent : '';
				var shouldRestoreSubmitterLabel = true;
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
						FictopFormMessages.show('error', errorMessage, true);
						return;
					}

					FictopFormMessages.show('success', data.message || __('Story saved successfully.', 'fictopolis'), false);
					if (Array.isArray(data.coauthor_errors) && data.coauthor_errors.length > 0) {
						FictopFormMessages.show('error', data.coauthor_errors.join(' '), true);
					}

					// Keep form synchronized with the story now being in edit mode.
					if (data.story_id) {
						var storyIdInput = storyForm.querySelector('input[name="fictop_story_id"]');
						if (!storyIdInput) {
							storyIdInput = document.createElement('input');
							storyIdInput.type = 'hidden';
							storyIdInput.name = 'fictop_story_id';
							storyForm.appendChild(storyIdInput);
						}
						storyIdInput.value = String(data.story_id);
					}

					var formModeInput = storyForm.querySelector('input[name="fictop_story_form_mode"]');
					if (formModeInput) {
						formModeInput.value = 'edit';
					}

					var nonceInput = storyForm.querySelector('input[name="fictop_story_nonce"]');
					if (nonceInput && data.edit_nonce) {
						nonceInput.value = data.edit_nonce;
					}

					var statusBadge = document.querySelector('[data-badge-type="status"][data-badge-scope="story-form-status"]');
					var formHeader = document.querySelector('.fictop-form-header');
					if (!statusBadge && formHeader) {
						statusBadge = document.createElement('span');
						statusBadge.className = 'fictop-badge fictop-badge--status fictop-badge--status-lg is-muted';
						statusBadge.setAttribute('data-badge-type', 'status');
						statusBadge.setAttribute('data-badge-scope', 'story-form-status');
						formHeader.appendChild(statusBadge);
					}
					if (statusBadge && data.status_class && data.status_label) {
						statusBadge.className = getStoryStatusBadgeClass(data.status_class);
						statusBadge.setAttribute('data-status', data.status_class);
						statusBadge.textContent = data.status_label;
					}

					if (data.block_notice) {
						FictopBlockNotice.replace(data.block_notice);
						submitter.textContent = originalButtonLabel;
					} else if (data.post_status) {
						syncStoryActionButtons(data.post_status, data.edit_url || data.redirect_url || '');
					}
					shouldRestoreSubmitterLabel = false;

					updateStoryOriginalState();

					if (submittedAction === 'add_chapter' && data.redirect_url) {
						window.location.href = data.redirect_url;
						return;
					}

					if (data.edit_url) {
						window.history.replaceState({}, '', data.edit_url);
					}
				})
				.catch(function(error) {
					console.error('Error saving story via AJAX:', error);
					FictopFormMessages.show('error', __('An unexpected error occurred while saving the story.', 'fictopolis'), true);
				})
				.finally(function() {
					allSubmitButtons.forEach(function(button) {
						button.disabled = false;
					});
					if (submitter && shouldRestoreSubmitterLabel) {
						submitter.textContent = originalButtonLabel;
					}
					// Only re-disable the dirty-tracked Update button
					var updateButton = document.getElementById('update-button');
					if (updateButton) {
						updateButton.disabled = true;
					}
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

		var maxTags = parseInt(typingInput.getAttribute('data-max-tags'), 10) || 10;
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
			if (currentTags.length >= maxTags) {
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
