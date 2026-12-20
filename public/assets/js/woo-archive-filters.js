(() => {
  'use strict';

  document.querySelectorAll('[data-filter-sheet-open]').forEach((trigger) => {
    const sheet = document.getElementById(trigger.dataset.filterSheetOpen);
    if (!sheet || typeof sheet.showModal !== 'function') return;

    trigger.addEventListener('click', () => {
      if (!sheet.open) sheet.showModal();
      trigger.setAttribute('aria-expanded', 'true');
    });
    sheet.addEventListener('close', () => trigger.setAttribute('aria-expanded', 'false'));
    sheet.addEventListener('click', (event) => {
      if (event.target === sheet) sheet.close();
    });
    sheet.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        event.preventDefault();
        sheet.close();
      }
    });
    sheet.querySelectorAll('[data-filter-sheet-close]').forEach((button) => {
      button.addEventListener('click', () => sheet.close());
    });
  });
})();
