/* Open the actual WooCommerce Blocks coupon panel once, without duplicating its form or state. */
(() => {
  'use strict';
  const root = document.querySelector('.wc-block-cart');
  if (!root) return;
  const openCoupon = () => {
    const trigger = root.querySelector('.wc-block-components-totals-coupon .wc-block-components-panel__button');
    if (!trigger) return false;
    if (trigger.getAttribute('aria-expanded') === 'false') trigger.click();
    return true;
  };
  if (!openCoupon()) {
    const observer = new MutationObserver(() => {
      if (openCoupon()) observer.disconnect();
    });
    observer.observe(root, { childList: true, subtree: true });
  }
})();
