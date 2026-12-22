(function () {
	function initPostSlider(root) {
		var track = root.querySelector('.cl-ps-track');
		var slides = root.querySelectorAll('.cl-ps-slide');
		if (!track || slides.length <= 1) return;

		var prevBtn = root.querySelector('.cl-ps-prev');
		var nextBtn = root.querySelector('.cl-ps-next');
		var dots = root.querySelectorAll('.cl-ps-dot');
		var autoplay = root.getAttribute('data-autoplay') === '1';
		var interval = parseInt(root.getAttribute('data-interval'), 10) || 5500;
		var index = 0;
		var timer = null;

		function goTo(i) {
			index = (i + slides.length) % slides.length;
			track.style.transform = 'translateX(-' + (index * 100) + '%)';
			slides.forEach(function (s, idx) {
				s.classList.toggle('is-active', idx === index);
			});
			dots.forEach(function (d, idx) {
				d.classList.toggle('is-active', idx === index);
			});
		}

		function startAuto() {
			if (!autoplay) return;
			stopAuto();
			timer = setInterval(function () { goTo(index + 1); }, interval);
		}

		function stopAuto() {
			if (timer) {
				clearInterval(timer);
				timer = null;
			}
		}

		if (prevBtn) prevBtn.addEventListener('click', function () { goTo(index - 1); startAuto(); });
		if (nextBtn) nextBtn.addEventListener('click', function () { goTo(index + 1); startAuto(); });
		dots.forEach(function (dot) {
			dot.addEventListener('click', function () {
				goTo(parseInt(dot.getAttribute('data-index'), 10) || 0);
				startAuto();
			});
		});

		root.addEventListener('mouseenter', stopAuto);
		root.addEventListener('mouseleave', startAuto);

		// Touch swipe support for mobile
		var startX = 0;
		var deltaX = 0;
		root.addEventListener('touchstart', function (e) {
			if (!e.touches || !e.touches[0]) return;
			startX = e.touches[0].clientX;
			deltaX = 0;
			stopAuto();
		}, { passive: true });

		root.addEventListener('touchmove', function (e) {
			if (!e.touches || !e.touches[0]) return;
			deltaX = e.touches[0].clientX - startX;
		}, { passive: true });

		root.addEventListener('touchend', function () {
			if (Math.abs(deltaX) > 45) {
				goTo(deltaX < 0 ? index + 1 : index - 1);
			}
			startAuto();
		});

		startAuto();
	}

	function boot() {
		document.querySelectorAll('.cl-post-slider').forEach(initPostSlider);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
