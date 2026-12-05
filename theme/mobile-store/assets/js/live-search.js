/**
 * Mobile Store — debounced live search against admin-ajax (server-cached).
 * Vanilla JS, no jQuery. Deferred.
 */
(function () {
	'use strict';

	var cfg = window.mobileStoreSearch || {};
	var doc = document;
	var input = doc.getElementById('ms-search-input');
	var panel = doc.getElementById('ms-live');

	if (!input || !panel || !cfg.ajaxUrl) {
		return;
	}

	var debounceMs = cfg.debounce || 280;
	var minChars = cfg.minChars || 2;
	var timer = null;
	var requestSeq = 0;
	var activeIndex = -1;

	function escapeHtml(value) {
		var div = doc.createElement('div');
		div.textContent = value;
		return div.innerHTML;
	}

	function setState(message, asHtml) {
		if (asHtml) {
			panel.innerHTML = message;
		} else {
			panel.textContent = message;
		}
		panel.hidden = false;
		input.setAttribute('aria-expanded', 'true');
		activeIndex = -1;
	}

	function close() {
		panel.hidden = true;
		panel.innerHTML = '';
		input.setAttribute('aria-expanded', 'false');
		activeIndex = -1;
	}

	function items() {
		return Array.prototype.slice.call(panel.querySelectorAll('.ms-live__link'));
	}

	function highlight(index) {
		var links = items();
		if (!links.length) {
			return;
		}
		if (index < 0) {
			index = links.length - 1;
		}
		if (index >= links.length) {
			index = 0;
		}
		activeIndex = index;
		links.forEach(function (link, i) {
			link.classList.toggle('is-active', i === activeIndex);
		});
		links[activeIndex].scrollIntoView({ block: 'nearest' });
	}

	function search(query) {
		var seq = ++requestSeq;
		setState(cfg.loading || '…');

		var url = cfg.ajaxUrl + '?action=' + encodeURIComponent(cfg.action || 'mobile_store_live_search') + '&q=' + encodeURIComponent(query);

		fetch(url, { credentials: 'same-origin' })
			.then(function (response) {
				if (!response.ok) {
					throw new Error('network');
				}
				return response.json();
			})
			.then(function (data) {
				if (seq !== requestSeq) {
					return;
				}
				if (data && data.success && data.data && data.data.html) {
					setState(data.data.html, true);
				} else {
					setState(cfg.noResults || '');
				}
			})
			.catch(function () {
				if (seq === requestSeq) {
					setState(cfg.error || '');
				}
			});
	}

	input.addEventListener('input', function () {
		var query = input.value.trim();
		window.clearTimeout(timer);

		if (query.length < minChars) {
			close();
			return;
		}

		timer = window.setTimeout(function () {
			search(query);
		}, debounceMs);
	});

	input.addEventListener('keydown', function (event) {
		if (panel.hidden) {
			return;
		}
		if (event.key === 'ArrowDown') {
			event.preventDefault();
			highlight(activeIndex + 1);
		} else if (event.key === 'ArrowUp') {
			event.preventDefault();
			highlight(activeIndex - 1);
		} else if (event.key === 'Enter' && activeIndex >= 0) {
			var links = items();
			if (links[activeIndex]) {
				event.preventDefault();
				links[activeIndex].click();
			}
		} else if (event.key === 'Escape') {
			close();
		}
	});

	doc.addEventListener('click', function (event) {
		if (!panel.hidden && !panel.contains(event.target) && event.target !== input) {
			close();
		}
	});

	// The form must still work without JS (plain GET search).
	input.form.addEventListener('submit', function () {
		if (input.value.trim().length < minChars) {
			close();
		}
	});
})();
