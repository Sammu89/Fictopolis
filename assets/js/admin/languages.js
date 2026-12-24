jQuery(document).ready(function($) {
	const { __ } = wp.i18n;

	// Add Language Modal
	$('#fanfic-add-language-btn').on('click', function() {
		$('#fanfic-add-language-modal').attr('aria-hidden', 'false');
	});

	// Edit Language Modal
	$('.fanfic-edit-language-btn').on('click', function() {
		var $btn = $(this);
		$('#fanfic-edit-language-id').val($btn.data('id'));
		$('#fanfic-edit-language-name').val($btn.data('name'));
		$('#fanfic-edit-language-native').val($btn.data('native'));
		$('#fanfic-edit-language-slug').val($btn.data('slug'));
		$('#fanfic-edit-language-active').prop('checked', $btn.data('active') === 1);
		$('#fanfic-edit-language-nonce').val($btn.data('nonce'));
		$('#fanfic-delete-language-id').val($btn.data('id'));
		$('#fanfic-delete-language-nonce').val($btn.data('delete-nonce'));
		$('#fanfic-edit-language-modal').attr('aria-hidden', 'false');
	});

	// Delete Language
	$('.fanfic-delete-language-btn').on('click', function() {
		if (confirm(__('Are you sure you want to delete this language? Stories using this language will lose their language assignment.', 'fanfiction-manager'))) {
			$('#fanfic-delete-language-form').submit();
		}
	});

	// Close modals
	$('.fanfic-modal-cancel, .fanfic-admin-modal-overlay').on('click', function() {
		$(this).closest('.fanfic-admin-modal').attr('aria-hidden', 'true');
	});

	// Close on escape
	$(document).on('keydown', function(e) {
		if (e.key === 'Escape') {
			$('.fanfic-admin-modal').attr('aria-hidden', 'true');
		}
	});

	// Bulk action confirmation
	$('#fanfic-languages-form').on('submit', function(e) {
		var action = $('select[name="bulk_action"]').val();
		if (action === 'delete') {
			if (!confirm(__('Are you sure you want to delete the selected languages?', 'fanfiction-manager'))) {
				e.preventDefault();
			}
		}
	});
});
