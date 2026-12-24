/**
 * Fanfiction Manager - Setup Wizard JavaScript
 *
 * Handles wizard step navigation, form validation, and AJAX submissions.
 *
 * @package FanfictionManager
 * @since 1.0.0
 */

(function($) {
	'use strict';

	const { __, sprintf } = wp.i18n;

	/**
	 * Wizard object
	 */
	var FanficWizard = {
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
			$('.fanfic-wizard-next').on('click', this.handleNext.bind(this));

			// Complete button click (use button selector to avoid triggering on div clicks)
			$('button.fanfic-wizard-complete').on('click', this.handleComplete.bind(this));

			// Live preview updates for base slug
			$('#fanfic_base_slug').on('input', this.updateBaseSlugPreview.bind(this));

			// Live preview updates for story path
			$('#fanfic_story_path').on('input', this.updateStoryPathPreview.bind(this));

			// Live preview updates for secondary paths
			$('input[name^="fanfic_secondary_paths"]').on('input', this.updateSecondaryPathPreview.bind(this));

			// Form validation on input
			$('.fanfic-wizard-form input[required]').on('blur', function() {
			FanficWizard.validateField.call(this);
		});

			// Toggle base slug field based on choice
			$('input[name="fanfic_use_base_slug"]').on('change', this.toggleBaseSlugField.bind(this));
			this.toggleBaseSlugField(); // Initial check

			// Step 3 role matrix: one role per user.
			$(document).on('change', '.fanfic-role-toggle', this.handleRoleToggle.bind(this));
		},

		/**
		 * Toggle the visibility of the base slug field
		 */
		toggleBaseSlugField: function() {
			var useBaseSlug = $('input[name="fanfic_use_base_slug"]:checked').val() === '1';
			var $baseSlugInput = $('#fanfic_base_slug');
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

			$('.fanfic-role-toggle[data-user-id="' + userId + '"][data-role="' + oppositeRole + '"]').prop('checked', false);
		},

		/**
		 * Update all live URL previews
		 */
		updateLiveUrlPreviews: function() {
			var useBaseSlug = $('input[name="fanfic_use_base_slug"]:checked').val() === '1';
			var baseSlugInput = $('#fanfic_base_slug');
			var baseSlug = useBaseSlug && baseSlugInput.length ? baseSlugInput.val().trim() : '';
			
			var storyPathInput = $('#fanfic_story_path_slug');
			var storyPath = storyPathInput.length ? storyPathInput.val().trim() : '';
			
			var homeUrl = fanficWizard.homeUrl || (window.location.protocol + '//' + window.location.host);

			var baseUrl = homeUrl + '/';
			if (useBaseSlug && baseSlug) {
				baseUrl += baseSlug + '/';
			}

			// Update base preview
			$('#base-preview-code').html(homeUrl + '/<span class="fanfic-dynamic-slug">' + baseSlug + '</span>/');

			// Update story path preview
			var storyPathPreview = baseUrl + '<span class="fanfic-dynamic-slug">' + storyPath + '</span>/my-story-title/';
			$('#story-path-preview-code').html(storyPathPreview);

			// Update series preview
			var seriesSlugInput = $('#fanfic_series_slug');
			var seriesSlug = seriesSlugInput.length ? seriesSlugInput.val().trim() : '';
			$('#series-preview-code').html(baseUrl + '<span class="fanfic-dynamic-slug">' + seriesSlug + '</span>/my-series-title/');

			// Update collections preview
			var collectionsSlugInput = $('#fanfic_collections_slug');
			var collectionsSlug = collectionsSlugInput.length ? collectionsSlugInput.val().trim() : '';
			$('#collections-preview-code').html(baseUrl + '<span class="fanfic-dynamic-slug">' + collectionsSlug + '</span>/my-collection-title/');

			// Update chapter previews
			var prologueSlugInput = $('#fanfic_prologue_slug');
			var prologueSlug = prologueSlugInput.length ? prologueSlugInput.val().trim() : '';
			var chapterSlugInput = $('#fanfic_chapter_slug');
			var chapterSlug = chapterSlugInput.length ? chapterSlugInput.val().trim() : '';
			var epilogueSlugInput = $('#fanfic_epilogue_slug');
			var epilogueSlug = epilogueSlugInput.length ? epilogueSlugInput.val().trim() : '';

			$('#prologue-preview-code').html(baseUrl + storyPath + '/my-story-title/<span class="fanfic-dynamic-slug">' + prologueSlug + '</span>/');
			$('#chapter-preview-code').html(baseUrl + storyPath + '/my-story-title/<span class="fanfic-dynamic-slug">' + chapterSlug + '</span>-1/');
			$('#epilogue-preview-code').html(baseUrl + storyPath + '/my-story-title/<span class="fanfic-dynamic-slug">' + epilogueSlug + '</span>/');

			// Update user/system previews
			var dashboardSlugInput = $('#fanfic_dashboard_slug');
			var dashboardSlug = dashboardSlugInput.length ? dashboardSlugInput.val().trim() : '';
			var membersSlugInput = $('#fanfic_members_slug');
			var membersSlug = membersSlugInput.length ? membersSlugInput.val().trim() : '';
			var loginSlugInput = $('#fanfic_login_slug');
			var loginSlug = loginSlugInput.length ? loginSlugInput.val().trim() : '';
			var searchSlugInput = $('#fanfic_search_slug');
			var searchSlug = searchSlugInput.length ? searchSlugInput.val().trim() : '';
			var registerSlugInput = $('#fanfic_register_slug');
			var registerSlug = registerSlugInput.length ? registerSlugInput.val().trim() : '';
			var passwordResetSlugInput = $('#fanfic_password-reset_slug');
			var passwordResetSlug = passwordResetSlugInput.length ? passwordResetSlugInput.val().trim() : '';
			var errorSlugInput = $('#fanfic_error_slug');
			var errorSlug = errorSlugInput.length ? errorSlugInput.val().trim() : '';
			var maintenanceSlugInput = $('#fanfic_maintenance_slug');
			var maintenanceSlug = maintenanceSlugInput.length ? maintenanceSlugInput.val().trim() : '';

			$('#dashboard-preview-code').html(baseUrl + '<span class="fanfic-dynamic-slug">' + dashboardSlug + '</span>/');
			$('#members-preview-code').html(baseUrl + '<span class="fanfic-dynamic-slug">' + membersSlug + '</span>/username/');
			$('#login-preview-code').html(baseUrl + '<span class="fanfic-dynamic-slug">' + loginSlug + '</span>/');
			$('#search-preview-code').html(baseUrl + '<span class="fanfic-dynamic-slug">' + searchSlug + '</span>/');
			$('#register-preview-code').html(baseUrl + '<span class="fanfic-dynamic-slug">' + registerSlug + '</span>/');
			$('#password-reset-preview-code').html(baseUrl + '<span class="fanfic-dynamic-slug">' + passwordResetSlug + '</span>/');
			$('#error-preview-code').html(baseUrl + '<span class="fanfic-dynamic-slug">' + errorSlug + '</span>/');
			$('#maintenance-preview-code').html(baseUrl + '<span class="fanfic-dynamic-slug">' + maintenanceSlug + '</span>/');
		},

		/**
		 * Handle next button click
		 */
		handleNext: function(e) {
			e.preventDefault();

			var $button = $(e.currentTarget);
			var currentStep = parseInt(fanficWizard.current_step, 10);

			// Validate current step
			if (!this.validateStep(currentStep)) {
				return;
			}

			$button.prop('disabled', true).html('<span class="spinner is-active" style="float: none; margin: 0 8px 0 0;"></span>' + fanficWizard.strings.saving);

			if (currentStep === 1 || currentStep === 2 || currentStep === 3 || currentStep === 4) {
				this.saveStep(currentStep, function(response) {
					if (response.success) {
						window.location.href = response.data.next_url;
					} else {
						$button.prop('disabled', false).text(__('Next', 'fanfiction-manager'));
					}
				});
			} else {
				// No saving needed, just navigate
				var nextUrl = fanficWizard.admin_url + 'admin.php?page=fanfic-setup-wizard&step=' + (currentStep + 1);
				nextUrl += FanficWizard.getForceParameter();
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
	 * @param {number} index Position in fanficWizard.completion_stages
	 */
	_doComplete: function(index) {
		var self = this;
		var stages = fanficWizard.completion_stages;
		var $button = $('button.fanfic-wizard-complete');
		var $status = $('.fanfic-wizard-status');
		var startedAt = Date.now();

		// Disable button and show loading state
		$button.prop('disabled', true);
		$button.html('<span class="spinner is-active" style="float: none; margin: 0 8px 0 0;"></span>' + fanficWizard.strings.completing);
		$status.text(stages[index].message);

		$.ajax({
			url: fanficWizard.ajax_url,
			type: 'POST',
			dataType: 'json',
			data: {
				action: 'fanfic_wizard_complete',
				stage: stages[index].id,
				nonce: fanficWizard.nonce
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
					var errorMsg = response.data.message || fanficWizard.strings.error;

					if (response.data.details && response.data.details.length > 0) {
						errorMsg += '<ul style="margin-top: 10px; list-style: disc; margin-left: 20px;">';
						response.data.details.forEach(function(detail) {
							errorMsg += '<li>' + detail + '</li>';
						});
						errorMsg += '</ul>';
					}

					$status.empty();
					FanficWizard.showMessage('error', errorMsg);
					$button.prop('disabled', false);
					$button.text(fanficWizard.strings.complete_setup || 'Complete Setup');
				}
			},
			error: function(jqXHR, textStatus, errorThrown) {

				// Auto-retry once on failure
				if (self._retryCount < 1) {
					self._retryCount++;
					setTimeout(function() { self._doComplete(index); }, 1000);
					return;
				}

				var errorMsg = fanficWizard.strings.error;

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
							errorMsg += '<br><br><strong>' + __('Server response:', 'fanfiction-manager') + '</strong><pre style="max-height: 300px; overflow: auto; background: #f0f0f0; padding: 10px; margin-top: 10px;">' +
									   jqXHR.responseText.substring(0, 500) + '...</pre>';
						}
					}
				}

				errorMsg += '<br><br><strong>' + __('Please check the WordPress debug log at:', 'fanfiction-manager') + '</strong><br><code>wp-content/debug.log</code>';

				$status.empty();
				FanficWizard.showMessage('error', errorMsg);
				$button.prop('disabled', false);
				$button.text(fanficWizard.strings.complete_setup || 'Complete Setup');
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
			var $form = $('#fanfic-wizard-form-step-' + step);

			if ($form.length === 0) {
				return true; // No form to validate
			}

			var isValid = true;
			var $requiredFields = $form.find('input[required], select[required]');

			$requiredFields.each(function() {
				if (!FanficWizard.validateField.call(this)) {
					isValid = false;
				}
			});

			if (!isValid) {
				this.showMessage('error', __('Please fill in all required fields correctly.', 'fanfiction-manager'));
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
				errorMessage = __('This field is required.', 'fanfiction-manager');
			}

			// Check pattern validation
			if (isValid && pattern && value !== '') {
				var regex = new RegExp('^' + pattern + '$');
				if (!regex.test(value)) {
					isValid = false;
					errorMessage = __('Please use only lowercase letters, numbers, and hyphens.', 'fanfiction-manager');
				}
			}

			// Check max length
			if (isValid && maxLength && value.length > maxLength) {
				isValid = false;
				errorMessage = sprintf(
					/* translators: %s: number of characters */
					__('Maximum %s characters allowed.', 'fanfiction-manager'),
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
			var $form = $('#fanfic-wizard-form-step-' + step);
			var formData = $form.serialize();

			// Add action and nonce
			formData += '&action=fanfic_wizard_save_step';
			formData += '&nonce=' + fanficWizard.nonce;
			formData += '&step=' + step;

			// Check if force parameter is present in current URL and add to AJAX data
			var urlParams = new URLSearchParams(window.location.search);
			if (urlParams.get('force') === 'true') {
				formData += '&force=true';
			}

			$.ajax({
				url: fanficWizard.ajax_url,
				type: 'POST',
				dataType: 'json',
				data: formData,
				success: function(response) {
					if (response.success) {
						callback(response);
					} else {
						FanficWizard.showMessage('error', response.data.message || fanficWizard.strings.error);
						callback(response);
					}
				},
				error: function() {
					FanficWizard.showMessage('error', fanficWizard.strings.error);
					callback({ success: false });
				}
			});
		},

		/**
		 * Update base slug preview
		 */
		updateBaseSlugPreview: function(e) {
			var slug = $(e.currentTarget).val().trim().toLowerCase().replace(/[^a-z0-9-]/g, '');
			$('.fanfic-base-slug-preview').text(slug || 'fanfiction');
		},

		/**
		 * Update story path preview
		 */
		updateStoryPathPreview: function(e) {
			var path = $(e.currentTarget).val().trim().toLowerCase().replace(/[^a-z0-9-]/g, '');
			$('.fanfic-story-path-preview').text(path || 'stories');
		},

		/**
		 * Update secondary path preview
		 */
		updateSecondaryPathPreview: function(e) {
			var $input = $(e.currentTarget);
			var path = $input.val().trim().toLowerCase().replace(/[^a-z0-9-]/g, '');
			var pathKey = $input.attr('name').match(/\[([a-z]+)\]/)[1];

			$('.fanfic-path-preview[data-path="' + pathKey + '"]').text(path || pathKey);
		},

		/**
		 * Initialize preview slugs
		 */
		updatePreviewSlugs: function() {
			// Update base slug preview
			var baseSlug = $('#fanfic_base_slug').val();
			if (baseSlug) {
				$('.fanfic-base-slug-preview').text(baseSlug);
			}

			// Update story path preview
			var storyPath = $('#fanfic_story_path').val();
			if (storyPath) {
				$('.fanfic-story-path-preview').text(storyPath);
			}

			// Update secondary path previews
			$('input[name^="fanfic_secondary_paths"]').each(function() {
				var $input = $(this);
				var path = $input.val();
				var pathKey = $input.attr('name').match(/\[([a-z]+)\]/)[1];
				if (path) {
					$('.fanfic-path-preview[data-path="' + pathKey + '"]').text(path);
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

			var $message = $('<div class="fanfic-wizard-message ' + type + '">' +
				'<span class="dashicons ' + iconClass + '"></span>' +
				'<span>' + message + '</span>' +
				'</div>');

			$('.fanfic-wizard-messages').empty().append($message);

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
			$('.fanfic-wizard-messages').empty();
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
		if ($('.fanfic-wizard-wrap').length > 0) {
			FanficWizard.init();
		}
	});

})(jQuery);

// Content restrictions step: the detailed options depend on the main ones
jQuery(document).ready(function($) {
	function togglePornographicDependency() {
		var pornChecked = $('#fanfic_wizard_allow_pornographic_content').is(':checked');
		if ( pornChecked ) {
			$('#fanfic_wizard_allow_sexual_content').prop('checked', true).prop('disabled', true);
		} else {
			var warningsEnabled = $('#fanfic_wizard_enable_warnings').is(':checked');
			$('#fanfic_wizard_allow_sexual_content').prop('disabled', !warningsEnabled);
		}
	}

	function toggleWarningSubOptions() {
		var warningsEnabled = $('#fanfic_wizard_enable_warnings').is(':checked');
		$('#fanfic-wizard-warning-suboptions').toggle(warningsEnabled);
		if ( !warningsEnabled ) {
			$('#fanfic_wizard_allow_sexual_content, #fanfic_wizard_allow_pornographic_content').prop('disabled', true);
		} else {
			$('#fanfic_wizard_allow_pornographic_content').prop('disabled', false);
			togglePornographicDependency();
		}
	}

	$('#fanfic_wizard_enable_warnings').on('change', toggleWarningSubOptions);
	$('#fanfic_wizard_allow_pornographic_content').on('change', togglePornographicDependency);
	toggleWarningSubOptions();
});
