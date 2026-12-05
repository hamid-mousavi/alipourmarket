/**
 * Mobile Store — header behavior (megamenu, mini-cart, sticky state).
 * Vanilla JS, no jQuery. Deferred.
 */
(function () {
	'use strict';

	var doc = document;

	function qs(sel, ctx) {
		return (ctx || doc).querySelector(sel);
	}

	function qsa(sel, ctx) {
		return Array.prototype.slice.call((ctx || doc).querySelectorAll(sel));
	}

	/* ---------------- Sticky header shadow ---------------- */
	var header = qs('#ms-header');
	if (header) {
		var onScroll = function () {
			header.classList.toggle('is-stuck', window.scrollY > 4);
		};
		window.addEventListener('scroll', onScroll, { passive: true });
		onScroll();
	}

	/* ---------------- Megamenu ---------------- */
	var megamenu = qs('#ms-megamenu');
	var backdrop = qs('#ms-megabackdrop');
	var megaTriggers = qsa('#ms-megabtn, #ms-megabtn-mobile');
	var megaOpen = false;

	function setTriggerState(expanded) {
		megaTriggers.forEach(function (btn) {
			btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
		});
	}

	function openMegamenu() {
		if (!megamenu) {
			return;
		}
		megaOpen = true;
		megamenu.hidden = false;
		if (backdrop && window.matchMedia('(min-width: 769px)').matches) {
			backdrop.hidden = false;
		}
		setTriggerState(true);
		doc.body.classList.add('ms-nav-open');

		var activeTab = qs('.ms-megarail__btn[aria-selected="true"]', megamenu);
		if (activeTab) {
			activeTab.focus();
		}
	}

	function closeMegamenu(returnFocus) {
		if (!megamenu || !megaOpen) {
			return;
		}
		megaOpen = false;
		megamenu.hidden = true;
		if (backdrop) {
			backdrop.hidden = true;
		}
		setTriggerState(false);
		doc.body.classList.remove('ms-nav-open');
		if (returnFocus) {
			var desktopBtn = qs('#ms-megabtn');
			var mobileBtn = qs('#ms-megabtn-mobile');
			var visible = mobileBtn && mobileBtn.offsetParent !== null ? mobileBtn : desktopBtn;
			if (visible) {
				visible.focus();
			}
		}
	}

	megaTriggers.forEach(function (btn) {
		btn.addEventListener('click', function () {
			if (megaOpen) {
				closeMegamenu(false);
			} else {
				openMegamenu();
			}
		});
	});

	if (backdrop) {
		backdrop.addEventListener('click', function () {
			closeMegamenu(true);
		});
	}

	if (megamenu) {
		var tabs = qsa('.ms-megarail__btn', megamenu);

		function selectTab(tab) {
			tabs.forEach(function (t) {
				var selected = t === tab;
				t.setAttribute('aria-selected', selected ? 'true' : 'false');
				var panel = doc.getElementById(t.getAttribute('aria-controls'));
				if (panel) {
					panel.hidden = !selected;
				}
			});
		}

		tabs.forEach(function (tab, index) {
			tab.addEventListener('click', function () {
				selectTab(tab);
			});

			tab.addEventListener('mouseenter', function () {
				if (window.matchMedia('(min-width: 769px)').matches) {
					selectTab(tab);
				}
			});

			tab.addEventListener('keydown', function (event) {
				var next = null;
				if (event.key === 'ArrowDown' || event.key === 'ArrowLeft') {
					next = tabs[(index + 1) % tabs.length];
				} else if (event.key === 'ArrowUp' || event.key === 'ArrowRight') {
					next = tabs[(index - 1 + tabs.length) % tabs.length];
				} else if (event.key === 'Home') {
					next = tabs[0];
				} else if (event.key === 'End') {
					next = tabs[tabs.length - 1];
				}
				if (next) {
					event.preventDefault();
					selectTab(next);
					next.focus();
				}
			});
		});

		megamenu.addEventListener('keydown', function (event) {
			if (event.key === 'Escape') {
				closeMegamenu(true);
			}
		});

		// Close when a tile/link inside is used (navigation anyway).
		megamenu.addEventListener('click', function (event) {
			if (event.target.closest('a')) {
				closeMegamenu(false);
			}
		});
	}

	/* ---------------- Mini-cart ---------------- */
	var minicart = qs('#ms-minicart');
	if (minicart) {
		var cartBtn = qs('.ms-action--cart', minicart);
		var cartPanel = qs('#ms-minicart-panel', minicart);

		function closeCart() {
			if (cartPanel) {
				cartPanel.hidden = true;
			}
			if (cartBtn) {
				cartBtn.setAttribute('aria-expanded', 'false');
			}
		}

		if (cartBtn && cartPanel) {
			cartBtn.addEventListener('click', function (event) {
				event.stopPropagation();
				var willOpen = cartPanel.hidden;
				cartPanel.hidden = !willOpen;
				cartBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
			});

			doc.addEventListener('click', function (event) {
				if (!minicart.contains(event.target)) {
					closeCart();
				}
			});

			doc.addEventListener('keydown', function (event) {
				if (event.key === 'Escape') {
					closeCart();
				}
			});
		}
	}

	/* ---------------- Global Escape closes megamenu ---------------- */
	doc.addEventListener('keydown', function (event) {
		if (event.key === 'Escape' && megaOpen) {
			closeMegamenu(true);
		}
	});

	/* ---------------- Outside click closes megamenu (desktop) ---------------- */
	doc.addEventListener('click', function (event) {
		if (!megaOpen || !megamenu) {
			return;
		}
		var clickedTrigger = megaTriggers.some(function (btn) {
			return btn.contains(event.target);
		});
		if (!megamenu.contains(event.target) && !clickedTrigger) {
			closeMegamenu(false);
		}
	});
})();
