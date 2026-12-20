(() => {
  'use strict';
  const trigger = document.querySelector('.js-megamenu-trigger');
  const menu = document.getElementById('megamenu');
  if (trigger && menu) {
    const close = () => { menu.hidden = true; trigger.setAttribute('aria-expanded', 'false'); };
    trigger.addEventListener('click', () => { menu.hidden = !menu.hidden; trigger.setAttribute('aria-expanded', String(!menu.hidden)); });
    document.addEventListener('click', event => { if (!menu.hidden && !menu.contains(event.target) && !trigger.contains(event.target)) close(); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape' && !menu.hidden) { close(); trigger.focus(); } });
    const buttons = menu.querySelectorAll('.js-megamenu-cat');
    buttons.forEach(button => button.addEventListener('click', () => {
      buttons.forEach(other => {
        const active = other === button;
        other.classList.toggle('is-active', active);
        other.setAttribute('aria-expanded', String(active));
        const panel = document.getElementById(other.getAttribute('aria-controls'));
        if (panel) panel.hidden = !active;
      });
    }));
  }
  const categoryDirectory = document.querySelector('.category-directory');
  if (categoryDirectory) {
    const tabs = categoryDirectory.querySelectorAll('.js-category-directory-tab');
    tabs.forEach(tab => tab.addEventListener('click', event => {
      const panel = document.getElementById(tab.getAttribute('aria-controls'));
      if (!panel || !categoryDirectory.contains(panel)) return;
      if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      tabs.forEach(other => {
        const active = other === tab;
        other.classList.toggle('is-active', active);
        other.setAttribute('aria-expanded', String(active));
        const otherPanel = document.getElementById(other.getAttribute('aria-controls'));
        if (otherPanel && categoryDirectory.contains(otherPanel)) otherPanel.hidden = !active;
      });
    }));
  }
  document.querySelectorAll('.js-search-box').forEach(form => {
    const input = form.querySelector('input[name="s"]');
    const dropdown = form.querySelector('.search-dropdown');
    if (!input || !dropdown) return;
    let timer, controller, sequence = 0;
    const hide = () => { dropdown.hidden = true; dropdown.setAttribute('aria-busy', 'false'); input.setAttribute('aria-expanded', 'false'); form.classList.remove('is-open'); };
    const show = () => { dropdown.hidden = false; input.setAttribute('aria-expanded', 'true'); form.classList.add('is-open'); };
    const showLoading = () => {
      dropdown.replaceChildren();
      const status = document.createElement('div');
      status.className = 'search-dropdown__loading';
      status.setAttribute('role', 'status');
      status.textContent = form.dataset.loading;
      const skeleton = document.createElement('div');
      skeleton.className = 'search-dropdown__skeleton';
      skeleton.setAttribute('aria-hidden', 'true');
      for (let index = 0; index < 3; index++) {
        const row = document.createElement('div');
        row.className = 'search-dropdown__skeleton-row';
        ['thumb', 'line', 'line-short'].forEach(part => {
          const block = document.createElement('span');
          block.className = 'search-dropdown__skeleton-' + part;
          row.append(block);
        });
        skeleton.append(row);
      }
      dropdown.setAttribute('aria-busy', 'true');
      dropdown.append(status, skeleton);
      show();
    };
    input.addEventListener('input', () => {
      clearTimeout(timer); if (controller) controller.abort();
      const value = input.value.trim(); const current = ++sequence;
      if (Array.from(value).length < 2) { hide(); return; }
      timer = setTimeout(async () => {
        controller = new AbortController();
        showLoading();
        try {
          const body = new URLSearchParams({ action: 'alipour_search', nonce: form.dataset.searchNonce, query: value });
          const response = await fetch(form.dataset.ajaxUrl, { method: 'POST', body, signal: controller.signal, credentials: 'same-origin' });
          if (!response.ok) throw new Error('search failed');
          const result = await response.json();
          if (current !== sequence) return;
          dropdown.setAttribute('aria-busy', 'false');
          dropdown.replaceChildren();
          if (!result.success || !result.data.items.length) {
            const message = document.createElement('div'); message.className = 'search-dropdown__status'; message.textContent = form.dataset.empty; dropdown.append(message);
          } else {
            result.data.items.forEach(item => {
              const link = document.createElement('a'); link.className = 'search-dropdown__item'; link.href = item.url;
              if (item.image) { const img = document.createElement('img'); img.className = 'search-dropdown__thumb'; img.src = item.image; img.width = 44; img.height = 44; img.alt = ''; img.loading = 'lazy'; link.append(img); }
              const title = document.createElement('span'); title.className = 'search-dropdown__title'; title.textContent = item.title; link.append(title); dropdown.append(link);
            });
          }
          show();
        } catch (error) {
          if (error.name === 'AbortError' || current !== sequence) return;
          dropdown.setAttribute('aria-busy', 'false');
          dropdown.textContent = form.dataset.error; show();
        }
      }, 300);
    });
    document.addEventListener('click', event => { if (!form.contains(event.target)) { ++sequence; if (controller) controller.abort(); hide(); } });
    input.addEventListener('keydown', event => { if (event.key === 'Escape') { ++sequence; if (controller) controller.abort(); hide(); } });
  });
  const cartToggle = document.querySelector('.mini-cart-toggle');
  const cart = document.getElementById('mini-cart');
  const updateCartCountFromFragments = fragments => {
    const markup = fragments && fragments['span.site-header__cart-count'];
    if (!markup) return;
    const template = document.createElement('template');
    template.innerHTML = String(markup).trim();
    const incoming = template.content.firstElementChild;
    if (!incoming || !incoming.matches('.site-header__cart-count')) {
      console.error('WooCommerce returned an invalid header cart count fragment.');
      return;
    }
    document.querySelectorAll('.site-header__cart-count').forEach(badge => {
      badge.textContent = incoming.textContent;
      badge.hidden = incoming.hidden;
    });
  };
  if (document.querySelector('.site-header__cart-count') && window.jQuery) {
    window.jQuery(document.body).on('added_to_cart removed_from_cart', (event, fragments) => {
      updateCartCountFromFragments(fragments);
    });
  }
  if (cartToggle && cart) {
    const close = () => { cart.hidden = true; cartToggle.setAttribute('aria-expanded', 'false'); };
    cartToggle.addEventListener('click', async () => {
      cart.hidden = !cart.hidden; cartToggle.setAttribute('aria-expanded', String(!cart.hidden));
      if (cart.hidden) return;
      try {
        const response = await fetch(cartToggle.dataset.cartUrl, { method: 'POST', credentials: 'same-origin' });
        if (!response.ok) throw new Error('cart failed');
        const data = await response.json();
        updateCartCountFromFragments(data.fragments);
        const html = data.fragments && data.fragments['div.widget_shopping_cart_content'];
        if (html) {
          const parsed = new DOMParser().parseFromString(html, 'text/html');
          const incoming = parsed.querySelector('.widget_shopping_cart_content');
          const current = cart.querySelector('.widget_shopping_cart_content');
          if (incoming && current) current.replaceWith(incoming);
        }
      } catch (_) { /* Cart link remains available. */ }
    });
    document.addEventListener('click', event => { if (!cart.hidden && !cart.contains(event.target) && !cartToggle.contains(event.target)) close(); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape' && !cart.hidden) { close(); cartToggle.focus(); } });
  }

  const siteHeader = document.querySelector('.site-header');
  const cartApiUrl = siteHeader && siteHeader.dataset.cartApiUrl;
  if (document.querySelector('.site-header__cart-count') && cartApiUrl) {
    let refreshTimer;
    let requestId = 0;
    const refreshCartCount = () => {
      clearTimeout(refreshTimer);
      refreshTimer = setTimeout(async () => {
        const currentRequest = ++requestId;
        try {
          const response = await fetch(cartApiUrl, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { 'Content-Type': 'application/json' },
          });
          if (!response.ok) throw new Error(`WooCommerce cart request failed with HTTP ${response.status}.`);
          const data = await response.json();
          if (currentRequest !== requestId) return;
          if (!data || !Number.isSafeInteger(data.items_count) || data.items_count < 0) {
            throw new Error('WooCommerce returned an invalid cart item count.');
          }
          const digits = {'0': '۰', '1': '۱', '2': '۲', '3': '۳', '4': '۴', '5': '۵', '6': '۶', '7': '۷', '8': '۸', '9': '۹'};
          const count = String(data.items_count).replace(/[0-9]/g, digit => digits[digit]);
          document.querySelectorAll('.site-header__cart-count').forEach(badge => {
            badge.textContent = count;
            badge.hidden = data.items_count === 0;
          });
        } catch (error) {
          console.error('Unable to refresh the header cart count.', error);
        }
      }, 100);
    };

    document.addEventListener('wc-blocks_added_to_cart', refreshCartCount);
    const blockCart = document.querySelector('.wp-block-woocommerce-cart');
    if (blockCart) {
      new MutationObserver(refreshCartCount).observe(blockCart, { childList: true, subtree: true });
    }
  }

  // Lightweight feedback for full-page same-origin navigation.
  const progressBar = document.createElement('div');
  progressBar.className = 'navigation-progress';
  progressBar.setAttribute('role', 'progressbar');
  const progressLabels = window.alipourNavigationFeedback || {};
  progressBar.setAttribute('aria-label', progressLabels.label || 'در حال بارگذاری صفحه');
  progressBar.setAttribute('aria-valuetext', progressLabels.valueText || 'در حال بارگذاری');
  progressBar.setAttribute('aria-hidden', 'true');
  document.body.append(progressBar);

  document.addEventListener('click', event => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const target = event.target instanceof Element ? event.target : event.target.parentElement;
    const link = target && target.closest('a[href]');
    if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
    let destination;
    try { destination = new URL(link.href, window.location.href); } catch (_) { return; }
    if (destination.origin !== window.location.origin || (destination.pathname === window.location.pathname && destination.search === window.location.search)) return;
    document.documentElement.classList.add('is-navigating');
    progressBar.setAttribute('aria-hidden', 'false');
    void progressBar.offsetWidth;
  });

  window.addEventListener('pageshow', () => {
    document.documentElement.classList.remove('is-navigating');
    progressBar.setAttribute('aria-hidden', 'true');
  });
})();
