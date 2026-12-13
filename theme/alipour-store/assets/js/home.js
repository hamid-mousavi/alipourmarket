(() => {
  'use strict';
  document.querySelectorAll('.js-hero').forEach(hero => {
    const buttons = Array.from(hero.querySelectorAll('.js-hero-dot'));
    if (!buttons.length) return;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let current = 0;
    let timer = null;
    let userChose = false;
    const show = index => {
      current = (index + buttons.length) % buttons.length;
      buttons.forEach((other, i) => {
        const active = i === current;
        const slide = document.getElementById(other.getAttribute('aria-controls'));
        if (slide) slide.hidden = !active;
        other.classList.toggle('is-active', active);
        other.setAttribute('aria-pressed', String(active));
      });
    };
    const stop = () => { if (timer) { clearInterval(timer); timer = null; } };
    const start = () => {
      if (userChose || reduced || timer || document.hidden) return;
      timer = setInterval(() => show(current + 1), 6000);
    };
    buttons.forEach((button, i) => button.addEventListener('click', () => { userChose = true; stop(); show(i); }));
    hero.addEventListener('mouseenter', stop);
    hero.addEventListener('mouseleave', start);
    hero.addEventListener('focusin', stop);
    hero.addEventListener('focusout', start);
    document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));
    start();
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
    if (carousel.classList.contains('category-strip')) {
      const previous = carousel.querySelector('.js-carousel-prev');
      const next = carousel.querySelector('.js-carousel-next');
      const updateControls = () => {
        const bounds = track.getBoundingClientRect();
        const first = track.firstElementChild?.getBoundingClientRect();
        const last = track.lastElementChild?.getBoundingClientRect();
        const rtl = window.getComputedStyle(track).direction === 'rtl';
        const canScroll = track.scrollWidth > track.clientWidth + 1;
        carousel.classList.toggle('is-scrollable', canScroll);
        if (!canScroll || !first || !last) {
          if (previous) previous.disabled = true;
          if (next) next.disabled = true;
          return;
        }
        if (previous) previous.disabled = rtl ? first.right <= bounds.right + 1 : first.left >= bounds.left - 1;
        if (next) next.disabled = rtl ? last.left >= bounds.left - 1 : last.right <= bounds.right + 1;
      };
      track.addEventListener('scroll', updateControls, {passive: true});
      window.addEventListener('resize', updateControls, {passive: true});
      if ('ResizeObserver' in window) new ResizeObserver(updateControls).observe(track);
      updateControls();
    }
  });
})();
