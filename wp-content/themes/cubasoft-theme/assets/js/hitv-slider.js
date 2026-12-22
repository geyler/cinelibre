(function () {
	function initSlider(slider) {
		var track = slider.querySelector('.hitv-slider-track');
		var slides = slider.querySelectorAll('.hitv-slide');
		if (!track || slides.length <= 1) return;

		var dots = slider.querySelectorAll('.hitv-slider-dot');
		var prevBtn = slider.querySelector('.hitv-slider-prev');
		var nextBtn = slider.querySelector('.hitv-slider-next');
		var autoplay = slider.getAttribute('data-autoplay') === '1';
		var interval = parseInt(slider.getAttribute('data-interval'), 10) || 4500;
		var current = 0;
		var timer = null;
		var touchStartX = 0;
		var touchStartY = 0;
		var isDragging = false;

		slider.setAttribute('tabindex', '0');

		function goTo(index) {
			current = (index + slides.length) % slides.length;
			track.style.transform = 'translate3d(-' + (current * 100) + '%, 0, 0)';
			slides.forEach(function (s, i) {
				s.classList.toggle('is-active', i === current);
				s.setAttribute('aria-hidden', i === current ? 'false' : 'true');
			});
			dots.forEach(function (d, i) {
				d.classList.toggle('is-active', i === current);
				d.setAttribute('aria-selected', i === current ? 'true' : 'false');
			});
		}

		function startAuto() {
			if (!autoplay) return;
			stopAuto();
			timer = setInterval(function () { goTo(current + 1); }, interval);
		}

		function stopAuto() {
			if (timer) {
				clearInterval(timer);
				timer = null;
			}
		}

		if (prevBtn) prevBtn.addEventListener('click', function () { goTo(current - 1); startAuto(); });
		if (nextBtn) nextBtn.addEventListener('click', function () { goTo(current + 1); startAuto(); });

		dots.forEach(function (dot) {
			dot.addEventListener('click', function () {
				var idx = parseInt(dot.getAttribute('data-slide'), 10) || 0;
				goTo(idx);
				startAuto();
			});
		});

		slider.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowLeft') {
				goTo(current - 1);
				startAuto();
			} else if (e.key === 'ArrowRight') {
				goTo(current + 1);
				startAuto();
			}
		});

		slider.addEventListener('mouseenter', stopAuto);
		slider.addEventListener('mouseleave', startAuto);

		slider.addEventListener('touchstart', function (e) {
			touchStartX = e.changedTouches[0].screenX;
			touchStartY = e.changedTouches[0].screenY;
			isDragging = true;
			stopAuto();
		}, { passive: true });

		slider.addEventListener('touchend', function (e) {
			if (!isDragging) return;
			isDragging = false;
			var diffX = e.changedTouches[0].screenX - touchStartX;
			var diffY = e.changedTouches[0].screenY - touchStartY;
			if (Math.abs(diffX) > 35 && Math.abs(diffX) > Math.abs(diffY)) {
				goTo(diffX < 0 ? current + 1 : current - 1);
			}
			startAuto();
		}, { passive: true });

		goTo(0);
		startAuto();
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.hitv-slider').forEach(initSlider);
	});
})();
