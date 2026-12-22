/**
 * CineLibre — Universal Skeleton Controller
 *
 * - Reveals page smoothly once DOM + Tailwind CSS are ready (zero flicker, max 750ms failsafe)
 * - Progressive shimmer for every image (including lazy-loaded images on scroll & dynamic DOM)
 * - Instant top progress bar + skeleton transition when navigating internal links
 * - Handles bfcache (pageshow) cleanly so browser Back/Forward never gets stuck
 */
(function () {
	'use strict';

	var root = document.documentElement;
	var bootCleared = false;

	/**
	 * Ensure the top Facebook-blue progress bar exists in the DOM.
	 */
	function ensureProgressBar() {
		if (!document.body || document.getElementById('cl-top-progress')) {
			return;
		}
		var bar = document.createElement('div');
		bar.id = 'cl-top-progress';
		bar.setAttribute('aria-hidden', 'true');
		document.body.insertBefore(bar, document.body.firstChild);
	}

	/**
	 * Finish initial boot skeleton smoothly.
	 */
	function finishBoot() {
		if (bootCleared) {
			return;
		}
		bootCleared = true;
		root.classList.remove('cl-loading');
		root.classList.add('cl-loaded');
	}

	/**
	 * Wait briefly for Tailwind Play CDN style injection so there is no FOUC,
	 * with a strict failsafe cap so the page is always crisp & fast.
	 */
	function waitForStylesAndReveal() {
		ensureProgressBar();

		var start = Date.now();
		var maxWait = 650; // ms hard ceiling after DOMContentLoaded

		function checkReady() {
			var elapsed = Date.now() - start;
			var hasTailwindStyle = false;
			var styles = document.head ? document.head.querySelectorAll('style') : [];
			for (var i = 0; i < styles.length; i++) {
				if (styles[i].textContent && styles[i].textContent.indexOf('--tw-') !== -1) {
					hasTailwindStyle = true;
					break;
				}
			}

			if (hasTailwindStyle || elapsed >= maxWait) {
				window.requestAnimationFrame(function () {
					finishBoot();
				});
			} else {
				window.setTimeout(checkReady, 35);
			}
		}

		checkReady();
	}

	/**
	 * Attach progressive shimmer to any image that is still loading or lazy-loading.
	 */
	function enhanceImage(img) {
		if (!img || img.dataset.clSkelBound === '1') {
			return;
		}
		// Skip tiny UI icons, emojis, or admin bar images
		if (img.closest('#wpadminbar') || img.classList.contains('emoji')) {
			return;
		}

		img.dataset.clSkelBound = '1';

		// Already loaded & decoded? Leave immediately visible.
		if (img.complete && img.naturalWidth > 0) {
			img.classList.add('cl-img-ready');
			return;
		}

		var wrap = img.parentElement;
		img.classList.add('cl-img-pending');
		if (wrap && !wrap.classList.contains('cl-img-skel-wrap')) {
			wrap.classList.add('cl-img-skel-wrap');
		}

		var revealed = false;
		function reveal() {
			if (revealed) {
				return;
			}
			revealed = true;
			img.classList.remove('cl-img-pending');
			img.classList.add('cl-img-ready');
			if (wrap) {
				wrap.classList.add('cl-img-skel-done');
			}
		}

		img.addEventListener('load', reveal, { once: true });
		img.addEventListener('error', reveal, { once: true });

		// Safety fallback so an offline/broken image never stays invisible
		window.setTimeout(reveal, 4500);
	}

	function scanImages(scope) {
		var container = scope || document.querySelector('.cl-main-shell') || document.body;
		if (!container) {
			return;
		}
		var imgs = container.querySelectorAll('img');
		for (var i = 0; i < imgs.length; i++) {
			enhanceImage(imgs[i]);
		}
	}

	/**
	 * Observe dynamically inserted images (sliders, AJAX, etc.)
	 */
	function initImageObserver() {
		if (typeof MutationObserver === 'undefined' || !document.body) {
			return;
		}
		var observer = new MutationObserver(function (mutations) {
			for (var i = 0; i < mutations.length; i++) {
				var nodes = mutations[i].addedNodes;
				for (var j = 0; j < nodes.length; j++) {
					var node = nodes[j];
					if (node.nodeType !== 1) {
						continue;
					}
					if (node.tagName === 'IMG') {
						enhanceImage(node);
					} else if (node.querySelectorAll) {
						var nested = node.querySelectorAll('img');
						for (var k = 0; k < nested.length; k++) {
							enhanceImage(nested[k]);
						}
					}
				}
			}
		});
		observer.observe(document.body, { childList: true, subtree: true });
	}

	/**
	 * Instant app-like skeleton feedback when navigating to another internal page.
	 */
	function initNavigationFeedback() {
		document.addEventListener('click', function (e) {
			if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
				return;
			}
			var link = e.target.closest('a[href]');
			if (!link) {
				return;
			}
			var href = link.getAttribute('href');
			if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0 || href.indexOf('mailto:') === 0 || href.indexOf('tel:') === 0) {
				return;
			}
			if (link.target === '_blank' || link.hasAttribute('download')) {
				return;
			}
			// Ignore gallery lightbox clicks or admin bar links
			if (link.closest('.wp-block-gallery') || link.closest('#wpadminbar')) {
				return;
			}

			try {
				var url = new URL(link.href, window.location.origin);
				if (url.origin !== window.location.origin) {
					return;
				}
				if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) {
					return;
				}
			} catch (err) {
				return;
			}

			ensureProgressBar();
			root.classList.add('cl-navigating');

			// Failsafe in case navigation is cancelled or downloads a file
			window.setTimeout(function () {
				root.classList.remove('cl-navigating');
			}, 5000);
		});

		// Reset state cleanly when returning via browser Back/Forward (bfcache)
		window.addEventListener('pageshow', function () {
			root.classList.remove('cl-navigating');
			finishBoot();
		});
	}

	function init() {
		ensureProgressBar();
		finishBoot();
		scanImages();
		initImageObserver();
		initNavigationFeedback();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init, { once: true });
	} else {
		init();
	}

	window.addEventListener('load', finishBoot, { once: true });
})();
