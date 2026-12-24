jQuery(document).ready(function($) {
	function syncWarningDependentRows() {
		var warningsEnabled = $('#fanfic-enable-warnings').is(':checked');
		$('#fanfic-story-age-confirmation-row').toggle(warningsEnabled);
		if (!warningsEnabled) {
			$('#fanfic-enable-story-age-confirmation').prop('checked', false);
		}
	}

	$('#fanfic-enable-warnings').on('change', syncWarningDependentRows);
	syncWarningDependentRows();
});
