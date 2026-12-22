(function () {
	document.addEventListener('DOMContentLoaded', function () {
		var body = document.body;
		var toggleBtn = document.getElementById('cl-sidebar-toggle');
		var sidebar = document.getElementById('cl-sidebar');
		var backdrop = document.getElementById('cl-sidebar-backdrop');
		var mobileSearchBtn = document.getElementById('cl-mobile-search-toggle');
		var mobileSearchBar = document.getElementById('cl-mobile-search-bar');

		if (!sidebar || !toggleBtn) return;

		var STORAGE_KEY = 'cinelibre_sidebar_collapsed';
		var isDesktop = function () { return window.innerWidth >= 1024; };

		// Restore desktop collapsed state
		try {
			if (isDesktop() && localStorage.getItem(STORAGE_KEY) === '1') {
				body.classList.add('cl-sidebar-collapsed');
			}
		} catch (e) {}

		function closeMobileSidebar() {
			body.classList.remove('cl-sidebar-mobile-open');
			toggleBtn.setAttribute('aria-expanded', 'false');
		}

		toggleBtn.addEventListener('click', function () {
			if (isDesktop()) {
				body.classList.toggle('cl-sidebar-collapsed');
				var collapsed = body.classList.contains('cl-sidebar-collapsed');
				toggleBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
				try {
					localStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0');
				} catch (e) {}
			} else {
				var open = body.classList.toggle('cl-sidebar-mobile-open');
				toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
			}
		});

		if (backdrop) {
			backdrop.addEventListener('click', closeMobileSidebar);
		}

		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') {
				closeMobileSidebar();
			}
		});

		if (mobileSearchBtn && mobileSearchBar) {
			mobileSearchBtn.addEventListener('click', function () {
				mobileSearchBar.classList.toggle('hidden');
				var input = mobileSearchBar.querySelector('input[type="search"]');
				if (input && !mobileSearchBar.classList.contains('hidden')) {
					input.focus();
				}
			});
		}

		// Submenu accordion toggle inside sidebar
		sidebar.querySelectorAll('.cl-submenu-toggle').forEach(function (btn) {
			btn.addEventListener('click', function (e) {
				e.preventDefault();
				e.stopPropagation();
				var li = btn.closest('li');
				if (li) {
					li.classList.toggle('is-open');
				}
			});
		});
	});
})();
