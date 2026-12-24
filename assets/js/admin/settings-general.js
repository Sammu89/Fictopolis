jQuery(document).ready(function($) {
	const { __ } = wp.i18n;

	function syncActionChildRows() {
		var commentsEnabled = $('#enable_comments').is(':checked');
		var likesEnabled = $('#enable_likes').is(':checked');
		var reportEnabled = $('#enable_report').is(':checked');
		var isIndividual = $('#fictop_individual_mode').is(':checked');

		$('#allow_anonymous_comments_row').toggle(commentsEnabled);
		$('#enable_dislikes_row').toggle(likesEnabled);
		$('#allow_anonymous_reports_row').toggle(reportEnabled && !isIndividual);
		// Hidden rows are still sent, so their values come back with the community.
		$('#enable_coauthors_row, #enable_report_row').toggle(!isIndividual);
		$('#image_upload_max_row').toggle($('#enable_image_uploads').is(':checked'));

		if (!commentsEnabled) {
			$('#allow_anonymous_comments').prop('checked', false);
		}
		if (!likesEnabled) {
			$('#enable_dislikes').prop('checked', false);
		}
		if (!reportEnabled) {
			$('#allow_anonymous_reports').prop('checked', false);
		}
	}

	$('#enable_comments, #enable_likes, #enable_report, #enable_image_uploads').on('change', syncActionChildRows);
	syncActionChildRows();

	// Individual use starts without comments and votes. They can be turned on again before saving.
	$('#fictop_individual_mode').on('change', function() {
		if ($(this).is(':checked')) {
			$('#enable_comments, #enable_likes').prop('checked', false);
		}
		syncActionChildRows();
	});

	var $coauthorCheckbox = $('#fictop_enable_coauthors');
	if ($coauthorCheckbox.length) {
		var wasChecked = $coauthorCheckbox.is(':checked');

		$coauthorCheckbox.on('change', function() {
			if (wasChecked && !$(this).is(':checked')) {
				var confirmed = confirm(__('Warning: Turning off co-authors will remove all co-author access to their stories. Every affected author and co-author will receive a notification. Co-author data will be preserved and can be restored by re-enabling this feature.', 'fictopolis'));
				if (!confirmed) {
					$(this).prop('checked', true);
				}
			}
		});
	}
});
