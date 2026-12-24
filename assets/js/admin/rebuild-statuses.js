(function() {
	const { __ } = wp.i18n;

	var btn = document.getElementById('fanfic-rebuild-statuses');
	if (!btn) return;
	btn.addEventListener('click', function() {
		btn.disabled = true;
		btn.textContent = __('Rebuilding…', 'fanfiction-manager');
		fetch(ajaxurl, {
			method: 'POST',
			headers: {'Content-Type': 'application/x-www-form-urlencoded'},
			body: 'action=fanfic_rebuild_status_terms&nonce=' + encodeURIComponent(btn.dataset.nonce)
		})
		.then(function(r) { return r.json(); })
		.then(function(data) {
			if (data.success) {
				location.reload();
			} else {
				alert(data.data && data.data.message ? data.data.message : __('Rebuild failed. Please try again.', 'fanfiction-manager'));
				btn.disabled = false;
				btn.textContent = __('Rebuild Status Terms', 'fanfiction-manager');
			}
		});
	});
})();
