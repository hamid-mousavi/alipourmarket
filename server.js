import express from 'express';
import path from 'node:path';
import crypto from 'node:crypto';
import { fileURLToPath } from 'node:url';
import {
  STORE_NAME,
  SUPPORT_PHONE,
  TRUST_ITEMS,
  CATEGORIES,
  BRANDS,
  COLORS,
  PRODUCTS,
  HERO_SLIDES,
  toFaDigits,
  formatPrice,
  getDiscountPercent,
  getCategoryById,
  getCategoryBySlug,
  getBrandById,
  getColorBySlug,
  getBrandsByCategory,
  getMenuGroups,
  filterAndSortProducts,
} from './data/catalog.js';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const app = express();
const PORT = Number(process.env.PORT) || 3000;
const HOST = process.env.HOST || '0.0.0.0';

app.set('view engine', 'ejs');
app.set('views', path.join(__dirname, 'views'));

app.use(express.urlencoded({ extended: true }));
app.use(express.json());
app.use('/assets', express.static(path.join(__dirname, 'public/assets')));

// In-memory session store (no external database needed for preview runtime)
const sessions = new Map();

function parseCookies(header) {
  const result = {};
  if (!header) return result;
  for (const part of header.split(';')) {
    const idx = part.indexOf('=');
    if (idx === -1) continue;
    const key = part.slice(0, idx).trim();
    const val = decodeURIComponent(part.slice(idx + 1).trim());
    result[key] = val;
  }
  return result;
}

function getSession(req, res) {
  const cookies = parseCookies(req.headers.cookie);
  let sid = cookies.alipour_sid;
  if (!sid || !sessions.has(sid)) {
    sid = crypto.randomBytes(16).toString('hex');
    sessions.set(sid, {
      cart: [],
      coupon: null,
      orders: [],
      user: { name: 'کاربر مهمان', phone: '09120000000', email: '' },
    });
    res.setHeader('Set-Cookie', `alipour_sid=${encodeURIComponent(sid)}; Path=/; HttpOnly; SameSite=Lax`);
  }
  return sessions.get(sid);
}

function summarizeCart(session) {
  const items = session.cart
    .map(entry => {
      const product = PRODUCTS.find(p => p.id === entry.productId);
      if (!product) return null;
      const color = entry.color ? getColorBySlug(entry.color) : null;
      return {
        key: entry.key,
        product,
        color,
        quantity: entry.quantity,
        lineTotal: product.price * entry.quantity,
      };
    })
    .filter(Boolean);

  const itemsCount = items.reduce((sum, item) => sum + item.quantity, 0);
  const subtotal = items.reduce((sum, item) => sum + item.lineTotal, 0);
  const discount = session.coupon === 'WELCOME10' ? Math.round(subtotal * 0.1) : 0;
  const shipping = subtotal > 0 ? (subtotal >= 10000000 ? 0 : 85000) : 0;
  const total = Math.max(0, subtotal - discount + shipping);
  return { items, itemsCount, subtotal, discount, shipping, total, coupon: session.coupon };
}

function buildCartCountBadge(count) {
  return `<span class="site-header__cart-count tnum"${count === 0 ? ' hidden' : ''}>${toFaDigits(count)}</span>`;
}

function buildMiniCartHtml(summary) {
  if (!summary.items.length) {
    return '<div class="widget_shopping_cart_content" aria-live="polite"><p class="woocommerce-mini-cart__empty-message">سبد خرید شما در حال حاضر خالی است.</p></div>';
  }
  const rows = summary.items
    .map(
      item =>
        `<li style="display:flex;justify-content:space-between;gap:8px;padding:6px 0;border-bottom:1px solid #e5e7eb"><span>${item.product.name}${item.color ? ` (${item.color.name})` : ''} × ${toFaDigits(item.quantity)}</span><strong class="tnum">${formatPrice(item.lineTotal)}</strong></li>`
    )
    .join('');
  return `<div class="widget_shopping_cart_content" aria-live="polite"><ul style="list-style:none;margin:0 0 8px;padding:0">${rows}</ul><p style="display:flex;justify-content:space-between;margin:8px 0"><span>جمع کل:</span><strong class="tnum">${formatPrice(summary.total)}</strong></p></div>`;
}

function parseListParam(val, isNumeric = false) {
  if (!val) return [];
  const raw = Array.isArray(val) ? val.join(',') : String(val);
  return raw
    .split(',')
    .map(s => s.trim())
    .filter(Boolean)
    .map(s => (isNumeric ? Number(s) : s))
    .filter(v => (isNumeric ? Number.isFinite(v) && v > 0 : true));
}

app.use((req, res, next) => {
  const session = getSession(req, res);
  const cartSummary = summarizeCart(session);
  res.locals.storeName = STORE_NAME;
  res.locals.supportPhone = SUPPORT_PHONE;
  res.locals.menuGroups = getMenuGroups();
  res.locals.cartSummary = cartSummary;
  res.locals.session = session;
  res.locals.currentPath = req.path;
  res.locals.searchQuery = typeof req.query.s === 'string' ? req.query.s : '';
  res.locals.toFaDigits = toFaDigits;
  res.locals.formatPrice = formatPrice;
  res.locals.getDiscountPercent = getDiscountPercent;
  res.locals.getCategoryById = getCategoryById;
  res.locals.getBrandById = getBrandById;
  res.locals.getColorBySlug = getColorBySlug;
  res.locals.pageStyles = [];
  res.locals.pageScripts = [];
  res.locals.bodyClass = '';
  next();
});

app.get('/', (req, res) => {
  const saleProducts = PRODUCTS.filter(p => p.regularPrice > p.price).slice(0, 8);
  const latestProducts = [...PRODUCTS].sort((a, b) => b.id - a.id).slice(0, 8);
  res.render('home', {
    title: STORE_NAME,
    heroSlides: HERO_SLIDES,
    categories: CATEGORIES,
    saleProducts,
    latestProducts,
    trustItems: TRUST_ITEMS,
    pageStyles: ['components/product-card.css', 'pages/home.css'],
    pageScripts: ['home.js'],
  });
});

app.get('/shop', (req, res) => {
  const query = typeof req.query.s === 'string' ? req.query.s.trim() : '';
  const brandIds = parseListParam(req.query.filter_product_brand, true);
  const colorSlugs = parseListParam(req.query.filter_color);
  const saleOnly = req.query.sale === '1';
  const sort = typeof req.query.orderby === 'string' ? req.query.orderby : 'newest';
  const hasFilters = Boolean(query || brandIds.length || colorSlugs.length || saleOnly || req.query.orderby);

  if (!hasFilters) {
    res.render('shop-directory', {
      title: `فروشگاه | ${STORE_NAME}`,
      categories: CATEGORIES,
      brandsByCategory: getBrandsByCategory(),
      pageStyles: ['components/product-card.css', 'pages/woo-catalog.css'],
      bodyClass: 'woocommerce archive',
    });
    return;
  }

  const products = filterAndSortProducts({ brandIds, colorSlugs, search: query, saleOnly, sort });
  res.render('archive', {
    title: query ? `نتایج جستجو: ${query} | ${STORE_NAME}` : `فروشگاه | ${STORE_NAME}`,
    heading: query ? `نتایج جستجو برای «${query}»` : saleOnly ? 'محصولات تخفیف‌دار' : 'همهٔ محصولات',
    description: '',
    category: null,
    products,
    brands: BRANDS,
    colors: COLORS,
    brandIds,
    colorSlugs,
    sort,
    saleOnly,
    basePath: '/shop',
    pageStyles: ['components/product-card.css', 'pages/woo-catalog.css'],
    pageScripts: ['woo-archive-filters.js'],
    bodyClass: 'woocommerce archive',
  });
});

app.get('/category/:slug', (req, res) => {
  const category = getCategoryBySlug(req.params.slug);
  if (!category) {
    res.status(404).render('not-found', { title: `صفحه پیدا نشد | ${STORE_NAME}` });
    return;
  }
  const brandIds = parseListParam(req.query.filter_product_brand, true);
  const colorSlugs = parseListParam(req.query.filter_color);
  const sort = typeof req.query.orderby === 'string' ? req.query.orderby : 'newest';
  const products = filterAndSortProducts({ categoryId: category.id, brandIds, colorSlugs, sort });
  const brandsByCat = getBrandsByCategory();
  res.render('archive', {
    title: `${category.name} | ${STORE_NAME}`,
    heading: category.name,
    description: category.description,
    category,
    products,
    brands: brandsByCat[category.id]?.length ? brandsByCat[category.id] : BRANDS,
    colors: COLORS,
    brandIds,
    colorSlugs,
    sort,
    saleOnly: false,
    basePath: `/category/${category.slug}`,
    pageStyles: ['components/product-card.css', 'pages/woo-catalog.css'],
    pageScripts: ['woo-archive-filters.js'],
    bodyClass: 'woocommerce archive tax-product_cat',
  });
});

app.get('/product/:slug', (req, res) => {
  const product = PRODUCTS.find(p => p.slug === req.params.slug);
  if (!product) {
    res.status(404).render('not-found', { title: `محصول پیدا نشد | ${STORE_NAME}` });
    return;
  }
  const category = getCategoryById(product.categoryId);
  const brand = getBrandById(product.brandId);
  const related = PRODUCTS.filter(p => p.id !== product.id && (p.categoryId === product.categoryId || p.brandId === product.brandId)).slice(0, 6);
  res.render('product', {
    title: `${product.name} | ${STORE_NAME}`,
    product,
    category,
    brand,
    related,
    trustItems: TRUST_ITEMS,
    pageStyles: ['components/product-card.css', 'pages/woo-products.css'],
    bodyClass: 'woocommerce single-product',
  });
});

app.get('/quick-buy', (req, res) => {
  const activeCatId = Number(req.query.quick_buy_cat) || 0;
  const brandIds = parseListParam(req.query.filter_product_brand, true);
  const colorSlugs = parseListParam(req.query.filter_color);
  const sort = typeof req.query.orderby === 'string' ? req.query.orderby : 'newest';
  const products = filterAndSortProducts({ categoryId: activeCatId || undefined, brandIds, colorSlugs, sort });
  res.render('quick-buy', {
    title: `خرید سریع | ${STORE_NAME}`,
    categories: CATEGORIES,
    activeCatId,
    products,
    brands: BRANDS,
    colors: COLORS,
    brandIds,
    colorSlugs,
    sort,
    pageStyles: ['components/product-card.css', 'pages/woo-catalog.css', 'pages/quick-buy.css'],
    pageScripts: ['woo-archive-filters.js', 'quick-buy.js'],
    bodyClass: 'woocommerce',
  });
});

app.get('/cart', (req, res) => {
  res.render('cart', {
    title: `سبد خرید | ${STORE_NAME}`,
    message: typeof req.query.msg === 'string' ? req.query.msg : '',
    error: typeof req.query.err === 'string' ? req.query.err : '',
    pageStyles: ['pages/woo-flow.css'],
    pageScripts: ['woo-flow.js'],
    bodyClass: 'woocommerce-cart',
  });
});

app.get('/checkout', (req, res) => {
  if (!res.locals.cartSummary.items.length) {
    res.redirect('/cart');
    return;
  }
  res.render('checkout', {
    title: `تسویه حساب | ${STORE_NAME}`,
    error: typeof req.query.err === 'string' ? req.query.err : '',
    pageStyles: ['pages/woo-flow.css'],
    pageScripts: ['woo-flow.js'],
    bodyClass: 'woocommerce-checkout',
  });
});

app.post('/checkout', (req, res) => {
  const session = getSession(req, res);
  const summary = summarizeCart(session);
  if (!summary.items.length) {
    res.redirect('/cart');
    return;
  }
  const fullName = String(req.body.full_name || '').trim();
  const phone = String(req.body.phone || '').trim();
  const address = String(req.body.address || '').trim();
  const postcode = String(req.body.postcode || '').trim();
  if (!fullName || !phone || !address || !postcode) {
    res.redirect('/checkout?err=' + encodeURIComponent('لطفاً تمام فیلدهای ستاره‌دار را تکمیل کنید.'));
    return;
  }
  const order = {
    id: 1000 + session.orders.length + 1,
    date: new Date().toLocaleDateString('fa-IR'),
    status: 'در حال پردازش',
    customer: { fullName, phone, address, postcode },
    payment: String(req.body.payment_method || 'online'),
    items: summary.items,
    total: summary.total,
  };
  session.orders.unshift(order);
  session.user = { ...session.user, name: fullName, phone };
  session.cart = [];
  session.coupon = null;
  res.redirect(`/account?order=${order.id}`);
});

app.get('/account', (req, res) => {
  const recentOrderId = Number(req.query.order) || 0;
  res.render('account', {
    title: `حساب کاربری | ${STORE_NAME}`,
    recentOrderId,
    pageStyles: ['pages/woo-flow.css', 'pages/woo-account.css'],
    bodyClass: 'woocommerce-account alipour-account alipour-account-home',
  });
});

// AJAX endpoints matching header.js and quick-buy.js
app.post('/api/search', (req, res) => {
  const action = String(req.body.action || '');
  if (action && action !== 'alipour_search') {
    res.json({ success: false, data: { items: [] } });
    return;
  }
  const q = String(req.body.query || '').trim();
  const items = q.length >= 2
    ? filterAndSortProducts({ search: q }).slice(0, 6).map(p => ({
        title: p.name,
        url: `/product/${p.slug}`,
        image: '',
      }))
    : [];
  res.json({ success: true, data: { items } });
});

app.get('/api/cart', (req, res) => {
  const session = getSession(req, res);
  const summary = summarizeCart(session);
  res.json({ items_count: summary.itemsCount, total: summary.total });
});

app.post('/api/cart/fragments', (req, res) => {
  const session = getSession(req, res);
  const summary = summarizeCart(session);
  res.json({
    fragments: {
      'span.site-header__cart-count': buildCartCountBadge(summary.itemsCount),
      'div.widget_shopping_cart_content': buildMiniCartHtml(summary),
    },
  });
});

app.post('/api/cart/add', (req, res) => {
  const session = getSession(req, res);
  const productId = Number(req.body.product_id);
  const quantity = Math.max(1, Math.min(20, Number(req.body.quantity) || 1));
  const color = typeof req.body.color === 'string' ? req.body.color.trim() : '';
  const product = PRODUCTS.find(p => p.id === productId);

  const wantsJson = req.headers.accept?.includes('application/json') || req.headers['content-type']?.includes('x-www-form-urlencoded') && req.body.ajax !== '0' && req.query.redirect !== '1';
  if (!product || !product.inStock) {
    if (wantsJson) {
      res.status(400).json({ error: true, message: 'محصول ناموجود است.' });
      return;
    }
    res.redirect('/cart?err=' + encodeURIComponent('محصول انتخاب‌شده ناموجود است.'));
    return;
  }

  const key = `${productId}:${color || product.colors[0] || ''}`;
  const existing = session.cart.find(item => item.key === key);
  if (existing) {
    existing.quantity = Math.min(20, existing.quantity + quantity);
  } else {
    session.cart.push({ key, productId, color: color || product.colors[0] || '', quantity });
  }

  const summary = summarizeCart(session);
  if (req.query.redirect === '1') {
    res.redirect('/cart?msg=' + encodeURIComponent('محصول به سبد خرید اضافه شد.'));
    return;
  }
  res.json({
    error: false,
    items_count: summary.itemsCount,
    fragments: {
      'span.site-header__cart-count': buildCartCountBadge(summary.itemsCount),
      'div.widget_shopping_cart_content': buildMiniCartHtml(summary),
    },
  });
});

app.post('/api/cart/update', (req, res) => {
  const session = getSession(req, res);
  const key = String(req.body.key || '');
  const quantity = Number(req.body.quantity) || 0;
  if (quantity <= 0) {
    session.cart = session.cart.filter(item => item.key !== key);
  } else {
    const existing = session.cart.find(item => item.key === key);
    if (existing) existing.quantity = Math.min(20, quantity);
  }
  res.redirect('/cart');
});

app.post('/api/cart/coupon', (req, res) => {
  const session = getSession(req, res);
  const code = String(req.body.code || '').trim().toUpperCase();
  if (code === 'WELCOME10') {
    session.coupon = 'WELCOME10';
    res.redirect('/cart?msg=' + encodeURIComponent('کد تخفیف ۱۰ درصدی اعمال شد.'));
    return;
  }
  res.redirect('/cart?err=' + encodeURIComponent('کد تخفیف معتبر نیست. (نمونه: WELCOME10)'));
});

app.use((req, res) => {
  res.status(404).render('not-found', { title: `صفحه پیدا نشد | ${STORE_NAME}` });
});

app.listen(PORT, HOST, () => {
  console.log(`Alipour Store running at http://${HOST}:${PORT}`);
});
