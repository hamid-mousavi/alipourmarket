/* Preserve WooCommerce's price fallback when it doesn't output a variation price. */
(($) => {
  'use strict';
  $(() => {
    $('.alipour-buybox form.variations_form').each(function () {
      const box = this.closest('.alipour-buybox');
      if (!box) return;
      $(this).on('show_variation', (event, variation) => {
        box.classList.toggle('has-selected-price', Boolean(variation && typeof variation.price_html === 'string' && variation.price_html.trim()));
      });
      $(this).on('hide_variation reset_data', () => box.classList.remove('has-selected-price'));
    });
  });
})(jQuery);
