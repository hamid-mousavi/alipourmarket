/* Add-to-cart feedback.
 *
 * WooCommerce already owns the request: `wc-add-to-cart` posts the form, swaps
 * the button text to "added" and fires `added_to_cart`. This script only wraps
 * the waiting state around that flow, so no request is duplicated and the cart
 * is still updated by WooCommerce itself.
 *
 * The button is marked `aria-busy` while the request runs, and a polite live
 * region next to the card announces the outcome, so the state is not conveyed
 * by the spinner alone. Motion is disabled under prefers-reduced-motion in CSS;
 * the label change and the live region still carry the information.
 */
(() => {
  'use strict';

  const busyClass = 'is-loading';
  const addedClass = 'is-added';
  const hold = 2200;
  const strings = window.alipourCartFeedback || {};
  const adding = strings.adding || 'در حال افزودن…';
  const added = strings.added || 'به سبد اضافه شد';

  // Cards rendered by the theme own a live region and a swap-in label; the
  // buttons WooCommerce prints on product pages do not, and both must work.
  const cardFor = (button) => button.closest('.product-card, li.product');
  const statusFor = (button) => cardFor(button)?.querySelector('[data-product-cart-status]') || null;

  const labelFor = (button) => button.querySelector('.product-card__cta-label');

  const originalLabel = (button) => {
    const label = labelFor(button);
    if (!label) return '';
    if (!label.dataset.idleLabel) label.dataset.idleLabel = label.textContent.trim();
    return label.dataset.idleLabel;
  };

  const announce = (button, message) => {
    const region = statusFor(button);
    if (region) region.textContent = message;
  };

  const setBusy = (button, busy) => {
    if (!button) return;
    if (busy) originalLabel(button);
    button.classList.toggle(busyClass, busy);
    if (busy) {
      button.setAttribute('aria-busy', 'true');
      announce(button, adding);
    } else {
      button.removeAttribute('aria-busy');
    }
  };

  const settle = (button) => {
    if (!button) return;
    setBusy(button, false);
    originalLabel(button);
    button.classList.add(addedClass);
    const label = labelFor(button);
    // WooCommerce has already switched its own buttons to "view cart"; only the
    // theme's card button gets the brand copy, because only it has the label.
    if (label) {
      label.textContent = added;
      window.setTimeout(() => {
        label.textContent = originalLabel(button);
        button.classList.remove(addedClass);
      }, hold);
    } else {
      window.setTimeout(() => button.classList.remove(addedClass), hold);
    }
    announce(button, added);
  };

  const jq = window.jQuery;
  if (!jq) return;

  jq(document.body).on('adding_to_cart', (event, button) => setBusy(button, true));
  jq(document.body).on('added_to_cart', (event, fragments, hash, button) => settle(button));

  // A failed or redirected request also refreshes the button; never leave a
  // card stuck in its loading state if `added_to_cart` never fires.
  jq(document.body).on('wc_cart_button_updated', (event, button) => {
    if (button && button.getAttribute('aria-busy') === 'true') setBusy(button, false);
  });
  jq(document.body).on('wc_fragments_refreshed wc_fragments_loaded', () => {
    document.querySelectorAll('.product-card__cta.is-loading').forEach((button) => {
      setBusy(button, false);
    });
  });
})();
