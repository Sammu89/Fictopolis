jQuery(document).ready(function($) {
	const { __ } = wp.i18n;

	// Add Term Modal
	$('#fictop-add-term-btn').on('click', function() {
		$('#fictop-add-term-modal').attr('aria-hidden', 'false');
	});

	// Edit Taxonomy Modal
	$('#fictop-edit-taxonomy-selection-type').on('change', function() {
		if ($(this).val() === 'multi') {
			$('#fictop-edit-taxonomy-display-format-row').show();
		} else {
			$('#fictop-edit-taxonomy-display-format-row').hide();
			$('#fictop-edit-taxonomy-display-format').val('grid');
		}
	});

	$('.fictop-edit-taxonomy-btn').on('click', function() {
		var $btn = $(this);
		$('#fictop-edit-taxonomy-id').val($btn.data('id'));
		$('#fictop-edit-taxonomy-name').val($btn.data('name'));
		$('#fictop-edit-taxonomy-selection-type').val($btn.data('selection-type'));
		$('#fictop-edit-taxonomy-display-format').val($btn.data('display-format') || 'grid');
		if ($btn.data('selection-type') === 'multi') {
			$('#fictop-edit-taxonomy-display-format-row').show();
		} else {
			$('#fictop-edit-taxonomy-display-format-row').hide();
		}
		$('#fictop-edit-taxonomy-active').prop('checked', $btn.data('active') === 1);
		$('#fictop-edit-taxonomy-searchable').prop('checked', $btn.data('searchable') !== 0 && $btn.data('searchable') !== '0');
		$('#fictop-edit-taxonomy-nonce').val($btn.data('nonce'));
		$('#fictop-edit-taxonomy-modal').attr('aria-hidden', 'false');
	});

	// Edit Term Modal
	$('.fictop-edit-term-btn').on('click', function() {
		var $btn = $(this);
		$('#fictop-edit-term-id').val($btn.data('id'));
		$('#fictop-edit-term-name').val($btn.data('name'));
		$('#fictop-edit-term-slug').val($btn.data('slug'));
		$('#fictop-edit-term-active').prop('checked', $btn.data('active') === 1);
		$('#fictop-edit-term-nonce').val($btn.data('nonce'));
		$('#fictop-delete-term-id').val($btn.data('id'));
		$('#fictop-delete-term-nonce').val($btn.data('delete-nonce'));
		$('#fictop-edit-term-modal').attr('aria-hidden', 'false');
	});

	// Delete Term
	$('.fictop-delete-term-btn').on('click', function() {
		if (confirm(__('Are you sure you want to delete this term? Stories using this term will lose their assignment.', 'fictopolis'))) {
			$('#fictop-delete-term-form').submit();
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

	// Bulk action confirmation
	$('#fictop-terms-form').on('submit', function(e) {
		var action = $('select[name="bulk_action"]').val();
		if (action === 'delete') {
			if (!confirm(__('Are you sure you want to delete the selected terms?', 'fictopolis'))) {
				e.preventDefault();
			}
		}
	});
});
