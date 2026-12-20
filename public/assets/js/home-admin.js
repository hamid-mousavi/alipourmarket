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
    const selectionMode = row.querySelector('.alipour-selection-mode');
    const manual = row.querySelector('.alipour-manual-selection');
    const automatic = row.querySelector('.alipour-automatic-selection');
    const linkMode = row.querySelector('.alipour-link-mode');
    const customLink = row.querySelector('.alipour-custom-link');
    if (manual) manual.hidden = !selectionMode || selectionMode.value !== 'manual';
    if (automatic) automatic.hidden = !selectionMode || selectionMode.value !== 'automatic';
    if (customLink) customLink.hidden = !linkMode || linkMode.value !== 'custom';
  };
  const syncManualProductIds = row => {
    const list = row.querySelector('.alipour-manual-product-list');
    const input = row.querySelector('.alipour-product-ids');
    if (!list || !input) return;
    const items = Array.from(list.querySelectorAll('[data-product-id]'));
    input.value = items.map(item => item.dataset.productId).join(',');
    items.forEach((item, index) => {
      const up = item.querySelector('.alipour-product-up');
      const down = item.querySelector('.alipour-product-down');
      if (up) up.disabled = index === 0;
      if (down) down.disabled = index === items.length - 1;
    });
  };
  const syncFilterGroups = row => {
    const groups = Array.from(row.querySelectorAll('.alipour-filter-group'));
    if (groups.length && !groups.some(group => !group.hidden)) groups[0].hidden = false;
    groups.forEach((group, groupIndex) => {
      const conditions = Array.from(group.querySelectorAll('.alipour-filter-condition'));
      const active = conditions.filter(condition => !condition.hidden);
      if (!group.hidden && !active.length && conditions[0]) conditions[0].hidden = false;
      const current = Array.from(group.querySelectorAll('.alipour-filter-condition')).filter(condition => !condition.hidden);
      current.forEach((condition, index) => {
        const remove = condition.querySelector('.alipour-filter-condition-remove');
        if (remove) remove.hidden = index === 0;
        const taxSelect = condition.querySelector('.alipour-filter-taxonomy');
        const termSelect = condition.querySelector('.alipour-filter-term');
        if (taxSelect) taxSelect.disabled = group.hidden;
        if (termSelect) termSelect.disabled = group.hidden || !taxSelect || !taxSelect.value;
      });
      conditions.filter(condition => condition.hidden).forEach(condition => condition.querySelectorAll('input, select').forEach(field => { field.disabled = true; }));
      if (group.hidden) {
        group.querySelectorAll('input, select').forEach(field => { field.disabled = true; });
      }
      const addCondition = group.querySelector('.alipour-filter-condition-add');
      if (addCondition) addCondition.disabled = current.length >= conditions.length;
      const removeGroup = group.querySelector('.alipour-filter-group-remove');
      if (removeGroup) removeGroup.hidden = groupIndex === 0;
    });
    const addGroup = row.querySelector('.alipour-filter-group-add');
    if (addGroup) addGroup.disabled = groups.filter(group => !group.hidden).length >= groups.length;
  };
  const syncSliderCards = row => {
    const list = row.querySelector('.alipour-slide-list');
    const cards = Array.from(row.querySelectorAll('.alipour-slide-card'));
    if (!cards.length || !list) return;
    if (!cards.some(card => !card.hidden)) cards[0].hidden = false;
    const activeCards = cards.filter(card => !card.hidden);
    const hiddenCards = cards.filter(card => card.hidden);
    list.append(...activeCards, ...hiddenCards);
    activeCards.forEach((card, position) => {
      card.querySelector('legend').textContent = `اسلاید ${position + 1}`;
      const up = card.querySelector('.alipour-slide-up');
      const down = card.querySelector('.alipour-slide-down');
      if (up) up.disabled = position <= 0;
      if (down) down.disabled = position < 0 || position === activeCards.length - 1;
    });
    cards.forEach(card => card.querySelectorAll('input').forEach(input => { input.disabled = card.hidden; }));
    const addButton = row.querySelector('.alipour-slide-add');
    if (addButton) addButton.disabled = activeCards.length >= cards.length;
    const autoplay = row.querySelector('.alipour-slider-autoplay');
    const interval = row.querySelector('.alipour-slider-interval');
    if (interval) interval.hidden = !autoplay || !autoplay.checked;
  };
  const renumberSliderNames = form => {
    form.querySelectorAll('.alipour-home-row').forEach(row => {
      const cards = Array.from(row.querySelectorAll('.alipour-slide-card')).filter(card => !card.hidden);
      cards.forEach((card, index) => card.querySelectorAll('[name]').forEach(field => {
        field.name = field.name.replace(/\[items\]\[\d+\]/, `[items][${index}]`);
      }));
    });
  };
  const adminConfig = window.alipourHomeAdmin || {};
  const termsCache = Object.assign({}, adminConfig.termsByTaxonomy || {});
  const placeholderLabel = adminConfig.placeholderTerm || '— انتخاب مقدار —';
  const termLimit = Number(adminConfig.termLimit) || 200;

  const populateTermOptions = (select, taxonomy, selectedValue) => {
    const previous = selectedValue !== undefined ? String(selectedValue) : select.value;
    const savedOption = previous ? Array.from(select.options).find(opt => opt.value === previous) : null;
    const savedText = savedOption ? savedOption.textContent : '';
    select.replaceChildren();
    const emptyOption = document.createElement('option');
    emptyOption.value = '';
    emptyOption.textContent = placeholderLabel;
    select.append(emptyOption);
    const items = taxonomy && Array.isArray(termsCache[taxonomy]) ? termsCache[taxonomy] : [];
    let matched = false;
    items.forEach(term => {
      const option = document.createElement('option');
      option.value = String(term.id);
      option.textContent = String(term.text);
      if (previous && option.value === previous) {
        option.selected = true;
        matched = true;
      }
      select.append(option);
    });
    if (previous && !matched && savedText) {
      const option = document.createElement('option');
      option.value = previous;
      option.textContent = savedText;
      option.selected = true;
      select.append(option);
    }
    select.value = previous && Array.from(select.options).some(opt => opt.value === previous) ? previous : '';
  };

  const destroyTermSelect = select => {
    if (window.jQuery && window.jQuery.fn && window.jQuery.fn.selectWoo) {
      const $select = window.jQuery(select);
      if ($select.hasClass('select2-hidden-accessible') || $select.hasClass('enhanced')) {
        try { $select.selectWoo('destroy'); } catch (_) { /* ignore stale instance */ }
        $select.removeClass('enhanced');
      }
    }
  };

  const initSingleTermSelect = select => {
    const condition = select.closest('.alipour-filter-condition');
    const taxSelect = condition && condition.querySelector('.alipour-filter-taxonomy');
    const taxonomy = (taxSelect && taxSelect.value) || select.getAttribute('data-taxonomy') || '';
    select.setAttribute('data-taxonomy', taxonomy);
    if (!taxonomy) {
      destroyTermSelect(select);
      populateTermOptions(select, '', '');
      select.disabled = true;
      return;
    }
    const hiddenByGroup = condition && (condition.hidden || (condition.closest('.alipour-filter-group') && condition.closest('.alipour-filter-group').hidden));
    select.disabled = Boolean(hiddenByGroup);
    if (!select.options.length || (select.options.length <= 2 && Array.isArray(termsCache[taxonomy]) && termsCache[taxonomy].length > 1)) {
      populateTermOptions(select, taxonomy, select.value);
    }
    if (!window.jQuery || !window.jQuery.fn || !window.jQuery.fn.selectWoo) return;
    const $select = window.jQuery(select);
    if ($select.hasClass('enhanced')) return;
    const preloaded = Array.isArray(termsCache[taxonomy]) ? termsCache[taxonomy] : null;
    const useRemoteAjax = Boolean(adminConfig.ajaxUrl && (!preloaded || preloaded.length >= termLimit));
    const options = {
      allowClear: true,
      placeholder: placeholderLabel,
      minimumInputLength: 0,
    };
    if (useRemoteAjax) {
      options.ajax = {
        url: adminConfig.ajaxUrl,
        dataType: 'json',
        delay: 250,
        data: params => ({
          action: 'alipour_home_taxonomy_terms',
          taxonomy,
          limit: termLimit,
          term: params.term || '',
          security: adminConfig.taxonomyNonce || '',
        }),
        processResults: response => {
          const items = response && response.success && response.data && Array.isArray(response.data.items)
            ? response.data.items
            : [];
          return {
            results: items.map(term => ({ id: String(term.id), text: String(term.text) })),
          };
        },
        cache: true,
      };
    }
    $select.selectWoo(options).addClass('enhanced');
  };

  const initWooSelects = scope => {
    const targets = [];
    if (scope && scope.matches && scope.matches('.alipour-filter-term')) {
      targets.push(scope);
    }
    if (scope && scope.querySelectorAll) {
      scope.querySelectorAll('.alipour-filter-term').forEach(el => targets.push(el));
    }
    targets.forEach(initSingleTermSelect);
    if (window.jQuery && window.jQuery.fn && window.jQuery.fn.selectWoo && scope && scope.querySelector && scope.querySelector('.wc-product-search')) {
      window.jQuery(document.body).trigger('wc-enhanced-select-init');
    }
  };
  rows.querySelectorAll('.alipour-home-row').forEach(row => {
    syncCategoryOptions(row);
    syncProductFields(row);
    syncSliderCards(row);
    syncManualProductIds(row);
    syncFilterGroups(row);
  });
  initWooSelects(rows);
  if (window.jQuery) {
    window.jQuery(rows).on('select2:select', '.alipour-product-search', event => {
      const selector = event.currentTarget;
      const row = selector.closest('.alipour-home-row');
      const data = event.params && event.params.data;
      const list = row && row.querySelector('.alipour-manual-product-list');
      if (!row || !data || !list) return;
      if (list.children.length >= 24) {
        const option = Array.from(selector.options).find(item => item.value === String(data.id));
        if (option) option.selected = false;
        window.jQuery(selector).trigger('change');
        let notice = row.querySelector('.alipour-product-picker-notice');
        if (!notice) {
          notice = document.createElement('p');
          notice.className = 'description alipour-product-picker-notice';
          selector.closest('.alipour-manual-products').append(notice);
        }
        notice.textContent = 'حداکثر ۲۴ محصول قابل انتخاب است.';
        return;
      }
      if (Array.from(list.querySelectorAll('[data-product-id]')).some(item => item.dataset.productId === String(data.id))) return;
      const item = document.createElement('li');
      item.dataset.productId = String(data.id);
      const label = document.createElement('span');
      label.textContent = String(data.text || '');
      const up = document.createElement('button');
      up.type = 'button'; up.className = 'button alipour-product-up'; up.textContent = 'بالا';
      const down = document.createElement('button');
      down.type = 'button'; down.className = 'button alipour-product-down'; down.textContent = 'پایین';
      const remove = document.createElement('button');
      remove.type = 'button'; remove.className = 'button-link button-link-delete alipour-product-remove'; remove.textContent = 'حذف';
      item.append(label, ' ', up, ' ', down, ' ', remove);
      list.append(item);
      syncManualProductIds(row);
    });
    window.jQuery(rows).on('select2:unselect', '.alipour-product-search', event => {
      const row = event.currentTarget.closest('.alipour-home-row');
      const data = event.params && event.params.data;
      const item = row && data && Array.from(row.querySelectorAll('[data-product-id]')).find(candidate => candidate.dataset.productId === String(data.id));
      if (item) item.remove();
      if (row) syncManualProductIds(row);
    });
  }
  const adminForm = rows.closest('form');
  if (adminForm) adminForm.addEventListener('submit', () => renumberSliderNames(adminForm));
  rows.addEventListener('change', event => {
    const row = event.target.closest('.alipour-home-row');
    if (row && (event.target.matches('.alipour-selection-mode') || event.target.matches('.alipour-link-mode'))) syncProductFields(row);
    if (row && event.target.matches('.alipour-slider-autoplay')) syncSliderCards(row);
    if (row && event.target.matches('.alipour-filter-taxonomy')) {
      const condition = event.target.closest('.alipour-filter-condition');
      const termSelect = condition && condition.querySelector('.alipour-filter-term');
      if (termSelect) {
        const taxonomy = event.target.value;
        destroyTermSelect(termSelect);
        termSelect.setAttribute('data-taxonomy', taxonomy);
        populateTermOptions(termSelect, taxonomy, '');
        if (taxonomy && !Array.isArray(termsCache[taxonomy]) && adminConfig.ajaxUrl) {
          const params = new URLSearchParams({
            action: 'alipour_home_taxonomy_terms',
            taxonomy,
            limit: String(termLimit),
            security: adminConfig.taxonomyNonce || '',
          });
          fetch(`${adminConfig.ajaxUrl}?${params.toString()}`, { credentials: 'same-origin' })
            .then(res => (res.ok ? res.json() : null))
            .then(response => {
              if (response && response.success && response.data && Array.isArray(response.data.items)) {
                termsCache[taxonomy] = response.data.items;
                if (event.target.value === taxonomy) {
                  destroyTermSelect(termSelect);
                  populateTermOptions(termSelect, taxonomy, termSelect.value);
                  initSingleTermSelect(termSelect);
                }
              }
            })
            .catch(() => { /* fallback stays interactive via selectWoo AJAX */ });
        }
        initSingleTermSelect(termSelect);
        syncFilterGroups(row);
      }
    }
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
      syncSliderCards(newRow);
      syncManualProductIds(newRow);
      syncFilterGroups(newRow);
      initWooSelects(newRow);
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
    if (event.target.closest('.alipour-filter-group-add')) {
      const group = Array.from(row.querySelectorAll('.alipour-filter-group')).find(item => item.hidden);
      if (group) {
        group.hidden = false;
        const firstCondition = group.querySelector('.alipour-filter-condition');
        if (firstCondition) firstCondition.hidden = false;
        group.querySelectorAll('input, select').forEach(field => { field.disabled = false; });
        syncFilterGroups(row);
        initWooSelects(group);
      }
    }
    if (event.target.closest('.alipour-filter-group-remove')) {
      const group = event.target.closest('.alipour-filter-group');
      if (group) {
        group.querySelectorAll('.alipour-filter-term').forEach(select => {
          destroyTermSelect(select);
          select.setAttribute('data-taxonomy', '');
          populateTermOptions(select, '', '');
        });
        group.querySelectorAll('.alipour-filter-taxonomy').forEach(select => { select.value = ''; });
        group.hidden = true;
        syncFilterGroups(row);
      }
    }
    if (event.target.closest('.alipour-filter-condition-add')) {
      const group = event.target.closest('.alipour-filter-group');
      const condition = group && Array.from(group.querySelectorAll('.alipour-filter-condition')).find(item => item.hidden);
      if (condition) {
        condition.hidden = false;
        condition.querySelectorAll('input, select').forEach(field => { field.disabled = false; });
        syncFilterGroups(row);
        initWooSelects(condition);
      }
    }
    if (event.target.closest('.alipour-filter-condition-remove')) {
      const condition = event.target.closest('.alipour-filter-condition');
      if (condition) {
        condition.querySelectorAll('.alipour-filter-term').forEach(select => {
          destroyTermSelect(select);
          select.setAttribute('data-taxonomy', '');
          populateTermOptions(select, '', '');
        });
        condition.querySelectorAll('.alipour-filter-taxonomy').forEach(select => { select.value = ''; });
        condition.hidden = true;
        syncFilterGroups(row);
      }
    }
    if (event.target.closest('.alipour-product-remove')) {
      const item = event.target.closest('[data-product-id]');
      const picker = row.querySelector('.alipour-product-search');
      if (item && picker) {
        const option = Array.from(picker.options).find(option => option.value === item.dataset.productId);
        if (option) option.selected = false;
        item.remove();
        if (window.jQuery) window.jQuery(picker).trigger('change');
        syncManualProductIds(row);
      }
    }
    if (event.target.closest('.alipour-product-up')) {
      const item = event.target.closest('[data-product-id]');
      if (item && item.previousElementSibling) row.querySelector('.alipour-manual-product-list').insertBefore(item, item.previousElementSibling);
      syncManualProductIds(row);
    }
    if (event.target.closest('.alipour-product-down')) {
      const item = event.target.closest('[data-product-id]');
      if (item && item.nextElementSibling) row.querySelector('.alipour-manual-product-list').insertBefore(item.nextElementSibling, item);
      syncManualProductIds(row);
    }
    if (event.target.closest('.alipour-slide-add')) {
      const card = Array.from(row.querySelectorAll('.alipour-slide-card')).find(item => item.hidden);
      if (card) {
        card.hidden = false;
        card.querySelectorAll('input').forEach(input => { input.disabled = false; });
        syncSliderCards(row);
      }
    }
    const slideCard = event.target.closest('.alipour-slide-card');
    if (slideCard && event.target.closest('.alipour-slide-remove')) {
      slideCard.querySelectorAll('input').forEach(input => {
        input.disabled = false;
        if (input.type === 'hidden' || input.type === 'text' || input.type === 'url') input.value = '';
      });
      slideCard.querySelectorAll('.alipour-media-field__preview').forEach(preview => { preview.textContent = ''; });
      slideCard.hidden = true;
      syncSliderCards(row);
    }
    if (slideCard && event.target.closest('.alipour-slide-up') && slideCard.previousElementSibling) {
      row.querySelector('.alipour-slide-list').insertBefore(slideCard, slideCard.previousElementSibling);
      syncSliderCards(row);
    }
    if (slideCard && event.target.closest('.alipour-slide-down') && slideCard.nextElementSibling) {
      row.querySelector('.alipour-slide-list').insertBefore(slideCard.nextElementSibling, slideCard);
      syncSliderCards(row);
    }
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
