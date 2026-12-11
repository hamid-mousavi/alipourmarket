(() => {
  'use strict';
  const rows = document.getElementById('alipour-home-rows');
  if (!rows) return;
  document.querySelectorAll('.alipour-add-row').forEach(button => button.addEventListener('click', () => {
    if (rows.children.length >= 24) return;
    const template = document.getElementById(`alipour-template-${button.dataset.type}`);
    if (!template) return;
    const clone = template.content.cloneNode(true);
    const index = String(Number(rows.dataset.next || 0));
    clone.querySelectorAll('[name]').forEach(field => { field.name = field.name.replace('__index__', index); });
    rows.dataset.next = String(Number(index) + 1);
    rows.append(clone);
  }));
  rows.addEventListener('click', event => {
    const row = event.target.closest('.alipour-home-row');
    if (!row) return;
    if (event.target.closest('.alipour-row-remove')) row.remove();
    if (event.target.closest('.alipour-row-up') && row.previousElementSibling) rows.insertBefore(row, row.previousElementSibling);
    if (event.target.closest('.alipour-row-down') && row.nextElementSibling) rows.insertBefore(row.nextElementSibling, row);
    const field = event.target.closest('.alipour-media-field');
    if (field && event.target.closest('.alipour-remove-image')) {
      field.querySelector('.alipour-image-id').value = '';
      field.querySelector('.alipour-media-field__preview').textContent = '';
    }
    if (field && event.target.closest('.alipour-select-image') && window.wp && window.wp.media) {
      const frame = window.wp.media({title:'انتخاب تصویر',button:{text:'انتخاب'},library:{type:'image'},multiple:false});
      frame.on('select', () => {
        const attachment = frame.state().get('selection').first();
        if (!attachment) return;
        const data = attachment.attributes;
        field.querySelector('.alipour-image-id').value = attachment.id;
        const preview = field.querySelector('.alipour-media-field__preview');
        preview.textContent = '';
        const img = document.createElement('img');
        img.src = (data.sizes && data.sizes.thumbnail && data.sizes.thumbnail.url) || data.url;
        img.alt = '';
        preview.append(img);
      });
      frame.open();
    }
  });
})();
