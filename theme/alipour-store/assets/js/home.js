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
