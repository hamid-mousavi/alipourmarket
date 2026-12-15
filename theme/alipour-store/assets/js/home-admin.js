(() => {
  'use strict';
  const rows = document.getElementById('alipour-home-rows');
  if (!rows) return;
  const parseCategoryIds = value => String(value || '').split(',').map(part => part.trim()).filter(Boolean);
  const syncCategoryOptions = row => {
    const select = row.querySelector('.alipour-category-select');
    const input = row.querySelector('.alipour-category-ids');
    if (!select || !input) return;
    const ids = new Set(parseCategoryIds(input.value));
    select.querySelectorAll('option').forEach(option => { option.disabled = ids.has(option.value); });
    if (select.selectedOptions.length && select.selectedOptions[0].disabled) {
      const next = Array.from(select.options).find(option => !option.disabled);
      if (next) select.value = next.value;
    }
  };
  const syncProductFields = row => {
    const source = row.querySelector('.alipour-product-source');
    const category = row.querySelector('.alipour-category-source');
    const linkMode = row.querySelector('.alipour-link-mode');
    const customLink = row.querySelector('.alipour-custom-link');
    if (category) category.hidden = !source || source.value !== 'category';
    if (customLink) customLink.hidden = !linkMode || linkMode.value !== 'custom';
  };
  rows.querySelectorAll('.alipour-home-row').forEach(row => {
    syncCategoryOptions(row);
    syncProductFields(row);
  });
  rows.addEventListener('change', event => {
    const row = event.target.closest('.alipour-home-row');
    if (row && (event.target.matches('.alipour-product-source') || event.target.matches('.alipour-link-mode'))) syncProductFields(row);
  });
  document.querySelectorAll('.alipour-add-row').forEach(button => button.addEventListener('click', () => {
    if (rows.children.length >= 24) return;
    const template = document.getElementById(`alipour-template-${button.dataset.type}`);
    if (!template) return;
    const clone = template.content.cloneNode(true);
    const index = String(Number(rows.dataset.next || 0));
    clone.querySelectorAll('[name]').forEach(field => { field.name = field.name.replace('__index__', index); });
    rows.dataset.next = String(Number(index) + 1);
    rows.append(clone);
    const newRow = rows.lastElementChild;
    if (newRow) {
      syncCategoryOptions(newRow);
      syncProductFields(newRow);
    }
  }));
  rows.addEventListener('click', event => {
    const removeCategory = event.target.closest('.alipour-remove-category');
    if (!removeCategory) return;
    const row = removeCategory.closest('.alipour-home-row');
    const item = removeCategory.closest('[data-category-id]');
    const input = row && row.querySelector('.alipour-category-ids');
    if (!row || !item || !input) return;
    const removedId = item.dataset.categoryId;
    input.value = parseCategoryIds(input.value).filter(id => id !== removedId).join(',');
    item.remove();
    syncCategoryOptions(row);
  });
  rows.addEventListener('click', event => {
    const row = event.target.closest('.alipour-home-row');
    if (!row) return;
    if (event.target.closest('.alipour-row-remove')) row.remove();
    if (event.target.closest('.alipour-add-category')) {
      const select = row.querySelector('.alipour-category-select');
      const input = row.querySelector('.alipour-category-ids');
      if (select && input && select.value) {
        const ids = parseCategoryIds(input.value);
        if (!ids.includes(select.value)) {
          ids.push(select.value);
          input.value = ids.join(',');
          const list = row.querySelector('.alipour-category-list');
          const option = select.selectedOptions[0];
          if (list && option) {
            const item = document.createElement('li');
            item.dataset.categoryId = select.value;
            const label = document.createElement('span');
            label.textContent = option.textContent;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'button-link button-link-delete alipour-remove-category';
            remove.textContent = 'حذف';
            item.append(label, ' ', remove);
            list.append(item);
          }
          syncCategoryOptions(row);
        }
      }
    }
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
