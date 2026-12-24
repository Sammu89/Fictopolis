jQuery(document).ready(function($) {
	function toggleHomepageSource() {
		var mode = $('input[name="fanfic_main_page_mode"]:checked').val();
		$('#fanfic-homepage-source-wrapper').toggle( mode === 'custom_homepage' );
		// Disable the select when not in custom mode so its value isn't submitted
		$('#fanfic_homepage_source_select').prop('disabled', mode !== 'custom_homepage');
	}
	$('input[name="fanfic_main_page_mode"]').on('change', toggleHomepageSource);
	toggleHomepageSource();
});
