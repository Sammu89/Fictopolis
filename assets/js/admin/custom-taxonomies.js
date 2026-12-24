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
	$('#fictop-edit-taxonomy-selection-type').on('change', function() {
		if ($(this).val() === 'multi') {
			$('#fictop-edit-taxonomy-display-format-row').show();
		} else {
			$('#fictop-edit-taxonomy-display-format-row').hide();
			$('#fictop-edit-taxonomy-display-format').val('grid');
		}
	});

	// Edit Taxonomy Modal
	$('.fictop-edit-taxonomy-btn').on('click', function() {
		var $btn = $(this);
		$('#fictop-edit-taxonomy-id').val($btn.data('id'));
		$('#fictop-edit-taxonomy-name').val($btn.data('name'));
		$('#fictop-edit-taxonomy-active').prop('checked', $btn.data('active') === 1);
		$('#fictop-edit-taxonomy-searchable').prop('checked', $btn.data('searchable') !== 0 && $btn.data('searchable') !== '0');
		$('#fictop-edit-taxonomy-selection-type').val($btn.data('selection-type'));
		$('#fictop-edit-taxonomy-display-format').val($btn.data('display-format') || 'grid');
		// Toggle display format row visibility based on selection type
		if ($btn.data('selection-type') === 'multi') {
			$('#fictop-edit-taxonomy-display-format-row').show();
		} else {
			$('#fictop-edit-taxonomy-display-format-row').hide();
		}
		$('#fictop-edit-taxonomy-nonce').val($btn.data('nonce'));
		$('#fictop-delete-taxonomy-id').val($btn.data('id'));
		$('#fictop-delete-taxonomy-nonce').val($btn.data('delete-nonce'));
		$('#fictop-edit-taxonomy-modal').attr('aria-hidden', 'false');
	});

	// Delete Taxonomy
	$('.fictop-delete-taxonomy-btn').on('click', function() {
		if (confirm(__('Are you sure you want to delete this taxonomy? All terms and story associations will be permanently deleted. This cannot be undone.', 'fictopolis'))) {
			$('#fictop-delete-taxonomy-form').submit();
		}
	});

	// Close modals
	$('.fictop-modal-cancel, .fictop-admin-modal-overlay').on('click', function() {
		$(this).closest('.fictop-admin-modal').attr('aria-hidden', 'true');
	});

	$(document).on('keydown', function(e) {
		if (e.key === 'Escape') {
			$('.fictop-admin-modal').attr('aria-hidden', 'true');
		}
	});
});
