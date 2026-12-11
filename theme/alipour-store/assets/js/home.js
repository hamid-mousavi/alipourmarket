/* Home page interactions: the banner carousel and the horizontal shelves.
 *
 * The carousel is deliberately small. It swaps one visible slide for another
 * and never builds or clones DOM, so the server-rendered markup stays the
 * single source of truth and every slide keeps its own link, image and alt.
 */
(() => {
  'use strict';

  const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  document.querySelectorAll('.js-hero').forEach((hero) => {
    const dots = [...hero.querySelectorAll('.js-hero-dot')];
    const slides = [...hero.querySelectorAll('.js-hero-slide')];
    if (!dots.length || !slides.length) return;

    let current = Math.max(0, slides.findIndex((slide) => !slide.hidden));
    let timer = null;
    const interval = 6000;

    // Slides and dots come from the server; if a slide were ever hidden for
    // another reason the two lists could disagree, so clamp to the dots.
    if (dots.length !== slides.length) {
      dots.forEach((dot, index) => {
        dot.addEventListener('click', () => {
          slides.forEach((slide, slideIndex) => { slide.hidden = slideIndex !== index; });
          dots.forEach((other, otherIndex) => {
            other.classList.toggle('is-active', otherIndex === index);
            other.setAttribute('aria-pressed', String(otherIndex === index));
          });
          current = index;
        });
      });
      return;
    }

    const show = (next, animate) => {
      const index = ((next % slides.length) + slides.length) % slides.length;
      if (index === current) return;
      slides.forEach((slide, slideIndex) => {
        const active = slideIndex === index;
        slide.hidden = !active;
        slide.classList.remove('is-entering');
        if (active && animate && !reducedMotion()) {
          // Restart the CSS entrance so the swap reads as a slide, not a jump.
          void slide.offsetWidth;
          slide.classList.add('is-entering');
        }
      });
      dots.forEach((dot, dotIndex) => {
        const active = dotIndex === index;
        dot.classList.toggle('is-active', active);
        dot.setAttribute('aria-pressed', String(active));
      });
      current = index;
    };

    const stop = () => {
      if (timer) window.clearInterval(timer);
      timer = null;
    };
    const start = () => {
      stop();
      // Autoplay is a convenience, not the only path: it pauses for hover,
      // focus, hidden tabs and reduced-motion users, and the dots always work.
      if (slides.length < 2 || reducedMotion()) return;
      timer = window.setInterval(() => show(current + 1, true), interval);
    };

    dots.forEach((dot, index) => {
      dot.addEventListener('click', () => {
        show(index, true);
        start();
      });
    });

    hero.addEventListener('mouseenter', stop);
    hero.addEventListener('mouseleave', start);
    hero.addEventListener('focusin', stop);
    hero.addEventListener('focusout', (event) => {
      if (!hero.contains(event.relatedTarget)) start();
    });
    document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));

    // Swipe: pointer events cover touch, pen and mouse-drag in one path.
    let startX = null;
    let startY = 0;
    hero.addEventListener('pointerdown', (event) => {
      if (event.pointerType === 'mouse' && event.button !== 0) return;
      startX = event.clientX;
      startY = event.clientY;
    });
    hero.addEventListener('pointerup', (event) => {
      if (startX === null) return;
      const dx = event.clientX - startX;
      const dy = event.clientY - startY;
      startX = null;
      // Ignore vertical gestures so a page scroll never flips a banner.
      if (Math.abs(dx) < 40 || Math.abs(dx) < Math.abs(dy)) return;
      // RTL: dragging right shows the next slide.
      const rtl = getComputedStyle(hero).direction === 'rtl';
      const forward = rtl ? dx > 0 : dx < 0;
      show(current + (forward ? 1 : -1), true);
      start();
    });
    hero.addEventListener('pointercancel', () => { startX = null; });

    hero.addEventListener('keydown', (event) => {
      if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
        const rtl = getComputedStyle(hero).direction === 'rtl';
        const forward = (event.key === 'ArrowRight') === rtl;
        event.preventDefault();
        show(current + (forward ? 1 : -1), true);
        start();
      }
    });

    // Pause while off-screen: a banner animating in a hidden section is waste.
    if ('IntersectionObserver' in window) {
      new IntersectionObserver((entries) => {
        entries.forEach((entry) => (entry.isIntersecting ? start() : stop()));
      }).observe(hero);
    } else {
      start();
    }
  });

  document.querySelectorAll('.js-carousel').forEach((carousel) => {
    const track = carousel.querySelector('.js-carousel-track');
    if (!track) return;
    const scroll = (direction) => {
      track.scrollBy({ left: direction * Math.max(240, track.clientWidth * 0.75), behavior: reducedMotion() ? 'auto' : 'smooth' });
    };
    carousel.querySelector('.js-carousel-prev')?.addEventListener('click', () => scroll(1));
    carousel.querySelector('.js-carousel-next')?.addEventListener('click', () => scroll(-1));
  });
})();
