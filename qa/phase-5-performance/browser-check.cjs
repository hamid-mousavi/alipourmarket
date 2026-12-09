#!/usr/bin/env node
/* Focused regressions against the doubly gated, disposable phase 5 fixture. */
'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { spawnSync } = require('node:child_process');
const { chromium } = require('playwright-core');

const target = new URL(process.env.QA_ORIGIN || 'http://127.0.0.1:9400');
assert(target.protocol === 'http:' && ['127.0.0.1', 'localhost', '[::1]'].includes(target.hostname) && !target.username && !target.password && target.pathname === '/' && !target.search && !target.hash, 'Only a loopback fixture is allowed');
assert(process.env.CHROME_PATH, 'Set CHROME_PATH');
const origin = target.origin;
// Optional private-server token; host-only cookies are not port-scoped, so
// the fixture still requires an isolated machine and network.
const token = process.env.QA_LOOPBACK_TOKEN;
assert(!token || /^[a-f0-9]{64}$/.test(token), 'QA_LOOPBACK_TOKEN must be 64 lowercase hex characters.');
const localHeaders = token ? { 'x-alipour-local-qa-token': token } : {};
const checks = [];
let browser;
function pass(message) { checks.push(`PASS ${message}`); console.log(`PASS ${message}`); }
function warn(message) { checks.push(`WARN ${message}`); console.warn(`WARN ${message}`); }
async function open(context, url, options = {}) {
  if (token) await context.addCookies([{ name: 'alipour_local_qa_token', value: token, url: origin, httpOnly: true, sameSite: 'Strict' }]);
  const page = await context.newPage();
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  if (options.blockGallery) await page.route('**/single-product.min.js*', route => route.abort());
  const response = await page.goto(origin + url, { waitUntil: 'load', timeout: 90000 });
  assert.equal(response.status(), 200, `${url}: HTTP status`);
  return { page, errors };
}
async function checkedClose(context, errors) {
  assert.deepEqual(errors, [], `Unexpected pageerror: ${errors.join(', ')}`);
  await context.close();
}
async function inlineShown(page) { return page.locator('#alipour-early-gallery-js').count(); }
async function galleryState(page) {
  return page.locator('.woocommerce-product-gallery').first().evaluate(gallery => ({
    inline: gallery.style.opacity, computed: getComputedStyle(gallery).opacity,
    slides: gallery.querySelector('.woocommerce-product-gallery__wrapper').children.length
  }));
}

(async () => {
  const markerResponse = await fetch(`${origin}/?qa_performance_status=1`, { headers: { Connection: 'close', ...localHeaders }, redirect: 'manual', signal: AbortSignal.timeout(30000) });
  assert.equal(markerResponse.status, 200);
  const marker = await markerResponse.json();
  assert(marker.fixture && marker.wordpress === '7.1.5' && marker.php === '8.2.36' && marker.woo === '11.3.1' && marker.products === 32 && marker.related === 8, 'Wrong fixture or versions');
  browser = await chromium.launch({ executablePath: process.env.CHROME_PATH, args: ['--no-sandbox', '--disable-dev-shm-usage'] });

  // Real source selection across the cap and grid breakpoints, in cold contexts.
  for (const test of [
    { width: 320, dpr: 1, variant: '300x169' },
    { width: 600, dpr: 2, variant: '768x432' },
    { width: 767, dpr: 2, variant: '768x432' },
    { width: 768, dpr: 1, variant: '300x169' },
    { width: 1366, dpr: 2, variant: '768x432' }
  ]) {
    const context = await browser.newContext({ viewport: { width: test.width, height: 900 }, deviceScaleFactor: test.dpr });
    const { page, errors } = await open(context, '/');
    const first = page.locator('.hero-banner__img').first();
    const image = await first.evaluate(node => ({ url: node.currentSrc, width: node.getBoundingClientRect().width, sizes: node.sizes, priority: node.fetchPriority, loading: node.loading }));
    assert(image.url.includes(test.variant), `${test.width}/${test.dpr}: wrong image ${image.url}`);
    assert(image.width > 0 && image.width <= 340 && image.loading === 'eager' && image.priority === 'high');
    assert.equal(await page.locator('.hero-banner[hidden] .hero-banner__img[loading=lazy]').count(), 1);
    await checkedClose(context, errors);
  }
  pass('Responsive hero chooses the expected real variant at 320/1x, 600/2x, 767/2x, 768/1x and 1366/2x; first image eager/high, hidden second lazy.');

  {
    const context = await browser.newContext({ viewport: { width: 600, height: 900 } });
    const { page, errors } = await open(context, '/?qa_hero_sizes=1');
    assert.equal(await page.locator('.hero-banner__img').first().getAttribute('sizes'), '123px');
    await page.locator('.js-hero-dot').nth(1).focus();
    await page.keyboard.press('Enter');
    assert.equal(await page.locator('.js-hero-dot').nth(1).getAttribute('aria-pressed'), 'true');
    assert.equal(await page.locator('.hero-banner').nth(1).getAttribute('hidden'), null);
    assert.notEqual(await page.locator('.hero-banner').first().getAttribute('hidden'), null);
    await checkedClose(context, errors);
    pass('Hero sizes opt-out hook and keyboard slide selection work.');
  }

  // The early reveal must not depend on WC's delayed script, and must not
  // reveal an uninitialised multi-image or customized gallery.
  for (const test of [
    { query: '', expected: '1', script: 1, slides: 1 },
    { query: '?qa_gallery_more=1', expected: '0', script: 1, slides: 3 },
    { query: '?qa_gallery_placeholder=1', expected: '0', script: 1, slides: 1, placeholder: true },
    { query: '?qa_gallery_filter=1', expected: '0', script: 0, slides: 1 },
    { query: '?qa_gallery_locator=1', expected: '0', script: 0, slides: 1 },
    { query: '?qa_gallery_template_path=1', expected: '0', script: 0, slides: 1 },
    { query: '?qa_gallery_wc_template=1', expected: '0', script: 0, slides: 1 },
    { query: '?qa_gallery_opt_out=1', expected: '0', script: 0, slides: 1 },
    { query: '?qa_child_override=1', expected: '0', script: 0, slides: 1 },
    { query: '?qa_child_root_override=1', expected: '0', script: 0, slides: 1 }
  ]) {
    const context = await browser.newContext({ viewport: { width: 390, height: 900 } });
    const { page, errors } = await open(context, `/product/seo-qa-product-01/${test.query}`, { blockGallery: true });
    assert.equal(await inlineShown(page), test.script, `early script ${test.query}`);
    const gallery = await galleryState(page);
    assert.equal(gallery.inline, test.expected, `early opacity ${test.query}: ${JSON.stringify(gallery)}`);
    assert.equal(gallery.computed, test.expected);
    assert.equal(gallery.slides, test.slides);
    if (test.placeholder) {
      assert.equal(await page.locator('.woocommerce-product-gallery--without-images .woocommerce-product-gallery__image--placeholder img').count(), 1);
    }
    await checkedClose(context, errors);
  }
  pass('With WC gallery JS blocked, only one ordinary default image is revealed; placeholders, multi-image, filtered, opted-out and child-template galleries retain WC timing.');

  {
    for (const javaScriptEnabled of [true, false]) {
      const context = await browser.newContext({ viewport: { width: 390, height: 900 }, javaScriptEnabled });
      const { page, errors } = await open(context, '/product/seo-qa-product-01/?qa_gallery_placeholder=1');
      const placeholder = page.locator('.woocommerce-product-gallery--without-images .woocommerce-product-gallery__image--placeholder img');
      await placeholder.waitFor({ state: 'visible', timeout: 30000 });
      assert.equal(await placeholder.getAttribute('alt'), 'Awaiting product image');
      await checkedClose(context, errors);
    }
    pass('WooCommerce placeholder image remains visible with and without JavaScript.');
  }

  {
    const context = await browser.newContext({ viewport: { width: 390, height: 900 }, javaScriptEnabled: false });
    const { page, errors } = await open(context, '/product/seo-qa-product-01/?qa_gallery_more=1');
    const gallery = await galleryState(page);
    assert.equal(gallery.slides, 3);
    assert.equal(gallery.computed, '1');
    assert(await page.locator('.woocommerce-product-gallery__image').nth(1).isVisible());
    await checkedClose(context, errors);
    pass('WooCommerce no-JavaScript gallery fallback still exposes its images.');
  }

  {
    const context = await browser.newContext({ viewport: { width: 390, height: 900 }, hasTouch: true });
    const { page, errors } = await open(context, '/product/seo-qa-product-01/?qa_gallery_more=1');
    const thumbs = page.locator('.flex-control-thumbs img');
    await thumbs.nth(2).waitFor({ state: 'visible', timeout: 30000 });
    assert.equal(await thumbs.count(), 3);
    assert.equal(await thumbs.first().getAttribute('aria-pressed'), 'true');
    await thumbs.nth(1).focus();
    await page.keyboard.press('Enter');
    await page.waitForFunction(() => document.querySelectorAll('.flex-control-thumbs img')[1]?.getAttribute('aria-pressed') === 'true', null, { timeout: 30000 });
    const visible = await page.locator('.flex-active-slide img').first().evaluate(image => {
      const view = image.closest('.flex-viewport').getBoundingClientRect();
      const box = image.getBoundingClientRect();
      return box.width > 0 && box.right > view.left && box.left < view.right;
    });
    assert(visible, 'selected slide remains in the viewport');
    await page.setViewportSize({ width: 1366, height: 900 });
    assert.equal(await thumbs.nth(1).getAttribute('aria-pressed'), 'true');
    await checkedClose(context, errors);
    pass('Three-image WooCommerce/FlexSlider gallery: mobile keyboard selection, active viewport and resize.');
  }

  {
    const context = await browser.newContext({ viewport: { width: 390, height: 900 }, hasTouch: true });
    const { page, errors } = await open(context, '/product/seo-qa-variable-product/?qa_variation_gallery=1');
    assert.equal(await inlineShown(page), 1);
    const initial = page.locator('.woocommerce-product-gallery');
    const original = await initial.elementHandle();
    assert.match(await initial.locator('.wp-post-image').first().getAttribute('src'), /seo-qa-product\.png/);
    await page.locator('.alipour-product-colours__option').filter({ hasText: 'Red' }).click();
    await page.waitForFunction(() => document.querySelector('form.variations_form')?.getAttribute('data-product_gallery_active') === 'yes', null, { timeout: 30000 });
    await page.locator('.woocommerce-product-gallery .flex-control-thumbs img').nth(1).waitFor({ state: 'visible', timeout: 30000 });
    assert.equal(await original.evaluate(node => node.isConnected), false, 'WooCommerce replaced the gallery root');
    assert.match(await page.locator('.woocommerce-product-gallery .wp-post-image').first().getAttribute('src'), /performance-hero-one/);
    const thumbs = page.locator('.woocommerce-product-gallery .flex-control-thumbs img');
    assert.equal(await thumbs.count(), 2);
    await thumbs.nth(1).focus();
    await page.keyboard.press('Enter');
    await page.waitForFunction(() => document.querySelectorAll('.woocommerce-product-gallery .flex-control-thumbs img')[1]?.getAttribute('aria-pressed') === 'true', null, { timeout: 30000 });
    const visible = await page.locator('.woocommerce-product-gallery .flex-active-slide img').first().evaluate(image => {
      const view = image.closest('.flex-viewport').getBoundingClientRect();
      const box = image.getBoundingClientRect();
      return box.width > 0 && box.right > view.left && box.left < view.right;
    });
    assert(visible, 'selected variation image remains in the gallery viewport');
    await page.locator('.reset_variations').click();
    await page.waitForFunction(() => !document.querySelector('form.variations_form')?.hasAttribute('data-product_gallery_active'), null, { timeout: 30000 });
    await page.locator('.woocommerce-product-gallery .wp-post-image').first().waitFor({ state: 'visible', timeout: 30000 });
    assert.match(await page.locator('.woocommerce-product-gallery .wp-post-image').first().getAttribute('src'), /seo-qa-product\.png/);
    await checkedClose(context, errors);
    pass('A variation replaces the one-image gallery with two images; keyboard navigation and resetting the original gallery still work.');
  }

  {
    const context = await browser.newContext({ viewport: { width: 1366, height: 900 } });
    let { page, errors } = await open(context, '/seo-qa-shop/?qa_extension=1');
    assert.match(await page.locator('#alipour-woo-products-css').getAttribute('href'), /woo-catalog\.css/);
    assert.equal(await page.evaluate(() => window.jQuery?.fn.jquery), '3.7.1');
    assert.equal(await page.evaluate(() => window.qaWooExtension), true);
    const color = await page.evaluate(() => { const probe = document.createElement('span'); probe.className = 'qa-extension-probe'; document.body.append(probe); return getComputedStyle(probe).color; });
    assert.equal(color, 'rgb(1, 2, 3)');
    await page.goto(origin + '/seo-qa-shop/?qa_catalog_full=1', { waitUntil: 'load' });
    assert.match(await page.locator('#alipour-woo-products-css').getAttribute('href'), /woo-products\.css/);
    await page.goto(origin + '/seo-qa-shop/?qa_child_override=1', { waitUntil: 'load' });
    assert.match(await page.locator('#alipour-woo-products-css').getAttribute('href'), /qa-performance-child\/assets\/css\/pages\/woo-products\.css/);
    await page.goto(origin + '/product/seo-qa-product-01/', { waitUntil: 'load' });
    assert.match(await page.locator('#alipour-woo-products-css').getAttribute('href'), /woo-products\.css/);
    await checkedClose(context, errors);
    pass('Catalog/full CSS share the original handle; inline extension styles, WooCommerce jQuery dependency, opt-out and child CSS override work.');
  }

  // Compare the actual archive pixels with the same page served the original
  // complete stylesheet. This is not a comparison to the visual prototype.
  const css = fs.readFileSync(path.resolve(__dirname, '../../theme/alipour-store/assets/css/pages/woo-products.css'));
  const temp = fs.mkdtempSync(path.join(os.tmpdir(), 'alipour-css-compare-'));
  const pixelDiffs = [];
  for (const width of [390, 1366]) {
    const context = await browser.newContext({ viewport: { width, height: 900 }, deviceScaleFactor: 1, reducedMotion: 'reduce' });
    const { page, errors } = await open(context, '/seo-qa-shop/');
    await page.evaluate(() => document.fonts.ready);
    await page.locator('ul.products li.product img').first().waitFor({ state: 'visible' });
    const short = path.join(temp, `catalog-${width}.png`);
    const full = path.join(temp, `full-${width}.png`);
    await page.screenshot({ path: short, animations: 'disabled' });
    let intercepted = false;
    await page.route('**/woo-catalog.css*', route => { intercepted = true; return route.fulfill({ status: 200, contentType: 'text/css', body: css }); });
    await page.reload({ waitUntil: 'load', timeout: 90000 });
    await page.evaluate(() => document.fonts.ready);
    await page.locator('ul.products li.product img').first().waitFor({ state: 'visible' });
    await page.screenshot({ path: full, animations: 'disabled' });
    assert(intercepted, 'full CSS response must be substituted');
    // Ignore sub-1% colour rounding in antialiased borders, but still limit
    // meaningfully changed pixels to 0.01% of the viewport.
    const diff = spawnSync('compare', ['-metric', 'AE', '-fuzz', '1%', short, full, 'null:'], { encoding: 'utf8' });
    assert([0, 1].includes(diff.status), `ImageMagick failed: ${diff.stderr}`);
    const changedPixels = Number(diff.stderr.trim());
    assert(Number.isFinite(changedPixels) && changedPixels <= width * 900 * 0.0001, `Archive screenshot differs at ${width}px: ${diff.stderr}`);
    pixelDiffs.push(`${width}px: ${changedPixels}/${width * 900}`);
    await checkedClose(context, errors);
  }
  pass(`Archive viewport comparison, catalog versus original full CSS (changed pixels ${pixelDiffs.join(', ')} with 1% colour fuzz; each <=0.01%). This is not prototype acceptance.`);

  {
    const context = await browser.newContext({ viewport: { width: 1366, height: 900 }, reducedMotion: 'reduce' });
    const { page, errors } = await open(context, '/');
    await page.locator('.js-megamenu-trigger').click();
    assert.equal(await page.locator('.js-megamenu-trigger').getAttribute('aria-expanded'), 'true');
    await page.keyboard.press('Escape');
    assert.equal(await page.locator('.js-megamenu-trigger').getAttribute('aria-expanded'), 'false');
    assert.equal(await page.evaluate(() => document.activeElement.classList.contains('js-megamenu-trigger')), true);
    const input = page.locator('.js-search-box input[name=s]').first();
    await input.fill('SEO');
    await page.locator('.search-dropdown__item').first().waitFor({ state: 'visible', timeout: 30000 });
    await input.press('Escape');
    assert.equal(await input.getAttribute('aria-expanded'), 'false');
    await page.goto(origin + '/product/seo-qa-product-01/', { waitUntil: 'load' });
    await Promise.all([page.waitForNavigation({ waitUntil: 'load', timeout: 60000 }), page.locator('form.cart .single_add_to_cart_button').click()]);
    assert.match(await page.locator('.woocommerce-message').first().innerText(), /SEO QA Product 01/);
    await page.goto(origin + '/seo-qa-shop/', { waitUntil: 'load' });
    const ajax = page.locator('a.ajax_add_to_cart[data-product_sku="qa-simple-01"]').first();
    await ajax.click();
    await page.locator('a.added_to_cart').first().waitFor({ state: 'visible', timeout: 60000 });
    await page.goto(origin + '/', { waitUntil: 'load' });
    await page.locator('.mini-cart-toggle').click();
    await page.locator('#mini-cart .woocommerce-mini-cart-item').first().waitFor({ state: 'visible', timeout: 60000 });
    assert.match(await page.locator('#mini-cart').innerText(), /SEO QA Product 01/);
    await page.goto(origin + '/product/seo-qa-variable-product/', { waitUntil: 'load' });
    const red = page.locator('.alipour-product-colours__option').filter({ hasText: 'Red' });
    await red.waitFor({ state: 'visible', timeout: 30000 });
    await red.click();
    await page.waitForFunction(() => Number(document.querySelector('input.variation_id')?.value) > 0, null, { timeout: 30000 });
    assert.match(await page.locator('.woocommerce-variation-price').innerText(), /1,500\.00/);
    await Promise.all([page.waitForNavigation({ waitUntil: 'load', timeout: 60000 }), page.locator('form.cart .single_add_to_cart_button').click()]);
    await page.goto(origin + '/seo-qa-cart/', { waitUntil: 'load' });
    assert.match(await page.locator('form.woocommerce-cart-form').innerText(), /SEO QA Product 01/);
    assert.match(await page.locator('form.woocommerce-cart-form').innerText(), /SEO QA Variable Product/);
    assert.match(await page.locator('form.woocommerce-cart-form').innerText(), /Red/);
    assert.equal(await page.locator('#coupon_code').count(), 1);
    await page.goto(origin + '/seo-qa-checkout/', { waitUntil: 'load' });
    assert(await page.locator('input[name=billing_first_name]').isVisible());
    assert(await page.locator('#place_order').isVisible());
    await checkedClose(context, errors);
    pass('Keyboard menu and live search; simple form and archive AJAX add-to-cart, mini-cart, variation price/cart, classic cart coupon and checkout render. No order submitted.');
  }

  {
    const context = await browser.newContext({ viewport: { width: 390, height: 900 }, javaScriptEnabled: false });
    const { page, errors } = await open(context, '/');
    assert(await page.locator('.hero-banner__img').first().isVisible());
    const search = page.locator('.js-search-box input[name=s]').first();
    await search.fill('SEO QA');
    await Promise.all([page.waitForNavigation({ waitUntil: 'load', timeout: 60000 }), search.press('Enter')]);
    assert.match(page.url(), /post_type=product/);
    assert(await page.locator('ul.products li.product').first().isVisible());
    await page.goto(origin + '/product/seo-qa-product-01/', { waitUntil: 'load' });
    assert.equal((await galleryState(page)).computed, '1');
    // The fixed mobile nav can cover the button after a minimal auto-scroll;
    // center it as a manual scroll would, without enabling page JavaScript.
    await page.locator('form.cart .single_add_to_cart_button').evaluate(button => button.scrollIntoView({ block: 'center', behavior: 'instant' }));
    await Promise.all([page.waitForNavigation({ waitUntil: 'load', timeout: 60000 }), page.locator('form.cart .single_add_to_cart_button').click()]);
    await page.goto(origin + '/seo-qa-cart/', { waitUntil: 'load' });
    assert.match(await page.locator('form.woocommerce-cart-form').innerText(), /SEO QA Product 01/);
    await checkedClose(context, errors);
    pass('Without JavaScript: hero, standard product search, single-image gallery and normal add-to-cart/cart fallback work.');
  }

  // Exercise native Tab scrolling, not the manually centered click above.
  // Smooth scrolling may still be in progress when focus first moves, so wait
  // briefly for it to settle before checking the entire button and hit target.
  {
    const obscured = [];
    for (const javaScriptEnabled of [true, false]) {
      const context = await browser.newContext({ viewport: { width: 390, height: 900 }, hasTouch: true, javaScriptEnabled });
      const { page, errors } = await open(context, '/product/seo-qa-product-01/');
      let focused = false;
      for (let i = 0; i < 100; i++) {
        await page.keyboard.press('Tab');
        if (await page.evaluate(() => document.activeElement.matches('form.cart .single_add_to_cart_button'))) {
          focused = true;
          const focusClear = () => {
            const button = document.activeElement;
            if (!button.matches('form.cart .single_add_to_cart_button')) return false;
            const box = button.getBoundingClientRect();
            const header = document.querySelector('.site-header').getBoundingClientRect();
            const nav = document.querySelector('.bottom-nav').getBoundingClientRect();
            const hit = document.elementFromPoint((box.left + box.right) / 2, (box.top + box.bottom) / 2);
            return box.top >= header.bottom && box.bottom <= nav.top && (hit === button || button.contains(hit));
          };
          // RAF polling is unavailable without JS. Allow native smooth scrolling
          // to finish, then sample; no scroll is performed by the test.
          if (!javaScriptEnabled) await page.waitForTimeout(1200);
          const visible = javaScriptEnabled
            ? await page.waitForFunction(focusClear, null, { timeout: 3000 }).then(() => true, () => false)
            : await page.evaluate(focusClear);
          if (!visible) obscured.push(javaScriptEnabled ? 'JS on' : 'JS off');
          break;
        }
      }
      assert(focused, 'The product add-to-cart control must be reachable by Tab');
      await checkedClose(context, errors);
    }
    if (obscured.length) warn(`At 390x900, the fixed mobile nav obscures the focused add-to-cart button (${obscured.join(', ')}); manual scrolling works, but keyboard focus visibility needs further work.`);
    else pass('Mobile add-to-cart keyboard focus is not obscured by the fixed bottom nav.');
  }

  {
    const context = await browser.newContext({ viewport: { width: 390, height: 900 }, hasTouch: true });
    const { page, errors } = await open(context, '/product/seo-qa-product-01/');
    await Promise.all([page.waitForNavigation({ waitUntil: 'load', timeout: 60000 }), page.locator('form.cart .single_add_to_cart_button').click()]);
    await page.goto(origin + '/seo-qa-cart/?qa_block_flow=1', { waitUntil: 'load', timeout: 90000 });
    await page.locator('.wc-block-components-product-name').first().waitFor({ state: 'visible', timeout: 90000 });
    assert.match(await page.locator('.wc-block-components-product-name').first().innerText(), /SEO QA Product 01/);
    assert.equal(await page.locator('.wc-block-components-totals-coupon').count(), 1);
    assert.equal(await page.locator('.wc-block-cart__sidebar .wp-block-woocommerce-cart-order-summary-block .wc-block-components-totals-coupon').count(), 1);
    assert.equal(await page.locator('.wc-block-components-totals-coupon__form').count(), 1);
    await page.goto(origin + '/seo-qa-checkout/?qa_block_flow=1', { waitUntil: 'load', timeout: 90000 });
    await page.locator('.wc-block-checkout').first().waitFor({ state: 'visible', timeout: 90000 });
    await page.locator('.wc-block-checkout input[type=email]').first().waitFor({ state: 'visible', timeout: 90000 });
    assert(await page.locator('.wc-block-checkout').first().isVisible());
    await checkedClose(context, errors);
    pass('WooCommerce block cart and checkout render with an added item; the one block coupon remains in the totals area. No order submitted.');
  }

  await browser.close();
  const resultDir = path.resolve(process.env.QA_RESULTS_DIR || path.join(__dirname, 'results'));
  fs.mkdirSync(resultDir, { recursive: true });
  const output = path.join(resultDir, 'browser-check.txt');
  fs.writeFileSync(output, `WordPress ${marker.wordpress}, PHP ${marker.php} WASM, WooCommerce ${marker.woo}, Chromium ${process.env.CHROME_PATH}\n` + checks.join('\n') + '\n');
  console.log(`Saved ${output}`);
})().catch(async error => {
  console.error(error);
  if (browser) await browser.close();
  process.exitCode = 1;
});
