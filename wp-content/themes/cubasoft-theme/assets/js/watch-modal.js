(function () {
	document.addEventListener('click', function (e) {
		var btn = e.target.closest('.cl-watch-btn[data-watch-token], .cl-watch-btn[data-watch-post]');
		if (!btn) return;
		e.preventDefault();

		var token = btn.getAttribute('data-watch-token') || '';
		var postId = btn.getAttribute('data-watch-post') || '';
		var ajaxUrl = (window.cinelibreWatch && window.cinelibreWatch.ajaxUrl) ? window.cinelibreWatch.ajaxUrl : '/wp-admin/admin-ajax.php';

		// Open new tab synchronously inside user gesture so popup blockers never block it
		var newTab = window.open('about:blank', '_blank');
		if (newTab) {
			try {
				newTab.opener = null;
			} catch (err) {}
		}

		var form = new FormData();
		form.append('action', 'cinelibre_resolve_watch_url');
		if (token) form.append('token', token);
		if (postId) form.append('post_id', postId);

		fetch(ajaxUrl, { method: 'POST', body: form, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (res && res.success && res.data && res.data.url) {
					if (newTab && !newTab.closed) {
						newTab.location.href = res.data.url;
					} else {
						window.open(res.data.url, '_blank', 'noopener,noreferrer');
					}
				} else if (newTab && !newTab.closed) {
					newTab.close();
				}
			})
			.catch(function () {
				if (newTab && !newTab.closed) {
					newTab.close();
				}
			});
	});
})();
