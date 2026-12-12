(() => {
  'use strict';

  const config = window.alipourQuickBuy;
  const container = document.querySelector('.quick-buy');
  if (!config || !container || !config.ajaxUrl) return;

  const status = container.querySelector('.quick-buy__status');

  function showStatus(message, href, linkLabel) {
    status.replaceChildren(document.createTextNode(message));
    if (!href || !linkLabel) return;

    status.append(document.createTextNode(' '));
    const link = document.createElement('a');
    link.href = href;
    link.textContent = linkLabel;
    status.append(link);
  }

  function updateFragments(fragments) {
    Object.entries(fragments || {}).forEach(([selector, markup]) => {
      const currentNodes = document.querySelectorAll(selector);
      if (!currentNodes.length) return;

      const template = document.createElement('template');
      template.innerHTML = String(markup).trim();
      const replacement = template.content.firstElementChild;
      if (!replacement) throw new Error('WooCommerce returned an empty cart fragment.');

      currentNodes.forEach((currentNode) => {
        currentNode.replaceWith(replacement.cloneNode(true));
      });
    });
  }

  container.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-quick-buy-add]');
    if (!button || button.disabled) return;

    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    button.dataset.originalLabel = button.textContent;
    button.textContent = config.addingLabel;
    status.textContent = '';

    try {
      const payload = new URLSearchParams({
        product_id: button.dataset.productId,
        quantity: '1',
      });
      const response = await fetch(config.ajaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body: payload.toString(),
      });
      if (!response.ok) throw new Error(`WooCommerce add-to-cart failed with HTTP ${response.status}.`);

      const result = await response.json();
      if (result.error) {
        showStatus(config.errorLabel, button.dataset.productUrl, config.productLabel);
        return;
      }

      updateFragments(result.fragments);
      showStatus(config.addedLabel, config.cartUrl, config.cartLinkLabel);
    } catch (error) {
      console.error(error);
      showStatus(config.networkLabel, button.dataset.productUrl, config.productLabel);
    } finally {
      button.disabled = false;
      button.removeAttribute('aria-busy');
      button.textContent = button.dataset.originalLabel;
      delete button.dataset.originalLabel;
    }
  });
})();
