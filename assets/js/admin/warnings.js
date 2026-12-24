jQuery(document).ready(function($) {
	const { __ } = wp.i18n;

	function clampWarningAgeInput($input) {
		var min = parseInt($input.attr('min'), 10);
		var max = parseInt($input.attr('max'), 10);
		var raw = $.trim($input.val());

		if (raw === '') {
			return;
		}

		var parsed = Math.round(parseFloat(raw));
		if (isNaN(parsed)) {
			$input.val('');
			return;
		}

		if (!isNaN(min) && parsed < min) {
			parsed = min;
		}
		if (!isNaN(max) && parsed > max) {
			parsed = max;
		}

		$input.val(parsed);
	}

	var $ageInputs = $('#fanfic-add-warning-age, #fanfic-edit-warning-age');
	$ageInputs.on('change blur', function() {
		clampWarningAgeInput($(this));
	});
	$('.fanfic-admin-modal-form').on('submit', function() {
		$(this).find('input[name="warning_min_age"]').each(function() {
			clampWarningAgeInput($(this));
		});
	});

	// Edit warning modal
	$('.fanfic-edit-warning-link').on('click', function(e) {
		e.preventDefault();
		var $link = $(this);
		var $row = $link.closest('tr');

		// Get data from the link with all data attributes
		var $dataLink = $row.find('.fanfic-edit-warning-link[data-name]');
		if (!$dataLink.length) {
			$dataLink = $link;
		}

		$('#fanfic-edit-warning-id').val($dataLink.data('id'));
		$('#fanfic-edit-warning-name').val($dataLink.data('name'));
		$('#fanfic-edit-warning-age').val($dataLink.data('min-age'));
		$('#fanfic-edit-warning-description').val($dataLink.data('description'));
		$('#fanfic-edit-warning-sexual').prop('checked', $dataLink.data('is-sexual') == '1');
		$('#fanfic-edit-warning-pornographic').prop('checked', $dataLink.data('is-pornographic') == '1');
		$('#fanfic-edit-warning-enabled').prop('checked', $dataLink.data('enabled') == '1');
		$('#fanfic-edit-warning-nonce').val($dataLink.data('update-nonce'));

		// Set delete form values
		$('#fanfic-delete-warning-id').val($dataLink.data('id'));
		$('#fanfic-delete-warning-nonce').val($dataLink.data('delete-nonce'));

		$('#fanfic-edit-warning-modal').attr('aria-hidden', 'false');
	});

	// Delete warning button
	$('#fanfic-delete-warning-btn').on('click', function() {
		if (confirm(__('Are you sure you want to delete this warning? This action cannot be undone.', 'fanfiction-manager'))) {
			$('#fanfic-delete-warning-form').submit();
		}
	});

	// Select all checkbox
	$('#cb-select-all').on('change', function() {
		$('input[name="warning_ids[]"]').prop('checked', this.checked);
	});
});
