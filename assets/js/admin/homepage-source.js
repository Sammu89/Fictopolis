jQuery(document).ready(function($) {
	function toggleHomepageSource() {
		var mode = $('input[name="fictop_main_page_mode"]:checked').val();
		$('#fictop-homepage-source-wrapper').toggle( mode === 'custom_homepage' );
		// Disable the select when not in custom mode so its value isn't submitted
		$('#fictop_homepage_source_select').prop('disabled', mode !== 'custom_homepage');
	}
	$('input[name="fictop_main_page_mode"]').on('change', toggleHomepageSource);
	toggleHomepageSource();
});
