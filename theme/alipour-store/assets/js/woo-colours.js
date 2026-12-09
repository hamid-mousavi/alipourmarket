/* The WooCommerce select remains the sole source of variation state and price. */
(($) => {
  'use strict';
  $(() => {
    document.querySelectorAll('.alipour-product-colours').forEach((panel) => {
      const summary = panel.closest('.summary');
      const form = summary && summary.querySelector('form.variations_form');
      if (!form || typeof $.fn.wc_variation_form !== 'function') return;
      const select = Array.from(form.querySelectorAll('.variations select')).find((field) => field.name === panel.dataset.attribute);
      if (!select) return;
      const originalOptions = Array.from(select.options).filter((option) => option.value).map((option) => ({ value: option.value, label: option.textContent.trim() }));
      if (!originalOptions.length) return;
      let colours;
      try { colours = JSON.parse(panel.dataset.colours || '{}'); } catch (error) { return; }
      const group = panel.querySelector('.alipour-product-colours__options');
      const selected = panel.querySelector('.alipour-product-colours__selection');
      if (!group || !selected) return;
      const buttons = originalOptions.map((option) => {
        const button = document.createElement('button');
        const colour = colours[option.value];
        button.type = 'button';
        button.className = 'alipour-product-colours__option';
        button.dataset.value = option.value;
        button.setAttribute('aria-label', option.label);
        button.setAttribute('aria-pressed', 'false');
        if (typeof colour === 'string' && /^#[0-9a-fA-F]{6}$/.test(colour)) {
          button.classList.add('has-colour');
          button.style.setProperty('--alipour-swatch-colour', colour);
        } else {
          button.textContent = option.label;
        }
        button.addEventListener('click', () => {
          if (button.disabled) return;
          $(select).val(option.value).trigger('change');
        });
        group.appendChild(button);
        return button;
      });
      const sync = () => {
        const options = Array.from(select.options);
        buttons.forEach((button) => {
          const option = options.find((item) => item.value === button.dataset.value);
          button.disabled = !option || option.disabled;
          button.setAttribute('aria-pressed', String(select.value === button.dataset.value));
        });
        const choice = options.find((option) => option.value && option.value === select.value);
        selected.textContent = choice ? choice.textContent.trim() : panel.dataset.empty;
      };
      $(form).on('wc_variation_form', () => {
        sync();
        panel.hidden = false;
        select.classList.add('alipour-native-colour-hidden');
        const label = select.closest('tr')?.querySelector('th.label');
        if (label) label.classList.add('alipour-native-colour-hidden');
      });
      $(form).on('woocommerce_update_variation_values woocommerce_variation_has_changed show_variation reset_data', sync);
      $(form).on('reset_focus', () => {
        const first = buttons.find((button) => !button.disabled);
        if (first && !panel.hidden) first.focus();
      });
      $(select).on('change', sync);
    });
  });
})(jQuery);
