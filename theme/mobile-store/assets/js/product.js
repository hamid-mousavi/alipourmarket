/**
 * Mobile Store — single product behavior: variation pills, sticky buy bar.
 * Vanilla JS (WooCommerce's variation script keeps running via its own jQuery).
 * Deferred. Loaded on product pages only.
 */
(function () {
	'use strict';

	var doc = document;

	function qsAll(sel, ctx) {
		return Array.prototype.slice.call((ctx || doc).querySelectorAll(sel));
	}

	/* ---------------- Variation pills ----------------
	 * Pill buttons mirror the native <select> elements: clicking a pill sets
	 * the select value and dispatches a change event so WooCommerce's own
	 * variation logic (price/stock/availability) keeps working untouched.
	 * Without JS the selects stay visible and fully functional.
	 */
	qsAll('.variations select').forEach(function (select) {
		var wrap = doc.createElement('div');
		wrap.className = 'ms-variation-pills';
		wrap.setAttribute('role', 'group');
		if (select.id) {
			wrap.setAttribute('aria-labelledby', select.id + '-label');
		}

		var options = Array.prototype.slice.call(select.options).filter(function (opt) {
			return '' !== opt.value;
		});

		if (!options.length) {
			return;
		}

		options.forEach(function (opt) {
			var pill = doc.createElement('button');
			pill.type = 'button';
			pill.className = 'ms-pill';
			pill.textContent = opt.textContent;
			pill.setAttribute('data-value', opt.value);

			if (opt.selected) {
				pill.classList.add('is-selected');
				pill.setAttribute('aria-pressed', 'true');
			} else {
				pill.setAttribute('aria-pressed', 'false');
			}

			pill.addEventListener('click', function () {
				var already = select.value === opt.value;
				select.value = already ? '' : opt.value;
				select.dispatchEvent(new Event('change', { bubbles: true }));

				qsAll('.ms-pill', wrap).forEach(function (other) {
					var on = !already && other === pill;
					other.classList.toggle('is-selected', on);
					other.setAttribute('aria-pressed', on ? 'true' : 'false');
				});
			});

			wrap.appendChild(pill);
		});

		select.classList.add('ms-variation-select--enhanced');
		select.parentNode.appendChild(wrap);
	});

	/* ---------------- Sticky buy bar (mobile) ---------------- */
	var stickyBar = qsAll('.ms-sticky-buy')[0];
	var buyBox = qsAll('.seller-card__purchase')[0];

	if (stickyBar) {
		var stickyBtn = qsAll('[data-sticky-buy]', stickyBar)[0];

		if (stickyBtn && buyBox) {
			stickyBtn.addEventListener('click', function () {
				var real = qsAll('.single_add_to_cart_button', buyBox)[0];
				if (real) {
					real.click();
				} else {
					var form = buyBox.querySelector('form.cart');
					if (form && typeof form.requestSubmit === 'function') {
						form.requestSubmit();
					}
				}
			});

			if ('IntersectionObserver' in window) {
				var observer = new IntersectionObserver(function (entries) {
					entries.forEach(function (entry) {
						stickyBar.hidden = entry.isIntersecting;
					});
				}, { rootMargin: '-10% 0px -70% 0px' });
				observer.observe(buyBox);
			} else {
				stickyBar.hidden = false;
			}
		} else {
			stickyBar.hidden = false;
		}
	}
})();
