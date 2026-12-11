(() => {
  'use strict';
  let gallery = document.querySelector('.woocommerce-product-gallery');
  if (!gallery) return;
  const product = gallery.closest('div.product');
  if (!product) return;
  const label = window.alipourGallery?.thumbnailLabel || '';
  let activeImage = null;
  const revealActive = () => {
    const track = activeImage?.closest('.flex-control-thumbs');
    if (!track || !window.matchMedia('(max-width: 767px)').matches || track.scrollWidth <= track.clientWidth) return;
    const image = activeImage.getBoundingClientRect();
    const bounds = track.getBoundingClientRect();
    const delta = image.left < bounds.left ? image.left - bounds.left : image.right > bounds.right ? image.right - bounds.right : 0;
    if (delta) track.scrollBy({ left: delta, behavior: 'auto' });
  };
  const update = () => {
    const slides = gallery.querySelectorAll('.woocommerce-product-gallery__wrapper > .woocommerce-product-gallery__image');
    const thumbs = gallery.querySelectorAll('.flex-control-thumbs img');
    let dots = gallery.querySelector('.alipour-gallery-dots');
    if (thumbs.length && !dots) {
      dots = document.createElement('div');
      dots.className = 'alipour-gallery-dots';
      dots.setAttribute('role', 'group');
      dots.setAttribute('aria-label', window.alipourGallery?.galleryLabel || label);
      thumbs[0].closest('.flex-control-thumbs').before(dots);
    }
    if (dots && dots.children.length !== thumbs.length) {
      dots.replaceChildren();
      thumbs.forEach((image) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'alipour-gallery-dots__button';
        button.addEventListener('click', () => image.click());
        dots.appendChild(button);
      });
    }
    thumbs.forEach((image, index) => {
      const active = image.classList.contains('flex-active');
      const description = slides[index]?.querySelector('img')?.alt || image.alt;
      image.setAttribute('role', 'button');
      image.setAttribute('tabindex', '0');
      image.setAttribute('aria-pressed', String(active));
      // On phones these thumbs are restyled into plain dots, so the pressed
      // state carries the meaning instead of a half-visible thumbnail.
      if (active) {
        image.setAttribute('aria-current', 'true');
      } else {
        image.removeAttribute('aria-current');
      }
      const imageLabel = `${label} ${index + 1}${description ? `: ${description}` : ''}`.trim();
      image.setAttribute('aria-label', imageLabel);
      const dot = dots?.children[index];
      if (dot) {
        dot.setAttribute('aria-label', imageLabel);
        dot.setAttribute('aria-pressed', String(active));
        if (active) {
          dot.setAttribute('aria-current', 'true');
        } else {
          dot.removeAttribute('aria-current');
        }
      }
      if (active && activeImage !== image) {
        activeImage = image;
        revealActive();
      }
    });
  };
  window.addEventListener('resize', revealActive, { passive: true });
  product.addEventListener('keydown', event => {
    if (gallery.contains(event.target) && event.target.matches('.flex-control-thumbs img') && (event.key === 'Enter' || event.key === ' ')) {
      event.preventDefault();
      event.target.click();
    }
  });
  const galleryObserver = new MutationObserver(update);
  const bindGallery = () => {
    galleryObserver.disconnect();
    activeImage = null;
    galleryObserver.observe(gallery, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'alt'] });
    update();
  };
  // WooCommerce can replace the entire gallery when a variation has its own images.
  new MutationObserver(() => {
    const current = product.querySelector('.woocommerce-product-gallery');
    if (current && current !== gallery) {
      gallery = current;
      bindGallery();
    }
  }).observe(product, { childList: true, subtree: true });
  bindGallery();
})();
