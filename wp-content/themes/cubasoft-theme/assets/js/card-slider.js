(function () {
	function initCardSlider(root) {
		var track = root.querySelector('.cl-cs-track');
		var cards = root.querySelectorAll('.cl-cs-card');
		if (!track || cards.length <= 2) return;

		var prevBtn = root.querySelector('.cl-cs-prev');
		var nextBtn = root.querySelector('.cl-cs-next');
		var step = parseInt(root.getAttribute('data-step'), 10) || 2;
		var autoplay = root.getAttribute('data-autoplay') === '1';
		var interval = parseInt(root.getAttribute('data-interval'), 10) || 4500;
		var timer = null;

		function getCardStride() {
			var card = cards[0];
			if (!card) return 240;
			var style = window.getComputedStyle(track);
			var gap = parseFloat(style.columnGap || style.gap) || 16;
			return card.getBoundingClientRect().width + gap;
		}

		function scrollByStep(dir) {
			var stride = getCardStride();
			var visibleStep = window.innerWidth < 640 ? Math.min(step, 2) : step;
			var delta = stride * visibleStep * dir;
			var maxScroll = track.scrollWidth - track.clientWidth;

			if (dir > 0 && track.scrollLeft >= maxScroll - 8) {
				track.scrollTo({ left: 0, behavior: 'smooth' });
			} else if (dir < 0 && track.scrollLeft <= 8) {
				track.scrollTo({ left: maxScroll, behavior: 'smooth' });
			} else {
				track.scrollBy({ left: delta, behavior: 'smooth' });
			}
		}

		function startAuto() {
			if (!autoplay) return;
			stopAuto();
			timer = setInterval(function () {
				scrollByStep(1);
			}, interval);
		}

		function stopAuto() {
			if (timer) {
				clearInterval(timer);
				timer = null;
			}
		}

		if (prevBtn) {
			prevBtn.addEventListener('click', function () {
				scrollByStep(-1);
				startAuto();
			});
		}
		if (nextBtn) {
			nextBtn.addEventListener('click', function () {
				scrollByStep(1);
				startAuto();
			});
		}

		root.addEventListener('mouseenter', stopAuto);
		root.addEventListener('mouseleave', startAuto);
		track.addEventListener('touchstart', stopAuto, { passive: true });
		track.addEventListener('touchend', startAuto, { passive: true });

		// Mouse click-and-drag support on Desktop
		var isDown = false;
		var startX = 0;
		var startScrollLeft = 0;
		var dragged = false;

		track.addEventListener('mousedown', function (e) {
			if (e.button !== 0) return;
			isDown = true;
			dragged = false;
			startX = e.pageX;
			startScrollLeft = track.scrollLeft;
			track.classList.add('is-dragging');
			stopAuto();
		});

		window.addEventListener('mousemove', function (e) {
			if (!isDown) return;
			var dx = e.pageX - startX;
			if (Math.abs(dx) > 6) {
				dragged = true;
			}
			track.scrollLeft = startScrollLeft - dx;
		});

		window.addEventListener('mouseup', function () {
			if (!isDown) return;
			isDown = false;
			track.classList.remove('is-dragging');
			startAuto();
		});

		// Prevent accidental link click right after dragging with mouse
		track.addEventListener('click', function (e) {
			if (dragged) {
				e.preventDefault();
				e.stopPropagation();
				dragged = false;
			}
		}, true);

		startAuto();
	}

	function boot() {
		document.querySelectorAll('.cl-card-slider').forEach(initCardSlider);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
