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
		},

		/**
		 * Bind event handlers
		 */
		bindEvents: function() {
			// Next button click
			$('.fictop-wizard-next').on('click', this.handleNext.bind(this));

			// Complete button click (use button selector to avoid triggering on div clicks)
			$('button.fictop-wizard-complete').on('click', this.handleComplete.bind(this));

			// Form validation on input
			$('.fictop-wizard-form input[required]').on('blur', function() {
			FictopWizard.validateField.call(this);
		});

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
