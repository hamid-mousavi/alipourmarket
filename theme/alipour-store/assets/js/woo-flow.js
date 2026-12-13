(() => {
  'use strict';
  const roots = document.querySelectorAll('.woocommerce-cart .alipour-content, .woocommerce-checkout .alipour-content');
  if (!roots.length) return;
  const digits = {'0': '۰', '1': '۱', '2': '۲', '3': '۳', '4': '۴', '5': '۵', '6': '۶', '7': '۷', '8': '۸', '9': '۹'};
  const localize = node => {
    const parent = node.parentElement;
    if (!parent || !parent.closest('.woocommerce-cart .alipour-content, .woocommerce-checkout .alipour-content') || parent.closest('script, style, noscript, textarea, [contenteditable="true"]')) return;
    const value = node.nodeValue;
    const localized = value.replace(/[0-9]/g, digit => digits[digit]);
    if (localized !== value) node.nodeValue = localized;
  };
  const localizeTree = node => {
    if (node.nodeType === Node.TEXT_NODE) {
      localize(node);
      return;
    }
    if (node.nodeType !== Node.ELEMENT_NODE || node.matches('script, style, noscript, textarea, [contenteditable="true"]')) return;
    const walker = document.createTreeWalker(node, NodeFilter.SHOW_TEXT);
    while (walker.nextNode()) localize(walker.currentNode);
  };
  const observer = new MutationObserver(records => {
    records.forEach(record => {
      if (record.type === 'characterData') localize(record.target);
      record.addedNodes.forEach(localizeTree);
    });
  });
  roots.forEach(root => {
    localizeTree(root);
    observer.observe(root, {childList: true, characterData: true, subtree: true});
  });
})();
