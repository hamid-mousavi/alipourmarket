/**
 * Mobile Store — shop filter drawer (mobile) toggle.
 * Vanilla JS, no jQuery. Deferred. Loaded on shop archives only.
 */
(function () {
	'use strict';

	var doc = document;
	var toggle = doc.getElementById('ms-filters-toggle');
	var closeBtn = doc.getElementById('ms-filters-close');
	var aside = doc.getElementById('ms-filters');

	if (!toggle || !aside) {
		return;
	}

	function open() {
		doc.body.classList.add('ms-filters-open');
		toggle.setAttribute('aria-expanded', 'true');
		if (closeBtn) {
			closeBtn.focus();
		}
	}

	function close() {
		doc.body.classList.remove('ms-filters-open');
		toggle.setAttribute('aria-expanded', 'false');
		toggle.focus();
	}

	toggle.addEventListener('click', function () {
		if (doc.body.classList.contains('ms-filters-open')) {
			close();
		} else {
			open();
		}
	});

	if (closeBtn) {
		closeBtn.addEventListener('click', close);
	}

	doc.addEventListener('keydown', function (event) {
		if (event.key === 'Escape' && doc.body.classList.contains('ms-filters-open')) {
			close();
		}
	});
})();

/* View switcher: grid / list on the shop loop (persisted). */
(function () {
	'use strict';

	var grid = document.querySelector('.woocommerce ul.products');
	if (!grid) {
		return;
	}

	var buttons = document.querySelectorAll('.ms-viewtoggle__btn');

	function apply(view) {
		grid.classList.toggle('ms-products--list', view === 'list');
		buttons.forEach(function (btn) {
			var active = btn.getAttribute('data-view') === view;
			btn.classList.toggle('is-active', active);
			btn.setAttribute('aria-pressed', active ? 'true' : 'false');
		});
		try {
			sessionStorage.setItem('msShopView', view);
		} catch (e) {}
	}

	var saved = null;
	try {
		saved = sessionStorage.getItem('msShopView');
	} catch (e) {}
	if (saved === 'list') {
		apply('list');
	}

	buttons.forEach(function (btn) {
		btn.addEventListener('click', function () {
			apply(btn.getAttribute('data-view'));
		});
	});
})();
