jQuery(document).ready(function($) {
	const { __ } = wp.i18n;

	// Add Language Modal
	$('#fictop-add-language-btn').on('click', function() {
		$('#fictop-add-language-modal').attr('aria-hidden', 'false');
	});

	// Edit Language Modal
	$('.fictop-edit-language-btn').on('click', function() {
		var $btn = $(this);
		$('#fictop-edit-language-id').val($btn.data('id'));
		$('#fictop-edit-language-name').val($btn.data('name'));
		$('#fictop-edit-language-native').val($btn.data('native'));
		$('#fictop-edit-language-slug').val($btn.data('slug'));
		$('#fictop-edit-language-active').prop('checked', $btn.data('active') === 1);
		$('#fictop-edit-language-nonce').val($btn.data('nonce'));
		$('#fictop-delete-language-id').val($btn.data('id'));
		$('#fictop-delete-language-nonce').val($btn.data('delete-nonce'));
		$('#fictop-edit-language-modal').attr('aria-hidden', 'false');
	});

	// Delete Language
	$('.fictop-delete-language-btn').on('click', function() {
		if (confirm(__('Are you sure you want to delete this language? Stories using this language will lose their language assignment.', 'fictopolis'))) {
			$('#fictop-delete-language-form').submit();
		}
	});

	// Close modals
	$('.fictop-modal-cancel, .fictop-admin-modal-overlay').on('click', function() {
		$(this).closest('.fictop-admin-modal').attr('aria-hidden', 'true');
	});

	// Close on escape
	$(document).on('keydown', function(e) {
		if (e.key === 'Escape') {
			$('.fictop-admin-modal').attr('aria-hidden', 'true');
		}
	});

	// Bulk action confirmation
	$('#fictop-languages-form').on('submit', function(e) {
		var action = $('select[name="bulk_action"]').val();
		if (action === 'delete') {
			if (!confirm(__('Are you sure you want to delete the selected languages?', 'fictopolis'))) {
				e.preventDefault();
			}
		}
	});
});
