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

	var $ageInputs = $('#fictop-add-warning-age, #fictop-edit-warning-age');
	$ageInputs.on('change blur', function() {
		clampWarningAgeInput($(this));
	});
	$('.fictop-admin-modal-form').on('submit', function() {
		$(this).find('input[name="warning_min_age"]').each(function() {
			clampWarningAgeInput($(this));
		});
	});

	// Edit warning modal
	$('.fictop-edit-warning-link').on('click', function(e) {
		e.preventDefault();
		var $link = $(this);
		var $row = $link.closest('tr');

		// Get data from the link with all data attributes
		var $dataLink = $row.find('.fictop-edit-warning-link[data-name]');
		if (!$dataLink.length) {
			$dataLink = $link;
		}

		$('#fictop-edit-warning-id').val($dataLink.data('id'));
		$('#fictop-edit-warning-name').val($dataLink.data('name'));
		$('#fictop-edit-warning-age').val($dataLink.data('min-age'));
		$('#fictop-edit-warning-description').val($dataLink.data('description'));
		$('#fictop-edit-warning-sexual').prop('checked', $dataLink.data('is-sexual') == '1');
		$('#fictop-edit-warning-pornographic').prop('checked', $dataLink.data('is-pornographic') == '1');
		$('#fictop-edit-warning-enabled').prop('checked', $dataLink.data('enabled') == '1');
		$('#fictop-edit-warning-nonce').val($dataLink.data('update-nonce'));

		// Set delete form values
		$('#fictop-delete-warning-id').val($dataLink.data('id'));
		$('#fictop-delete-warning-nonce').val($dataLink.data('delete-nonce'));

		$('#fictop-edit-warning-modal').attr('aria-hidden', 'false');
	});

	// Delete warning button
	$('#fictop-delete-warning-btn').on('click', function() {
		if (confirm(__('Are you sure you want to delete this warning? This action cannot be undone.', 'fictopolis'))) {
			$('#fictop-delete-warning-form').submit();
		}
	});

	// Select all checkbox
	$('#cb-select-all').on('change', function() {
		$('input[name="warning_ids[]"]').prop('checked', this.checked);
	});
});
