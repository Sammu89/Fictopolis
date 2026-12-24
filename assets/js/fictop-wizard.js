/**
 * Fictopolis - Setup Wizard JavaScript
 *
 * Handles wizard step navigation, form validation, and AJAX submissions.
 *
 * @package Fictopolis
 * @since 1.0.0
 */

(function($) {
	'use strict';

	const { __, sprintf } = wp.i18n;

	/**
	 * Wizard object
	 */
	var FictopWizard = {
		/**
		 * Initialize wizard
		 */
		init: function() {
			this.bindEvents();
			this.updatePreviewSlugs();
		},

		/**
		 * Bind event handlers
		 */
		bindEvents: function() {
			// Next button click
			$('.fictop-wizard-next').on('click', this.handleNext.bind(this));

			// Complete button click (use button selector to avoid triggering on div clicks)
			$('button.fictop-wizard-complete').on('click', this.handleComplete.bind(this));

			// Live preview updates for base slug
			$('#fictop_base_slug').on('input', this.updateBaseSlugPreview.bind(this));

			// Live preview updates for story path
			$('#fictop_story_path').on('input', this.updateStoryPathPreview.bind(this));

			// Live preview updates for secondary paths
			$('input[name^="fictop_secondary_paths"]').on('input', this.updateSecondaryPathPreview.bind(this));

			// Form validation on input
			$('.fictop-wizard-form input[required]').on('blur', function() {
			FictopWizard.validateField.call(this);
		});

			// Toggle base slug field based on choice
			$('input[name="fictop_use_base_slug"]').on('change', this.toggleBaseSlugField.bind(this));
			this.toggleBaseSlugField(); // Initial check

			// Step 1: show the details of the chosen use
			$('input[name="fictop_individual_mode"]').on('change', this.toggleUseDetails);
			this.toggleUseDetails();

			// Step 3 role matrix: one role per user.
			$(document).on('change', '.fictop-role-toggle', this.handleRoleToggle.bind(this));
		},

		/**
		 * Show the details of the chosen use of the site, and hide the other ones
		 */
		toggleUseDetails: function() {
			var chosen = $('input[name="fictop_individual_mode"]:checked').val();
			$('.fictop-wizard-use-details').each(function() {
				$(this).toggle($(this).attr('data-individual') === chosen);
			});
		},

		/**
		 * Toggle the visibility of the base slug field
		 */
		toggleBaseSlugField: function() {
			var useBaseSlug = $('input[name="fictop_use_base_slug"]:checked').val() === '1';
			var $baseSlugInput = $('#fictop_base_slug');
			var $baseSlugRow = $baseSlugInput.closest('tr');

			if (useBaseSlug) {
				$baseSlugRow.show();
				$baseSlugInput.prop('disabled', false);
			} else {
				$baseSlugRow.hide();
				// Disable, not just hide: disabled inputs are excluded from
				// serialize() and from required-field validation.
				$baseSlugInput.prop('disabled', true);
			}
			this.updateLiveUrlPreviews();
		},

		/**
		 * Keep Step 3 role selection mutually exclusive per user.
		 *
		 * @param {Event} e Change event
		 */
		handleRoleToggle: function(e) {
			var $current = $(e.currentTarget);

			if (!$current.is(':checked')) {
				return;
			}

			var userId = String($current.data('user-id'));
			var currentRole = String($current.data('role'));
			var oppositeRole = currentRole === 'admin' ? 'moderator' : 'admin';

			$('.fictop-role-toggle[data-user-id="' + userId + '"][data-role="' + oppositeRole + '"]').prop('checked', false);
		},

		/**
		 * Update all live URL previews
		 */
		updateLiveUrlPreviews: function() {
			var useBaseSlug = $('input[name="fictop_use_base_slug"]:checked').val() === '1';
			var baseSlugInput = $('#fictop_base_slug');
			var baseSlug = useBaseSlug && baseSlugInput.length ? baseSlugInput.val().trim() : '';
			
			var storyPathInput = $('#fictop_story_path_slug');
			var storyPath = storyPathInput.length ? storyPathInput.val().trim() : '';
			
			var homeUrl = fictopWizard.homeUrl || (window.location.protocol + '//' + window.location.host);

			var baseUrl = homeUrl + '/';
			if (useBaseSlug && baseSlug) {
				baseUrl += baseSlug + '/';
			}

			// Update base preview
			$('#base-preview-code').html(homeUrl + '/<span class="fictop-dynamic-slug">' + baseSlug + '</span>/');

			// Update story path preview
			var storyPathPreview = baseUrl + '<span class="fictop-dynamic-slug">' + storyPath + '</span>/my-story-title/';
			$('#story-path-preview-code').html(storyPathPreview);

			// Update series preview
			var seriesSlugInput = $('#fictop_series_slug');
			var seriesSlug = seriesSlugInput.length ? seriesSlugInput.val().trim() : '';
			$('#series-preview-code').html(baseUrl + '<span class="fictop-dynamic-slug">' + seriesSlug + '</span>/my-series-title/');

			// Update collections preview
			var collectionsSlugInput = $('#fictop_collections_slug');
			var collectionsSlug = collectionsSlugInput.length ? collectionsSlugInput.val().trim() : '';
			$('#collections-preview-code').html(baseUrl + '<span class="fictop-dynamic-slug">' + collectionsSlug + '</span>/my-collection-title/');

			// Update chapter previews
			var prologueSlugInput = $('#fictop_prologue_slug');
			var prologueSlug = prologueSlugInput.length ? prologueSlugInput.val().trim() : '';
			var chapterSlugInput = $('#fictop_chapter_slug');
			var chapterSlug = chapterSlugInput.length ? chapterSlugInput.val().trim() : '';
			var epilogueSlugInput = $('#fictop_epilogue_slug');
			var epilogueSlug = epilogueSlugInput.length ? epilogueSlugInput.val().trim() : '';

			$('#prologue-preview-code').html(baseUrl + storyPath + '/my-story-title/<span class="fictop-dynamic-slug">' + prologueSlug + '</span>/');
			$('#chapter-preview-code').html(baseUrl + storyPath + '/my-story-title/<span class="fictop-dynamic-slug">' + chapterSlug + '</span>-1/');
			$('#epilogue-preview-code').html(baseUrl + storyPath + '/my-story-title/<span class="fictop-dynamic-slug">' + epilogueSlug + '</span>/');

			// Update user/system previews
			var dashboardSlugInput = $('#fictop_dashboard_slug');
			var dashboardSlug = dashboardSlugInput.length ? dashboardSlugInput.val().trim() : '';
			var membersSlugInput = $('#fictop_members_slug');
			var membersSlug = membersSlugInput.length ? membersSlugInput.val().trim() : '';
			var loginSlugInput = $('#fictop_login_slug');
			var loginSlug = loginSlugInput.length ? loginSlugInput.val().trim() : '';
			var searchSlugInput = $('#fictop_search_slug');
			var searchSlug = searchSlugInput.length ? searchSlugInput.val().trim() : '';
			var registerSlugInput = $('#fictop_register_slug');
			var registerSlug = registerSlugInput.length ? registerSlugInput.val().trim() : '';
			var passwordResetSlugInput = $('#fictop_password-reset_slug');
			var passwordResetSlug = passwordResetSlugInput.length ? passwordResetSlugInput.val().trim() : '';
			var errorSlugInput = $('#fictop_error_slug');
			var errorSlug = errorSlugInput.length ? errorSlugInput.val().trim() : '';
			var maintenanceSlugInput = $('#fictop_maintenance_slug');
			var maintenanceSlug = maintenanceSlugInput.length ? maintenanceSlugInput.val().trim() : '';

			$('#dashboard-preview-code').html(baseUrl + '<span class="fictop-dynamic-slug">' + dashboardSlug + '</span>/');
			$('#members-preview-code').html(baseUrl + '<span class="fictop-dynamic-slug">' + membersSlug + '</span>/username/');
			$('#login-preview-code').html(baseUrl + '<span class="fictop-dynamic-slug">' + loginSlug + '</span>/');
			$('#search-preview-code').html(baseUrl + '<span class="fictop-dynamic-slug">' + searchSlug + '</span>/');
			$('#register-preview-code').html(baseUrl + '<span class="fictop-dynamic-slug">' + registerSlug + '</span>/');
			$('#password-reset-preview-code').html(baseUrl + '<span class="fictop-dynamic-slug">' + passwordResetSlug + '</span>/');
			$('#error-preview-code').html(baseUrl + '<span class="fictop-dynamic-slug">' + errorSlug + '</span>/');
			$('#maintenance-preview-code').html(baseUrl + '<span class="fictop-dynamic-slug">' + maintenanceSlug + '</span>/');
		},

		/**
		 * Handle next button click
		 */
		handleNext: function(e) {
			e.preventDefault();

			var $button = $(e.currentTarget);
			var currentStep = parseInt(fictopWizard.current_step, 10);

			// Validate current step
			if (!this.validateStep(currentStep)) {
				return;
			}

			$button.prop('disabled', true).html('<span class="spinner is-active" style="float: none; margin: 0 8px 0 0;"></span>' + fictopWizard.strings.saving);

			if (currentStep === 1 || currentStep === 2 || currentStep === 3 || currentStep === 4) {
				this.saveStep(currentStep, function(response) {
					if (response.success) {
						window.location.href = response.data.next_url;
					} else {
						$button.prop('disabled', false).text(__('Next', 'fictopolis'));
					}
				});
			} else {
				// No saving needed, just navigate
				var nextUrl = fictopWizard.admin_url + 'admin.php?page=fictop-setup-wizard&step=' + (currentStep + 1);
				nextUrl += FictopWizard.getForceParameter();
				window.location.href = nextUrl;
			}
		},

		/**
		 * Handle complete button click
		 */
	handleComplete: function(e) {
		e.preventDefault();
		this.clearMessages();
		this._retryCount = 0;
		this._doComplete(0);
	},

	/**
	 * Run one completion stage, then the next one, with auto-retry on failure.
	 *
	 * @param {number} index Position in fictopWizard.completion_stages
	 */
	_doComplete: function(index) {
		var self = this;
		var stages = fictopWizard.completion_stages;
		var $button = $('button.fictop-wizard-complete');
		var $status = $('.fictop-wizard-status');
		var startedAt = Date.now();

		// Disable button and show loading state
		$button.prop('disabled', true);
		$button.html('<span class="spinner is-active" style="float: none; margin: 0 8px 0 0;"></span>' + fictopWizard.strings.completing);
		$status.text(stages[index].message);

		$.ajax({
			url: fictopWizard.ajax_url,
			type: 'POST',
			dataType: 'json',
			data: {
				action: 'fictop_wizard_complete',
				stage: stages[index].id,
				nonce: fictopWizard.nonce
			},
			success: function(response) {

				if (response.success) {
					// The last stage, or a setup that was already completed
					if (response.data && response.data.redirect_url) {
						window.location.href = response.data.redirect_url;
						return;
					}

					// Keep each message on screen long enough to be read
					self._retryCount = 0;
					setTimeout(function() {
						self._doComplete(index + 1);
					}, Math.max(0, 700 - (Date.now() - startedAt)));
				} else {

					// Auto-retry once on failure
					if (self._retryCount < 1) {
						self._retryCount++;
						setTimeout(function() { self._doComplete(index); }, 1000);
						return;
					}

					// Build detailed error message
					var errorMsg = response.data.message || fictopWizard.strings.error;

					if (response.data.details && response.data.details.length > 0) {
						errorMsg += '<ul style="margin-top: 10px; list-style: disc; margin-left: 20px;">';
						response.data.details.forEach(function(detail) {
							errorMsg += '<li>' + detail + '</li>';
						});
						errorMsg += '</ul>';
					}

					$status.empty();
					FictopWizard.showMessage('error', errorMsg);
					$button.prop('disabled', false);
					$button.text(fictopWizard.strings.complete_setup || 'Complete Setup');
				}
			},
			error: function(jqXHR, textStatus, errorThrown) {

				// Auto-retry once on failure
				if (self._retryCount < 1) {
					self._retryCount++;
					setTimeout(function() { self._doComplete(index); }, 1000);
					return;
				}

				var errorMsg = fictopWizard.strings.error;

				// Try to parse response for more details
				if (jqXHR.responseText) {
					try {
						var response = JSON.parse(jqXHR.responseText);
						if (response.data && response.data.message) {
							errorMsg = response.data.message;
						}
					} catch (e) {
						// If response is HTML (PHP error), show first 500 chars
						if (jqXHR.responseText.indexOf('<!DOCTYPE') === 0 || jqXHR.responseText.indexOf('<br') === 0) {
							errorMsg += '<br><br><strong>' + __('Server response:', 'fictopolis') + '</strong><pre style="max-height: 300px; overflow: auto; background: #f0f0f0; padding: 10px; margin-top: 10px;">' +
									   jqXHR.responseText.substring(0, 500) + '...</pre>';
						}
					}
				}

				errorMsg += '<br><br><strong>' + __('Please check the WordPress debug log at:', 'fictopolis') + '</strong><br><code>wp-content/debug.log</code>';

				$status.empty();
				FictopWizard.showMessage('error', errorMsg);
				$button.prop('disabled', false);
				$button.text(fictopWizard.strings.complete_setup || 'Complete Setup');
			}
		});
	},

		/**
		 * Validate current step
		 *
		 * @param {number} step Step number
		 * @return {boolean} True if valid
		 */
		validateStep: function(step) {
			var $form = $('#fictop-wizard-form-step-' + step);

			if ($form.length === 0) {
				return true; // No form to validate
			}

			var isValid = true;
			var $requiredFields = $form.find('input[required], select[required]');

			$requiredFields.each(function() {
				if (!FictopWizard.validateField.call(this)) {
					isValid = false;
				}
			});

			if (!isValid) {
				this.showMessage('error', __('Please fill in all required fields correctly.', 'fictopolis'));
			}

			return isValid;
		},

		/**
		 * Validate individual field
		 *
		 * @return {boolean} True if valid
		 */
		validateField: function() {
			var $field = $(this);
			var value = $field.val().trim();
			var pattern = $field.attr('pattern');
			var maxLength = parseInt($field.attr('maxlength'), 10);
			var isValid = true;
			var errorMessage = '';

			// Check if required field is empty
			if ($field.prop('required') && value === '') {
				isValid = false;
				errorMessage = __('This field is required.', 'fictopolis');
			}

			// Check pattern validation
			if (isValid && pattern && value !== '') {
				var regex = new RegExp('^' + pattern + '$');
				if (!regex.test(value)) {
					isValid = false;
					errorMessage = __('Please use only lowercase letters, numbers, and hyphens.', 'fictopolis');
				}
			}

			// Check max length
			if (isValid && maxLength && value.length > maxLength) {
				isValid = false;
				errorMessage = sprintf(
					/* translators: %s: number of characters */
					__('Maximum %s characters allowed.', 'fictopolis'),
					maxLength
				);
			}

			// Show/hide error message
			var $errorMsg = $field.siblings('.field-error');
			if (!isValid) {
				if ($errorMsg.length === 0) {
					$field.after('<span class="field-error" style="color: #d63638; display: block; margin-top: 5px;">' + errorMessage + '</span>');
				} else {
					$errorMsg.text(errorMessage);
				}
				$field.css('border-color', '#d63638');
			} else {
				$errorMsg.remove();
				$field.css('border-color', '');
			}

			return isValid;
		},

		/**
		 * Save step data via AJAX
		 *
		 * @param {number} step Step number
		 * @param {function} callback Success callback
		 */
		saveStep: function(step, callback) {
			var $form = $('#fictop-wizard-form-step-' + step);
			var formData = $form.serialize();

			// Add action and nonce
			formData += '&action=fictop_wizard_save_step';
			formData += '&nonce=' + fictopWizard.nonce;
			formData += '&step=' + step;

			// Check if force parameter is present in current URL and add to AJAX data
			var urlParams = new URLSearchParams(window.location.search);
			if (urlParams.get('force') === 'true') {
				formData += '&force=true';
			}

			$.ajax({
				url: fictopWizard.ajax_url,
				type: 'POST',
				dataType: 'json',
				data: formData,
				success: function(response) {
					if (response.success) {
						callback(response);
					} else {
						FictopWizard.showMessage('error', response.data.message || fictopWizard.strings.error);
						callback(response);
					}
				},
				error: function() {
					FictopWizard.showMessage('error', fictopWizard.strings.error);
					callback({ success: false });
				}
			});
		},

		/**
		 * Update base slug preview
		 */
		updateBaseSlugPreview: function(e) {
			var slug = $(e.currentTarget).val().trim().toLowerCase().replace(/[^a-z0-9-]/g, '');
			$('.fictop-base-slug-preview').text(slug || 'fanfiction');
		},

		/**
		 * Update story path preview
		 */
		updateStoryPathPreview: function(e) {
			var path = $(e.currentTarget).val().trim().toLowerCase().replace(/[^a-z0-9-]/g, '');
			$('.fictop-story-path-preview').text(path || 'stories');
		},

		/**
		 * Update secondary path preview
		 */
		updateSecondaryPathPreview: function(e) {
			var $input = $(e.currentTarget);
			var path = $input.val().trim().toLowerCase().replace(/[^a-z0-9-]/g, '');
			var pathKey = $input.attr('name').match(/\[([a-z]+)\]/)[1];

			$('.fictop-path-preview[data-path="' + pathKey + '"]').text(path || pathKey);
		},

		/**
		 * Initialize preview slugs
		 */
		updatePreviewSlugs: function() {
			// Update base slug preview
			var baseSlug = $('#fictop_base_slug').val();
			if (baseSlug) {
				$('.fictop-base-slug-preview').text(baseSlug);
			}

			// Update story path preview
			var storyPath = $('#fictop_story_path').val();
			if (storyPath) {
				$('.fictop-story-path-preview').text(storyPath);
			}

			// Update secondary path previews
			$('input[name^="fictop_secondary_paths"]').each(function() {
				var $input = $(this);
				var path = $input.val();
				var pathKey = $input.attr('name').match(/\[([a-z]+)\]/)[1];
				if (path) {
					$('.fictop-path-preview[data-path="' + pathKey + '"]').text(path);
				}
			});
		},

		/**
		 * Show message to user
		 *
		 * @param {string} type Message type (success, error, info)
		 * @param {string} message Message text
		 */
		showMessage: function(type, message) {
			var iconClass = '';
			switch (type) {
				case 'success':
					iconClass = 'dashicons-yes-alt';
					break;
				case 'error':
					iconClass = 'dashicons-dismiss';
					break;
				case 'info':
					iconClass = 'dashicons-info';
					break;
			}

			var $message = $('<div class="fictop-wizard-message ' + type + '">' +
				'<span class="dashicons ' + iconClass + '"></span>' +
				'<span>' + message + '</span>' +
				'</div>');

			$('.fictop-wizard-messages').empty().append($message);

			// Scroll to message
			if ($message.offset()) {
				$('html, body').animate({
					scrollTop: $message.offset().top - 100
				}, 500);
			}

			// Auto-hide success messages after 5 seconds
			if (type === 'success') {
				setTimeout(function() {
					$message.fadeOut(function() {
						$(this).remove();
					});
				}, 5000);
			}
		},

		/**
		 * Clear messages
		 */
		clearMessages: function() {
			$('.fictop-wizard-messages').empty();
		},

		/**
		 * Get force parameter from current URL if present
		 *
		 * @return {string} Force parameter string or empty string
		 */
		getForceParameter: function() {
			var urlParams = new URLSearchParams(window.location.search);
			if (urlParams.get('force') === 'true') {
				return '&force=true';
			}
			return '';
		}
	};

	/**
	 * Initialize on document ready
	 */
	$(document).ready(function() {
		if ($('.fictop-wizard-wrap').length > 0) {
			FictopWizard.init();
		}
	});

})(jQuery);

// Content restrictions step: the detailed options depend on the main ones
jQuery(document).ready(function($) {
	function togglePornographicDependency() {
		var pornChecked = $('#fictop_wizard_allow_pornographic_content').is(':checked');
		if ( pornChecked ) {
			$('#fictop_wizard_allow_sexual_content').prop('checked', true).prop('disabled', true);
		} else {
			var warningsEnabled = $('#fictop_wizard_enable_warnings').is(':checked');
			$('#fictop_wizard_allow_sexual_content').prop('disabled', !warningsEnabled);
		}
	}

	function toggleWarningSubOptions() {
		var warningsEnabled = $('#fictop_wizard_enable_warnings').is(':checked');
		$('#fictop-wizard-warning-suboptions').toggle(warningsEnabled);
		if ( !warningsEnabled ) {
			$('#fictop_wizard_allow_sexual_content, #fictop_wizard_allow_pornographic_content').prop('disabled', true);
		} else {
			$('#fictop_wizard_allow_pornographic_content').prop('disabled', false);
			togglePornographicDependency();
		}
	}

	$('#fictop_wizard_enable_warnings').on('change', toggleWarningSubOptions);
	$('#fictop_wizard_allow_pornographic_content').on('change', togglePornographicDependency);
	toggleWarningSubOptions();
});
