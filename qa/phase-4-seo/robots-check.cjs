/*
 * Phase 4 HTTP/JSON-LD regression checks. Node 22+; no npm dependencies.
 * Run ONLY against the explicitly enabled disposable SEO fixture:
 *   node qa/phase-4-seo/robots-check.cjs baseline http://127.0.0.1:9400
 *   node qa/phase-4-seo/robots-check.cjs yoast    http://127.0.0.1:9400
 *   node qa/phase-4-seo/robots-check.cjs rank     http://127.0.0.1:9400
 *   node qa/phase-4-seo/robots-check.cjs wp-only  http://127.0.0.1:9400
 * These are focused local assertions, NOT the Google Rich Results Test.
 */
'use strict';

const assert = require('node:assert/strict');
const mode = process.argv[2];
const base = (process.argv[3] || 'http://127.0.0.1:9400').replace(/\/$/, '');
assert.ok(['baseline', 'yoast', 'rank', 'wp-only'].includes(mode), 'pass baseline, yoast, rank or wp-only');
const target = new URL(base);
assert.ok(['http:', 'https:'].includes(target.protocol) && ['127.0.0.1', 'localhost', '[::1]'].includes(target.hostname)
  && target.pathname === '/' && !target.search && !target.hash && !target.username && !target.password,
'only a loopback origin is allowed; never run against a real site');

function decode(value = '') {
  return value.replace(/&(?:amp|quot|apos|lt|gt|#\d+|#x[0-9a-f]+);/gi, entity => {
    const named = { '&amp;': '&', '&quot;': '"', '&apos;': "'", '&lt;': '<', '&gt;': '>' };
    if (named[entity.toLowerCase()]) return named[entity.toLowerCase()];
    const n = entity[2].toLowerCase() === 'x' ? parseInt(entity.slice(3, -1), 16) : parseInt(entity.slice(2, -1), 10);
    return Number.isFinite(n) ? String.fromCodePoint(n) : entity;
  });
}
function attribute(tag, name) {
  const match = tag.match(new RegExp(`(?:^|\\s)${name}\\s*=\\s*(?:"([^"]*)"|'([^']*)'|([^\\s>]+))`, 'i'));
  return match ? decode(match[1] ?? match[2] ?? match[3]) : null;
}
function tags(html, name) {
  return [...html.matchAll(new RegExp(`<${name}\\b[^>]*>`, 'gi'))].map(match => match[0]);
}
function meta(html, name) {
  return tags(html, 'meta').filter(tag => (attribute(tag, 'name') || '').toLowerCase() === name).map(tag => attribute(tag, 'content'));
}
function canonical(html) {
  return tags(html, 'link').filter(tag => (attribute(tag, 'rel') || '').toLowerCase().split(/\s+/).includes('canonical')).map(tag => attribute(tag, 'href'));
}
function schema(html, label) {
  const pieces = [];
  const scripts = [...html.matchAll(/<script\b([^>]*)>([\s\S]*?)<\/script\s*>/gi)];
  for (const match of scripts) {
    if ((attribute(match[1], 'type') || '').toLowerCase() !== 'application/ld+json') continue;
    let data;
    try { data = JSON.parse(match[2]); } catch (error) { throw new Error(`${label}: malformed JSON-LD: ${error.message}`); }
    const source = attribute(match[1], 'class') || 'woocommerce-or-other';
    const visitGraph = value => {
      if (Array.isArray(value)) return value.forEach(visitGraph);
      if (!value || typeof value !== 'object') return;
      if (value['@type']) pieces.push({ node: value, source });
      if (value['@graph']) visitGraph(value['@graph']);
    };
    visitGraph(data);
  }
  return pieces;
}
function nodes(pieces, type) {
  return pieces.filter(piece => (Array.isArray(piece.node['@type']) ? piece.node['@type'] : [piece.node['@type']]).includes(type));
}
function checkBreadcrumbs(pieces, label, expected) {
  const crumbs = nodes(pieces, 'BreadcrumbList');
  assert.equal(crumbs.length, expected, `${label}: BreadcrumbList count; ${crumbs.map(x => x.source)}`);
  for (const { node } of crumbs) {
    assert.ok(Array.isArray(node.itemListElement) && node.itemListElement.length > 0, `${label}: empty breadcrumb`);
    node.itemListElement.forEach((item, i) => {
      // The tested Rank Math version serializes positions as numeric strings.
      assert.equal(Number(item.position), i + 1, `${label}: breadcrumb position`);
      assert.ok(item.name || item.item?.name, `${label}: breadcrumb name`);
    });
  }
}
function checkProduct(pieces, label, options) {
  const products = [...nodes(pieces, 'Product'), ...nodes(pieces, 'ProductGroup')];
  // WooCommerce omits Product altogether when there is no offer or review.
  if (options.unpriced && products.length === 0) return;
  assert.equal(products.length, 1, `${label}: Product count; ${products.map(x => x.source)}`);
  const product = products[0].node;
  // Rank Math may use its SEO title (product name plus site name).
  assert.ok(typeof product.name === 'string' && product.name.startsWith(options.name), `${label}: product name ${product.name}`);
  assert.equal(product.sku, options.sku, `${label}: SKU`);
  assert.ok(product.image, `${label}: original fixture image missing`);
  if (options.reviewed) {
    assert.equal(Number(product.aggregateRating?.ratingValue), 4, `${label}: actual rating`);
    assert.equal(Number(product.aggregateRating?.reviewCount), 1, `${label}: actual review count`);
    const reviews = Array.isArray(product.review) ? product.review : [product.review];
    assert.equal(reviews.length, 1, `${label}: real review count`);
    assert.equal(Number(reviews[0]?.reviewRating?.ratingValue), 4, `${label}: review rating`);
  } else {
    assert.ok(!product.aggregateRating && !product.review, `${label}: rating/review fabricated for fixture without reviews`);
  }
  if (options.unpriced) {
    assert.ok(!product.offers || (Array.isArray(product.offers) && product.offers.length === 0), `${label}: unpriced product received an offer`);
    return;
  }
  const offers = Array.isArray(product.offers) ? product.offers : [product.offers];
  assert.equal(offers.length, 1, `${label}: expected one offer or aggregate offer`);
  const offer = offers[0];
  assert.ok(offer, `${label}: offer missing`);
  assert.equal(offer.priceCurrency, 'IRR', `${label}: currency`);
  assert.ok(String(offer.availability).endsWith(options.availability), `${label}: stock availability`);
  if (options.variable) {
    assert.equal(offer['@type'], 'AggregateOffer', `${label}: variable aggregate offer`);
    assert.equal(Number(offer.lowPrice), 1500, `${label}: minimum variation price`);
    assert.equal(Number(offer.highPrice), 2500, `${label}: maximum variation price`);
  } else {
    assert.equal(Number(offer.price), options.price, `${label}: actual product price`);
  }
}

async function request(label, path, expected = {}) {
  const response = await fetch(base + path, {
    redirect: 'manual',
    headers: expected.cookie ? { cookie: expected.cookie } : {},
  });
  assert.equal(response.status, 200, `${label}: HTTP ${response.status}, Location ${response.headers.get('location')}`);
  const html = await response.text();
  assert.equal(tags(html, 'title').length, 1, `${label}: title count`);
  const robots = meta(html, 'robots');
  const canonicals = canonical(html);
  assert.ok(robots.length <= 1, `${label}: duplicate robots`);
  assert.ok(canonicals.length <= 1, `${label}: duplicate canonical`);
  assert.ok(meta(html, 'description').length <= 1, `${label}: duplicate meta description`);
  const social = {};
  for (const key of ['og:title', 'og:type', 'og:url', 'og:site_name', 'og:description']) {
    social[key] = tags(html, 'meta').filter(tag => (attribute(tag, 'property') || '').toLowerCase() === key).map(tag => attribute(tag, 'content'));
    assert.ok(social[key].length <= 1, `${label}: duplicate ${key}`);
  }
  if (expected.productCards) {
    const count = tags(html, 'li').filter(tag => (attribute(tag, 'class') || '').split(/\s+/).includes('product')).length;
    assert.ok(count >= expected.productCards, `${label}: expected at least ${expected.productCards} actual product cards, got ${count}; check the fixture rewrite rules`);
  }
  if (expected.editorMetadata) {
    const title = html.match(/<title\b[^>]*>([\s\S]*?)<\/title\s*>/i);
    assert.equal(decode(title?.[1] || '').trim(), 'QA Editor SEO Title', `${label}: editor SEO title`);
    assert.deepEqual(meta(html, 'description'), ['Original QA editor SEO description.'], `${label}: editor description`);
    assert.deepEqual(social['og:title'], ['QA Editor Social Title'], `${label}: editor social title`);
    assert.deepEqual(social['og:description'], ['Original QA social description.'], `${label}: editor social description`);
  }
  const tokens = robots.join(',').toLowerCase().split(',').map(value => value.trim());
  assert.equal(tokens.includes('noindex'), !!expected.noindex, `${label}: robots=${robots.join(';')}`);
  assert.ok(!(tokens.includes('index') && tokens.includes('noindex')), `${label}: conflicting index directives`);
  assert.ok(!(tokens.includes('follow') && tokens.includes('nofollow')), `${label}: conflicting follow directives`);
  if (expected.nofollow) assert.ok(tokens.includes('nofollow'), `${label}: nofollow was lost`);
  if (expected.canonical) assert.equal(canonicals[0], base + expected.canonical, `${label}: canonical URL`);
  if (expected.canonicalCheck) expected.canonicalCheck(canonicals);
  if (mode === 'yoast') assert.ok(html.includes('yoast-schema-graph') || path.includes('qa_yoast_schema_off'), `${label}: Yoast schema presenter not active`);
  if (mode === 'rank') assert.ok(html.includes('rank-math-schema') || path.includes('qa_rank_schema_off'), `${label}: Rank Math schema module not active`);
  const pieces = schema(html, label);
  if (expected.breadcrumbs !== undefined) checkBreadcrumbs(pieces, label, expected.breadcrumbs);
  if (expected.product) checkProduct(pieces, label, expected.product);
  if (expected.websites !== undefined) assert.equal(nodes(pieces, 'WebSite').length, expected.websites, `${label}: WebSite count`);
  console.log(`PASS ${label} | robots=${robots.join(';') || 'default'} | canonical=${canonicals[0] || 'none'}`);
  return { html, pieces, response };
}

// Focused location checks, not an XML schema validator or a crawler simulation.
async function sitemapLocations(path) {
  const response = await fetch(base + path, { redirect: 'manual' });
  assert.equal(response.status, 200, `${path}: sitemap HTTP ${response.status}`);
  const xml = await response.text();
  assert.match(xml, /<(?:sitemapindex|urlset)\b/i, `${path}: sitemap root missing`);
  return [...xml.matchAll(/<loc>\s*([^<]+?)\s*<\/loc>/gi)].map(match => decode(match[1]));
}
async function checkSitemaps(woocommerce) {
  const core = mode === 'baseline' || mode === 'wp-only';
  const indexPath = core ? '/wp-sitemap.xml' : '/sitemap_index.xml';
  const pagePath = core ? '/wp-sitemap-posts-page-1.xml' : '/page-sitemap.xml';
  const index = await sitemapLocations(indexPath);
  assert.ok(index.includes(base + pagePath), 'page sitemap absent from sitemap index');
  const pages = await sitemapLocations(pagePath);
  assert.ok(pages.includes(base + '/seo-qa-general/'), 'indexable general page absent from sitemap');
  if (!woocommerce) {
    console.log('PASS WordPress sitemap without WooCommerce');
    return;
  }
  const privatePages = ['/seo-qa-cart/', '/seo-qa-checkout/', '/seo-qa-myaccount/'].map(path => base + path);
  for (const url of privatePages) assert.ok(!pages.includes(url), `noindex Woo page in sitemap: ${url}`);
  const productPath = core ? '/wp-sitemap-posts-product-1.xml' : '/product-sitemap.xml';
  assert.ok(index.includes(base + productPath), 'product sitemap absent from sitemap index');
  const products = await sitemapLocations(productPath);
  assert.ok(products.includes(base + '/product/seo-qa-product-01/'), 'indexable product absent from sitemap');
  const shop = base + '/seo-qa-shop/';
  assert.ok(pages.includes(shop) || products.includes(shop), 'indexable shop absent from sitemap');
  if (pages.includes(shop) && products.includes(shop)) {
    console.log('WARN shop URL appears in both page and product sitemaps; inspect the real site and plugin settings');
  }
  if (!core) assert.ok(!pages.includes(base + '/seo-qa-editor-noindex/'), 'editor noindex page in SEO plugin sitemap');
  console.log('PASS sitemap includes public content and excludes configured private Woo pages');

  const extra = await sitemapLocations(pagePath + '?qa_sitemap_extra_exclusion=1');
  assert.ok(!extra.includes(base + '/seo-qa-general/'), 'earlier sitemap exclusion was replaced');
  for (const url of privatePages) assert.ok(!extra.includes(url), `private Woo page in filtered sitemap: ${url}`);
  console.log('PASS earlier sitemap exclusions are preserved');
  if (mode === 'baseline') {
    const allowlist = await sitemapLocations(pagePath + '?qa_sitemap_include_private=1');
    for (const url of privatePages) assert.ok(!allowlist.includes(url), `allowlisted private Woo page in sitemap: ${url}`);
    assert.ok(!allowlist.includes(base + '/seo-qa-general/'), 'empty allowlist became an unrestricted query');
    console.log('PASS private page removed from core sitemap allowlist without widening query');
  }
}

(async () => {
  const preflight = await fetch(base + '/?qa_seo_status=1', { redirect: 'manual' });
  assert.equal(preflight.status, 200, 'fixture preflight HTTP status');
  const state = await preflight.json();
  console.log('PRECHECK', JSON.stringify(state));
  assert.ok(state.fixture, 'fixture missing; never run against production');
  assert.equal(!!state.woo, mode !== 'wp-only', 'wrong WooCommerce activation');
  assert.equal(!!state.yoast, mode === 'yoast', 'wrong Yoast activation');
  assert.equal(!!state.rank, mode === 'rank', 'wrong Rank Math activation or incomplete setup');
  assert.ok(Array.isArray(state.plugins), 'active plugin list missing');
  assert.equal(state.plugins.filter(name => name.startsWith('wordpress-seo/') || name.startsWith('seo-by-rank-math/')).length, mode === 'yoast' || mode === 'rank' ? 1 : 0, 'wrong SEO plugin combination');

  await request('home', '/', { canonical: '/' });
  await request('general page', '/seo-qa-general/', { canonical: '/seo-qa-general/' });
  await request('search', '/?s=SEO', { noindex: true });
  await request('private site', '/seo-qa-general/?qa_private=1', { noindex: true, nofollow: true });
  await checkSitemaps(mode !== 'wp-only');
  if (mode === 'wp-only') {
    console.log('PASS WordPress-only, no WooCommerce or SEO plugin');
    return;
  }

  await request('blog archive page 2', '/category/seo-qa-posts/page/2/', { canonical: '/category/seo-qa-posts/page/2/' });
  await request('multipage content page 2', '/seo-qa-multipage/2/', { canonicalCheck: urls => assert.ok(urls[0]?.includes('/2/'), 'multipage canonical lost page number') });
  await request('shop', '/seo-qa-shop/', { canonical: '/seo-qa-shop/', breadcrumbs: 1, productCards: 24 });
  await request('shop page 2', '/seo-qa-shop/page/2/', { canonical: '/seo-qa-shop/page/2/', breadcrumbs: 1, productCards: 1 });
  await request('category', '/product-category/seo-qa-category/', { canonical: '/product-category/seo-qa-category/', breadcrumbs: 1 });
  await request('category page 2', '/product-category/seo-qa-category/page/2/', { canonical: '/product-category/seo-qa-category/page/2/', breadcrumbs: 1 });
  await request('brand', '/brand/seo-qa-brand/', { canonical: '/brand/seo-qa-brand/', breadcrumbs: 1 });
  await request('brand page 2', '/brand/seo-qa-brand/page/2/', { canonical: '/brand/seo-qa-brand/page/2/', breadcrumbs: 1 });
  await request('brand sort', '/brand/seo-qa-brand/?orderby=price', { noindex: true });
  await request('tracking parameter', '/seo-qa-shop/?utm_source=qa', { canonical: '/seo-qa-shop/' });
  await request('non-shop order parameter', '/seo-qa-general/?orderby=price', { canonical: '/seo-qa-general/' });
  await request('shop sort', '/seo-qa-shop/?orderby=price', { noindex: true });
  await request('shop minimum price', '/seo-qa-shop/?min_price=0', { noindex: true });
  await request('shop maximum price', '/seo-qa-shop/?max_price=5000', { noindex: true });
  await request('shop rating', '/seo-qa-shop/?rating_filter=4', { noindex: true });
  await request('stock filter', '/seo-qa-shop/?filter_stock_status=instock', { noindex: true });
  await request('attribute filter', '/product-category/seo-qa-category/?filter_color=blue', { noindex: true });
  await request('filter relation', '/seo-qa-shop/?query_type_color=or', { noindex: true });
  await request('filtered page 2', '/seo-qa-shop/page/2/?orderby=price', { noindex: true });
  await request('nofollow preserved on noindex', '/seo-qa-shop/?orderby=price&qa_nofollow=1', { noindex: true, nofollow: true });
  await request('product search', '/?s=SEO&post_type=product', { noindex: true });
  await request('cart', '/seo-qa-cart/', { noindex: true });
  await request('account', '/seo-qa-myaccount/', { noindex: true });
  await request('account orders endpoint', '/seo-qa-myaccount/orders/', { noindex: true });
  await request('account password endpoint', '/seo-qa-myaccount/lost-password/', { noindex: true });
  await request('checkout order-pay endpoint', '/seo-qa-checkout/order-pay/123/', { noindex: true });
  await request('checkout received endpoint', '/seo-qa-checkout/order-received/123/?key=wc_fake', { noindex: true });
  await request('private site shop', '/seo-qa-shop/?qa_private=1', { noindex: true, nofollow: true });
  await request('private site product', '/product/seo-qa-product-01/?qa_private=1', { noindex: true, nofollow: true });

  const simple = { name: 'SEO QA Product 01', sku: 'qa-simple-01', price: 1001, availability: 'InStock' };
  const out = { name: 'SEO QA Product 02', sku: 'qa-simple-02', price: 1002, availability: 'OutOfStock' };
  const variable = { name: 'SEO QA Variable Product', sku: 'qa-variable', variable: true, availability: 'InStock' };
  const redVariant = { name: 'SEO QA Variable Product', sku: 'qa-variable', price: 1500, availability: 'InStock' };
  const reviewed = { name: 'SEO QA Product 03', sku: 'qa-simple-03', price: 1003, availability: 'InStock', reviewed: true };
  const unpriced = { name: 'SEO QA Unpriced Product', sku: 'qa-unpriced', unpriced: true };
  const product = await request('simple product', '/product/seo-qa-product-01/', { canonical: '/product/seo-qa-product-01/', breadcrumbs: 1, product: simple });
  const offerField = nodes(product.pieces, 'Product')[0].node.offers;
  const offer = Array.isArray(offerField) ? offerField[0] : offerField;
  console.log(`OBSERVE plugin offer defaults (fixture has no sale end or condition): ${JSON.stringify({ priceValidUntil: offer.priceValidUntil || null, itemCondition: offer.itemCondition || null, priceSpecification: offer.priceSpecification || null })}`);
  const imageField = nodes(product.pieces, 'Product')[0].node.image;
  const image = Array.isArray(imageField) ? imageField[0] : imageField;
  const imageUrl = typeof image === 'string' ? image : image.url;
  assert.equal(new URL(imageUrl).origin, new URL(base).origin, 'fixture image unexpectedly external');
  const imageResponse = await fetch(imageUrl);
  assert.equal(imageResponse.status, 200, 'fixture product image HTTP status');
  assert.ok((imageResponse.headers.get('content-type') || '').startsWith('image/png'), 'fixture image content type');
  console.log('PASS fixture product image is served');
  await request('unrelated product order parameter', '/product/seo-qa-product-01/?orderby=price', { canonical: '/product/seo-qa-product-01/', product: simple });
  await request('out-of-stock product', '/product/seo-qa-product-02/', { breadcrumbs: 1, product: out });
  await request('variable product', '/product/seo-qa-variable-product/', { breadcrumbs: 1, product: variable });
  await request('selected variation', '/product/seo-qa-variable-product/?attribute_color=Red', { breadcrumbs: 1, product: redVariant });
  await request('invalid variation', '/product/seo-qa-variable-product/?attribute_color=unknown', { breadcrumbs: 1, product: variable });
  await request('product with approved review', '/product/seo-qa-product-03/', { breadcrumbs: 1, product: reviewed });
  await request('unpriced product', '/product/seo-qa-unpriced-product/', { breadcrumbs: 1, product: unpriced });

  const button = tags(product.html, 'button').find(tag => attribute(tag, 'name') === 'add-to-cart');
  const id = button && attribute(button, 'value');
  assert.ok(/^\d+$/.test(id || ''), 'fixture product add-to-cart ID missing');
  const added = await fetch(base + '/seo-qa-shop/?add-to-cart=' + id, { redirect: 'manual' });
  const cookie = added.headers.getSetCookie().map(value => value.split(';')[0]).join('; ');
  assert.ok(cookie.includes('wp_woocommerce_session_'), 'WooCommerce session cookie missing');
  if (mode === 'baseline' && added.status === 200) {
    const urls = canonical(await added.text());
    assert.equal(urls.length, 1, 'cart action canonical count');
    assert.equal(new URL(urls[0]).searchParams.has('add-to-cart'), false, 'cart action leaked into canonical');
    console.log('PASS transient cart action excluded from canonical');
  }
  await request('checkout with populated cart', '/seo-qa-checkout/', { noindex: true, cookie });
  const emailResponse = await fetch(base + '/?qa_email_order=1');
  assert.equal(emailResponse.status, 200, 'fixture email action HTTP status');
  assert.equal(nodes(schema(await emailResponse.text(), 'WooCommerce email'), 'Order').length, 1, 'WooCommerce email Order schema was altered');
  console.log('PASS WooCommerce email Order schema');

  if (mode === 'baseline') {
    await request('Woo breadcrumb schema type disabled', '/product/seo-qa-product-01/?qa_wc_breadcrumb_schema_off=1', { breadcrumbs: 0, product: simple });
    await request('custom core canonical preserved', '/seo-qa-general/?qa_custom_core_canonical=1', { canonical: '/seo-qa-canonical-target/' });
    await request('unknown first-page parameter preserved', '/seo-qa-shop/?utm_source=qa&custom_language=fa', {
      canonicalCheck: urls => {
        const url = new URL(urls[0]);
        assert.ok(url.pathname.endsWith('/seo-qa-shop/'));
        assert.equal(url.searchParams.get('custom_language'), 'fa');
        assert.equal(url.searchParams.has('utm_source'), false);
      },
    });
    await request('unknown archive parameter preserved', '/seo-qa-shop/page/2/?utm_source=qa&custom_language=fa', {
      canonicalCheck: urls => {
        const url = new URL(urls[0]);
        assert.ok(url.pathname.endsWith('/page/2/'));
        assert.equal(url.searchParams.get('custom_language'), 'fa');
        assert.equal(url.searchParams.has('utm_source'), false);
      },
    });
    await request('plain permalink page 2', '/?post_type=product&paged=2&qa_plain=1&utm_source=qa&custom_language=fa', {
      canonicalCheck: urls => {
        const url = new URL(urls[0]);
        assert.equal(url.searchParams.get('post_type'), 'product');
        assert.equal(url.searchParams.get('paged'), '2');
        assert.equal(url.searchParams.get('custom_language'), 'fa');
        assert.equal(url.searchParams.has('utm_source'), false);
      },
    });
  } else {
    await request('editor-selected noindex', '/seo-qa-editor-noindex/', { noindex: true });
    await request('editor canonical override', '/seo-qa-custom-canonical/', { canonical: '/seo-qa-canonical-target/' });
    await request('editor SEO and social metadata', '/seo-qa-editor-meta/', { editorMetadata: true });
    const setShopCanonical = async operation => {
      const response = await fetch(base + '/?qa_editor_shop_canonical=' + operation, { redirect: 'manual' });
      assert.equal(response.status, 200, `fixture shop canonical ${operation}: HTTP status`);
      const result = await response.json();
      assert.equal(result.success, true, `fixture shop canonical ${operation} failed`);
      assert.equal(result.data.mode, operation, `fixture shop canonical ${operation}: wrong operation`);
    };
    await setShopCanonical('set');
    try {
      await request('editor shop canonical override', '/seo-qa-shop/', { canonical: '/seo-qa-canonical-target/' });
      await request('editor shop page 2 canonical override', '/seo-qa-shop/page/2/', { canonical: '/seo-qa-canonical-target/' });
      await request('noindex shop with editor canonical override', '/seo-qa-shop/?orderby=price', {
        noindex: true,
        canonicalCheck: urls => assert.equal(urls.length, 0, 'noindex plugin canonical should remain absent'),
      });
      if (mode === 'yoast') {
        await request('earlier Yoast canonical filter respected', '/seo-qa-shop/?qa_external_yoast_canonical=custom', { canonical: '/seo-qa-external-override/' });
        await request('earlier Yoast canonical suppression respected', '/seo-qa-shop/?qa_external_yoast_canonical=empty', {
          canonicalCheck: urls => assert.equal(urls.length, 0, 'suppressed canonical was restored'),
        });
      }
    } finally {
      await setShopCanonical('clear');
    }
    for (const [label, path, expectedPath] of [
      ['plugin unknown first-page parameter', '/seo-qa-shop/?utm_source=qa&custom_language=fa', '/seo-qa-shop/'],
      ['plugin unknown archive parameter', '/seo-qa-shop/page/2/?utm_source=qa&custom_language=fa', '/seo-qa-shop/page/2/'],
    ]) {
      const response = await request(label, path, { canonicalCheck: urls => {
        const url = new URL(urls[0]);
        assert.equal(url.pathname, expectedPath, `${label}: pagination`);
        assert.equal(url.searchParams.has('utm_source'), false, `${label}: tracking parameter`);
      } });
      const url = new URL(canonical(response.html)[0]);
      if (!url.searchParams.has('custom_language')) {
        console.log(`WARN ${label}: SEO plugin removed the synthetic custom_language query; verify real meaningful parameters on the site`);
      } else {
        assert.equal(url.searchParams.get('custom_language'), 'fa', `${label}: changed query value`);
        console.log(`PASS ${label}: custom_language retained`);
      }
    }
  }

  if (mode === 'yoast') {
    await request('Yoast schema disabled shop', '/seo-qa-shop/?qa_yoast_schema_off=1', { breadcrumbs: 1 });
    await request('Yoast schema disabled product', '/product/seo-qa-product-01/?qa_yoast_schema_off=1', { breadcrumbs: 1, product: simple });
    await request('Yoast breadcrumb disabled', '/seo-qa-shop/?qa_yoast_crumb_off=1', { breadcrumbs: 1 });
    await request('Yoast and Woo breadcrumb schema types disabled', '/product/seo-qa-product-01/?qa_yoast_crumb_off=1&qa_wc_breadcrumb_schema_off=1', { breadcrumbs: 0, product: simple });
  }
  if (mode === 'rank') {
    await request('Rank breadcrumb enabled shop', '/seo-qa-shop/?qa_rank_breadcrumb=1', { breadcrumbs: 1 });
    await request('Rank breadcrumb enabled category', '/product-category/seo-qa-category/?qa_rank_breadcrumb=1', { breadcrumbs: 1 });
    await request('Rank breadcrumb enabled product', '/product/seo-qa-product-01/?qa_rank_breadcrumb=1', { breadcrumbs: 1, product: simple });
    await request('Rank breadcrumb disabled', '/seo-qa-shop/?qa_rank_breadcrumb=1&qa_rank_crumb_off=1', { breadcrumbs: 1 });
    await request('Rank breadcrumb disabled product', '/product/seo-qa-product-01/?qa_rank_breadcrumb=1&qa_rank_crumb_off=1', { breadcrumbs: 1, product: simple });
    await request('Rank and Woo breadcrumbs absent', '/product/seo-qa-product-01/?qa_wc_breadcrumb_off=1', { breadcrumbs: 0, product: simple });
    await request('Rank fallback respects Woo schema type removal', '/product/seo-qa-product-01/?qa_wc_breadcrumb_schema_off=1', { breadcrumbs: 0, product: simple });
    await request('Rank breadcrumb independent of Woo type removal', '/product/seo-qa-product-01/?qa_rank_breadcrumb=1&qa_wc_breadcrumb_schema_off=1', { breadcrumbs: 1, product: simple });
    await request('Rank schema module disabled product', '/product/seo-qa-product-01/?qa_rank_schema_off=1', { breadcrumbs: 1, product: simple });
  }
  await request('Website overlap fixture', '/seo-qa-shop/?qa_force_wc_website=1', { websites: 1 });
  console.log(`ALL CHECKS PASSED: ${mode}`);
})().catch(error => {
  console.error(error.stack || error);
  process.exitCode = 1;
});
