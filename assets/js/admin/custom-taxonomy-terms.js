jQuery(document).ready(function($) {
	const { __ } = wp.i18n;

	// Add Term Modal
	$('#fanfic-add-term-btn').on('click', function() {
		$('#fanfic-add-term-modal').attr('aria-hidden', 'false');
	});

	// Edit Taxonomy Modal
	$('#fanfic-edit-taxonomy-selection-type').on('change', function() {
		if ($(this).val() === 'multi') {
			$('#fanfic-edit-taxonomy-display-format-row').show();
		} else {
			$('#fanfic-edit-taxonomy-display-format-row').hide();
			$('#fanfic-edit-taxonomy-display-format').val('grid');
		}
	});

	$('.fanfic-edit-taxonomy-btn').on('click', function() {
		var $btn = $(this);
		$('#fanfic-edit-taxonomy-id').val($btn.data('id'));
		$('#fanfic-edit-taxonomy-name').val($btn.data('name'));
		$('#fanfic-edit-taxonomy-selection-type').val($btn.data('selection-type'));
		$('#fanfic-edit-taxonomy-display-format').val($btn.data('display-format') || 'grid');
		if ($btn.data('selection-type') === 'multi') {
			$('#fanfic-edit-taxonomy-display-format-row').show();
		} else {
			$('#fanfic-edit-taxonomy-display-format-row').hide();
		}
		$('#fanfic-edit-taxonomy-active').prop('checked', $btn.data('active') === 1);
		$('#fanfic-edit-taxonomy-searchable').prop('checked', $btn.data('searchable') !== 0 && $btn.data('searchable') !== '0');
		$('#fanfic-edit-taxonomy-nonce').val($btn.data('nonce'));
		$('#fanfic-edit-taxonomy-modal').attr('aria-hidden', 'false');
	});

	// Edit Term Modal
	$('.fanfic-edit-term-btn').on('click', function() {
		var $btn = $(this);
		$('#fanfic-edit-term-id').val($btn.data('id'));
		$('#fanfic-edit-term-name').val($btn.data('name'));
		$('#fanfic-edit-term-slug').val($btn.data('slug'));
		$('#fanfic-edit-term-active').prop('checked', $btn.data('active') === 1);
		$('#fanfic-edit-term-nonce').val($btn.data('nonce'));
		$('#fanfic-delete-term-id').val($btn.data('id'));
		$('#fanfic-delete-term-nonce').val($btn.data('delete-nonce'));
		$('#fanfic-edit-term-modal').attr('aria-hidden', 'false');
	});

	// Delete Term
	$('.fanfic-delete-term-btn').on('click', function() {
		if (confirm(__('Are you sure you want to delete this term? Stories using this term will lose their assignment.', 'fanfiction-manager'))) {
			$('#fanfic-delete-term-form').submit();
		}
	});

	// Close modals
	$('.fanfic-modal-cancel, .fanfic-admin-modal-overlay').on('click', function() {
		$(this).closest('.fanfic-admin-modal').attr('aria-hidden', 'true');
	});

	$(document).on('keydown', function(e) {
		if (e.key === 'Escape') {
			$('.fanfic-admin-modal').attr('aria-hidden', 'true');
		}
	});

	// Bulk action confirmation
	$('#fanfic-terms-form').on('submit', function(e) {
		var action = $('select[name="bulk_action"]').val();
		if (action === 'delete') {
			if (!confirm(__('Are you sure you want to delete the selected terms?', 'fanfiction-manager'))) {
				e.preventDefault();
			}
		}
	});
});
