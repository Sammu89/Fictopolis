jQuery(document).ready(function($) {
	const { __ } = wp.i18n;

	// Preview Template
	$('#fanfic-preview-template').on('click', function(e) {
		e.preventDefault();

		// Get editor content
		var subject = $('#email_subject').val();
		var body = '';

		// Get content from TinyMCE or textarea
		if (typeof tinyMCE !== 'undefined' && tinyMCE.get('email_body')) {
			body = tinyMCE.get('email_body').getContent();
		} else {
			body = $('#email_body').val();
		}

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'fanfic_preview_email_template',
				nonce: fanficEmailTemplates.noncePreviewEmail,
				template_type: fanficEmailTemplates.activeTemplate,
				subject: subject,
				body: body
			},
			success: function(response) {
				if (response.success) {
					$('#fanfic-preview-subject').text(response.data.subject);
					$('#fanfic-preview-body').html(response.data.body);
					$('#fanfic-email-preview-modal').fadeIn(200);
				} else {
					alert(response.data.message || __('Preview failed.', 'fanfiction-manager'));
				}
			},
			error: function() {
				alert(__('Preview request failed.', 'fanfiction-manager'));
			}
		});
	});

	// Close Preview Modal
	$('#fanfic-close-preview, #fanfic-email-preview-backdrop').on('click', function() {
		$('#fanfic-email-preview-modal').fadeOut(200);
	});

	// Send Test Email
	$('#fanfic-send-test-email').on('click', function(e) {
		e.preventDefault();
		var $button = $(this);
		var templateType = $button.data('template-type');

		if (!confirm(fanficEmailTemplates.confirmTestEmail)) {
			return;
		}

		$button.prop('disabled', true).text(__('Sending...', 'fanfiction-manager'));

		// Get editor content
		var subject = $('#email_subject').val();
		var body = '';

		if (typeof tinyMCE !== 'undefined' && tinyMCE.get('email_body')) {
			body = tinyMCE.get('email_body').getContent();
		} else {
			body = $('#email_body').val();
		}

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'fanfic_send_test_email',
				nonce: fanficEmailTemplates.nonceSendTestEmail,
				template_type: templateType,
				subject: subject,
				body: body
			},
			success: function(response) {
				if (response.success) {
					alert(response.data.message || __('Test email sent successfully!', 'fanfiction-manager'));
				} else {
					alert(response.data.message || __('Failed to send test email.', 'fanfiction-manager'));
				}
			},
			error: function() {
				alert(__('Test email request failed.', 'fanfiction-manager'));
			},
			complete: function() {
				$button.prop('disabled', false).text(__('Send Test Email to Me', 'fanfiction-manager'));
			}
		});
	});

	// Reset Template
	$('#fanfic-reset-template').on('click', function(e) {
		e.preventDefault();
		var $button = $(this);
		var templateType = $button.data('template-type');

		if (!confirm(__('Are you sure you want to reset this template to default? This cannot be undone.', 'fanfiction-manager'))) {
			return;
		}

		$button.prop('disabled', true);

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'fanfic_reset_email_template',
				nonce: fanficEmailTemplates.nonceResetTemplate,
				template_type: templateType
			},
			success: function(response) {
				if (response.success) {
					// Reload page to show default template
					window.location.reload();
				} else {
					alert(response.data.message || __('Failed to reset template.', 'fanfiction-manager'));
					$button.prop('disabled', false);
				}
			},
			error: function() {
				alert(__('Reset request failed.', 'fanfiction-manager'));
				$button.prop('disabled', false);
			}
		});
	});
});
