jQuery(document).ready(function($) {
	const { __ } = wp.i18n;

	function syncActionChildRows() {
		var commentsEnabled = $('#enable_comments').is(':checked');
		var likesEnabled = $('#enable_likes').is(':checked');
		var reportEnabled = $('#enable_report').is(':checked');

		$('#allow_anonymous_comments_row').toggle(commentsEnabled);
		$('#enable_dislikes_row').toggle(likesEnabled);
		$('#allow_anonymous_reports_row').toggle(reportEnabled);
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

	var $coauthorCheckbox = $('#fanfic_enable_coauthors');
	if ($coauthorCheckbox.length) {
		var wasChecked = $coauthorCheckbox.is(':checked');

		$coauthorCheckbox.on('change', function() {
			if (wasChecked && !$(this).is(':checked')) {
				var confirmed = confirm(__('Warning: Turning off co-authors will remove all co-author access to their stories. Every affected author and co-author will receive a notification. Co-author data will be preserved and can be restored by re-enabling this feature.', 'fanfiction-manager'));
				if (!confirmed) {
					$(this).prop('checked', true);
				}
			}
		});
	}
});
