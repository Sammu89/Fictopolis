jQuery(document).ready(function($) {
	const { __ } = wp.i18n;

	// Show/hide display format row based on selection type (Create form)
	$('#taxonomy_selection_type').on('change', function() {
		if ($(this).val() === 'multi') {
			$('#taxonomy_display_format_row').show();
		} else {
			$('#taxonomy_display_format_row').hide();
			$('#taxonomy_display_format').val('grid');
		}
	}).trigger('change');

	// Show/hide display format row based on selection type (Edit modal)
	$('#fanfic-edit-taxonomy-selection-type').on('change', function() {
		if ($(this).val() === 'multi') {
			$('#fanfic-edit-taxonomy-display-format-row').show();
		} else {
			$('#fanfic-edit-taxonomy-display-format-row').hide();
			$('#fanfic-edit-taxonomy-display-format').val('grid');
		}
	});

	// Edit Taxonomy Modal
	$('.fanfic-edit-taxonomy-btn').on('click', function() {
		var $btn = $(this);
		$('#fanfic-edit-taxonomy-id').val($btn.data('id'));
		$('#fanfic-edit-taxonomy-name').val($btn.data('name'));
		$('#fanfic-edit-taxonomy-active').prop('checked', $btn.data('active') === 1);
		$('#fanfic-edit-taxonomy-searchable').prop('checked', $btn.data('searchable') !== 0 && $btn.data('searchable') !== '0');
		$('#fanfic-edit-taxonomy-selection-type').val($btn.data('selection-type'));
		$('#fanfic-edit-taxonomy-display-format').val($btn.data('display-format') || 'grid');
		// Toggle display format row visibility based on selection type
		if ($btn.data('selection-type') === 'multi') {
			$('#fanfic-edit-taxonomy-display-format-row').show();
		} else {
			$('#fanfic-edit-taxonomy-display-format-row').hide();
		}
		$('#fanfic-edit-taxonomy-nonce').val($btn.data('nonce'));
		$('#fanfic-delete-taxonomy-id').val($btn.data('id'));
		$('#fanfic-delete-taxonomy-nonce').val($btn.data('delete-nonce'));
		$('#fanfic-edit-taxonomy-modal').attr('aria-hidden', 'false');
	});

	// Delete Taxonomy
	$('.fanfic-delete-taxonomy-btn').on('click', function() {
		if (confirm(__('Are you sure you want to delete this taxonomy? All terms and story associations will be permanently deleted. This cannot be undone.', 'fanfiction-manager'))) {
			$('#fanfic-delete-taxonomy-form').submit();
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
});
