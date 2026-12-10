/* ===== header.js ===== */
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
  document.querySelectorAll('.js-search-box').forEach(form => {
    const input = form.querySelector('input[name="s"]');
    const dropdown = form.querySelector('.search-dropdown');
    if (!input || !dropdown) return;
    let timer, controller, sequence = 0;
    const hide = () => { dropdown.hidden = true; input.setAttribute('aria-expanded', 'false'); form.classList.remove('is-open'); };
    const show = () => { dropdown.hidden = false; input.setAttribute('aria-expanded', 'true'); form.classList.add('is-open'); };
    input.addEventListener('input', () => {
      clearTimeout(timer); if (controller) controller.abort();
      const value = input.value.trim(); const current = ++sequence;
      if (Array.from(value).length < 2) { hide(); return; }
      timer = setTimeout(async () => {
        controller = new AbortController();
        try {
          const body = new URLSearchParams({ action: 'alipour_search', nonce: form.dataset.searchNonce, query: value });
          const response = await fetch(form.dataset.ajaxUrl, { method: 'POST', body, signal: controller.signal, credentials: 'same-origin' });
          if (!response.ok) throw new Error('search failed');
          const result = await response.json();
          if (current !== sequence) return;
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
          dropdown.textContent = form.dataset.error; show();
        }
      }, 300);
    });
    document.addEventListener('click', event => { if (!form.contains(event.target)) { ++sequence; if (controller) controller.abort(); hide(); } });
    input.addEventListener('keydown', event => { if (event.key === 'Escape') { ++sequence; if (controller) controller.abort(); hide(); } });
  });
  const cartToggle = document.querySelector('.mini-cart-toggle');
  const cart = document.getElementById('mini-cart');
  if (cartToggle && cart) {
    const close = () => { cart.hidden = true; cartToggle.setAttribute('aria-expanded', 'false'); };
    cartToggle.addEventListener('click', async () => {
      cart.hidden = !cart.hidden; cartToggle.setAttribute('aria-expanded', String(!cart.hidden));
      if (cart.hidden) return;
      try {
        const response = await fetch(cartToggle.dataset.cartUrl, { method: 'POST', credentials: 'same-origin' });
        if (!response.ok) throw new Error('cart failed');
        const data = await response.json();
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
})();

/* ===== home.js ===== */
(() => {
  'use strict';
  document.querySelectorAll('.js-hero').forEach(hero => {
    const buttons = hero.querySelectorAll('.js-hero-dot');
    buttons.forEach(button => button.addEventListener('click', () => {
      buttons.forEach(other => {
        const active = other === button;
        const slide = document.getElementById(other.getAttribute('aria-controls'));
        if (slide) slide.hidden = !active;
        other.classList.toggle('is-active', active);
        other.setAttribute('aria-pressed', String(active));
      });
    }));
  });
  document.querySelectorAll('.js-carousel').forEach(carousel => {
    const track = carousel.querySelector('.js-carousel-track');
    if (!track) return;
    const scroll = direction => {
      const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      track.scrollBy({left: direction * Math.max(240, track.clientWidth * 0.75), behavior: reduced ? 'auto' : 'smooth'});
    };
    carousel.querySelector('.js-carousel-prev')?.addEventListener('click', () => scroll(1));
    carousel.querySelector('.js-carousel-next')?.addEventListener('click', () => scroll(-1));
  });
})();
