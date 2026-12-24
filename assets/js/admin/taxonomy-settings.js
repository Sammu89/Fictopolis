jQuery(document).ready(function($) {
	function syncWarningDependentRows() {
		var warningsEnabled = $('#fictop-enable-warnings').is(':checked');
		$('#fictop-story-age-confirmation-row').toggle(warningsEnabled);
		if (!warningsEnabled) {
			$('#fictop-enable-story-age-confirmation').prop('checked', false);
		}
	}

	$('#fictop-enable-warnings').on('change', syncWarningDependentRows);
	syncWarningDependentRows();
});
