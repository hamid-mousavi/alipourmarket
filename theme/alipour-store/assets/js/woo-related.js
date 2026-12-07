/* Enhance WooCommerce's real related-product list; scrolling also works without JS. */
(() => {
  'use strict';
  const labels = window.alipourRelated;
  if (!labels) return;
  document.querySelectorAll('.related.products').forEach((section) => {
    const track = section.querySelector('ul.products');
    const heading = section.querySelector('h2');
    if (!track || !heading || track.children.length < 2) return;
    const controls = document.createElement('div');
    controls.className = 'alipour-related-controls';
    const createButton = (label, direction, symbol) => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'alipour-related-controls__button';
      button.setAttribute('aria-label', label);
      button.textContent = symbol;
      button.addEventListener('click', () => {
        if (button.getAttribute('aria-disabled') === 'true') return;
        const rtl = getComputedStyle(track).direction === 'rtl';
        const first = track.querySelector('li.product');
        const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
        const distance = first ? first.getBoundingClientRect().width + gap : track.clientWidth;
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        track.scrollBy({ left: direction * (rtl ? -1 : 1) * distance, behavior: reduced ? 'auto' : 'smooth' });
      });
      controls.appendChild(button);
      return button;
    };
    const previous = createButton(labels.previous, -1, '›');
    const next = createButton(labels.next, 1, '‹');
    heading.insertAdjacentElement('afterend', controls);
    const update = () => {
      const cards = Array.from(track.querySelectorAll(':scope > li.product'));
      const box = track.getBoundingClientRect();
      const rtl = getComputedStyle(track).direction === 'rtl';
      const overflow = track.scrollWidth > track.clientWidth + 1;
      controls.hidden = !overflow;
      if (overflow) {
        track.tabIndex = 0;
        track.setAttribute('aria-label', labels.label);
      } else {
        track.removeAttribute('tabindex');
        track.removeAttribute('aria-label');
      }
      const before = cards.some((card) => rtl ? card.getBoundingClientRect().right > box.right + 2 : card.getBoundingClientRect().left < box.left - 2);
      const after = cards.some((card) => rtl ? card.getBoundingClientRect().left < box.left - 2 : card.getBoundingClientRect().right > box.right + 2);
      previous.setAttribute('aria-disabled', String(!before));
      next.setAttribute('aria-disabled', String(!after));
    };
    let frame;
    const scheduleUpdate = () => {
      cancelAnimationFrame(frame);
      frame = requestAnimationFrame(update);
    };
    track.addEventListener('scroll', scheduleUpdate, { passive: true });
    window.addEventListener('resize', scheduleUpdate, { passive: true });
    if ('ResizeObserver' in window) new ResizeObserver(scheduleUpdate).observe(track);
    update();
  });
})();
