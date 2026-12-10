/** Demo catalog + card renderers for the static preview (not part of the theme). */
const FA = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
export const fa = (n) => String(n).replace(/[0-9]/g, (d) => FA[+d]);
export const faNum = (n) => fa(n.toLocaleString('en-US'));

export const PRICE = (n) =>
  `<span class="woocommerce-Price-amount amount"><bdi><span class="woocommerce-Price-currencySymbol">تومان</span>${faNum(n)}</bdi></span>`;

export const PRODUCTS = {
  headphones: { name: 'هدفون بی‌سیم اپل ایرپاد مکس', price: 24500000, regular: 28900000, off: '٪۱۵', img: 'p-headphones.jpg' },
  watch: { name: 'ساعت هوشمند اپل واچ سری ۱۰', price: 38900000, regular: 42500000, off: '٪۸', img: 'p-watch.jpg' },
  phone: { name: 'گوشی سامسونگ گلکسی S25 اولترا', price: 68900000, img: 'p-phone.jpg', type: 'variable' },
  speaker: { name: 'اسپیکر بلوتوثی JBL Charge 5', price: 12900000, regular: 15900000, off: '٪۱۹', img: 'p-speaker.jpg' },
  earbuds: { name: 'هندزفری بی‌سیم سونی WF-1000XM5', price: 18500000, img: 'p-earbuds.jpg' },
  tablet: { name: 'آی‌پد ایر نسل جدید اپل', price: 45900000, img: 'p-tablet.jpg', out: true },
};

const get = (key) => {
  if (!PRODUCTS[key]) throw new Error(`Unknown demo product: ${key}`);
  return PRODUCTS[key];
};

/** Home-page .product-card (template-parts/product/card.php). */
export function homeCard(key) {
  const p = get(key);
  const out = !!p.out;
  const variable = p.type === 'variable';
  const badge = !out && p.off ? `<span class="product-card__badge"><span class="badge badge--discount">${p.off}</span></span>` : '';
  let price = '';
  if (out) {
    price = '<span class="product-card__status-oos">ناموجود</span>';
  } else if (variable) {
    price = `<span class="product-card__currency">از ${faNum(p.price)} تومان</span>`;
  } else {
    price = (p.regular ? `<del>${faNum(p.regular)} تومان</del>` : '') + `<span class="product-card__currency">${faNum(p.price)} تومان</span>`;
  }
  const cta = out
    ? ''
    : variable
      ? '<a href="product.html" class="btn btn--subtle btn--sm btn--full product-card__cta">مشاهده محصول</a>'
      : '<a href="#" class="btn btn--primary btn--sm btn--full product-card__cta" rel="nofollow" aria-label="افزودن «' + p.name + '» به سبد خرید">افزودن به سبد خرید</a>';
  return `<article class="product-card${out ? ' is-out-of-stock' : ''}">
  <a href="product.html" class="product-card__link">
    <div class="product-card__media">
      <img class="product-card__img" src="../assets/img/${p.img}" width="720" height="720" loading="lazy" decoding="async" alt="${p.name}">${badge}
    </div>
    <div class="product-card__body">
      <h3 class="product-card__title">${p.name}</h3>
      <div class="product-card__footer"><div class="product-card__price-row tnum">${price}</div></div>
    </div>
  </a>${cta}
</article>`;
}

/** Default WooCommerce loop item (ul.products > li.product). */
export function loopCard(key) {
  const p = get(key);
  const out = !!p.out;
  const variable = p.type === 'variable';
  const cls = [
    'product type-product status-publish',
    out ? 'outofstock' : 'instock',
    'has-post-thumbnail shipping-taxable purchasable',
    variable ? 'product-type-variable' : 'product-type-simple',
    !out && p.regular ? 'sale' : '',
  ].filter(Boolean).join(' ');
  const onsale = !out && (p.regular || variable) ? `<span class="onsale">${p.off || 'Sale'}</span>` : '';
  let price = '';
  if (out) {
    price = '<span class="alipour-loop-stock">ناموجود</span>';
  } else if (variable) {
    price = `<p class="price">${PRICE(p.price)} – ${PRICE(p.price + 4000000)}</p>`;
  } else if (p.regular) {
    price = `<p class="price"><del aria-hidden="true">${PRICE(p.regular)}</del> <ins aria-hidden="true">${PRICE(p.price)}</ins></p>`;
  } else {
    price = `<p class="price">${PRICE(p.price)}</p>`;
  }
  const button = out
    ? '<a href="product.html" class="button product_type_simple">مشاهده</a>'
    : variable
      ? '<a href="product.html" class="button product_type_variable add_to_cart_button">انتخاب گزینه‌ها</a>'
      : '<a href="#" class="button product_type_simple add_to_cart_button ajax_add_to_cart" rel="nofollow">افزودن به سبد</a>';
  return `<li class="${cls}">
  <a href="product.html" class="woocommerce-LoopProduct-link woocommerce-loop-product__link">${onsale}
    <img src="../assets/img/${p.img}" alt="${p.name}" width="300" height="300" loading="lazy" decoding="async">
    <h2 class="woocommerce-loop-product__title">${p.name}</h2>${price}
  </a>${button}
</li>`;
}

export const list = (keys, fn) => keys.split(',').map((k) => fn(k.trim())).join('\n');
