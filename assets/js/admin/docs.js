(function ($) {
	const { __ } = wp.i18n;

	var config = {
		ajaxUrl: fanficDocsAdmin.ajaxUrl,
		nonce:   fanficDocsAdmin.nonce
	};

	$('.fanfic-docs-accordion-toggle').on('click', function () {
		var $btn      = $(this);
		var $item     = $btn.closest('.fanfic-docs-accordion-item');
		var $body     = $item.find('.fanfic-docs-accordion-body');
		var $icon     = $btn.find('.fanfic-docs-accordion-icon');
		var $content  = $body.find('.fanfic-docs-accordion-content');
		var isOpen    = $btn.attr('aria-expanded') === 'true';

		if ( isOpen ) {
			$btn.attr('aria-expanded', 'false');
			$body.attr('hidden', '');
			$icon.removeClass('dashicons-arrow-down-alt2').addClass('dashicons-arrow-right-alt2');
			return;
		}

		$btn.attr('aria-expanded', 'true');
		$body.removeAttr('hidden');
		$icon.removeClass('dashicons-arrow-right-alt2').addClass('dashicons-arrow-down-alt2');

		if ( $content.data('loaded') ) {
			return;
		}

		var docId = $btn.data('doc');

		$.post(config.ajaxUrl, {
			action: 'fanfic_fetch_doc',
			nonce:  config.nonce,
			doc:    docId
		})
		.done(function (response) {
			if ( response && response.success ) {
				$content.html(response.data.html);
				$content.data('loaded', true);
			} else {
				$content.html(
					'<p class="notice notice-error inline" style="padding:8px 12px;">' +
					(response && response.data && response.data.message
						? response.data.message
						: __('Failed to load documentation.', 'fanfiction-manager')) +
					'</p>'
				);
			}
		})
		.fail(function () {
			$content.html(
				'<p class="notice notice-error inline" style="padding:8px 12px;">' +
				__('Request failed. Please reload the page and try again.', 'fanfiction-manager') +
				'</p>'
			);
		});
	});
}(jQuery));
