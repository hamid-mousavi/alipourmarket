/* Home page block editor: row ordering plus the ordered banner-image picker.
 *
 * The picker never renders the banner itself; it only keeps the hidden CSV
 * field (the value the PHP normalizer reads) in sync with the thumbnails the
 * owner sees, in on-screen order.
 */
(() => {
  'use strict';
  const rows = document.getElementById('alipour-home-rows');
  if (!rows) return;

  const strings = window.alipourHomeAdmin || {};
  const chooseLabel = strings.choose || 'انتخاب تصویر بنر';
  const buttonLabel = strings.button || 'افزودن به بنر';

  const sync = (media) => {
    const ids = [...media.querySelectorAll('.alipour-media__item')].map((item) => item.dataset.id);
    media.querySelector('.alipour-media__value').value = ids.join(',');
    const empty = media.querySelector('.alipour-media__empty');
    if (empty) empty.hidden = ids.length > 0;
  };

  const itemFrom = (attachment) => {
    const li = document.createElement('li');
    li.className = 'alipour-media__item';
    li.dataset.id = String(attachment.id);
    li.style.cssText = 'width:110px;border:1px solid #c3c4c7;border-radius:4px;padding:4px;background:#fff';
    const img = document.createElement('img');
    const sizes = attachment.sizes || {};
    img.src = (sizes.thumbnail && sizes.thumbnail.url) || attachment.url;
    img.alt = '';
    img.loading = 'lazy';
    img.style.cssText = 'display:block;width:90px;height:90px;object-fit:cover';
    const actions = document.createElement('div');
    actions.style.cssText = 'display:flex;justify-content:space-between;gap:2px;margin-top:4px';
    [
      ['-1', '‹', strings.back || 'جابه‌جایی عقب‌تر'],
      ['1', '›', strings.forward || 'جابه‌جایی جلوتر'],
      ['remove', '×', strings.remove || 'حذف تصویر'],
    ].forEach(([direction, glyph, label]) => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'button button-small ' + (direction === 'remove' ? 'alipour-media__remove' : 'alipour-media__move');
      if (direction !== 'remove') button.dataset.direction = direction;
      button.textContent = glyph;
      button.setAttribute('aria-label', label);
      actions.appendChild(button);
    });
    li.append(img, actions);
    return li;
  };

  // Rows added after page load get their media buttons through this delegate.
  rows.addEventListener('click', (event) => {
    const media = event.target.closest('[data-alipour-media]');
    if (media) {
      const list = media.querySelector('.alipour-media__list');
      if (event.target.closest('.alipour-media__add')) {
        if (!window.wp || !window.wp.media) return;
        const frame = window.wp.media({
          title: chooseLabel,
          button: { text: buttonLabel },
          library: { type: 'image' },
          multiple: 'add',
        });
        frame.on('select', () => {
          const known = new Set([...list.children].map((item) => item.dataset.id));
          frame.state().get('selection').each((attachment) => {
            if (!known.has(String(attachment.id))) list.appendChild(itemFrom(attachment));
          });
          sync(media);
        });
        frame.open();
        return;
      }
      if (event.target.closest('.alipour-media__clear')) {
        list.replaceChildren();
        sync(media);
        return;
      }
      const item = event.target.closest('.alipour-media__item');
      if (item && event.target.closest('.alipour-media__remove')) {
        item.remove();
        sync(media);
        return;
      }
      const move = event.target.closest('.alipour-media__move');
      if (move && item) {
        if (Number(move.dataset.direction) < 0) {
          if (item.previousElementSibling) item.parentNode.insertBefore(item, item.previousElementSibling);
        } else if (item.nextElementSibling) {
          item.parentNode.insertBefore(item.nextElementSibling, item);
        }
        sync(media);
        return;
      }
    }

    const row = event.target.closest('.alipour-home-row');
    if (!row) return;
    if (event.target.closest('.alipour-row-remove')) row.remove();
    if (event.target.closest('.alipour-row-up') && row.previousElementSibling) rows.insertBefore(row, row.previousElementSibling);
    if (event.target.closest('.alipour-row-down') && row.nextElementSibling) rows.insertBefore(row.nextElementSibling, row);
  });

  document.querySelectorAll('.alipour-add-row').forEach((button) => button.addEventListener('click', () => {
    if (rows.children.length >= 24) return;
    const template = document.getElementById('alipour-template-' + button.dataset.type);
    if (!template) return;
    const clone = template.content.cloneNode(true);
    const index = String(Number(rows.dataset.next || 0));
    clone.querySelectorAll('[name]').forEach((field) => {
      field.name = field.name.replace('__index__', index);
    });
    rows.dataset.next = String(Number(index) + 1);
    rows.append(clone);
  }));
})();
