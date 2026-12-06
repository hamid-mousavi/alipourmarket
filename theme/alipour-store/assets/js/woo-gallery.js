(() => {
  'use strict';
  const gallery = document.querySelector('.woocommerce-product-gallery');
  if (!gallery) return;
  const label = window.alipourGallery?.thumbnailLabel || '';
  const update = () => {
    gallery.querySelectorAll('.flex-control-thumbs img').forEach((image, index) => {
      image.setAttribute('role', 'button');
      image.setAttribute('tabindex', '0');
      image.setAttribute('aria-pressed', String(image.classList.contains('flex-active')));
      image.setAttribute('aria-label', `${label} ${index + 1}${image.alt ? `: ${image.alt}` : ''}`.trim());
    });
  };
  gallery.addEventListener('keydown', event => {
    if (event.target.matches('.flex-control-thumbs img') && (event.key === 'Enter' || event.key === ' ')) {
      event.preventDefault();
      event.target.click();
    }
  });
  new MutationObserver(update).observe(gallery, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'] });
  update();
})();
