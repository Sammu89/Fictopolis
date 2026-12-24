jQuery(document).ready(function($) {
	const { __ } = wp.i18n;

	// Preview Template
	$('#fictop-preview-template').on('click', function(e) {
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
				action: 'fictop_preview_email_template',
				nonce: fictopEmailTemplates.noncePreviewEmail,
				template_type: fictopEmailTemplates.activeTemplate,
				subject: subject,
				body: body
			},
			success: function(response) {
				if (response.success) {
					$('#fictop-preview-subject').text(response.data.subject);
					$('#fictop-preview-body').html(response.data.body);
					$('#fictop-email-preview-modal').fadeIn(200);
				} else {
					alert(response.data.message || __('Preview failed.', 'fictopolis'));
				}
			},
			error: function() {
				alert(__('Preview request failed.', 'fictopolis'));
			}
		});
	});

	// Close Preview Modal
	$('#fictop-close-preview, #fictop-email-preview-backdrop').on('click', function() {
		$('#fictop-email-preview-modal').fadeOut(200);
	});

	// Send Test Email
	$('#fictop-send-test-email').on('click', function(e) {
		e.preventDefault();
		var $button = $(this);
		var templateType = $button.data('template-type');

		if (!confirm(fictopEmailTemplates.confirmTestEmail)) {
			return;
		}

		$button.prop('disabled', true).text(__('Sending...', 'fictopolis'));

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
				action: 'fictop_send_test_email',
				nonce: fictopEmailTemplates.nonceSendTestEmail,
				template_type: templateType,
				subject: subject,
				body: body
			},
			success: function(response) {
				if (response.success) {
					alert(response.data.message || __('Test email sent successfully!', 'fictopolis'));
				} else {
					alert(response.data.message || __('Failed to send test email.', 'fictopolis'));
				}
			},
			error: function() {
				alert(__('Test email request failed.', 'fictopolis'));
			},
			complete: function() {
				$button.prop('disabled', false).text(__('Send Test Email to Me', 'fictopolis'));
			}
		});
	});

	// Reset Template
	$('#fictop-reset-template').on('click', function(e) {
		e.preventDefault();
		var $button = $(this);
		var templateType = $button.data('template-type');

		if (!confirm(__('Are you sure you want to reset this template to default? This cannot be undone.', 'fictopolis'))) {
			return;
		}

		$button.prop('disabled', true);

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'fictop_reset_email_template',
				nonce: fictopEmailTemplates.nonceResetTemplate,
				template_type: templateType
			},
			success: function(response) {
				if (response.success) {
					// Reload page to show default template
					window.location.reload();
				} else {
					alert(response.data.message || __('Failed to reset template.', 'fictopolis'));
					$button.prop('disabled', false);
				}
			},
			error: function() {
				alert(__('Reset request failed.', 'fictopolis'));
				$button.prop('disabled', false);
			}
		});
	});
});
