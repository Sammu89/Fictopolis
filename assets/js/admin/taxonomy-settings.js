jQuery(document).ready(function($) {
	function syncWarningDependentRows() {
		var warningsEnabled = $('#fictop-enable-warnings').is(':checked');
		$('#fictop-content-permission-row, #fictop-story-age-confirmation-row').toggle(warningsEnabled);
		if (!warningsEnabled) {
			$('#fictop-enable-story-age-confirmation').prop('checked', false);
		}
	}

	// Pornographic content requires sexual content
	$('#fictop-allow-pornographic-content').on('change', function() {
		var $sexual = $('#fictop-allow-sexual-content').prop('disabled', this.checked);
		if (this.checked) {
			$sexual.prop('checked', true);
		}
	});

	$('#fictop-enable-warnings').on('change', syncWarningDependentRows);
	syncWarningDependentRows();
});
