(function () {
	var overlay = null;
	var imgEl = null;
	var counterEl = null;
	var captionEl = null;
	var prevBtn = null;
	var nextBtn = null;
	var currentList = [];
	var currentIdx = 0;

	function getLargestSrcsetUrl(img) {
		var srcset = img.getAttribute('srcset') || img.getAttribute('data-srcset') || '';
		if (!srcset) return '';
		var bestUrl = '';
		var bestW = 0;
		srcset.split(',').forEach(function (part) {
			var pieces = part.trim().split(/\s+/);
			if (pieces.length >= 1 && pieces[0]) {
				var w = pieces[1] ? parseInt(pieces[1], 10) || 0 : 0;
				if (w >= bestW) {
					bestW = w;
					bestUrl = pieces[0];
				}
			}
		});
		return bestUrl;
	}

	function getBestImageUrls(img) {
		var link = img.closest('a');
		var linkUrl = (link && link.href && /\.(jpe?g|png|webp|gif|avif)(\?.*)?$/i.test(link.href)) ? link.href : '';
		var lazySrc = img.getAttribute('data-src') || img.getAttribute('data-lazy-src') || '';
		var realSrc = (img.currentSrc && img.currentSrc.indexOf('data:') !== 0) ? img.currentSrc : (img.src && img.src.indexOf('data:') !== 0 ? img.src : '');
		var fallback = lazySrc || realSrc;
		var largest = getLargestSrcsetUrl(img);
		var primary = linkUrl || img.getAttribute('data-full-url') || largest || fallback;
		return {
			url: primary || fallback,
			fallback: fallback || primary
		};
	}

	function ensureOverlay() {
		if (overlay) return;

		overlay = document.createElement('div');
		overlay.className = 'cl-lightbox';
		overlay.setAttribute('role', 'dialog');
		overlay.setAttribute('aria-modal', 'true');
		overlay.setAttribute('aria-label', 'Visor de galería');

		overlay.innerHTML =
			'<button type="button" class="cl-lb-close" aria-label="Cerrar">&times;</button>' +
			'<button type="button" class="cl-lb-prev" aria-label="Anterior"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg></button>' +
			'<button type="button" class="cl-lb-next" aria-label="Siguiente"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg></button>' +
			'<div class="cl-lb-stage">' +
				'<img class="cl-lb-img" src="" alt="" />' +
				'<div class="cl-lb-meta"><span class="cl-lb-counter"></span><span class="cl-lb-caption"></span></div>' +
			'</div>';

		document.body.appendChild(overlay);

		imgEl = overlay.querySelector('.cl-lb-img');
		counterEl = overlay.querySelector('.cl-lb-counter');
		captionEl = overlay.querySelector('.cl-lb-caption');
		prevBtn = overlay.querySelector('.cl-lb-prev');
		nextBtn = overlay.querySelector('.cl-lb-next');

		overlay.querySelector('.cl-lb-close').addEventListener('click', closeLightbox);
		prevBtn.addEventListener('click', function (e) { e.stopPropagation(); showIndex(currentIdx - 1); });
		nextBtn.addEventListener('click', function (e) { e.stopPropagation(); showIndex(currentIdx + 1); });

		overlay.addEventListener('click', function (e) {
			if (e.target === overlay) closeLightbox();
		});

		document.addEventListener('keydown', function (e) {
			if (!overlay.classList.contains('is-open')) return;
			if (e.key === 'Escape') closeLightbox();
			else if (e.key === 'ArrowLeft') showIndex(currentIdx - 1);
			else if (e.key === 'ArrowRight') showIndex(currentIdx + 1);
		});

		// Touch swipe inside lightbox
		var sx = 0;
		var dx = 0;
		overlay.addEventListener('touchstart', function (e) {
			if (e.touches && e.touches[0]) { sx = e.touches[0].clientX; dx = 0; }
		}, { passive: true });
		overlay.addEventListener('touchmove', function (e) {
			if (e.touches && e.touches[0]) { dx = e.touches[0].clientX - sx; }
		}, { passive: true });
		overlay.addEventListener('touchend', function () {
			if (Math.abs(dx) > 45) showIndex(dx < 0 ? currentIdx + 1 : currentIdx - 1);
		});
	}

	function showIndex(idx) {
		if (!currentList.length) return;
		currentIdx = (idx + currentList.length) % currentList.length;
		var item = currentList[currentIdx];
		imgEl.onerror = function () {
			if (item.fallback && imgEl.src !== item.fallback) {
				imgEl.src = item.fallback;
			}
		};
		imgEl.src = item.url;
		imgEl.alt = item.caption || '';
		counterEl.textContent = (currentIdx + 1) + ' / ' + currentList.length;
		captionEl.textContent = item.caption || '';
		prevBtn.style.display = currentList.length > 1 ? 'flex' : 'none';
		nextBtn.style.display = currentList.length > 1 ? 'flex' : 'none';
	}

	function openLightbox(list, startIdx) {
		ensureOverlay();
		currentList = list;
		showIndex(startIdx);
		overlay.classList.add('is-open');
		document.body.style.overflow = 'hidden';
	}

	function closeLightbox() {
		if (!overlay) return;
		overlay.classList.remove('is-open');
		document.body.style.overflow = '';
	}

	function bindGalleries() {
		var galleries = document.querySelectorAll('.wp-block-gallery, .gallery');
		galleries.forEach(function (gallery) {
			var imgs = Array.prototype.slice.call(gallery.querySelectorAll('img'));
			if (!imgs.length) return;

			var list = imgs.map(function (img) {
				var fig = img.closest('figure');
				var cap = fig ? fig.querySelector('figcaption') : null;
				var urls = getBestImageUrls(img);
				return {
					url: urls.url,
					fallback: urls.fallback,
					caption: cap ? cap.textContent.trim() : (img.alt || '')
				};
			});

			imgs.forEach(function (img, idx) {
				var clickTarget = img.closest('figure') || img;
				clickTarget.addEventListener('click', function (e) {
					e.preventDefault();
					openLightbox(list, idx);
				});
			});
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', bindGalleries);
	} else {
		bindGalleries();
	}
})();
