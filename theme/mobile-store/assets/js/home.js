/**
 * Mobile Store — home page behavior: carousel arrows, hero slider, countdown.
 * Vanilla JS, no jQuery. Deferred. Respects prefers-reduced-motion.
 */
(function () {
	'use strict';

	var doc = document;
	var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	function qsAll(sel, ctx) {
		return Array.prototype.slice.call((ctx || doc).querySelectorAll(sel));
	}

	function faDigits(value) {
		return String(value).replace(/\d/g, function (d) {
			return '۰۱۲۳۴۵۶۷۸۹'[d];
		});
	}

	/* ---------------- Product row arrows ---------------- */
	qsAll('[data-row-prev], [data-row-next]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var id = btn.getAttribute('data-row-prev') || btn.getAttribute('data-row-next');
			var track = doc.getElementById(id);
			if (!track) {
				return;
			}
			var delta = track.clientWidth * 0.8;
			var forward = btn.hasAttribute('data-row-next');
			track.scrollBy({ left: forward ? -delta : delta, behavior: reducedMotion ? 'auto' : 'smooth' });
		});
	});

	// Disable arrows at track edges.
	qsAll('.ms-row__track').forEach(function (track) {
		var id = track.id;
		var prev = doc.querySelector('[data-row-prev="' + id + '"]');
		var next = doc.querySelector('[data-row-next="' + id + '"]');

		function sync() {
			if (prev) {
				prev.disabled = track.scrollLeft <= 2;
			}
			if (next) {
				next.disabled = track.scrollLeft >= track.scrollWidth - track.clientWidth - 2;
			}
		}

		track.addEventListener('scroll', sync, { passive: true });
		window.addEventListener('resize', sync, { passive: true });
		sync();
	});

	/* ---------------- Hero slider ---------------- */
	var heroTrack = doc.getElementById('ms-hero-track');
	if (heroTrack) {
		var dots = qsAll('[data-hero-dot]');
		var slideCount = heroTrack.children.length;
		var autoTimer = null;

		function currentSlide() {
			return Math.round(heroTrack.scrollLeft / Math.max(1, heroTrack.clientWidth));
		}

		function syncDots() {
			var active = currentSlide();
			dots.forEach(function (dot, i) {
				dot.classList.toggle('is-active', i === active);
			});
		}

		dots.forEach(function (dot) {
			dot.addEventListener('click', function () {
				var index = parseInt(dot.getAttribute('data-hero-dot'), 10) || 0;
				heroTrack.scrollTo({ left: index * heroTrack.clientWidth, behavior: reducedMotion ? 'auto' : 'smooth' });
			});
		});

		heroTrack.addEventListener('scroll', syncDots, { passive: true });

		if (slideCount > 1 && !reducedMotion) {
			autoTimer = window.setInterval(function () {
				var next = (currentSlide() + 1) % slideCount;
				heroTrack.scrollTo({ left: next * heroTrack.clientWidth, behavior: 'smooth' });
			}, 6000);

			['mouseenter', 'focusin', 'touchstart'].forEach(function (evt) {
				heroTrack.addEventListener(evt, function () {
					window.clearInterval(autoTimer);
					autoTimer = null;
				}, { passive: true });
			});
		}
	}

	/* ---------------- Countdown timer ---------------- */
	qsAll('[data-countdown]').forEach(function (timer) {
		var end = parseInt(timer.getAttribute('data-countdown'), 10) * 1000;
		if (!end) {
			return;
		}

		var units = {
			days: timer.querySelector('[data-timer-unit="days"]'),
			hours: timer.querySelector('[data-timer-unit="hours"]'),
			minutes: timer.querySelector('[data-timer-unit="minutes"]'),
			seconds: timer.querySelector('[data-timer-unit="seconds"]')
		};

		function pad(n) {
			return n < 10 ? '0' + n : String(n);
		}

		function tick() {
			var remaining = Math.max(0, Math.floor((end - Date.now()) / 1000));
			if (units.days) {
				units.days.textContent = faDigits(pad(Math.floor(remaining / 86400)));
			}
			if (units.hours) {
				units.hours.textContent = faDigits(pad(Math.floor((remaining % 86400) / 3600)));
			}
			if (units.minutes) {
				units.minutes.textContent = faDigits(pad(Math.floor((remaining % 3600) / 60)));
			}
			if (units.seconds) {
				units.seconds.textContent = faDigits(pad(remaining % 60));
			}

			if (0 === remaining) {
				window.clearInterval(ticker);
				timer.style.opacity = '0.45';
			}
		}

		var ticker = window.setInterval(tick, 1000);
		tick();
	});
})();
